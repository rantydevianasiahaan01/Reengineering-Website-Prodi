<?php

namespace Database\Seeders;

class KurikulumTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('kurikulum', array (
            0 => 
            array (
                'id' => 1,
                'nama' => 'Kurikulum Merdeka',
                'tahun_berlaku' => 2026,
                'total_sks' => 7,
                'sk_berkas_id' => NULL,
                'aktif' => false,
                'created_at' => '2026-12-05 21:57:16.495626+07',
                'updated_at' => '2026-12-13 15:13:04.751223+07',
            ),
            1 => 
            array (
                'id' => 10,
                'nama' => 'IF22',
                'tahun_berlaku' => 2026,
                'total_sks' => 0,
                'sk_berkas_id' => NULL,
                'aktif' => false,
                'created_at' => '2026-12-13 15:09:35.68682+07',
                'updated_at' => '2026-12-14 06:07:29.878167+07',
            ),
            2 => 
            array (
                'id' => 11,
                'nama' => 'Kurikulum 2024 S1 Informatika',
                'tahun_berlaku' => 2024,
                'total_sks' => 230,
                'sk_berkas_id' => NULL,
                'aktif' => true,
                'created_at' => '2026-12-14 06:07:29+07',
                'updated_at' => '2026-12-14 06:07:29.878167+07',
            ),
        ));
        
        
    }
}