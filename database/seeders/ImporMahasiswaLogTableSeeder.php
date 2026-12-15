<?php

namespace Database\Seeders;

class ImporMahasiswaLogTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('impor_mahasiswa_log', array (
            0 => 
            array (
                'id' => 1,
                'nama_file' => 'Data Mahasiswa Informatika TA 2627.xlsx',
                'sumber' => 'excel',
                'total_baris' => 696,
                'berhasil' => 695,
                'dilewati' => 1,
                'gagal' => 0,
                'diimpor_oleh' => 3,
                'created_at' => '2026-12-02 09:38:00.287566+07',
            ),
            1 => 
            array (
                'id' => 2,
                'nama_file' => 'Data Mahasiswa Informatika TA 2627.xlsx',
                'sumber' => 'excel',
                'total_baris' => 696,
                'berhasil' => 1,
                'dilewati' => 695,
                'gagal' => 0,
                'diimpor_oleh' => 3,
                'created_at' => '2026-12-02 09:40:28.790066+07',
            ),
        ));
        
        
    }
}