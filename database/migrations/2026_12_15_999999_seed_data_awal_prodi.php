<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Memasukkan data awal prodi (hasil ekspor database lokal) lewat DatabaseSeeder,
 * supaya tim deploy cukup menjalankan:  php artisan migrate --force
 *
 * Aman terhadap seeding ganda:
 *  - Migrasi ini hanya berjalan sekali (dicatat di tabel `migrations`).
 *  - Bila `migrate --seed` dipakai, DatabaseSeeder mengenali bahwa ia sudah jalan di proses
 *    yang sama dan melewatinya.
 *  - Setiap seeder meng-UPSERT per primary key, jadi tetap tidak menggandakan data
 *    kalau `php artisan db:seed --force` dijalankan lagi.
 *
 * Lewati dengan SKIP_SEED_DATA_AWAL=true di .env bila suatu saat tidak diinginkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests() || filter_var(env('SKIP_SEED_DATA_AWAL', false), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $kode = Artisan::call('db:seed', ['--force' => true]);
        if ($kode !== 0) {
            throw new RuntimeException('Seeder data awal prodi gagal: ' . trim(Artisan::output()));
        }
    }

    public function down(): void
    {
        // Data awal tidak dihapus saat rollback (bisa sudah bercampur dengan data produksi).
    }
};
