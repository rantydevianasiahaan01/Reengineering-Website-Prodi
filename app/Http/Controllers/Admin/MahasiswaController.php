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
 * PB-12 · CRUD data mahasiswa (+ PB-23: status "lulus" -> data alumni dibuat otomatis oleh trigger DB).
 * PB-13 · Impor mahasiswa dari CSV / Excel (.xlsx) + unduh templat.
 */
class MahasiswaController extends Controller
{
    public const STATUS = ['aktif', 'cuti', 'nonaktif', 'lulus', 'mengundurkan_diri', 'do'];
    public const JALUR = ['SNBP', 'SNBT', 'mandiri', 'pindahan', 'RPL'];
    public const BEASISWA = ['tidak', 'KIP_kuliah', 'prestasi', 'lainnya'];

    /** Aturan validasi satu baris mahasiswa — dipakai juga oleh impor CSV/Excel (PB-13). */
    public static function aturan(?int $abaikanId = null): array
    {
        return [
            'nim' => ['required', 'regex:/^[A-Za-z0-9]{5,20}$/', Rule::unique('mahasiswa', 'nim')->ignore($abaikanId)],
            'nama' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'email' => ['nullable', 'email', 'max:190'],   // boleh kosong (data SIAKAD/Excel sering tanpa email)
            'hp' => ['nullable', 'regex:/^[+]?[0-9 -]{8,24}$/'],
            'asal_sekolah' => ['nullable', 'string', 'max:150'],
            'angkatan' => ['required', 'integer', 'between:2000,2100'],
            'jalur_masuk' => ['nullable', Rule::in(self::JALUR)],
            'status' => ['required', Rule::in(self::STATUS)],
            'semester' => ['nullable', 'integer', 'between:1,20'],
            'ipk' => ['nullable', 'numeric', 'between:0,4'],
            'sks_lulus' => ['nullable', 'integer', 'min:0', 'max:400'],
            'dosen_wali_id' => ['nullable', 'integer', 'exists:dosen,id'],
            'peminatan_id' => ['nullable', 'integer', 'exists:peminatan,id'],
            'beasiswa' => ['nullable', Rule::in(self::BEASISWA)],
        ];
    }

    public const PESAN = [
        'required' => ':attribute wajib diisi.',
        'nim.regex' => 'NIM hanya huruf/angka, 5–20 karakter.',
        'nim.unique' => 'NIM ini sudah terdaftar.',
        'email' => 'Format email tidak valid.',
        'hp.regex' => 'Format No. HP tidak valid.',
        'between' => ':attribute harus antara :min dan :max.',
        'in' => ':attribute tidak valid.',
        'exists' => ':attribute tidak ditemukan.',
        'before' => 'Tanggal lahir harus sebelum hari ini.',
        'tahun_lulus.gte' => 'Tahun lulus tidak boleh sebelum angkatan.',
    ];

    public const NAMA_KOLOM = [
        'nim' => 'NIM', 'nama' => 'Nama', 'email' => 'Email', 'angkatan' => 'Angkatan', 'status' => 'Status',
        'ipk' => 'IPK', 'semester' => 'Semester', 'dosen_wali_id' => 'Dosen wali', 'peminatan_id' => 'Peminatan',
        'jalur_masuk' => 'Jalur masuk', 'beasiswa' => 'Beasiswa', 'hp' => 'No. HP',
    ];

    public function simpan(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? DB::table('mahasiswa')->find($id) : null;
        abort_if($id && !$lama, 404);

        $aturan = self::aturan($id);
        $aturan['dosen_wali_id'][0] = 'required';   // di formulir dosen wali wajib (impor boleh kosong)
        $data = $request->validate($aturan, self::PESAN, self::NAMA_KOLOM);
        $data['nim'] = strtoupper($data['nim']);
        $data['email'] = isset($data['email']) ? strtolower($data['email']) : null;
        $data['beasiswa'] ??= 'tidak';

        $jadiAlumni = DB::transaction(function () use ($data, $id, $lama, $request) {
            if ($id) {
                DB::table('mahasiswa')->where('id', $id)->update($data);
            } else {
                $id = DB::table('mahasiswa')->insertGetId($data + ['sumber_data' => 'manual']);
            }
            ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'mahasiswa', $id,
                ($lama ? 'Mengubah' : 'Menambahkan') . " mahasiswa {$data['nim']} {$data['nama']}");
            // PB-23: trigger trg_mahasiswa_au_alumni / trg_mahasiswa_ai_alumni membuat data alumni
            return $data['status'] === 'lulus' && ($lama->status ?? null) !== 'lulus'
                && DB::table('alumni')->where('mahasiswa_id', $id)->exists();
        });

