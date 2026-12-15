<?php

namespace Database\Seeders;

class FotoTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('foto', array (
            0 => 
            array (
                'id' => 2,
                'album_id' => 2,
                'berkas_id' => 24,
            'alt_text' => 'Acara ini diselenggarakan guna meningkatkan Rasa Kekeluargaan dan Sportifitas Antar Angkatan dan Anggota Himpunan Mahasiswa Informatika (HIMASTI) (1)',
                'keterangan' => NULL,
                'urutan' => 1,
                'created_at' => '2026-12-15 10:42:56.237984+07',
            ),
            1 => 
            array (
                'id' => 3,
                'album_id' => 2,
                'berkas_id' => 25,
            'alt_text' => 'Acara ini diselenggarakan guna meningkatkan Rasa Kekeluargaan dan Sportifitas Antar Angkatan dan Anggota Himpunan Mahasiswa Informatika (HIMASTI) (2)',
                'keterangan' => NULL,
                'urutan' => 2,
                'created_at' => '2026-12-15 10:42:56.237984+07',
            ),
            2 => 
            array (
                'id' => 4,
                'album_id' => 2,
                'berkas_id' => 26,
            'alt_text' => 'Acara ini diselenggarakan guna meningkatkan Rasa Kekeluargaan dan Sportifitas Antar Angkatan dan Anggota Himpunan Mahasiswa Informatika (HIMASTI) (3)',
                'keterangan' => NULL,
                'urutan' => 3,
                'created_at' => '2026-12-15 10:42:56.237984+07',
            ),
            3 => 
            array (
                'id' => 5,
                'album_id' => 2,
                'berkas_id' => 27,
            'alt_text' => 'Acara ini diselenggarakan guna meningkatkan Rasa Kekeluargaan dan Sportifitas Antar Angkatan dan Anggota Himpunan Mahasiswa Informatika (HIMASTI) (4)',
                'keterangan' => NULL,
                'urutan' => 4,
                'created_at' => '2026-12-15 10:42:56.237984+07',
            ),
            4 => 
            array (
                'id' => 6,
                'album_id' => 2,
                'berkas_id' => 28,
            'alt_text' => 'Acara ini diselenggarakan guna meningkatkan Rasa Kekeluargaan dan Sportifitas Antar Angkatan dan Anggota Himpunan Mahasiswa Informatika (HIMASTI) (5)',
                'keterangan' => NULL,
                'urutan' => 5,
                'created_at' => '2026-12-15 10:42:56.237984+07',
            ),
        ));
        
        
    }
}