<?php

namespace Database\Seeders;

class RolesTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('roles', array (
            0 => 
            array (
                'id' => 1,
                'kode' => 'super_admin',
                'nama' => 'Super Admin',
                'deskripsi' => 'Mengelola seluruh data, pengguna, dan pengaturan situs',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            1 => 
            array (
                'id' => 2,
                'kode' => 'admin',
                'nama' => 'Admin Prodi',
                'deskripsi' => 'Mengelola data prodi dan verifikasi',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            2 => 
            array (
                'id' => 3,
                'kode' => 'editor',
                'nama' => 'Editor',
                'deskripsi' => 'Mengelola konten dan kegiatan',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            3 => 
            array (
                'id' => 4,
                'kode' => 'reviewer',
                'nama' => 'Reviewer',
                'deskripsi' => 'Menelaah dan menerbitkan kegiatan',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            4 => 
            array (
                'id' => 5,
                'kode' => 'dosen',
                'nama' => 'Dosen',
                'deskripsi' => 'Mengelola profil dan rekam jejak sendiri',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            5 => 
            array (
                'id' => 6,
                'kode' => 'mahasiswa',
                'nama' => 'Mahasiswa',
                'deskripsi' => 'Mengajukan prestasi dan melihat status validasi',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
        ));
        
        
    }
}