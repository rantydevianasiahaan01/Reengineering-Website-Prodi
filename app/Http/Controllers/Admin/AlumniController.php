<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\BacaTabel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Kelola data alumni, impor kelulusan CSV, dan kegiatan alumni (UC-11, TC-M07-04, TC-M07-05, TC-M07-12).
 */
class AlumniController extends Controller
{
    public const JENIS_KEGIATAN = [
        'reuni' => 'Reuni',
        'alumni_mengajar' => 'Alumni mengajar',
        'mentoring_karier' => 'Mentoring karier',
        'webinar' => 'Webinar',
        'donasi_beasiswa' => 'Donasi / beasiswa',
        'lainnya' => 'Lainnya',
    ];

    /** Perbarui data lengkap alumni & opsional kirim undangan tracer (TC-M07-05, TC-M15-08). */
    public function simpan(Request $request)
    {
        $id = $request->integer('id');
        $alumni = DB::table('alumni')->find($id);
        abort_if(!$alumni, 404);

        $data = $request->validate([
            'id' => ['required', 'integer', 'exists:alumni,id'],
            'tanggal_yudisium' => ['nullable', 'date'],
            'judul_skripsi' => ['nullable', 'string', 'max:500'],
            'email_pribadi' => ['nullable', 'email', 'max:190'],
            'hp' => ['nullable', 'regex:/^[+]?[0-9 -]{8,24}$/'],
            'linkedin' => ['nullable', 'string', 'max:255'],
            'status_kerja' => ['nullable', Rule::in(array_keys(TracerController::STATUS_KERJA))],
            'instansi' => ['nullable', 'string', 'max:190'],
            'jenis_instansi' => ['nullable', Rule::in(array_keys(TracerController::JENIS_INSTANSI))],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'kesesuaian_bidang' => ['nullable', Rule::in(array_keys(TracerController::KESESUAIAN))],
            'masa_tunggu_bulan' => ['nullable', 'integer', 'between:0,120'],
            'kota' => ['nullable', 'string', 'max:100'],
            'testimoni' => ['nullable', 'string', 'max:3000'],
            'tampil_cerita' => ['nullable', 'boolean'],
        ], [
            'email' => 'Format email tidak valid.',
            'hp.regex' => 'Format nomor HP tidak valid.',
            'between' => ':attribute harus antara :min dan :max.',
        ]);

        DB::transaction(function () use ($request, $data, $alumni) {
            DB::table('alumni')->where('id', $alumni->id)->update([
                'tanggal_yudisium' => $data['tanggal_yudisium'] ?: null,
                'email_pribadi' => filled($data['email_pribadi'] ?? null) ? strtolower(trim($data['email_pribadi'])) : null,
                'hp' => $data['hp'] ?: null,
                'linkedin' => $data['linkedin'] ?: null,
                'status_kerja' => $data['status_kerja'] ?: null,
                'instansi' => $data['instansi'] ?: null,
                'jenis_instansi' => $data['jenis_instansi'] ?: null,
                'jabatan' => $data['jabatan'] ?: null,
                'kesesuaian_bidang' => $data['kesesuaian_bidang'] ?: null,
                'masa_tunggu_bulan' => $data['masa_tunggu_bulan'] !== null && $data['masa_tunggu_bulan'] !== '' ? (int) $data['masa_tunggu_bulan'] : null,
                'kota' => $data['kota'] ?: null,
                'testimoni' => $data['testimoni'] ?: null,
                'tampil_cerita' => $request->boolean('tampil_cerita'),
                'updated_at' => now(),
            ]);

            if (filled($data['judul_skripsi'] ?? null)) {
                DB::table('tugas_akhir')
                    ->where('mahasiswa_id', $alumni->mahasiswa_id)
                    ->update(['judul' => trim($data['judul_skripsi']), 'updated_at' => now()]);
            }

            ActivityLog::record($request->user()->id, 'ubah', 'alumni', $alumni->id, 'Memperbarui data alumni ' . $alumni->nim);
        });

        $pesan = "Data alumni {$alumni->nama} disimpan.";
        if ($request->boolean('kirim_undangan')) {
            $hasil = TracerController::kirimUntukAlumni($alumni->id);
            if ($hasil === true) {
                $pesan .= ' Undangan tracer terkirim.';
            } else {
                return redirect()->route('admin.alumni', ['tab' => 'data', 'edit_alumni' => $alumni->id])
                    ->with('ok', $pesan)
                    ->withErrors(['undangan' => $hasil]);
            }
        }

        return redirect()->route('admin.alumni', ['tab' => 'data'])->with('ok', $pesan);
    }

