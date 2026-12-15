<?php

namespace Database\Seeders;

class BukuTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('buku', array (
            0 => 
            array (
                'id' => 1,
                'dosen_id' => 1,
                'judul' => 'Dasar-Dasar Rekayasa Perangkat Lunak',
                'penerbit' => 'Penerbit Contoh',
                'tahun' => 2021,
                'isbn' => '978-602-1234-56-7',
                'tautan' => NULL,
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-01 05:36:54.095877+07',
            ),
            1 => 
            array (
                'id' => 2,
                'dosen_id' => 2,
                'judul' => 'ljNLJDnjWNDNWLnlW',
                'penerbit' => 'llaendnjlndl',
                'tahun' => 2017,
                'isbn' => '9787656680',
                'tautan' => NULL,
                'created_at' => '2026-12-05 16:11:53.147623+07',
                'updated_at' => '2026-12-05 16:11:53.147623+07',
            ),
            2 => 
            array (
                'id' => 3,
                'dosen_id' => 13,
                'judul' => 'Matematika Diskrit: Teori dan Konsep',
                'penerbit' => 'Star Digital Publishing',
                'tahun' => 2025,
                'isbn' => '9786347265746',
                'tautan' => NULL,
                'created_at' => '2026-12-13 12:20:27.943759+07',
                'updated_at' => '2026-12-13 12:45:17.028294+07',
            ),
        ));
        
        
    }
}