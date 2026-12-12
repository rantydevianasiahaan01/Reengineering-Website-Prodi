<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Perbaikan skema hasil pengujian SQA:
 * 1. Email unik (case-insensitive) untuk dosen saat diisi (TC-M03-04).
 * 2. Trigger fn_buat_alumni memperbarui data alumni bila data mahasiswa lulus diperbarui (TC-M07-02).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS ux_dosen_email ON dosen (lower(email)) WHERE email IS NOT NULL');

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_buat_alumni() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  INSERT INTO alumni (mahasiswa_id, nim, nama, angkatan, tahun_lulus, ipk_akhir)
  VALUES (NEW.id, NEW.nim, NEW.nama, NEW.angkatan,
          EXTRACT(YEAR FROM CURRENT_DATE)::smallint, NEW.ipk)
  ON CONFLICT (mahasiswa_id) DO UPDATE SET
    nim        = EXCLUDED.nim,
    nama       = EXCLUDED.nama,
    angkatan   = EXCLUDED.angkatan,
    ipk_akhir  = COALESCE(EXCLUDED.ipk_akhir, alumni.ipk_akhir),
    updated_at = now();
  RETURN NULL;
END $$;

DROP TRIGGER IF EXISTS trg_mahasiswa_au_alumni ON mahasiswa;
CREATE TRIGGER trg_mahasiswa_au_alumni
  AFTER UPDATE OF status, ipk, nama, angkatan, nim ON mahasiswa
  FOR EACH ROW WHEN (NEW.status = 'lulus')
  EXECUTE FUNCTION fn_buat_alumni();
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP TRIGGER IF EXISTS trg_mahasiswa_au_alumni ON mahasiswa;
CREATE OR REPLACE FUNCTION fn_buat_alumni() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  INSERT INTO alumni (mahasiswa_id, nim, nama, angkatan, tahun_lulus, ipk_akhir)
  VALUES (NEW.id, NEW.nim, NEW.nama, NEW.angkatan,
          EXTRACT(YEAR FROM CURRENT_DATE)::smallint, NEW.ipk)
  ON CONFLICT DO NOTHING;
  RETURN NULL;
END $$;
CREATE TRIGGER trg_mahasiswa_au_alumni
  AFTER UPDATE OF status ON mahasiswa
  FOR EACH ROW WHEN (NEW.status = 'lulus' AND OLD.status IS DISTINCT FROM 'lulus')
  EXECUTE FUNCTION fn_buat_alumni();
SQL);
        DB::statement('DROP INDEX IF EXISTS ux_dosen_email');
    }
};
