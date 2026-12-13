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

    /**
     * Sinkronisasi data dosen dari API CIS (Users Service) ke tabel dosen.
     *
     * @return array{ditambah:int, diperbarui:int, dilewati:int}
     */
    public function sinkronDosenDariCis(int $userId): array
    {
        $klien = UsersServiceClient::dariConfig();
        $barisCis = $klien->getDosen((int) config('services.users_service.limit_dosen', 1000));

        return DB::transaction(function () use ($barisCis, $userId) {
            $hasil = ['ditambah' => 0, 'diperbarui' => 0, 'dilewati' => 0];

            foreach ($barisCis as $u) {
                if (!is_array($u) || (($u['alias'] ?? 'Dosen') !== 'Dosen')) {
                    continue;
                }
                $email = strtolower(trim((string) ($u['email'] ?? '')));
                $nama = trim((string) ($u['name'] ?? ''));
                $nidn = preg_replace('/\D+/', '', (string) ($u['nidn'] ?? ''));
                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $nama === '') {
                    $hasil['dilewati']++;
                    continue;
                }

                $ada = DB::table('dosen')
                    ->whereRaw('lower(email) = ?', [$email])
                    ->when($nidn !== '' && strlen($nidn) === 10, fn ($q) => $q->orWhere('nidn', $nidn))
                    ->first();

                if ($ada) {
                    DB::table('dosen')->where('id', $ada->id)->update([
                        'nama' => mb_substr($nama, 0, 150),
                        'email' => $email,
                        'updated_at' => now(),
                    ]);
                    $hasil['diperbarui']++;
                } elseif (strlen($nidn) === 10) {
                    DB::table('dosen')->insert([
                        'nidn' => $nidn,
                        'nama' => mb_substr($nama, 0, 150),
                        'email' => $email,
                        'status_kepegawaian' => 'tetap',
                        'aktif' => true,
                        'tampil_publik' => true,
                        'dibuat_oleh' => $userId,
                    ]);
                    $hasil['ditambah']++;
                } else {
                    $hasil['dilewati']++;
                }
            }

            ActivityLog::record($userId, 'sinkron_cis', 'dosen', null, sprintf(
                'Sinkron dosen CIS: %d ditambah, %d diperbarui, %d dilewati.',
                $hasil['ditambah'], $hasil['diperbarui'], $hasil['dilewati']
            ));

            return $hasil;
        });
    }
}
