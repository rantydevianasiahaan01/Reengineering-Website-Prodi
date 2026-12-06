<?php

namespace App\Services\Akademik;

use Illuminate\Support\Str;

/**
 * Langkah F · Lapisan data akademik: mengambil dari Users Service lalu MENORMALKAN & MENYARING
 * sehingga yang keluar hanya data minimum prodi Informatika.
 *
 *  Mahasiswa -> ['nim', 'nama', 'angkatan']   (tanpa email, foto, gender, whatsapp, birthday)
 *  Dosen     -> ['email', 'nama']             (hanya untuk dicocokkan ke tabel dosen lokal)
 *
 * PERLU KONFIRMASI:
 *  - angkatan: dipakai field "angkatan" bila ada di respons; bila tidak, diturunkan dari NIM
 *    (contoh dokumen 11S23xxx -> 2023).
 *  - status mahasiswa (aktif/lulus/cuti) tidak ada di dokumen -> tidak diambil dari layanan.
 *  - USERS_SERVICE_NIM_PREFIX_IF (mis. "11S") = saringan tambahan bila diisi.
 */
class AcademicDataProvider
{
    public function __construct(private readonly UsersServiceClient $klien, private readonly array $config)
    {
    }

    public static function dariConfig(): self
    {
        return new self(UsersServiceClient::dariConfig(), (array) config('services.users_service', []));
    }

    /** @return \Generator<array{nim:string,nama:string,angkatan:int}|array{lewati:string}> */
    public function mahasiswaInformatika(): \Generator
    {
        $perPage = max(1, (int) ($this->config['per_page'] ?? 100));
        $maks = max(1, (int) ($this->config['maks_halaman'] ?? 200));

        for ($page = 1; $page <= $maks; $page++) {
            $users = $this->klien->getMahasiswaInformatika($page, $perPage);
            foreach ($users as $u) {
                yield $this->normalMahasiswa($u);
            }
            if (count($users) < $perPage) {
                return;
            }
        }
        throw new GalatUsersService("Berhenti di batas {$maks} halaman (USERS_SERVICE_MAKS_HALAMAN).");
    }

    /** @return list<array{email:string,nama:string}> */
    public function dosen(): array
    {
        $hasil = [];
        foreach ($this->klien->getDosen((int) ($this->config['limit_dosen'] ?? 1000)) as $u) {
            $email = is_string($u['email'] ?? null) ? Str::lower(trim($u['email'])) : '';
            if (($u['alias'] ?? 'Dosen') !== 'Dosen' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $hasil[$email] = ['email' => $email, 'nama' => trim((string) ($u['name'] ?? ''))];
        }

        return array_values($hasil);
    }

    /** Satu baris mahasiswa -> data minimum, atau ['lewati' => alasan]. */
    public function normalMahasiswa(array $u): array
    {
        $nim = Str::upper(trim((string) ($u['nim'] ?? '')));
        $nama = trim((string) ($u['name'] ?? ''));
        if (isset($u['alias']) && $u['alias'] !== 'Mahasiswa') {
            return ['lewati' => 'bukan_mahasiswa'];
        }
        if (!preg_match('/^[A-Z0-9]{5,20}$/', $nim) || $nama === '') {
            return ['lewati' => 'data_tidak_lengkap'];
        }
        $prefix = Str::upper(trim((string) ($this->config['nim_prefix_if'] ?? '')));
        if ($prefix !== '' && !str_starts_with($nim, $prefix)) {
            return ['lewati' => 'bukan_informatika'];
        }

        $angkatan = is_numeric($u['angkatan'] ?? null) ? (int) $u['angkatan'] : null;
        if ($angkatan === null && preg_match('/^\d{2}[A-Z](\d{2})/', $nim, $m)) {
            $angkatan = 2000 + (int) $m[1];   // PERLU KONFIRMASI: pola NIM IT Del
        }
        if ($angkatan === null || $angkatan < 2000 || $angkatan > 2100) {
            return ['lewati' => 'angkatan_tidak_diketahui'];
        }

        return ['nim' => $nim, 'nama' => Str::limit($nama, 150, ''), 'angkatan' => $angkatan];
    }
}
