<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (DB::table('struktur_organisasi')->where('jabatan', 'Gugus Kajian Mutu')->exists()) {
            DB::table('struktur_organisasi')->where('jabatan', 'Gugus Penjaminan Mutu')->delete();
        } else {
            DB::table('struktur_organisasi')
                ->where('jabatan', 'Gugus Penjaminan Mutu')
                ->update(['jabatan' => 'Gugus Kajian Mutu']);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::table('struktur_organisasi')
            ->where('jabatan', 'Gugus Kajian Mutu')
            ->update(['jabatan' => 'Gugus Penjaminan Mutu']);
    }
};
