<?php

namespace Database\Seeders;

class KaryaMahasiswaAnggotaTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('karya_mahasiswa_anggota', array (
            0 => 
            array (
                'karya_id' => 1,
                'mahasiswa_id' => 593,
            ),
            1 => 
            array (
                'karya_id' => 1,
                'mahasiswa_id' => 596,
            ),
            2 => 
            array (
                'karya_id' => 1,
                'mahasiswa_id' => 605,
            ),
            3 => 
            array (
                'karya_id' => 1,
                'mahasiswa_id' => 625,
            ),
            4 => 
            array (
                'karya_id' => 1,
                'mahasiswa_id' => 626,
            ),
            5 => 
            array (
                'karya_id' => 1,
                'mahasiswa_id' => 695,
            ),
            6 => 
            array (
                'karya_id' => 1,
                'mahasiswa_id' => 698,
            ),
            7 => 
            array (
                'karya_id' => 2,
                'mahasiswa_id' => 599,
            ),
            8 => 
            array (
                'karya_id' => 3,
                'mahasiswa_id' => 619,
            ),
            9 => 
            array (
                'karya_id' => 3,
                'mahasiswa_id' => 633,
            ),
            10 => 
            array (
                'karya_id' => 4,
                'mahasiswa_id' => 636,
            ),
            11 => 
            array (
                'karya_id' => 5,
                'mahasiswa_id' => 639,
            ),
        ));
        
        
    }
}