        return redirect()->route('admin.mahasiswa')->with('ok',
            ($lama ? 'Data mahasiswa diperbarui.' : 'Mahasiswa ditambahkan.')
            . ($jadiAlumni ? ' Status Lulus: data alumni dibuat otomatis (lihat menu Alumni & Tracer).' : ''));
    }

    /* ===================== PB-13 · IMPOR ===================== */

    public const KOLOM_TEMPLAT = ['nim', 'nama', 'email', 'angkatan', 'status', 'jenis_kelamin', 'hp', 'asal_sekolah',
        'jalur_masuk', 'semester', 'ipk', 'sks_lulus', 'nidn_dosen_wali', 'kode_peminatan'];

    /** Unduh templat CSV (judul kolom + 1 contoh baris). Buka di Excel, isi, simpan sebagai CSV atau XLSX. */
    public function templat()
    {
        $contoh = ['11S24001', 'Nama Mahasiswa', '11s24001@students.del.ac.id', date('Y'), 'aktif', 'L', '081234567890',
            'SMA N 1 Balige', 'SNBP', '1', '', '', '0011028801', DB::table('peminatan')->value('kode') ?? ''];
        $isi = "\xEF\xBB\xBF" . implode(';', self::KOLOM_TEMPLAT) . "\r\n" . implode(';', $contoh) . "\r\n";
        return response($isi, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="templat-impor-mahasiswa.csv"',
        ]);
    }

    /**
     * Validasi semua baris -> baris valid disimpan SEKALIGUS (satu transaksi),
     * NIM yang sudah ada dilewati (tidak dibuat ganda), baris gagal dilaporkan beserta alasannya.
     */
    public function impor(Request $request)
    {
        // 'extensions' (bukan 'mimes'): file .xlsx kadang terbaca sebagai application/zip oleh server
        $request->validate(['berkas' => ['required', 'file', 'extensions:csv,txt,xlsx', 'max:5120']], [
            'berkas.required' => 'Pilih file CSV atau Excel (.xlsx) terlebih dahulu.',
            'berkas.extensions' => 'Format file harus CSV atau Excel (.xlsx).',
            'berkas.max' => 'Ukuran file maksimal 5 MB.',
        ]);
        $file = $request->file('berkas');
        $ekstensi = strtolower($file->getClientOriginalExtension());

        try {
            $sheets = BacaTabel::bacaSemua($file->getRealPath(), $ekstensi);   // Excel: semua sheet; CSV: satu tabel
        } catch (\RuntimeException $e) {
            return redirect()->route('admin.mahasiswa', ['tab' => 'impor'])->withErrors(['berkas' => $e->getMessage()]);
        }

        // sheet tanpa kolom nim/nama/angkatan (mis. sheet rekap) dilewati; bila tidak ada satu pun yang cocok -> tolak
        $sheets = array_filter($sheets, fn ($b) => !array_diff(['nim', 'nama', 'angkatan'], array_keys($b[0])));
        if (!$sheets) {
            return redirect()->route('admin.mahasiswa', ['tab' => 'impor'])->withErrors(['berkas' =>
                'Kolom wajib tidak ditemukan: nim, nama, angkatan. Gunakan templat impor.']);
        }

        $dosen = DB::table('dosen')->pluck('id', 'nidn');
        $peminatan = DB::table('peminatan')->get(['id', 'kode'])->mapWithKeys(fn ($p) => [strtolower($p->kode) => $p->id]);
        $nimAda = DB::table('mahasiswa')->pluck('nim')->map(fn ($n) => strtoupper($n))->flip();
        $aturan = self::aturan();
        $aturan['nim'] = ['required', 'regex:/^[A-Za-z0-9]{5,20}$/'];   // keunikan dicek manual (dilewati, bukan gagal)
        $aturan['tahun_lulus'] = ['nullable', 'integer', 'between:2000,' . date('Y'), 'gte:angkatan'];
        $tahunIni = (int) date('Y');

        $valid = [];
        $tahunLulus = [];            // nim => tahun lulus (untuk data alumni yang dibuat trigger PB-23)
        $dilewati = [];
        $gagal = [];
        $nimDiFile = [];
        $totalBaris = 0;
        foreach ($sheets as $namaSheet => $baris) {
            // status bawaan dari nama sheet bila tidak ada kolom status: "Lulusan"/"Alumni" -> lulus, selain itu aktif
            $statusSheet = preg_match('/lulus|alumni/i', $namaSheet) ? 'lulus' : 'aktif';
            $label = $namaSheet === 'csv' ? '' : $namaSheet . ' · ';
            foreach ($baris as $i => $r) {
                $totalBaris++;
                $nomor = $i + 2;                                        // +1 judul, +1 mulai dari 1
                $lokasi = $label . 'baris ' . $nomor;
                $nim = strtoupper((string) ($r['nim'] ?? ''));
                $data = [
                    'nim' => $nim, 'nama' => $r['nama'] ?? null, 'email' => isset($r['email']) ? strtolower($r['email']) : null,
                    'angkatan' => $r['angkatan'] ?? null, 'status' => strtolower($r['status'] ?? '') ?: $statusSheet,
                    'jenis_kelamin' => isset($r['jenis_kelamin']) ? strtoupper(substr($r['jenis_kelamin'], 0, 1)) : null,
                    'hp' => $r['hp'] ?? null, 'asal_sekolah' => $r['asal_sekolah'] ?? null, 'jalur_masuk' => $r['jalur_masuk'] ?? null,
                    'semester' => $r['semester'] ?? null, 'ipk' => isset($r['ipk']) ? str_replace(',', '.', $r['ipk']) : null,
                    'sks_lulus' => $r['sks_lulus'] ?? null,
                    'dosen_wali_id' => null, 'peminatan_id' => null, 'beasiswa' => 'tidak',
                ];
                $alasan = [];
                if (filled($r['nidn_dosen_wali'] ?? null)) {
                    $data['dosen_wali_id'] = $dosen[$r['nidn_dosen_wali']] ?? null;
                    if (!$data['dosen_wali_id']) {
                        $alasan[] = "NIDN dosen wali {$r['nidn_dosen_wali']} tidak ditemukan.";
                    }
                }
                if (filled($r['kode_peminatan'] ?? null)) {
                    $data['peminatan_id'] = $peminatan[strtolower($r['kode_peminatan'])] ?? null;
                    if (!$data['peminatan_id']) {
                        $alasan[] = "Kode peminatan {$r['kode_peminatan']} tidak ditemukan.";
                    }
                }
                if ($nim !== '' && isset($nimAda[$nim])) {
                    $dilewati[] = ['baris' => $nomor, 'lokasi' => $lokasi, 'nim' => $nim, 'alasan' => 'NIM sudah terdaftar'];
                    continue;
                }
                if ($nim !== '' && isset($nimDiFile[$nim])) {
                    $alasan[] = "NIM ganda di file (sama dengan {$nimDiFile[$nim]}).";
                }
                $v = Validator::make($data + ['tahun_lulus' => $r['tahun_lulus'] ?? null], $aturan, self::PESAN,
                    self::NAMA_KOLOM + ['tahun_lulus' => 'Tahun lulus']);
                $alasan = array_merge($alasan, $v->errors()->all());
                if ($alasan) {
                    $gagal[] = ['baris' => $nomor, 'lokasi' => $lokasi, 'nim' => $nim ?: '–', 'alasan' => implode(' ', $alasan)];
                    continue;
                }
                $nimDiFile[$nim] = $lokasi;
                $valid[] = $data + ['sumber_data' => 'impor'];
                if ($data['status'] === 'lulus') {
                    // tahun lulus: kolom tahun_lulus bila ada; bila tidak, perkiraan angkatan + 4 (maks. tahun ini)
                    $tahunLulus[$nim] = (int) ($r['tahun_lulus'] ?? min((int) $data['angkatan'] + 4, $tahunIni));
                }
            }
        }

        DB::transaction(function () use ($valid, $tahunLulus, $file, $ekstensi, $totalBaris, $dilewati, $gagal, $request) {
            foreach (array_chunk($valid, 500) as $potong) {
                DB::table('mahasiswa')->insert($potong);   // status lulus -> trigger PB-23 membuat data alumni
            }
            foreach ($tahunLulus as $nim => $th) {         // trigger memakai tahun berjalan -> ganti dengan tahun lulus sebenarnya
                DB::table('alumni')->where('nim', $nim)->update(['tahun_lulus' => $th]);
            }
            $logId = DB::table('impor_mahasiswa_log')->insertGetId([
                'nama_file' => mb_substr($file->getClientOriginalName(), 0, 255),
                'sumber' => $ekstensi === 'xlsx' ? 'excel' : 'csv',
                'total_baris' => $totalBaris, 'berhasil' => count($valid),
                'dilewati' => count($dilewati), 'gagal' => count($gagal),
                'diimpor_oleh' => $request->user()->id,
            ]);
            foreach (array_chunk(array_merge($gagal, $dilewati), 500) as $potong) {   // simpan rincian untuk laporan
                DB::table('impor_mahasiswa_gagal')->insert(array_map(fn ($g) => ['log_id' => $logId, 'no_baris' => $g['baris'],
                    'nim' => $g['nim'] === '–' ? null : mb_substr($g['nim'], 0, 20), 'alasan' => mb_substr($g['lokasi'] . ': ' . $g['alasan'], 0, 255)], $potong));
            }
            ActivityLog::record($request->user()->id, 'impor', 'mahasiswa', $logId,
                'Impor mahasiswa: ' . count($valid) . ' berhasil, ' . count($dilewati) . ' dilewati, ' . count($gagal) . ' gagal');
        });

        $nLulus = count($tahunLulus);
        return redirect()->route('admin.mahasiswa', ['tab' => 'impor'])
            ->with('ok', 'Impor selesai: ' . count($valid) . ' mahasiswa tersimpan'
                . ($nLulus ? " (termasuk {$nLulus} lulusan, otomatis masuk data alumni)" : '')
                . ', ' . count($dilewati) . ' dilewati, ' . count($gagal) . ' gagal.')
            ->with('impor_hasil', ['dilewati' => array_slice($dilewati, 0, 200), 'gagal' => array_slice($gagal, 0, 200)]);
    }

    /**
     * Hapus mahasiswa (dengan konfirmasi di browser). Ditolak bila masih punya tugas akhir,
     * sudah tercatat sebagai alumni, atau tercatat di prestasi/riset/karya — agar data itu tidak hilang.
     */
    public function hapus(Request $request, int $id)
    {
        $m = DB::table('mahasiswa')->find($id);
        abort_if(!$m, 404);

        $hambatan = collect([
            'tugas_akhir' => 'tugas akhir', 'alumni' => 'data alumni', 'prestasi_mahasiswa' => 'prestasi',
            'anggota_riset' => 'anggota riset', 'karya_mahasiswa_anggota' => 'karya mahasiswa',
        ])->filter(fn ($label, $tabel) => DB::table($tabel)->where('mahasiswa_id', $id)->exists())->values();

        if ($hambatan->isNotEmpty()) {
            return redirect()->route('admin.mahasiswa')->withErrors(['hapus' =>
                "Mahasiswa {$m->nim} tidak dapat dihapus karena masih memiliki: " . $hambatan->implode(', ')
                . '. Ubah statusnya (mis. Non-aktif / Mengundurkan diri) bila tidak aktif lagi.']);
        }

        DB::transaction(function () use ($m, $request) {
            DB::table('mahasiswa')->where('id', $m->id)->delete();
            ActivityLog::record($request->user()->id, 'hapus', 'mahasiswa', $m->id, "Menghapus mahasiswa {$m->nim} {$m->nama}");
        });
        return redirect()->route('admin.mahasiswa')->with('ok', "Data mahasiswa {$m->nim} telah dihapus.");
    }
}
