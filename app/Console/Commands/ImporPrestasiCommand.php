<?php

namespace App\Console\Commands;

use App\Support\BacaTabel;
use App\Support\ImporPrestasi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Impor prestasi dari file Excel/CSV lewat terminal (logika sama dengan tombol impor di admin).
 *   php artisan prodi:impor-prestasi "D:\Data\Prestasi.xlsx"
 *   php artisan prodi:impor-prestasi data.xlsx --admin=admin@prodi.example.ac.id --menunggu
 */
class ImporPrestasiCommand extends Command
{
    protected $signature = 'prodi:impor-prestasi {berkas : Path file .xlsx / .csv}
                            {--admin= : Email akun admin/super admin pencatat (bawaan: super admin pertama)}
                            {--menunggu : Simpan berstatus "menunggu" (bawaan: langsung disetujui)}';

    protected $description = 'Impor prestasi mahasiswa dari file Excel/CSV';

    public function handle(): int
    {
        $path = (string) $this->argument('berkas');
        if (!is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $admin = DB::table('users')->join('roles', 'roles.id', '=', 'users.role_id')
            ->whereIn('roles.kode', ['super_admin', 'admin'])->where('users.aktif', true)
            ->when($this->option('admin'), fn ($q, $email) => $q->whereRaw('lower(users.email) = ?', [strtolower($email)]))
            ->orderByRaw("roles.kode = 'super_admin' DESC")->orderBy('users.id')->value('users.id');
        if (!$admin) {
            $this->error('Akun admin/super admin aktif tidak ditemukan' . ($this->option('admin') ? ' untuk email itu.' : '.'));

            return self::FAILURE;
        }

        try {
            $sheet = ImporPrestasi::pilihSheet(BacaTabel::bacaSemua($path, pathinfo($path, PATHINFO_EXTENSION), true));
            if (!$sheet) {
                $this->error('Kolom "Nama Kompetisi" / "Nama Kegiatan" tidak ditemukan di file.');

                return self::FAILURE;
            }
            $hasil = ImporPrestasi::jalankan($sheet['baris'], (int) $admin, !$this->option('menunggu'));
        } catch (\Throwable $e) {
            $this->error('Impor dibatalkan, tidak ada data yang masuk: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info("Sheet \"{$sheet['nama']}\": {$hasil['berhasil']} baris berhasil ({$hasil['prestasi']} prestasi), "
            . count($hasil['dilewati']) . ' dilewati, ' . count($hasil['gagal']) . ' gagal.');
        foreach (['gagal' => 'Gagal', 'dilewati' => 'Dilewati'] as $k => $judul) {
            if ($hasil[$k]) {
                $this->warn("{$judul}:");
                $this->table(['Baris', 'Mahasiswa', 'Alasan'], array_map(fn ($x) => [$x['baris'], $x['mahasiswa'], $x['alasan']], $hasil[$k]));
            }
        }
        if ($hasil['lewat_nama']) {
            $this->line(count($hasil['lewat_nama']) . ' baris tanpa NIM dicocokkan lewat nama: '
                . implode(', ', array_map(fn ($x) => "{$x['mahasiswa']} (baris {$x['baris']})", $hasil['lewat_nama'])));
        }

        return $hasil['gagal'] ? self::FAILURE : self::SUCCESS;
    }
}