    /** Unduh templat CSV kelulusan mahasiswa -> alumni (TC-M07-04). */
    public function templatKelulusan()
    {
        $isi = "\xEF\xBB\xBFnim;tahun_lulus;tanggal_yudisium;ipk_akhir\r\n11S22001;" . date('Y') . ';' . date('Y-m-d') . ";3.75\r\n";

        return response($isi, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="templat-kelulusan-alumni.csv"',
        ]);
    }

    /** Impor CSV kelulusan massal dengan pelaporan baris valid vs gagal (TC-M07-04). */
    public function imporKelulusan(Request $request)
    {
        $request->validate(['berkas' => ['required', 'file', 'extensions:csv,txt,xlsx', 'max:5120']], [
            'berkas.required' => 'Pilih file CSV atau Excel (.xlsx) kelulusan terlebih dahulu.',
            'berkas.extensions' => 'Format file harus CSV atau Excel (.xlsx).',
        ]);

        $file = $request->file('berkas');
        try {
            $baris = BacaTabel::baca($file->getRealPath(), strtolower($file->getClientOriginalExtension()));
        } catch (\RuntimeException $e) {
            return redirect()->route('admin.alumni', ['tab' => 'data'])->withErrors(['berkas_lulus' => $e->getMessage()]);
        }

        $kurang = array_diff(['nim'], array_keys($baris[0] ?? []));
        if ($kurang) {
            return redirect()->route('admin.alumni', ['tab' => 'data'])->withErrors([
                'berkas_lulus' => 'Kolom wajib tidak ditemukan: nim. Gunakan templat kelulusan.',
            ]);
        }

        $mhsMap = DB::table('mahasiswa')->get(['id', 'nim', 'ipk'])->keyBy(fn ($m) => strtoupper($m->nim));
        $berhasil = 0;
        $gagal = [];
        $nimFile = [];
        $validRows = [];

        foreach ($baris as $i => $r) {
            $no = $i + 2;
            $nim = strtoupper(trim((string) ($r['nim'] ?? '')));
            $tahunLulus = $r['tahun_lulus'] ?? date('Y');
            $tglYudisium = $r['tanggal_yudisium'] ?? null;
            $ipk = isset($r['ipk_akhir']) ? str_replace(',', '.', (string) $r['ipk_akhir']) : null;

            $alasan = [];
            if ($nim === '') {
                $alasan[] = 'NIM wajib diisi.';
            } elseif (!isset($mhsMap[$nim])) {
                $alasan[] = "NIM {$nim} tidak ditemukan di data mahasiswa.";
            } elseif (isset($nimFile[$nim])) {
                $alasan[] = "NIM {$nim} ganda di file (baris {$nimFile[$nim]}).";
            }

            $v = Validator::make([
                'tahun_lulus' => $tahunLulus,
                'tanggal_yudisium' => $tglYudisium ?: null,
                'ipk_akhir' => $ipk ?: null,
            ], [
                'tahun_lulus' => ['required', 'integer', 'between:2000,2100'],
                'tanggal_yudisium' => ['nullable', 'date'],
                'ipk_akhir' => ['nullable', 'numeric', 'between:0,4'],
            ]);
            $alasan = array_merge($alasan, $v->errors()->all());

            if ($alasan) {
                $gagal[] = ['baris' => $no, 'nim' => $nim ?: '–', 'alasan' => implode(' ', $alasan)];
                continue;
            }

            $nimFile[$nim] = $no;
            $validRows[] = [
                'mhs' => $mhsMap[$nim],
                'tahun_lulus' => (int) $tahunLulus,
                'tanggal_yudisium' => $tglYudisium ?: null,
                'ipk_akhir' => $ipk !== null && $ipk !== '' ? (float) $ipk : null,
            ];
        }

        DB::transaction(function () use ($validRows, &$berhasil, $gagal, $request) {
            foreach ($validRows as $item) {
                $updateMhs = ['status' => 'lulus', 'updated_at' => now()];
                if ($item['ipk_akhir'] !== null) {
                    $updateMhs['ipk'] = $item['ipk_akhir'];
                }
                DB::table('mahasiswa')->where('id', $item['mhs']->id)->update($updateMhs);
                DB::table('alumni')->where('mahasiswa_id', $item['mhs']->id)->update([
                    'tahun_lulus' => $item['tahun_lulus'],
                    'tanggal_yudisium' => $item['tanggal_yudisium'],
                    'updated_at' => now(),
                ]);
                $berhasil++;
            }
            ActivityLog::record($request->user()->id, 'impor', 'alumni', null, "Impor kelulusan: {$berhasil} berhasil, " . count($gagal) . ' gagal');
        });

        return redirect()->route('admin.alumni', ['tab' => 'data'])
            ->with('ok', "Impor kelulusan selesai: {$berhasil} mahasiswa menjadi alumni, " . count($gagal) . ' baris gagal.')
            ->with('impor_kelulusan_hasil', ['berhasil' => $berhasil, 'gagal' => array_slice($gagal, 0, 200)]);
    }

    /** Simpan atau ubah kegiatan alumni (TC-M07-12, TC-M15-11). */
    public function simpanKegiatan(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? (DB::table('kegiatan_alumni')->find($id) ?? abort(404)) : null;

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'jenis' => ['required', Rule::in(array_keys(self::JENIS_KEGIATAN))],
            'tanggal' => ['required', 'date'],
            'lokasi_tautan' => ['nullable', 'string', 'max:255'],
            'jumlah_peserta' => ['nullable', 'integer', 'min:0'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['draf', 'terbit'])],
        ], [
            'required' => ':attribute wajib diisi.',
        ], [
            'judul' => 'Judul',
            'jenis' => 'Jenis kegiatan',
            'tanggal' => 'Tanggal',
            'status' => 'Status',
        ]);

        $baris = [
            'judul' => trim($data['judul']),
            'jenis' => $data['jenis'],
            'tanggal' => $data['tanggal'],
            'lokasi_tautan' => $data['lokasi_tautan'] ?: null,
            'jumlah_peserta' => $data['jumlah_peserta'] !== null && $data['jumlah_peserta'] !== '' ? (int) $data['jumlah_peserta'] : null,
            'deskripsi' => $data['deskripsi'] ?: null,
            'status' => $data['status'],
            'updated_at' => now(),
        ];

        DB::transaction(function () use ($baris, &$id, $lama, $request) {
            if ($lama) {
                DB::table('kegiatan_alumni')->where('id', $id)->update($baris);
            } else {
                $id = DB::table('kegiatan_alumni')->insertGetId($baris + ['dibuat_oleh' => $request->user()->id]);
            }
            ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'kegiatan_alumni', $id, $baris['judul']);
        });

        return redirect()->route('admin.alumni', ['tab' => 'keg'])->with('ok', $baris['status'] === 'terbit'
            ? 'Kegiatan alumni disimpan dan tampil di halaman Alumni publik.'
            : 'Kegiatan alumni disimpan sebagai Draf.');
    }

    public function hapusKegiatan(Request $request, int $id)
    {
        $k = DB::table('kegiatan_alumni')->find($id) ?? abort(404);
        DB::table('kegiatan_alumni')->where('id', $id)->delete();
        ActivityLog::record($request->user()->id, 'hapus', 'kegiatan_alumni', $id, $k->judul);

        return redirect()->route('admin.alumni', ['tab' => 'keg'])->with('ok', 'Kegiatan alumni dihapus.');
    }
}
