<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * OIDC Langkah C · Dua jalur login di tabel users.
 *
 *  - auth_provider : 'local' (email + kata sandi, LoginController) | 'oidc' (login dosen via SDI).
 *                    DEFAULT 'local' -> semua akun yang sudah ada otomatis 'local'; data lama tidak diubah.
 *  - oidc_sub      : klaim "sub" dari SDI (identitas tetap akun SDI), unik bila diisi.
 *  - Email unik per jalur login: akun lokal (testing) dan akun SDI boleh memakai email yang sama
 *    dan diperlakukan sebagai DUA akun berbeda (keputusan pengguna, Tahap 2).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users ADD COLUMN auth_provider VARCHAR(10) NOT NULL DEFAULT 'local'");
        DB::statement("ALTER TABLE users ADD CONSTRAINT ck_users_auth_provider CHECK (auth_provider IN ('local','oidc'))");
        DB::statement('ALTER TABLE users ADD COLUMN oidc_sub VARCHAR(255)');
        DB::statement("ALTER TABLE users ADD CONSTRAINT ck_users_oidc_sub CHECK ((auth_provider = 'oidc') = (oidc_sub IS NOT NULL))");
        DB::statement('CREATE UNIQUE INDEX ux_users_oidc_sub ON users (oidc_sub) WHERE oidc_sub IS NOT NULL');

        DB::statement('DROP INDEX IF EXISTS ux_users_email');
        DB::statement('CREATE UNIQUE INDEX ux_users_email_provider ON users (lower(email), auth_provider)');
    }

    public function down(): void
    {
        // Rollback mengembalikan email unik global. Bila sudah ada email kembar (lokal + SDI),
        // hentikan dengan pesan jelas, jangan hapus data diam-diam.
        $kembar = DB::scalar('SELECT count(*) FROM (SELECT lower(email) FROM users GROUP BY lower(email) HAVING count(*) > 1) k');
        if ($kembar > 0) {
            throw new \RuntimeException("Rollback dibatalkan: ada {$kembar} email yang dipakai akun lokal dan akun SDI sekaligus. "
                . "Nonaktifkan/hapus salah satu akun secara manual dulu (SELECT email, auth_provider FROM users ORDER BY lower(email)).");
        }

        DB::statement('DROP INDEX IF EXISTS ux_users_email_provider');
        DB::statement('CREATE UNIQUE INDEX ux_users_email ON users (lower(email))');
        DB::statement('DROP INDEX IF EXISTS ux_users_oidc_sub');
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS ck_users_oidc_sub');
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS ck_users_auth_provider');
        DB::statement('ALTER TABLE users DROP COLUMN IF EXISTS oidc_sub');
        DB::statement('ALTER TABLE users DROP COLUMN IF EXISTS auth_provider');
    }
};
