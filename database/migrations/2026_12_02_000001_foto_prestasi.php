<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PB-14 (revisi) · Foto dokumentasi prestasi untuk ditampilkan di halaman publik.
 * Terpisah dari "bukti" (sertifikat) yang tetap privat karena bisa memuat data pribadi.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE prestasi ADD COLUMN IF NOT EXISTS foto_berkas_id BIGINT REFERENCES berkas (id) ON DELETE SET NULL');
        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_prestasi_publik AS
            SELECT p.id, p.nama_kegiatan, p.penyelenggara, p.tingkat, p.kategori,
                   p.peringkat, p.tanggal, p.tautan_portofolio,
                   (SELECT string_agg(m.nama, ', ' ORDER BY m.nama)
                      FROM prestasi_mahasiswa pm
                      JOIN mahasiswa m ON m.id = pm.mahasiswa_id
                     WHERE pm.prestasi_id = p.id) AS nama_mahasiswa,
                   f.path_penyimpanan AS foto_path
              FROM prestasi p
              LEFT JOIN berkas f ON f.id = p.foto_berkas_id
             WHERE p.status = 'disetujui'
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_prestasi_publik');
        DB::statement(<<<'SQL'
            CREATE VIEW v_prestasi_publik AS
            SELECT p.id, p.nama_kegiatan, p.penyelenggara, p.tingkat, p.kategori,
                   p.peringkat, p.tanggal, p.tautan_portofolio,
                   (SELECT string_agg(m.nama, ', ' ORDER BY m.nama)
                      FROM prestasi_mahasiswa pm JOIN mahasiswa m ON m.id = pm.mahasiswa_id
                     WHERE pm.prestasi_id = p.id) AS nama_mahasiswa
              FROM prestasi p WHERE p.status = 'disetujui'
        SQL);
        DB::statement('ALTER TABLE prestasi DROP COLUMN IF EXISTS foto_berkas_id');
    }
};
