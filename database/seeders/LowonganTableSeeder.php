<?php

namespace Database\Seeders;

class LowonganTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('lowongan', array (
            0 => 
            array (
                'id' => 1,
                'posisi' => 'Senior Manager',
                'perusahaan' => 'Astra',
                'logo_berkas_id' => 7,
                'jenis' => 'kontrak',
                'lokasi' => 'Remote',
                'tanggal_tutup' => '2026-12-12',
                'tautan_lamaran' => 'https://www.instagram.com/astra_career/',
                'sumber' => 'alumni',
                'deskripsi' => NULL,
                'jumlah_klik' => 0,
                'status' => 'arsip',
                'dibuat_oleh' => 1,
                'created_at' => '2026-12-03 08:53:57.945307+07',
                'updated_at' => '2026-12-13 14:18:36.705936+07',
            ),
        ));
        
        
    }
}