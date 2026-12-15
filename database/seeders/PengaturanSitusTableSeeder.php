<?php

namespace Database\Seeders;

class PengaturanSitusTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('pengaturan_situs', array (
            0 => 
            array (
                'id' => 1,
                'nama_situs' => 'Program Studi S1 Informatika',
                'nama_institusi' => 'Institut Teknologi Del',
                'logo_berkas_id' => NULL,
                'email_kontak' => NULL,
                'telepon' => NULL,
                'alamat' => 'Jl. Sisingamangaraja, Sitoluama, Laguboti, Toba, Sumatera Utara',
                'jam_layanan' => NULL,
                'url_instagram' => NULL,
                'url_youtube' => NULL,
                'url_linkedin' => NULL,
                'url_facebook' => NULL,
                'diubah_oleh' => NULL,
                'updated_at' => '2026-12-01 05:36:46.824309+07',
            ),
        ));
        
        
    }
}