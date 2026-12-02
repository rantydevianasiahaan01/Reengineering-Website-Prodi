<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PB-13 (revisi) · Email mahasiswa boleh kosong.
 * Data dari SIAKAD / Excel prodi sering tidak memuat email, jadi impor tidak boleh gagal karenanya.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE mahasiswa ALTER COLUMN email DROP NOT NULL');
    }

    public function down(): void
    {
        DB::statement("UPDATE mahasiswa SET email = lower(nim) || '@students.del.ac.id' WHERE email IS NULL");
        DB::statement('ALTER TABLE mahasiswa ALTER COLUMN email SET NOT NULL');
    }
};
