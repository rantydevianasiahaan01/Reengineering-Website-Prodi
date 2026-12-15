<?php

namespace Database\Seeders;

class KelompokKeahlianTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('kelompok_keahlian', array (
            0 => 
            array (
                'id' => 1,
                'kode' => 'RPL',
                'nama' => 'Rekayasa Perangkat Lunak',
                'deskripsi' => 'Pengembangan, arsitektur, dan pengujian perangkat lunak',
                'created_at' => '2026-12-01 05:36:46.824309+07',
                'updated_at' => '2026-12-01 05:36:46.824309+07',
            ),
            1 => 
            array (
                'id' => 2,
                'kode' => 'KCD',
                'nama' => 'Kecerdasan Buatan & Data Science',
                'deskripsi' => 'Pembelajaran mesin, pengolahan data, dan analitik',
                'created_at' => '2026-12-01 05:36:46.824309+07',
                'updated_at' => '2026-12-01 05:36:46.824309+07',
            ),
            2 => 
            array (
                'id' => 3,
                'kode' => 'JKS',
                'nama' => 'Jaringan & Keamanan Siber',
                'deskripsi' => 'Infrastruktur jaringan, IoT, dan keamanan informasi',
                'created_at' => '2026-12-01 05:36:46.824309+07',
                'updated_at' => '2026-12-01 05:36:46.824309+07',
            ),
            3 => 
            array (
                'id' => 4,
                'kode' => 'SIT',
                'nama' => 'Sistem Informasi & Tata Kelola TI',
                'deskripsi' => 'Sistem informasi, basis data, dan tata kelola TI',
                'created_at' => '2026-12-01 05:36:46.824309+07',
                'updated_at' => '2026-12-01 05:36:46.824309+07',
            ),
        ));
        
        
    }
}