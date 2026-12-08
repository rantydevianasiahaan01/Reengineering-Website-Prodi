<?php

namespace App\Services\Akademik;

use App\Support\ActivityLog;
use Illuminate\Support\Facades\DB;

/**
 * Langkah F · Tulis data akademik ke tabel lokal. Dijalankan TERJADWAL (prodi:sinkron-akademik),
 * tidak pernah saat halaman dibuka.
 *
 * Mahasiswa (data minimum: nim, nama, angkatan, status):
 *  - NIM baru            -> INSERT nim, nama, angkatan, status='aktif', sumber_data='siakad'.
 *  - NIM sumber 'siakad' -> UPDATE nama & angkatan; status TIDAK diubah (status tidak ada di layanan).
 *  - NIM sumber manual/impor -> tidak ditimpa (data admin/Excel prodi lebih diutamakan).
 *  - Mahasiswa yang tidak muncul lagi di layanan TIDAK dihapus (perlu konfirmasi aturan lulus/keluar).
 *  - Email, foto, gender, nilai, dll. TIDAK disimpan.
 *
 * Dosen: TIDAK membuat/mengubah baris dosen (NIDN wajib & tidak ada di layanan; belum ada filter prodi).
 *  Hanya mencocokkan email dosen lokal yang aktif dengan daftar dosen layanan dan melaporkan dosen lokal
 *  yang emailnya tidak ditemukan — email inilah yang dipakai untuk mengenali dosen saat login SDI.
 */
class SinkronAkademik
{
    public function __construct(private readonly AcademicDataProvider $data)
    {
    }

    public static function dariConfig(): self
    {
        return new self(AcademicDataProvider::dariConfig());
    }

    /** @return array{baru:int, diperbarui:int, tidak_ditimpa:int, dilewati:int} */
    public function mahasiswa(): array
    {
        $hasil = ['baru' => 0, 'diperbarui' => 0, 'tidak_ditimpa' => 0, 'dilewati' => 0];
        $sekarang = now();

        foreach ($this->data->mahasiswaInformatika() as $m) {
            if (isset($m['lewati'])) {
                $hasil['dilewati']++;
                continue;
            }
            $ada = DB::table('mahasiswa')->where('nim', $m['nim'])->first(['id', 'sumber_data']);
            if (!$ada) {
                DB::table('mahasiswa')->insert([
                    'nim' => $m['nim'], 'nama' => $m['nama'], 'angkatan' => $m['angkatan'],
                    'status' => 'aktif', 'sumber_data' => 'siakad', 'disinkronkan_pada' => $sekarang,
                ]);
                $hasil['baru']++;
            } elseif ($ada->sumber_data === 'siakad') {
                DB::table('mahasiswa')->where('id', $ada->id)->update([
                    'nama' => $m['nama'], 'angkatan' => $m['angkatan'], 'disinkronkan_pada' => $sekarang, 'updated_at' => $sekarang,
                ]);
                $hasil['diperbarui']++;
            } else {
                $hasil['tidak_ditimpa']++;
            }
        }

        ActivityLog::record(null, 'sinkron_akademik', 'mahasiswa', null, sprintf(
            'Sinkron mahasiswa: %d baru, %d diperbarui, %d tidak ditimpa (manual/impor), %d dilewati.',
            $hasil['baru'], $hasil['diperbarui'], $hasil['tidak_ditimpa'], $hasil['dilewati']));

        return $hasil;
    }

    /** @return array{cocok:int, tidak_ditemukan:list<string>} nama dosen lokal yang emailnya tidak ada di layanan */
    public function dosen(): array
    {
        $emailLayanan = array_flip(array_column($this->data->dosen(), 'email'));
        $lokal = DB::table('dosen')->where('aktif', true)->orderBy('nama')->get(['nama', 'email']);

        $cocok = 0;
        $tidak = [];
        foreach ($lokal as $d) {
            $email = strtolower(trim((string) $d->email));
            if ($email !== '' && isset($emailLayanan[$email])) {
                $cocok++;
            } else {
                $tidak[] = $d->nama;
            }
        }

        ActivityLog::record(null, 'sinkron_akademik', 'dosen', null, sprintf(
            'Cek dosen: %d email cocok dengan Users Service, %d tidak ditemukan.', $cocok, count($tidak)));

        return ['cocok' => $cocok, 'tidak_ditemukan' => $tidak];
    }
}
