<?php

namespace Database\Seeders;

class BatchUnggahItemTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('batch_unggah_item', array (
            0 => 
            array (
                'id' => 1,
                'batch_id' => 1,
                'nama_asli' => 'foto budi.jpg',
                'mime_type' => 'image/jpeg',
                'ukuran_byte' => 184320,
                'status' => 'berhasil',
                'pesan_error' => NULL,
                'berkas_id' => 1,
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-01 05:36:54.095877+07',
            ),
            1 => 
            array (
                'id' => 2,
                'batch_id' => 1,
                'nama_asli' => 'animasi.gif',
                'mime_type' => 'image/gif',
                'ukuran_byte' => 90000,
                'status' => 'gagal',
            'pesan_error' => 'Format file tidak diizinkan (hanya JPG/PNG untuk foto, PDF untuk dokumen).',
                'berkas_id' => NULL,
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-01 05:36:54.095877+07',
            ),
            2 => 
            array (
                'id' => 3,
                'batch_id' => 1,
                'nama_asli' => 'laporan.pdf',
                'mime_type' => 'application/pdf',
                'ukuran_byte' => 1048576,
                'status' => 'menunggu',
                'pesan_error' => NULL,
                'berkas_id' => NULL,
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-01 05:36:54.095877+07',
            ),
        ));
        
        
    }
}