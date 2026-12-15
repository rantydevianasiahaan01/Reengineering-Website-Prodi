<?php

namespace Database\Seeders;

class NotifikasiTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('notifikasi', array (
            0 => 
            array (
                'id' => 1,
                'user_id' => 1,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan penelitian: Chatbot Layanan Akademik Berbasis Retrieval',
                'tautan' => '/admin/penelitian/2',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-01 05:36:54.095877+07',
            ),
            1 => 
            array (
                'id' => 2,
                'user_id' => 2,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan penelitian: Chatbot Layanan Akademik Berbasis Retrieval',
                'tautan' => '/admin/penelitian/2',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-01 05:36:54.095877+07',
            ),
            2 => 
            array (
                'id' => 3,
                'user_id' => 3,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan penelitian: Chatbot Layanan Akademik Berbasis Retrieval',
                'tautan' => '/admin/penelitian/2',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-01 05:36:54.095877+07',
            ),
            3 => 
            array (
                'id' => 4,
                'user_id' => 1,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan publikasi: Klasifikasi Teks Bahasa Indonesia dengan Transformer',
                'tautan' => '/admin/publikasi/3',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-01 05:36:54.095877+07',
            ),
            4 => 
            array (
                'id' => 5,
                'user_id' => 2,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan publikasi: Klasifikasi Teks Bahasa Indonesia dengan Transformer',
                'tautan' => '/admin/publikasi/3',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-01 05:36:54.095877+07',
            ),
            5 => 
            array (
                'id' => 6,
                'user_id' => 3,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan publikasi: Klasifikasi Teks Bahasa Indonesia dengan Transformer',
                'tautan' => '/admin/publikasi/3',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-01 05:36:54.095877+07',
            ),
            6 => 
            array (
                'id' => 7,
                'user_id' => 2,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan prestasi: Clash Of Champion',
                'tautan' => '/admin/prestasi/1',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-02 09:57:00.261269+07',
            ),
            7 => 
            array (
                'id' => 8,
                'user_id' => 1,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan prestasi: Clash Of Champion',
                'tautan' => '/admin/prestasi/1',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-02 09:57:00.261269+07',
            ),
            8 => 
            array (
                'id' => 9,
                'user_id' => 3,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan prestasi: Clash Of Champion',
                'tautan' => '/admin/prestasi/1',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-02 09:57:00.261269+07',
            ),
            9 => 
            array (
                'id' => 10,
                'user_id' => 3,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan disetujui',
                'pesan' => 'Clash Of Champion',
                'tautan' => NULL,
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-02 09:57:59.440166+07',
            ),
            10 => 
            array (
                'id' => 11,
                'user_id' => 2,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan prestasi: Makan Kerupuk',
                'tautan' => '/admin/prestasi/2',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-02 09:59:06.266937+07',
            ),
            11 => 
            array (
                'id' => 12,
                'user_id' => 1,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan prestasi: Makan Kerupuk',
                'tautan' => '/admin/prestasi/2',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-02 09:59:06.266937+07',
            ),
            12 => 
            array (
                'id' => 13,
                'user_id' => 3,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan prestasi: Makan Kerupuk',
                'tautan' => '/admin/prestasi/2',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-02 09:59:06.266937+07',
            ),
            13 => 
            array (
                'id' => 14,
                'user_id' => 3,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan disetujui',
                'pesan' => 'Makan Kerupuk',
                'tautan' => NULL,
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-02 10:01:09.39937+07',
            ),
            14 => 
            array (
                'id' => 15,
                'user_id' => 2,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan penelitian: Penelitian Biogas Menjadi Gasbio',
                'tautan' => '/admin/penelitian/4',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-02 11:16:05.625222+07',
            ),
            15 => 
            array (
                'id' => 16,
                'user_id' => 1,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan penelitian: Penelitian Biogas Menjadi Gasbio',
                'tautan' => '/admin/penelitian/4',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-02 11:16:05.625222+07',
            ),
            16 => 
            array (
                'id' => 17,
                'user_id' => 3,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan penelitian: Penelitian Biogas Menjadi Gasbio',
                'tautan' => '/admin/penelitian/4',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-02 11:16:05.625222+07',
            ),
            17 => 
            array (
                'id' => 18,
                'user_id' => 3,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan prestasi: Ditikung',
                'tautan' => '/admin/prestasi/3',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-04 19:22:43.943055+07',
            ),
            18 => 
            array (
                'id' => 19,
                'user_id' => 2,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan prestasi: Ditikung',
                'tautan' => '/admin/prestasi/3',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-04 19:22:43.943055+07',
            ),
            19 => 
            array (
                'id' => 20,
                'user_id' => 1,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan prestasi: Ditikung',
                'tautan' => '/admin/prestasi/3',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-04 19:22:43.943055+07',
            ),
            20 => 
            array (
                'id' => 21,
                'user_id' => 1,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan disetujui',
                'pesan' => 'Ditikung',
                'tautan' => NULL,
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-04 19:23:07.704917+07',
            ),
            21 => 
            array (
                'id' => 22,
                'user_id' => 7,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan ditolak',
                'pesan' => 'Chatbot Layanan Akademik Berbasis Retrieval — Catatan: Test',
                'tautan' => NULL,
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-15 08:07:19.031218+07',
            ),
            22 => 
            array (
                'id' => 23,
                'user_id' => 7,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan ditolak',
                'pesan' => 'Klasifikasi Teks Bahasa Indonesia dengan Transformer — Catatan: Test',
                'tautan' => NULL,
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-15 08:07:33.80313+07',
            ),
            23 => 
            array (
                'id' => 24,
                'user_id' => 8,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan ditolak',
                'pesan' => 'Penelitian Biogas Menjadi Gasbio — Catatan: test',
                'tautan' => NULL,
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-15 08:07:46.939231+07',
            ),
            24 => 
            array (
                'id' => 25,
                'user_id' => 1,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan prestasi: FUN DEV COMPETITION',
                'tautan' => '/admin/prestasi/4',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-15 08:31:47.596335+07',
            ),
            25 => 
            array (
                'id' => 26,
                'user_id' => 3,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan prestasi: FUN DEV COMPETITION',
                'tautan' => '/admin/prestasi/4',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-15 08:31:47.596335+07',
            ),
            26 => 
            array (
                'id' => 27,
                'user_id' => 2,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan baru menunggu verifikasi',
                'pesan' => 'Pengajuan prestasi: FUN DEV COMPETITION',
                'tautan' => '/admin/prestasi/4',
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-15 08:31:47.596335+07',
            ),
            27 => 
            array (
                'id' => 28,
                'user_id' => 2,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan disetujui',
                'pesan' => 'FUN DEV COMPETITION',
                'tautan' => NULL,
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-15 08:32:12.408239+07',
            ),
            28 => 
            array (
                'id' => 29,
                'user_id' => 2,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan disetujui',
                'pesan' => 'FUN DEV COMPETITION',
                'tautan' => NULL,
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-15 08:34:24.368933+07',
            ),
            29 => 
            array (
                'id' => 30,
                'user_id' => 2,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan disetujui',
                'pesan' => 'FUN DEV COMPETITION',
                'tautan' => NULL,
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-15 08:35:32.799134+07',
            ),
            30 => 
            array (
                'id' => 31,
                'user_id' => 2,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan disetujui',
                'pesan' => 'FUN DEV COMPETITION',
                'tautan' => NULL,
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-15 08:37:52.013879+07',
            ),
            31 => 
            array (
                'id' => 32,
                'user_id' => 2,
                'jenis' => 'verifikasi',
                'judul' => 'Pengajuan disetujui',
                'pesan' => 'FUN DEV COMPETITION',
                'tautan' => NULL,
                'dibaca_pada' => NULL,
                'created_at' => '2026-12-15 08:39:03.592941+07',
            ),
        ));
        
        
    }
}