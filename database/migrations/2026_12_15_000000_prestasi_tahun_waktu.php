<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Impor prestasi dari rekap Kemahasiswaan: banyak prestasi hanya punya keterangan waktu
 * tidak pasti ("April 2020", "Semester I Tahun 2021", "11 - 16 Agustus 2025").
 *
 *  - prestasi.tahun            : tahun prestasi (wajib di file impor). Dipakai untuk urutan & statistik
 *                                bila tanggal pasti tidak diketahui.
 *  - prestasi.keterangan_waktu : teks waktu asli dari sumber (bila bukan satu tanggal pasti).
 *  - v_prestasi_publik         : + kolom tahun (COALESCE(tahun, tahun dari tanggal)) & keterangan_waktu.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE prestasi ADD COLUMN IF NOT EXISTS tahun SMALLINT');
        DB::statement('ALTER TABLE prestasi ADD COLUMN IF NOT EXISTS keterangan_waktu VARCHAR(100)');
        DB::statement('ALTER TABLE prestasi DROP CONSTRAINT IF EXISTS ck_prestasi_tahun');
        DB::statement('ALTER TABLE prestasi ADD CONSTRAINT ck_prestasi_tahun CHECK (tahun IS NULL OR tahun BETWEEN 1990 AND 2100)');

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_prestasi_publik AS
            SELECT p.id, p.nama_kegiatan, p.penyelenggara, p.tingkat, p.kategori,
                   p.peringkat, p.tanggal, p.tautan_portofolio,
                   (SELECT string_agg(m.nama, ', ' ORDER BY m.nama)
                      FROM prestasi_mahasiswa pm
                      JOIN mahasiswa m ON m.id = pm.mahasiswa_id
                     WHERE pm.prestasi_id = p.id) AS nama_mahasiswa,
                   f.path_penyimpanan AS foto_path,
                   COALESCE(p.tahun, EXTRACT(YEAR FROM p.tanggal)::int) AS tahun,
                   p.keterangan_waktu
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
                      FROM prestasi_mahasiswa pm
                      JOIN mahasiswa m ON m.id = pm.mahasiswa_id
                     WHERE pm.prestasi_id = p.id) AS nama_mahasiswa,
                   f.path_penyimpanan AS foto_path
              FROM prestasi p
              LEFT JOIN berkas f ON f.id = p.foto_berkas_id
             WHERE p.status = 'disetujui'
        SQL);
        DB::statement('ALTER TABLE prestasi DROP CONSTRAINT IF EXISTS ck_prestasi_tahun');
        DB::statement('ALTER TABLE prestasi DROP COLUMN IF EXISTS keterangan_waktu');
        DB::statement('ALTER TABLE prestasi DROP COLUMN IF EXISTS tahun');
    }
};
