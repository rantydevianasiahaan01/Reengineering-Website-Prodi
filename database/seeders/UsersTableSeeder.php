<?php

namespace Database\Seeders;

class UsersTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('users', array (
            0 => 
            array (
                'id' => 6,
                'nama' => 'Andi Pratama',
                'email' => 'andi.pratama@prodi.example.ac.id',
                'password_hash' => '$2y$12$JDrrYNvO6w4Tfczr8Bxb8Ouyj0VfyC1NtI1Nx6hU/kYd5yDFqnGbu',
                'username' => NULL,
                'role_id' => 3,
                'aktif' => true,
                'remember_token' => NULL,
                'terakhir_login' => NULL,
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-01 05:36:54.095877+07',
                'auth_provider' => 'local',
                'oidc_sub' => NULL,
            ),
            1 => 
            array (
                'id' => 1,
                'nama' => 'Super Admin',
                'email' => 'admin@prodi.example.ac.id',
                'password_hash' => '$2y$12$JDrrYNvO6w4Tfczr8Bxb8Ouyj0VfyC1NtI1Nx6hU/kYd5yDFqnGbu',
                'username' => NULL,
                'role_id' => 1,
                'aktif' => true,
                'remember_token' => NULL,
                'terakhir_login' => '2026-12-14 14:06:12+07',
                'created_at' => '2026-12-01 05:36:46.824309+07',
                'updated_at' => '2026-12-14 14:06:12.790056+07',
                'auth_provider' => 'local',
                'oidc_sub' => NULL,
            ),
            2 => 
            array (
                'id' => 7,
                'nama' => 'Siti Rahma',
                'email' => 'siti.rahma@prodi.example.ac.id',
                'password_hash' => '$2y$12$JDrrYNvO6w4Tfczr8Bxb8Ouyj0VfyC1NtI1Nx6hU/kYd5yDFqnGbu',
                'username' => NULL,
                'role_id' => 5,
                'aktif' => true,
                'remember_token' => NULL,
                'terakhir_login' => '2026-12-05 16:08:50+07',
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-05 16:08:50.472311+07',
                'auth_provider' => 'local',
                'oidc_sub' => NULL,
            ),
            3 => 
            array (
                'id' => 5,
                'nama' => 'Dosen Demo',
                'email' => 'dosen@prodi.test',
                'password_hash' => '$2y$12$jnGwtjg8CyHzIiXDwFSMGuPFSODXk4CmRY.NEzuOrhOUhfMPQSxEu',
                'username' => NULL,
                'role_id' => 5,
                'aktif' => true,
                'remember_token' => NULL,
                'terakhir_login' => '2026-12-14 20:15:50+07',
                'created_at' => '2026-11-30 22:36:48+07',
                'updated_at' => '2026-12-14 20:15:51.271554+07',
                'auth_provider' => 'local',
                'oidc_sub' => NULL,
            ),
            4 => 
            array (
                'id' => 4,
                'nama' => 'Editor Demo',
                'email' => 'editor@prodi.test',
                'password_hash' => '$2y$12$uk6su.cRLXkgntptaAwDPu0OK6RX09lwpQWPnvYhFaWWjgDz4vGdq',
                'username' => NULL,
                'role_id' => 3,
                'aktif' => true,
                'remember_token' => NULL,
                'terakhir_login' => '2026-12-14 22:00:59+07',
                'created_at' => '2026-11-30 22:36:48+07',
                'updated_at' => '2026-12-14 22:00:59.703284+07',
                'auth_provider' => 'local',
                'oidc_sub' => NULL,
            ),
            5 => 
            array (
                'id' => 3,
                'nama' => 'Admin Prodi Demo',
                'email' => 'adminprodi@prodi.test',
                'password_hash' => '$2y$12$SGDzsnbAWxybQ8oD9rLAH.WmwtpPewSm47PUZ61ma3zn99nfeR8KO',
                'username' => NULL,
                'role_id' => 2,
                'aktif' => true,
                'remember_token' => 'qKQNCgoHkxOzChNuxsRTQNteQKGWpYotZWTL2LrhfZkAJvlYzTCvz0lCqMvb',
                'terakhir_login' => '2026-12-14 22:01:43+07',
                'created_at' => '2026-11-30 22:36:48+07',
                'updated_at' => '2026-12-14 22:02:21.726658+07',
                'auth_provider' => 'local',
                'oidc_sub' => NULL,
            ),
            6 => 
            array (
                'id' => 8,
                'nama' => 'Budi Santoso',
                'email' => 'budi.santoso@prodi.example.ac.id',
                'password_hash' => '$2y$12$JDrrYNvO6w4Tfczr8Bxb8Ouyj0VfyC1NtI1Nx6hU/kYd5yDFqnGbu',
                'username' => NULL,
                'role_id' => 5,
                'aktif' => true,
                'remember_token' => NULL,
                'terakhir_login' => '2026-12-14 22:02:33+07',
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-14 22:02:33.662246+07',
                'auth_provider' => 'local',
                'oidc_sub' => NULL,
            ),
            7 => 
            array (
                'id' => 15,
                'nama' => 'Edwin Christoffel Lumbantobing',
                'email' => 'ifs24002@students.del.ac.id',
                'password_hash' => '$2y$12$BmMEBRc7sD7TYsjkl9Jfd.uNUVBIuEM0su/E7p0qfPjrIEqddtj5G',
                'username' => NULL,
                'role_id' => 5,
                'aktif' => true,
                'remember_token' => NULL,
                'terakhir_login' => '2026-12-15 09:11:14+07',
                'created_at' => '2026-12-14 20:13:50+07',
                'updated_at' => '2026-12-15 09:11:14.434128+07',
                'auth_provider' => 'oidc',
                'oidc_sub' => 'e4c2b2bb-d7d7-483e-b6cd-1af38fae36f1',
            ),
            8 => 
            array (
                'id' => 2,
                'nama' => 'Super Admin Demo',
                'email' => 'superadmin@prodi.test',
                'password_hash' => '$2y$12$il32cY3O1uFFOuzgw0A8z.sgAg9SJMhD4scJvp7CMRNEZTCJyuB/O',
                'username' => NULL,
                'role_id' => 1,
                'aktif' => true,
                'remember_token' => NULL,
                'terakhir_login' => '2026-12-15 03:04:58+07',
                'created_at' => '2026-11-30 22:36:47+07',
                'updated_at' => '2026-12-15 10:04:58.744863+07',
                'auth_provider' => 'local',
                'oidc_sub' => NULL,
            ),
        ));
        
        
    }
}