<?php

namespace Database\Seeders;

class MetrikPenulisTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('metrik_penulis', array (
            0 => 
            array (
                'id' => 1,
                'dosen_id' => 1,
                'sumber' => 'sinta',
                'skor_keseluruhan' => '1250.50',
                'skor_3_tahun' => '430.25',
                'h_index' => NULL,
                'i10_index' => NULL,
                'jumlah_dokumen' => 18,
                'jumlah_sitasi' => 35,
                'diperbarui_pada' => '2026-12-01 05:36:54.095877+07',
            ),
            1 => 
            array (
                'id' => 2,
                'dosen_id' => 1,
                'sumber' => 'scopus',
                'skor_keseluruhan' => NULL,
                'skor_3_tahun' => NULL,
                'h_index' => 3,
                'i10_index' => 2,
                'jumlah_dokumen' => 12,
                'jumlah_sitasi' => 40,
                'diperbarui_pada' => '2026-12-01 05:36:54.095877+07',
            ),
            2 => 
            array (
                'id' => 3,
                'dosen_id' => 7,
                'sumber' => 'sinta',
                'skor_keseluruhan' => '1057.00',
                'skor_3_tahun' => '455.00',
                'h_index' => 4,
                'i10_index' => 2,
                'jumlah_dokumen' => 23,
                'jumlah_sitasi' => 49,
                'diperbarui_pada' => '2026-12-13 12:54:17+07',
            ),
            3 => 
            array (
                'id' => 4,
                'dosen_id' => 7,
                'sumber' => 'scopus',
                'skor_keseluruhan' => NULL,
                'skor_3_tahun' => NULL,
                'h_index' => 2,
                'i10_index' => 0,
                'jumlah_dokumen' => 8,
                'jumlah_sitasi' => 14,
                'diperbarui_pada' => '2026-12-13 12:54:17+07',
            ),
            4 => 
            array (
                'id' => 13,
                'dosen_id' => 13,
                'sumber' => 'sinta',
                'skor_keseluruhan' => '433.00',
                'skor_3_tahun' => '220.00',
                'h_index' => 3,
                'i10_index' => 1,
                'jumlah_dokumen' => 17,
                'jumlah_sitasi' => 32,
                'diperbarui_pada' => '2026-12-13 12:54:20+07',
            ),
            5 => 
            array (
                'id' => 14,
                'dosen_id' => 13,
                'sumber' => 'scopus',
                'skor_keseluruhan' => NULL,
                'skor_3_tahun' => NULL,
                'h_index' => 2,
                'i10_index' => 1,
                'jumlah_dokumen' => 4,
                'jumlah_sitasi' => 18,
                'diperbarui_pada' => '2026-12-13 12:54:20+07',
            ),
            6 => 
            array (
                'id' => 15,
                'dosen_id' => 14,
                'sumber' => 'sinta',
                'skor_keseluruhan' => '527.00',
                'skor_3_tahun' => '378.00',
                'h_index' => 4,
                'i10_index' => 2,
                'jumlah_dokumen' => 29,
                'jumlah_sitasi' => 51,
                'diperbarui_pada' => '2026-12-13 12:54:22+07',
            ),
            7 => 
            array (
                'id' => 16,
                'dosen_id' => 14,
                'sumber' => 'scopus',
                'skor_keseluruhan' => NULL,
                'skor_3_tahun' => NULL,
                'h_index' => 2,
                'i10_index' => 0,
                'jumlah_dokumen' => 7,
                'jumlah_sitasi' => 12,
                'diperbarui_pada' => '2026-12-13 12:54:22+07',
            ),
            8 => 
            array (
                'id' => 7,
                'dosen_id' => 9,
                'sumber' => 'sinta',
                'skor_keseluruhan' => '351.00',
                'skor_3_tahun' => '133.00',
                'h_index' => 5,
                'i10_index' => 3,
                'jumlah_dokumen' => 29,
                'jumlah_sitasi' => 86,
                'diperbarui_pada' => '2026-12-14 20:41:46+07',
            ),
            9 => 
            array (
                'id' => 8,
                'dosen_id' => 9,
                'sumber' => 'scopus',
                'skor_keseluruhan' => NULL,
                'skor_3_tahun' => NULL,
                'h_index' => 2,
                'i10_index' => 0,
                'jumlah_dokumen' => 3,
                'jumlah_sitasi' => 8,
                'diperbarui_pada' => '2026-12-14 20:41:46+07',
            ),
        ));
        
        
    }
}