<?php

namespace Database\Seeders;

class TracerResponsTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('tracer_respons', array (
            0 => 
            array (
                'id' => 2,
                'periode_id' => 1,
                'alumni_id' => 392,
                'diisi_pada' => '2026-12-09 21:54:11.742933+07',
                'status_kerja' => 'bekerja',
                'masa_tunggu_bulan' => 4,
                'kesesuaian_bidang' => 'sesuai',
                'rentang_gaji' => '8_12jt',
            ),
        ));
        
        
    }
}