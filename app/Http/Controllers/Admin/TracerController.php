<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\UndanganTracerMail;
use App\Support\ActivityLog;
use App\Support\BacaTabel;
use App\Support\Berkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * PB-24 · Tracer study (sisi admin)
 *  - Buat & atur periode: nama, lulusan sasaran, tanggal buka-tutup, status (draf/aktif/selesai/diterbitkan).
 *  - Periode baru otomatis berisi pertanyaan formulir bawaan (lihat PERTANYAAN_BAWAAN).
 *  - Rekap (view v_rekap_tracer) + ekspor CSV satu baris per responden.
 *  Aturan "hanya saat periode aktif" & "sekali per periode" dijaga database (trigger TR001/TR002 + UNIQUE).
 */
class TracerController extends Controller
{
    public const STATUS_KERJA = ['bekerja' => 'Bekerja', 'wirausaha' => 'Wirausaha', 'studi_lanjut' => 'Studi lanjut', 'mencari_kerja' => 'Mencari kerja'];
    public const KESESUAIAN = ['sangat_sesuai' => 'Sangat sesuai', 'sesuai' => 'Sesuai', 'kurang_sesuai' => 'Kurang sesuai', 'tidak_sesuai' => 'Tidak sesuai'];
    public const GAJI = ['lt_3jt' => '< Rp3 juta', '3_5jt' => 'Rp3–5 juta', '5_8jt' => 'Rp5–8 juta', '8_12jt' => 'Rp8–12 juta', 'gt_12jt' => '> Rp12 juta'];
    public const JENIS_INSTANSI = [
        'swasta_nasional' => 'Swasta nasional',
        'multinasional' => 'Multinasional',
        'pemerintah_bumn' => 'Pemerintah / BUMN',
        'startup' => 'Startup',
        'pendidikan' => 'Pendidikan',
    ];

    /** Pertanyaan tambahan formulir bawaan (selain 4 pertanyaan ringkasan yang punya kolom sendiri). */
    public const PERTANYAAN_BAWAAN = [
        ['teks' => 'Nama instansi / perusahaan tempat bekerja atau studi', 'tipe' => 'teks', 'wajib' => false],
        ['teks' => 'Jabatan / posisi', 'tipe' => 'teks', 'wajib' => false],
        ['teks' => 'Seberapa bermanfaat kurikulum prodi untuk pekerjaan Anda? (1 = tidak, 5 = sangat)', 'tipe' => 'skala', 'wajib' => true],
        ['teks' => 'Saran untuk Program Studi Informatika', 'tipe' => 'teks', 'wajib' => false],
    ];

