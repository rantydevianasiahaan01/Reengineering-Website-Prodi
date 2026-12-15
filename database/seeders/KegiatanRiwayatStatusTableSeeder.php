<?php

namespace Database\Seeders;

class KegiatanRiwayatStatusTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('kegiatan_riwayat_status', array (
            0 => 
            array (
                'id' => 1,
                'kegiatan_id' => 1,
                'dari_status' => NULL,
                'ke_status' => 'draf',
                'oleh' => 1,
                'catatan' => 'Dibuat',
                'waktu' => '2026-12-03 08:29:47.705597+07',
            ),
            1 => 
            array (
                'id' => 2,
                'kegiatan_id' => 1,
                'dari_status' => 'draf',
                'ke_status' => 'review',
                'oleh' => 1,
                'catatan' => NULL,
                'waktu' => '2026-12-03 08:30:51.396095+07',
            ),
            2 => 
            array (
                'id' => 3,
                'kegiatan_id' => 1,
                'dari_status' => 'review',
                'ke_status' => 'terbit',
                'oleh' => 1,
                'catatan' => NULL,
                'waktu' => '2026-12-03 08:31:02.843717+07',
            ),
            3 => 
            array (
                'id' => 4,
                'kegiatan_id' => 1,
                'dari_status' => 'terbit',
                'ke_status' => 'arsip',
                'oleh' => 1,
                'catatan' => NULL,
                'waktu' => '2026-12-03 08:33:06.520158+07',
            ),
            4 => 
            array (
                'id' => 5,
                'kegiatan_id' => 1,
                'dari_status' => 'arsip',
                'ke_status' => 'draf',
                'oleh' => 1,
                'catatan' => NULL,
                'waktu' => '2026-12-03 08:34:32.995637+07',
            ),
            5 => 
            array (
                'id' => 6,
                'kegiatan_id' => 1,
                'dari_status' => 'draf',
                'ke_status' => 'review',
                'oleh' => 1,
                'catatan' => NULL,
                'waktu' => '2026-12-03 08:34:41.005768+07',
            ),
            6 => 
            array (
                'id' => 7,
                'kegiatan_id' => 1,
                'dari_status' => 'review',
                'ke_status' => 'terbit',
                'oleh' => 1,
                'catatan' => NULL,
                'waktu' => '2026-12-03 08:34:51.965621+07',
            ),
            7 => 
            array (
                'id' => 8,
                'kegiatan_id' => 2,
                'dari_status' => NULL,
                'ke_status' => 'draf',
                'oleh' => 1,
                'catatan' => 'Dibuat',
                'waktu' => '2026-12-05 15:31:38.311641+07',
            ),
            8 => 
            array (
                'id' => 9,
                'kegiatan_id' => 2,
                'dari_status' => 'draf',
                'ke_status' => 'review',
                'oleh' => 2,
                'catatan' => NULL,
                'waktu' => '2026-12-15 10:27:48.262894+07',
            ),
            9 => 
            array (
                'id' => 10,
                'kegiatan_id' => 2,
                'dari_status' => 'review',
                'ke_status' => 'terbit',
                'oleh' => 2,
                'catatan' => NULL,
                'waktu' => '2026-12-15 10:28:02.218984+07',
            ),
        ));
        
        
    }
}