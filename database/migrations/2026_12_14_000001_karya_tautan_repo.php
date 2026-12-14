<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menambahkan kolom tautan_repo pada tabel karya_mahasiswa secara idempoten.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE karya_mahasiswa
              ADD COLUMN IF NOT EXISTS tautan_repo VARCHAR(500);

            DO $$
            BEGIN
              IF NOT EXISTS (
                SELECT 1 FROM pg_constraint
                 WHERE conname = 'karya_mahasiswa_tautan_repo_check'
                   AND conrelid = 'karya_mahasiswa'::regclass
              ) THEN
                ALTER TABLE karya_mahasiswa
                  ADD CONSTRAINT karya_mahasiswa_tautan_repo_check
                  CHECK (tautan_repo IS NULL OR tautan_repo ~* '^https?://[^[:space:]]+$');
              END IF;
            END $$;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE karya_mahasiswa DROP CONSTRAINT IF EXISTS karya_mahasiswa_tautan_repo_check;
            ALTER TABLE karya_mahasiswa DROP COLUMN IF EXISTS tautan_repo;
        SQL);
    }
};
