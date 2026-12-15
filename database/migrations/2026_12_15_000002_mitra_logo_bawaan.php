<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Logo bawaan mitra: berkas statis di public/assets/img/mitra (ikut repo, jadi tampil di semua database).
 * Logo yang diunggah admin (logo_berkas_id) tetap didahulukan.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE mitra ADD COLUMN IF NOT EXISTS logo_statis VARCHAR(200)
              CHECK (logo_statis IS NULL OR logo_statis ~ '^/assets/img/mitra/[a-z0-9-]+\.(png|jpg|webp|svg)$');

            UPDATE mitra m SET logo_statis = v.logo
              FROM (VALUES
                ('industri',         'PT Telkomsel',                                   '/assets/img/mitra/telkom.png'),
                ('industri',         'Capital A / Air Asia Academy',                   '/assets/img/mitra/airasia-academy.png'),
                ('perguruan_tinggi', 'STEI ITB (Institut Teknologi Bandung)',          '/assets/img/mitra/stei-itb.png'),
                ('perguruan_tinggi', 'Universitas Gadjah Mada (UGM)',                  '/assets/img/mitra/ugm.png'),
                ('riset',            'BRIN (Badan Riset dan Inovasi Nasional)',        '/assets/img/mitra/brin.png'),
                ('riset',            'Poltek SSN (Politeknik Siber dan Sandi Negara)', '/assets/img/mitra/poltek-ssn.png')
              ) AS v (kategori, nama, logo)
             WHERE m.kategori = v.kategori AND lower(m.nama) = lower(v.nama) AND m.logo_statis IS NULL;
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE mitra DROP COLUMN IF EXISTS logo_statis');
    }
};
