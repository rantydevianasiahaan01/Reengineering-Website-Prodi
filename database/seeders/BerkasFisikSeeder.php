<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Menyalin berkas fisik yang direferensikan tabel `berkas` (foto dosen, galeri, dokumen, dst.)
 * dari database/seeders/berkas/{public,private}/ ke storage/app/{public,private}/.
 *
 * Folder storage/app/* di-ignore Git (memang seharusnya, karena berisi unggahan pengguna),
 * sehingga berkas bawaan disimpan di sini agar ikut ter-commit dan otomatis terpasang saat deploy.
 * Berkas yang sudah ada di server TIDAK ditimpa.
 *
 * Tautan publik tetap membutuhkan:  php artisan storage:link
 */
class BerkasFisikSeeder extends Seeder
{
    public function run(): void
    {
        $sumber = database_path('seeders/berkas');
        if (!is_dir($sumber)) {
            return;
        }

        $disalin = 0;
        foreach (['public', 'private'] as $disk) {
            $dir = $sumber . DIRECTORY_SEPARATOR . $disk;
            if (!is_dir($dir)) {
                continue;
            }
            foreach (File::allFiles($dir, true) as $berkas) {
                $tujuan = storage_path('app/' . $disk . '/' . str_replace('\\', '/', $berkas->getRelativePathname()));
                if (is_file($tujuan)) {
                    continue;
                }
                File::ensureDirectoryExists(dirname($tujuan));
                File::copy($berkas->getPathname(), $tujuan);
                $disalin++;
            }
        }

        $this->command?->info("Berkas fisik bawaan: {$disalin} file disalin ke storage/app (yang sudah ada dilewati).");
    }
}
