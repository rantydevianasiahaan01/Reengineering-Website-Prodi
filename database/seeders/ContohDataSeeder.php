<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh untuk development (dosen, riset, mahasiswa, kegiatan, dst.)
 * dari database/sql/seed_dev_contoh.sql.
 *
 *   php artisan db:seed --class=ContohDataSeeder
 *
 * JANGAN dijalankan di production.
 */
class ContohDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('Data contoh tidak dimasukkan di production.');
            return;
        }
        $sql = file_get_contents(database_path('sql/seed_dev_contoh.sql'));
        $sql = preg_replace('/^\s*(BEGIN|COMMIT)\s*;\s*$/mi', '', $sql);
        DB::transaction(fn () => DB::unprepared($sql));
        $this->command?->info('Data contoh dimasukkan (dosen, riset, mahasiswa, kegiatan, alumni).');
    }
}
