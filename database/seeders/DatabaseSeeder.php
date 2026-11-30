<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Struktur tabel & data referensi (peran, izin, kelompok keahlian, akun admin awal)
 * dibuat oleh file SQL V0/V1/V2 — BUKAN oleh migrasi Laravel.
 * Seeder ini hanya menambah akun demo untuk development: php artisan db:seed
 * Data contoh (dosen, riset, dst.): php artisan db:seed --class=ContohDataSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('Akun demo tidak dibuat di production. Pakai: php artisan prodi:buat-user');
            return;
        }
        if (!Role::exists()) {
            $this->command?->error('Tabel roles kosong. Jalankan V0, V1, V2 SQL terlebih dahulu.');
            return;
        }

        $password = env('SEED_PASSWORD', 'Prodi#2026');
        $akun = [
            ['Super Admin Demo', 'superadmin@prodi.test', 'super_admin'],
            ['Admin Prodi Demo', 'adminprodi@prodi.test', 'admin'],
            ['Editor Demo', 'editor@prodi.test', 'editor'],
            ['Dosen Demo', 'dosen@prodi.test', 'dosen'],
        ];
        foreach ($akun as [$nama, $email, $peran]) {
            if (User::where('email', $email)->exists()) {
                continue;
            }
            // forceCreate: role_id/aktif tidak mass-assignable. Hash oleh cast 'hashed'.
            User::forceCreate([
                'nama' => $nama, 'email' => $email, 'password_hash' => $password,
                'role_id' => Role::where('kode', $peran)->value('id'), 'aktif' => true,
            ]);
        }

        $this->command?->info("Akun demo dibuat (kata sandi: {$password}): superadmin@, adminprodi@, editor@, dosen@ + prodi.test");
    }
}