    public function simpan(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? (DB::table('tracer_periode')->find($id) ?? abort(404)) : null;
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'tahun_lulus_dari' => ['required', 'integer', 'between:2000,2100'],
            'tahun_lulus_sampai' => ['required', 'integer', 'between:2000,2100', 'gte:tahun_lulus_dari'],
            'tanggal_buka' => ['required', 'date'],
            'tanggal_tutup' => ['required', 'date', 'after_or_equal:tanggal_buka'],
            'tautan_kuesioner' => ['nullable', 'url:http,https', 'max:255'],
            'pengingat' => ['required', Rule::in(['mingguan', 'dua_mingguan', 'tidak'])],
            'pesan_undangan' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', Rule::in(['draf', 'aktif', 'selesai', 'diterbitkan'])],
            'laporan' => Berkas::aturan('dokumen'),
        ], [
            'required' => ':attribute wajib diisi.',
            'tahun_lulus_sampai.gte' => 'Tahun lulus "sampai" tidak boleh sebelum "dari".',
            'tanggal_tutup.after_or_equal' => 'Tanggal tutup tidak boleh sebelum tanggal buka.',
            'laporan.mimes' => Berkas::PESAN['dokumen'], 'laporan.max' => Berkas::PESAN['dokumen'],
        ], ['nama' => 'Nama periode', 'tahun_lulus_dari' => 'Tahun lulus dari', 'tahun_lulus_sampai' => 'Tahun lulus sampai',
            'tanggal_buka' => 'Tanggal buka', 'tanggal_tutup' => 'Tanggal tutup']);
        unset($data['laporan']);
        $data['updated_at'] = now();

        $fileBaru = [];
        $laporanLama = null;
        try {
            DB::transaction(function () use ($request, &$id, $lama, &$data, &$fileBaru, &$laporanLama) {
                if ($request->hasFile('laporan')) {        // laporan akhir boleh diunduh publik -> disk publik
                    $data['laporan_berkas_id'] = Berkas::simpan($request->file('laporan'), 'dokumen', 'tracer', $request->user()->id, $fileBaru, true);
                    $laporanLama = $lama?->laporan_berkas_id;
                }
                if ($lama) {
                    DB::table('tracer_periode')->where('id', $id)->update($data);
                } else {
                    $id = DB::table('tracer_periode')->insertGetId($data + ['dibuat_oleh' => $request->user()->id]);
                    foreach (self::PERTANYAAN_BAWAAN as $i => $q) {
                        DB::table('tracer_pertanyaan')->insert($q + ['periode_id' => $id, 'urutan' => $i + 1]);
                    }
                }
                ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'tracer_periode', $id, 'Tracer: ' . $data['nama']);
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }
        Berkas::hapus($laporanLama);

        $bukaHariIni = $data['status'] === 'aktif' && now()->toDateString() >= $data['tanggal_buka'] && now()->toDateString() <= $data['tanggal_tutup'];
        return redirect()->route('admin.alumni', ['tab' => 'tracer', 'periode' => $id])->with('ok', 'Periode tracer disimpan.'
            . ($data['status'] === 'aktif' ? ($bukaHariIni ? ' Formulir sudah bisa diisi alumni di /alumni/tracer.' : ' Formulir terbuka otomatis pada tanggal buka.') : ''));
    }

    public function hapus(Request $request, int $id)
    {
        $p = DB::table('tracer_periode')->find($id) ?? abort(404);
        if (DB::table('tracer_respons')->where('periode_id', $id)->exists()) {
            return back()->withErrors(['hapus' => 'Periode sudah memiliki jawaban alumni sehingga tidak dapat dihapus. Ubah statusnya menjadi Selesai.']);
        }
        DB::table('tracer_periode')->where('id', $id)->delete();
        Berkas::hapus($p->laporan_berkas_id);
        ActivityLog::record($request->user()->id, 'hapus', 'tracer_periode', $id, 'Tracer: ' . $p->nama);

        return redirect()->route('admin.alumni', ['tab' => 'tracer'])->with('ok', 'Periode tracer dihapus.');
    }

    /** PB-24 #4 · Ekspor rekap jawaban: satu baris per alumni, satu kolom per pertanyaan (dibuka di Excel). */
    public function ekspor(int $id)
    {
        $p = DB::table('tracer_periode')->find($id) ?? abort(404);
        $tanya = DB::table('tracer_pertanyaan')->where('periode_id', $id)->orderBy('urutan')->get();
        $respons = DB::select('SELECT r.*, a.nim, a.nama, a.angkatan, a.tahun_lulus FROM tracer_respons r
                                 JOIN alumni a ON a.id = r.alumni_id WHERE r.periode_id = ? ORDER BY r.diisi_pada', [$id]);
        $jawab = [];
        foreach (DB::select('SELECT j.* FROM tracer_jawaban j JOIN tracer_respons r ON r.id = j.respons_id WHERE r.periode_id = ?', [$id]) as $j) {
            $jawab[$j->respons_id][$j->pertanyaan_id] = $j->nilai;
        }

        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, array_merge(['NIM', 'Nama', 'Angkatan', 'Tahun lulus', 'Diisi pada', 'Status kerja', 'Masa tunggu (bulan)',
            'Kesesuaian bidang', 'Rentang gaji'], $tanya->pluck('teks')->all()), ';', '"', '');
        foreach ($respons as $r) {
            fputcsv($f, array_merge([$r->nim, $r->nama, $r->angkatan, $r->tahun_lulus, $r->diisi_pada,
                self::STATUS_KERJA[$r->status_kerja] ?? '', $r->masa_tunggu_bulan, self::KESESUAIAN[$r->kesesuaian_bidang] ?? '',
                self::GAJI[$r->rentang_gaji] ?? ''], $tanya->map(fn ($q) => $jawab[$r->id][$q->id] ?? '')->all()), ';', '"', '');
        }
        rewind($f);
        return response(stream_get_contents($f), 200, ['Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="rekap-tracer-' . $id . '.csv"']);
    }

    /** Kirim undangan tracer ke satu alumni pada periode aktif (TC-M07-05). */
    public static function kirimUntukAlumni(int $alumniId): true|string
    {
        $periode = DB::selectOne('SELECT * FROM v_tracer_aktif ORDER BY tanggal_tutup LIMIT 1');
        if (!$periode) {
            return 'Tidak ada periode tracer study yang aktif. Aktifkan periode terlebih dahulu.';
        }

        $alumni = DB::selectOne(
            "SELECT a.id, a.nama, COALESCE(NULLIF(a.email_pribadi, ''), NULLIF(m.email, '')) AS email
               FROM alumni a
               JOIN mahasiswa m ON m.id = a.mahasiswa_id
              WHERE a.id = ?",
            [$alumniId]
        );
        if (!$alumni || !filter_var((string) $alumni->email, FILTER_VALIDATE_EMAIL)) {
            return 'Alumni belum memiliki alamat email yang valid.';
        }

        self::prosesKirimUndangan($periode, $alumni);

        return true;
    }

    /** Kirim undangan tracer massal ke semua alumni sasaran pada periode aktif (TC-M07-06, TC-M07-07). */
    public function kirimUndangan(Request $request)
    {
        $periode = DB::selectOne('SELECT * FROM v_tracer_aktif ORDER BY tanggal_tutup LIMIT 1');
        if (!$periode) {
            return redirect()->route('admin.alumni', ['tab' => 'tracer'])->withErrors([
                'undangan' => 'Tidak ada periode tracer study yang aktif. Aktifkan periode terlebih dahulu.',
            ]);
        }

        $sasaran = DB::select(
            "SELECT a.id, a.nama, COALESCE(NULLIF(a.email_pribadi, ''), NULLIF(m.email, '')) AS email
               FROM alumni a
               JOIN mahasiswa m ON m.id = a.mahasiswa_id
              WHERE a.tahun_lulus BETWEEN ? AND ?
                AND COALESCE(NULLIF(a.email_pribadi, ''), NULLIF(m.email, '')) IS NOT NULL",
            [$periode->tahun_lulus_dari, $periode->tahun_lulus_sampai]
        );

        $terkirim = 0;
        foreach ($sasaran as $alumni) {
            if (!filter_var((string) $alumni->email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            if (self::prosesKirimUndangan($periode, $alumni)) {
                $terkirim++;
            }
        }

        if ($terkirim === 0) {
            return redirect()->route('admin.alumni', ['tab' => 'tracer'])->withErrors([
                'undangan' => 'Tidak ada alumni sasaran dengan alamat email valid pada periode aktif.',
            ]);
        }

        ActivityLog::record($request->user()->id, 'kirim', 'tracer_undangan', $periode->id, "Mengirim undangan tracer ke {$terkirim} alumni");

        return redirect()->route('admin.alumni', ['tab' => 'tracer'])->with('ok', "Undangan tracer terkirim ke {$terkirim} alumni (tautan: " . route('public.tracer') . ').');
    }

    private static function prosesKirimUndangan(object $periode, object $alumni): bool
    {
        $token = hash('sha256', Str::random(40));
        $urlKuesioner = $periode->tautan_kuesioner ?: route('public.tracer');
        $status = 'terkirim';

        try {
            Mail::to($alumni->email)->send(new UndanganTracerMail(
                $alumni->nama,
                $periode->nama,
                $urlKuesioner,
                $periode->pesan_undangan,
            ));
        } catch (\Throwable $e) {
            $status = 'gagal';
            Log::warning('Gagal mengirim email undangan tracer', ['alumni_id' => $alumni->id, 'pesan' => $e->getMessage()]);
        }

        $ada = DB::table('tracer_undangan')
            ->where('periode_id', $periode->id)
            ->where('alumni_id', $alumni->id)
            ->first();

        if ($ada) {
            DB::table('tracer_undangan')->where('id', $ada->id)->update([
                'email_tujuan' => $alumni->email,
                'token_hash' => $token,
                'dikirim_pada' => now(),
                'jumlah_kirim' => (int) $ada->jumlah_kirim + 1,
                'status' => $status,
            ]);
        } else {
            DB::table('tracer_undangan')->insert([
                'periode_id' => $periode->id,
                'alumni_id' => $alumni->id,
                'email_tujuan' => $alumni->email,
                'token_hash' => $token,
                'dikirim_pada' => now(),
                'jumlah_kirim' => 1,
                'status' => $status,
            ]);
        }

        return $status === 'terkirim';
    }

    /** Impor hasil tracer study dari Excel (.xlsx) atau CSV BPK (TC-M07-13). */
    public function imporHasil(Request $request)
    {
        $request->validate(['berkas' => ['required', 'file', 'extensions:csv,txt,xlsx', 'max:5120']], [
            'berkas.required' => 'Pilih file hasil tracer (.xlsx atau .csv) terlebih dahulu.',
            'berkas.extensions' => 'Format file harus Excel (.xlsx) atau CSV.',
        ]);

        $periode = ($pid = $request->integer('periode_id'))
            ? DB::selectOne('SELECT * FROM v_tracer_aktif WHERE id = ?', [$pid])
            : DB::selectOne('SELECT * FROM v_tracer_aktif ORDER BY tanggal_tutup LIMIT 1');

        if (!$periode) {
            return redirect()->route('admin.alumni', ['tab' => 'tracer'])->withErrors([
                'impor_tracer' => 'Aktifkan periode tracer study terlebih dahulu sebelum mengimpor hasil tracer.',
            ]);
        }

        $file = $request->file('berkas');
        try {
            $baris = BacaTabel::baca($file->getRealPath(), strtolower($file->getClientOriginalExtension()));
        } catch (\RuntimeException $e) {
            return redirect()->route('admin.alumni', ['tab' => 'tracer'])->withErrors(['impor_tracer' => $e->getMessage()]);
        }

        $kurang = array_diff(['nim', 'status_kerja'], array_keys($baris[0] ?? []));
        if ($kurang) {
            return redirect()->route('admin.alumni', ['tab' => 'tracer'])->withErrors([
                'impor_tracer' => 'Kolom wajib tidak ditemukan: ' . implode(', ', $kurang) . '.',
            ]);
        }

        $alumniMap = DB::table('alumni')->get(['id', 'nim'])->keyBy(fn ($a) => strtoupper($a->nim));
        $berhasil = 0;
        $gagal = 0;

        DB::transaction(function () use ($baris, $alumniMap, $periode, &$berhasil, &$gagal, $request) {
            foreach ($baris as $r) {
                $nim = strtoupper(trim((string) ($r['nim'] ?? '')));
                $statusKerja = strtolower(trim((string) ($r['status_kerja'] ?? '')));
                if (!isset($alumniMap[$nim]) || !array_key_exists($statusKerja, self::STATUS_KERJA)) {
                    $gagal++;
                    continue;
                }
                $alumniId = (int) $alumniMap[$nim]->id;
                $masaTunggu = isset($r['masa_tunggu_bulan']) && $r['masa_tunggu_bulan'] !== '' ? (int) $r['masa_tunggu_bulan'] : null;
                $kesesuaian = isset($r['kesesuaian_bidang']) && array_key_exists(strtolower((string) $r['kesesuaian_bidang']), self::KESESUAIAN)
                    ? strtolower((string) $r['kesesuaian_bidang'])
                    : null;
                $gaji = isset($r['rentang_gaji']) && array_key_exists(strtolower((string) $r['rentang_gaji']), self::GAJI)
                    ? strtolower((string) $r['rentang_gaji'])
                    : null;
                $jenisInstansi = isset($r['jenis_instansi']) && array_key_exists(strtolower((string) $r['jenis_instansi']), self::JENIS_INSTANSI)
                    ? strtolower((string) $r['jenis_instansi'])
                    : null;

                $ada = DB::table('tracer_respons')->where('periode_id', $periode->id)->where('alumni_id', $alumniId)->first();
                if ($ada) {
                    DB::table('tracer_respons')->where('id', $ada->id)->update([
                        'status_kerja' => $statusKerja,
                        'masa_tunggu_bulan' => $masaTunggu,
                        'kesesuaian_bidang' => $kesesuaian,
                        'rentang_gaji' => $gaji,
                        'diisi_pada' => now(),
                    ]);
                } else {
                    DB::table('tracer_respons')->insert([
                        'periode_id' => $periode->id,
                        'alumni_id' => $alumniId,
                        'status_kerja' => $statusKerja,
                        'masa_tunggu_bulan' => $masaTunggu,
                        'kesesuaian_bidang' => $kesesuaian,
                        'rentang_gaji' => $gaji,
                    ]);
                }

                $updateAlumni = array_filter([
                    'status_kerja' => $statusKerja,
                    'masa_tunggu_bulan' => $masaTunggu,
                    'kesesuaian_bidang' => $kesesuaian,
                    'instansi' => $r['instansi'] ?? null,
                    'jenis_instansi' => $jenisInstansi,
                    'jabatan' => $r['jabatan'] ?? null,
                ], fn ($v) => $v !== null && $v !== '');
                DB::table('alumni')->where('id', $alumniId)->update($updateAlumni + [
                    'status_tracer' => 'sudah_isi',
                    'terakhir_isi_tracer' => now(),
                ]);
                $berhasil++;
            }
            ActivityLog::record($request->user()->id, 'impor', 'tracer_respons', $periode->id, "Impor hasil tracer: {$berhasil} masuk, {$gagal} gagal");
        });

        return redirect()->route('admin.alumni', ['tab' => 'tracer', 'periode' => $periode->id])
            ->with('ok', "Impor hasil tracer selesai: {$berhasil} data masuk" . ($gagal ? ", {$gagal} baris dilewati." : '.'));
    }
}
