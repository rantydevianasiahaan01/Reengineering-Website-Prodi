<?php

namespace Database\Seeders;

class BatchUnggahTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('batch_unggah', array (
            0 => 
            array (
                'id' => 1,
                'diunggah_oleh' => 1,
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'selesai_pada' => NULL,
            ),
        ));
        
        
    }
}