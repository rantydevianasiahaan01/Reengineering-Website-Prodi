<?php

namespace Database\Seeders;

class KaryaMahasiswaTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('karya_mahasiswa', array (
            0 => 
            array (
                'id' => 1,
                'judul' => 'Reengineering Website Prodi Informatika 2026',
                'jenis' => 'lainnya',
                'ringkasan' => 'Karya Mahasiswa Kelompok 8 Sebagai penilaian Proyek Besar Akhir',
                'tahun' => 2026,
                'tautan' => NULL,
                'gambar_berkas_id' => 31,
                'pembimbing_id' => 7,
                'status' => 'terbit',
                'dibuat_oleh' => 2,
                'created_at' => '2026-12-15 13:26:24.257298+07',
                'updated_at' => '2026-12-15 13:26:24.257298+07',
                'tautan_repo' => 'https://github.com/rantydevianasiahaan01/Reengineering-Website-Prodi',
            ),
            1 => 
            array (
                'id' => 2,
                'judul' => 'Reengineering Website HIMASTI',
                'jenis' => 'lainnya',
                'ringkasan' => 'Karya Kelompok 7 Sebagai penilaian Proyek Besar Akhir',
                'tahun' => 2026,
                'tautan' => NULL,
                'gambar_berkas_id' => 32,
                'pembimbing_id' => 7,
                'status' => 'terbit',
                'dibuat_oleh' => 2,
                'created_at' => '2026-12-15 13:31:32.258129+07',
                'updated_at' => '2026-12-15 13:31:32.258129+07',
                'tautan_repo' => 'https://github.com/rantydevianasiahaan01/Reengineering-Website-HIMASTI',
            ),
            2 => 
            array (
                'id' => 3,
                'judul' => 'Sistem Administrasi Tugas Akhir FITE',
                'jenis' => 'lainnya',
                'ringkasan' => 'Karya Mahasiswa Informatika Angkatan 2024 Sebagai Penilaian akhir Proyek Besar Akhir',
                'tahun' => 2026,
                'tautan' => NULL,
                'gambar_berkas_id' => 33,
                'pembimbing_id' => 7,
                'status' => 'terbit',
                'dibuat_oleh' => 2,
                'created_at' => '2026-12-15 13:34:35.017048+07',
                'updated_at' => '2026-12-15 13:34:35.017048+07',
                'tautan_repo' => 'https://github.com/rantydevianasiahaan01/Sistem-Administrasi-Tugas-Akhir-FITE',
            ),
            3 => 
            array (
                'id' => 4,
                'judul' => 'Sistem Informasi SMKN 1 Sigumpar',
                'jenis' => 'lainnya',
                'ringkasan' => 'Karya Mahasiswa Informatika Angkatan 2024 Sebagai Penilaian Proyek Besar Akhir',
                'tahun' => 2026,
                'tautan' => NULL,
                'gambar_berkas_id' => 34,
                'pembimbing_id' => 7,
                'status' => 'terbit',
                'dibuat_oleh' => 2,
                'created_at' => '2026-12-15 13:38:33.928865+07',
                'updated_at' => '2026-12-15 13:38:33.928865+07',
                'tautan_repo' => 'https://github.com/rantydevianasiahaan01/Sistem-Informasi-SMKN-1-Sigumpar',
            ),
            4 => 
            array (
                'id' => 5,
                'judul' => 'Kerjasama Data and Analytic System',
                'jenis' => 'lainnya',
                'ringkasan' => 'Karya Mahasiswa Angkatan 2024 Sebagai Penilaian Akhir Proyek Besar Akhir',
                'tahun' => 2026,
                'tautan' => NULL,
                'gambar_berkas_id' => 35,
                'pembimbing_id' => 7,
                'status' => 'terbit',
                'dibuat_oleh' => 2,
                'created_at' => '2026-12-15 13:42:31.137142+07',
                'updated_at' => '2026-12-15 13:42:31.137142+07',
                'tautan_repo' => 'https://github.com/rantydevianasiahaan01/KSDAS-Kerjasama-Data-and-Analytic-System-',
            ),
        ));
        
        
    }
}