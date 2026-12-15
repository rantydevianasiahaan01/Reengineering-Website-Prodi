<?php

namespace Database\Seeders;

class ModulAkreditasiTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('modul_akreditasi', array (
            0 => 
            array (
                'id' => 1,
                'kode' => 'dosen_profil',
                'nama' => 'Profil Dosen',
                'rute_halaman' => '/admin/dosen',
                'urutan' => 1,
                'aktif' => true,
            ),
            1 => 
            array (
                'id' => 2,
                'kode' => 'dosen_pendidikan',
                'nama' => 'Riwayat Pendidikan Dosen',
                'rute_halaman' => '/admin/dosen',
                'urutan' => 2,
                'aktif' => true,
            ),
            2 => 
            array (
                'id' => 3,
                'kode' => 'dosen_jabatan',
                'nama' => 'Jabatan Fungsional Dosen',
                'rute_halaman' => '/admin/dosen',
                'urutan' => 3,
                'aktif' => true,
            ),
            3 => 
            array (
                'id' => 4,
                'kode' => 'dosen_penelitian',
                'nama' => 'Penelitian Dosen',
                'rute_halaman' => '/admin/penelitian',
                'urutan' => 4,
                'aktif' => true,
            ),
            4 => 
            array (
                'id' => 5,
                'kode' => 'dosen_publikasi',
                'nama' => 'Publikasi Dosen',
                'rute_halaman' => '/admin/publikasi',
                'urutan' => 5,
                'aktif' => true,
            ),
            5 => 
            array (
                'id' => 6,
                'kode' => 'dosen_pkm',
                'nama' => 'Pengabdian Masyarakat',
                'rute_halaman' => '/admin/pkm',
                'urutan' => 6,
                'aktif' => true,
            ),
            6 => 
            array (
                'id' => 7,
                'kode' => 'mahasiswa_data',
                'nama' => 'Data Mahasiswa Aktif',
                'rute_halaman' => '/admin/mahasiswa',
                'urutan' => 7,
                'aktif' => true,
            ),
            7 => 
            array (
                'id' => 8,
                'kode' => 'alumni_tracer',
                'nama' => 'Pengisian Tracer Alumni',
                'rute_halaman' => '/admin/tracer',
                'urutan' => 8,
                'aktif' => true,
            ),
        ));
        
        
    }
}