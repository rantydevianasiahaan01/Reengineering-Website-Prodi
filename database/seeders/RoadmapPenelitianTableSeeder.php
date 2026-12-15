<?php

namespace Database\Seeders;

class RoadmapPenelitianTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('roadmap_penelitian', array (
            0 => 
            array (
                'id' => 1,
                'tema' => 'Rekayasa Perangkat Lunak Andal & Aman',
                'deskripsi' => 'Kualitas dan keamanan perangkat lunak',
                'tahun_mulai' => 2024,
                'tahun_selesai' => 2027,
                'kelompok_keahlian_id' => 1,
                'urutan' => 2,
                'aktif' => true,
                'dibuat_oleh' => 1,
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-01 05:36:54.095877+07',
            ),
            1 => 
            array (
                'id' => 2,
                'tema' => 'Sistem Cerdas untuk Layanan Akademik',
                'deskripsi' => 'Pemanfaatan AI pada layanan kampus',
                'tahun_mulai' => 2024,
                'tahun_selesai' => 2026,
                'kelompok_keahlian_id' => 2,
                'urutan' => 1,
                'aktif' => true,
                'dibuat_oleh' => 1,
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-01 05:36:54.095877+07',
            ),
            2 => 
            array (
                'id' => 3,
                'tema' => 'Keamanan dan Tata Kelola Infrastruktur',
                'deskripsi' => 'Infrastruktur TI yang tangguh',
                'tahun_mulai' => 2025,
                'tahun_selesai' => 2028,
                'kelompok_keahlian_id' => 3,
                'urutan' => 3,
                'aktif' => true,
                'dibuat_oleh' => 1,
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-01 05:36:54.095877+07',
            ),
        ));
        
        
    }
}