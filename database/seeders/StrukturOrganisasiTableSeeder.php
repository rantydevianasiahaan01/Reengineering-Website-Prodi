<?php

namespace Database\Seeders;

class StrukturOrganisasiTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('struktur_organisasi', array (
            0 => 
            array (
                'id' => 5,
                'jabatan' => 'Ketua Program Studi',
                'dosen_id' => 7,
                'tendik_id' => NULL,
                'tendik_nama' => NULL,
                'urutan' => 1,
            ),
            1 => 
            array (
                'id' => 6,
                'jabatan' => 'Gugus Penjaminan Mutu',
                'dosen_id' => 14,
                'tendik_id' => NULL,
                'tendik_nama' => NULL,
                'urutan' => 5,
            ),
        ));
        
        
    }
}