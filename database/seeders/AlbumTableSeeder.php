<?php

namespace Database\Seeders;

class AlbumTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('album', array (
            0 => 
            array (
                'id' => 2,
            'nama' => 'Informatics Champhionship (IFC) 2026',
                'kegiatan_id' => NULL,
                'kegiatan_alumni_id' => NULL,
            'alt_text_umum' => 'Acara ini diselenggarakan guna meningkatkan Rasa Kekeluargaan dan Sportifitas Antar Angkatan dan Anggota Himpunan Mahasiswa Informatika (HIMASTI)',
                'kredit' => NULL,
                'tampil_beranda' => true,
                'status' => 'terbit',
                'diunggah_oleh' => 2,
                'created_at' => '2026-12-15 10:42:56.237984+07',
                'updated_at' => '2026-12-15 10:45:03.300228+07',
            ),
        ));
        
        
    }
}