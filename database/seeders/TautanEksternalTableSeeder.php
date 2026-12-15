<?php

namespace Database\Seeders;

class TautanEksternalTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('tautan_eksternal', array (
            0 => 
            array (
                'id' => 1,
                'kode' => 'himasti',
                'label' => 'HIMASTI',
                'url' => 'https://example.org/himasti-ganti-url',
                'tampil_di' => '{menu,footer}',
                'buka_tab_baru' => true,
                'urutan' => 10,
                'aktif' => true,
            ),
        ));
        
        
    }
}