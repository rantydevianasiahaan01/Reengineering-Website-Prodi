<?php

namespace Database\Seeders;

class PeminatanTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('peminatan', array (
            0 => 
            array (
                'id' => 1,
                'kode' => 'AI',
                'nama' => 'AI & Sains Data',
            ),
            1 => 
            array (
                'id' => 2,
                'kode' => 'RPL',
                'nama' => 'Rekayasa Perangkat Lunak',
            ),
            2 => 
            array (
                'id' => 3,
                'kode' => 'JARKOM',
                'nama' => 'Jaringan & Keamanan',
            ),
            3 => 
            array (
                'id' => 4,
                'kode' => 'IOT',
                'nama' => 'Sistem Cerdas & IoT',
            ),
        ));
        
        
    }
}