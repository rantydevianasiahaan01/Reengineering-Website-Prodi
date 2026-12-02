<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PB-01 · Satu-satunya migrasi: memasang skema SQL tim (database/sql/V0–V2).
 *
 *   php artisan migrate            -> buat semua tabel, view, trigger, seed referensi
 *   php artisan migrate:fresh      -> hapus semua lalu pasang ulang (DATA HILANG)
 *
 * Sumber kebenaran skema adalah file SQL di database/sql/ (sejalan dengan ERD & SRS),
 * BUKAN Schema::create(). Ubah skema = ubah file SQL, lalu jalankan migrate:fresh
 * (development) atau buat file V3__*.sql + migrasi baru (bila data sudah dipakai).
 *
 * Hanya untuk PostgreSQL (skema memakai fitur khusus PostgreSQL: trigger plpgsql,
 * JSONB, partial index, IDENTITY).
 */
return new class extends Migration
{
    /** BEGIN/COMMIT di file SQL dibuang: Laravel sudah membungkus migrasi dalam transaksi. */
    private function jalankan(string $file): void
    {
        $path = database_path('sql/' . $file);
        if (!is_file($path)) {
            throw new RuntimeException("File skema tidak ditemukan: database/sql/{$file}");
        }
        $sql = preg_replace('/^\s*(BEGIN|COMMIT)\s*;\s*$/mi', '', file_get_contents($path));
        DB::unprepared($sql);
    }

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException(
                'Skema prodi hanya untuk PostgreSQL. Atur DB_CONNECTION=pgsql di .env (lihat README.md).'
            );
        }

        foreach (['V0__inti_akun_dosen_riset.sql', 'V1__tabel_modul.sql', 'V2__trigger_view_seed.sql'] as $f) {
            $this->jalankan($f);
        }
    }

    public function down(): void
    {
        // Mengosongkan schema public (tabel, view, fungsi, trigger). Tabel `migrations`
        // ikut terhapus lalu dibuat ulang oleh Laravel pada migrate berikutnya.
        DB::unprepared('DROP SCHEMA public CASCADE; CREATE SCHEMA public;');
    }
};
