<?php

namespace Database\Seeders;

class PesanKontakTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('pesan_kontak', array (
            0 => 
            array (
                'id' => 1,
                'nama' => 'Edwin Lumbantobing',
                'email' => 'edwinlumbantobing06@gmail.com',
                'subjek' => 'Permohonan Bursar',
                'pesan' => 'Tolong Pengajuan Penurunan Bursar',
                'status' => 'selesai',
                'ip_address' => '127.0.0.1',
                'dibaca_pada' => '2026-12-14 09:57:37+07',
                'ditangani_oleh' => 2,
                'created_at' => '2026-12-14 09:56:24+07',
                'updated_at' => '2026-12-14 09:57:37+07',
            ),
        ));
        
        
    }
}