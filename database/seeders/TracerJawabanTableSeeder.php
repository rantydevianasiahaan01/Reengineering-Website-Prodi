<?php

namespace Database\Seeders;

class TracerJawabanTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('tracer_jawaban', array (
            0 => 
            array (
                'respons_id' => 2,
                'pertanyaan_id' => 1,
                'nilai' => 'efeafasrrfse',
            ),
            1 => 
            array (
                'respons_id' => 2,
                'pertanyaan_id' => 2,
                'nilai' => 'eaffafeafaef',
            ),
            2 => 
            array (
                'respons_id' => 2,
                'pertanyaan_id' => 3,
                'nilai' => '5',
            ),
            3 => 
            array (
                'respons_id' => 2,
                'pertanyaan_id' => 4,
                'nilai' => 'sefgsfrfea',
            ),
        ));
        
        
    }
}