<?php

namespace Database\Seeders;

class SinkronisasiEksternalTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('sinkronisasi_eksternal', array (
            0 => 
            array (
                'id' => 1,
                'dosen_id' => 1,
                'sumber' => 'sinta',
                'status' => 'berhasil',
                'jenis_galat' => NULL,
                'pesan_error' => NULL,
                'publikasi_baru' => 1,
                'publikasi_diperbarui' => 0,
                'dijalankan_oleh' => 1,
                'mulai_pada' => '2026-12-01 05:36:54.095877+07',
                'selesai_pada' => '2026-12-01 05:36:54.095877+07',
            ),
            1 => 
            array (
                'id' => 2,
                'dosen_id' => 2,
                'sumber' => 'scopus',
                'status' => 'gagal',
                'jenis_galat' => 'id_tidak_valid',
                'pesan_error' => 'ID Scopus 00000 tidak ditemukan di sumber data.',
                'publikasi_baru' => 0,
                'publikasi_diperbarui' => 0,
                'dijalankan_oleh' => 1,
                'mulai_pada' => '2026-12-01 05:36:54.095877+07',
                'selesai_pada' => '2026-12-01 05:36:54.095877+07',
            ),
            2 => 
            array (
                'id' => 3,
                'dosen_id' => 2,
                'sumber' => 'sinta',
                'status' => 'gagal',
                'jenis_galat' => 'id_tidak_valid',
            'pesan_error' => 'SINTA ID 6023456 milik CUT KHAIRANI (Universitas Almuslim, S2 - Pendidikan Ilmu Pengetahuan Sosial), bukan dosen Informatika IT Del. Periksa SINTA ID di Data Dosen. Data lama tetap dipakai.',
                'publikasi_baru' => 0,
                'publikasi_diperbarui' => 0,
                'dijalankan_oleh' => 2,
                'mulai_pada' => '2026-12-06 22:35:36+07',
                'selesai_pada' => '2026-12-06 22:35:38+07',
            ),
            3 => 
            array (
                'id' => 4,
                'dosen_id' => 1,
                'sumber' => 'sinta',
                'status' => 'gagal',
                'jenis_galat' => 'id_tidak_valid',
                'pesan_error' => 'Profil SINTA dengan ID 601234598 tidak ditemukan. Data lama tetap dipakai.',
                'publikasi_baru' => 0,
                'publikasi_diperbarui' => 0,
                'dijalankan_oleh' => 2,
                'mulai_pada' => '2026-12-06 22:35:38+07',
                'selesai_pada' => '2026-12-06 22:35:39+07',
            ),
            4 => 
            array (
                'id' => 5,
                'dosen_id' => 7,
                'sumber' => 'sinta',
                'status' => 'berhasil',
                'jenis_galat' => NULL,
                'pesan_error' => NULL,
                'publikasi_baru' => 8,
                'publikasi_diperbarui' => 0,
                'dijalankan_oleh' => 2,
                'mulai_pada' => '2026-12-06 22:35:40+07',
                'selesai_pada' => '2026-12-06 22:35:45+07',
            ),
            5 => 
            array (
                'id' => 6,
                'dosen_id' => 2,
                'sumber' => 'sinta',
                'status' => 'gagal',
                'jenis_galat' => 'id_tidak_valid',
            'pesan_error' => 'SINTA ID 6023456 milik CUT KHAIRANI (Universitas Almuslim, S2 - Pendidikan Ilmu Pengetahuan Sosial), bukan dosen Informatika IT Del. Periksa SINTA ID di Data Dosen. Data lama tetap dipakai.',
                'publikasi_baru' => 0,
                'publikasi_diperbarui' => 0,
                'dijalankan_oleh' => 2,
                'mulai_pada' => '2026-12-13 12:08:40+07',
                'selesai_pada' => '2026-12-13 12:08:41+07',
            ),
            6 => 
            array (
                'id' => 7,
                'dosen_id' => 1,
                'sumber' => 'sinta',
                'status' => 'gagal',
                'jenis_galat' => 'id_tidak_valid',
                'pesan_error' => 'Profil SINTA dengan ID 601234598 tidak ditemukan. Data lama tetap dipakai.',
                'publikasi_baru' => 0,
                'publikasi_diperbarui' => 0,
                'dijalankan_oleh' => 2,
                'mulai_pada' => '2026-12-13 12:08:41+07',
                'selesai_pada' => '2026-12-13 12:08:42+07',
            ),
            7 => 
            array (
                'id' => 8,
                'dosen_id' => 7,
                'sumber' => 'sinta',
                'status' => 'berhasil',
                'jenis_galat' => NULL,
                'pesan_error' => NULL,
                'publikasi_baru' => 0,
                'publikasi_diperbarui' => 8,
                'dijalankan_oleh' => 2,
                'mulai_pada' => '2026-12-13 12:08:42+07',
                'selesai_pada' => '2026-12-13 12:08:44+07',
            ),
            8 => 
            array (
                'id' => 9,
                'dosen_id' => 9,
                'sumber' => 'sinta',
                'status' => 'berhasil',
                'jenis_galat' => NULL,
                'pesan_error' => NULL,
                'publikasi_baru' => 3,
                'publikasi_diperbarui' => 0,
                'dijalankan_oleh' => 2,
                'mulai_pada' => '2026-12-13 12:08:44+07',
                'selesai_pada' => '2026-12-13 12:08:46+07',
            ),
            9 => 
            array (
                'id' => 10,
                'dosen_id' => 2,
                'sumber' => 'sinta',
                'status' => 'gagal',
                'jenis_galat' => 'id_tidak_valid',
            'pesan_error' => 'SINTA ID 6023456 milik CUT KHAIRANI (Universitas Almuslim, S2 - Pendidikan Ilmu Pengetahuan Sosial), bukan dosen Informatika IT Del. Periksa SINTA ID di Data Dosen. Data lama tetap dipakai.',
                'publikasi_baru' => 0,
                'publikasi_diperbarui' => 0,
                'dijalankan_oleh' => 2,
                'mulai_pada' => '2026-12-13 12:54:13+07',
                'selesai_pada' => '2026-12-13 12:54:15+07',
            ),
            10 => 
            array (
                'id' => 11,
                'dosen_id' => 1,
                'sumber' => 'sinta',
                'status' => 'gagal',
                'jenis_galat' => 'id_tidak_valid',
                'pesan_error' => 'Profil SINTA dengan ID 601234598 tidak ditemukan. Data lama tetap dipakai.',
                'publikasi_baru' => 0,
                'publikasi_diperbarui' => 0,
                'dijalankan_oleh' => 2,
                'mulai_pada' => '2026-12-13 12:54:15+07',
                'selesai_pada' => '2026-12-13 12:54:16+07',
            ),
            11 => 
            array (
                'id' => 12,
                'dosen_id' => 7,
                'sumber' => 'sinta',
                'status' => 'berhasil',
                'jenis_galat' => NULL,
                'pesan_error' => NULL,
                'publikasi_baru' => 0,
                'publikasi_diperbarui' => 8,
                'dijalankan_oleh' => 2,
                'mulai_pada' => '2026-12-13 12:54:16+07',
                'selesai_pada' => '2026-12-13 12:54:18+07',
            ),
            12 => 
            array (
                'id' => 13,
                'dosen_id' => 9,
                'sumber' => 'sinta',
                'status' => 'berhasil',
                'jenis_galat' => NULL,
                'pesan_error' => NULL,
                'publikasi_baru' => 0,
                'publikasi_diperbarui' => 3,
                'dijalankan_oleh' => 2,
                'mulai_pada' => '2026-12-13 12:54:18+07',
                'selesai_pada' => '2026-12-13 12:54:20+07',
            ),
            13 => 
            array (
                'id' => 14,
                'dosen_id' => 13,
                'sumber' => 'sinta',
                'status' => 'berhasil',
                'jenis_galat' => NULL,
                'pesan_error' => NULL,
                'publikasi_baru' => 4,
                'publikasi_diperbarui' => 0,
                'dijalankan_oleh' => 2,
                'mulai_pada' => '2026-12-13 12:54:20+07',
                'selesai_pada' => '2026-12-13 12:54:21+07',
            ),
            14 => 
            array (
                'id' => 15,
                'dosen_id' => 14,
                'sumber' => 'sinta',
                'status' => 'berhasil',
                'jenis_galat' => NULL,
                'pesan_error' => NULL,
                'publikasi_baru' => 7,
                'publikasi_diperbarui' => 0,
                'dijalankan_oleh' => 2,
                'mulai_pada' => '2026-12-13 12:54:21+07',
                'selesai_pada' => '2026-12-13 12:54:23+07',
            ),
            15 => 
            array (
                'id' => 16,
                'dosen_id' => 9,
                'sumber' => 'sinta',
                'status' => 'berhasil',
                'jenis_galat' => NULL,
                'pesan_error' => NULL,
                'publikasi_baru' => 0,
                'publikasi_diperbarui' => 3,
                'dijalankan_oleh' => 2,
                'mulai_pada' => '2026-12-14 20:41:44+07',
                'selesai_pada' => '2026-12-14 20:41:48+07',
            ),
        ));
        
        
    }
}