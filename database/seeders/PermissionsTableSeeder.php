<?php

namespace Database\Seeders;

class PermissionsTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('permissions', array (
            0 => 
            array (
                'id' => 1,
                'kode' => 'dashboard.lihat',
                'nama' => 'Lihat dashboard admin',
                'modul' => 'dashboard',
                'deskripsi' => 'Akses dashboard kelengkapan data',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            1 => 
            array (
                'id' => 2,
                'kode' => 'pengguna.kelola',
                'nama' => 'Kelola pengguna',
                'modul' => 'pengguna',
                'deskripsi' => 'Tambah/ubah/nonaktifkan akun',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            2 => 
            array (
                'id' => 3,
                'kode' => 'dosen.kelola',
                'nama' => 'Kelola data dosen',
                'modul' => 'dosen',
                'deskripsi' => 'CRUD seluruh data dosen',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            3 => 
            array (
                'id' => 4,
                'kode' => 'dosen.ubah_sendiri',
                'nama' => 'Ubah profil dosen sendiri',
                'modul' => 'dosen',
                'deskripsi' => 'Edit profil milik sendiri',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            4 => 
            array (
                'id' => 5,
                'kode' => 'riset.ajukan',
                'nama' => 'Ajukan riset/publikasi/PkM/HKI',
                'modul' => 'riset',
                'deskripsi' => 'Pengajuan oleh dosen',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            5 => 
            array (
                'id' => 6,
                'kode' => 'riset.verifikasi',
                'nama' => 'Verifikasi pengajuan dosen',
                'modul' => 'riset',
                'deskripsi' => 'Setujui/tolak pengajuan',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            6 => 
            array (
                'id' => 7,
                'kode' => 'riset.roadmap_kelola',
                'nama' => 'Kelola roadmap penelitian',
                'modul' => 'riset',
                'deskripsi' => 'CRUD roadmap penelitian prodi',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            7 => 
            array (
                'id' => 8,
                'kode' => 'buku.kelola_sendiri',
                'nama' => 'Kelola buku sendiri',
                'modul' => 'buku',
                'deskripsi' => 'CRUD buku milik sendiri',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            8 => 
            array (
                'id' => 9,
                'kode' => 'berkas.unggah',
                'nama' => 'Unggah berkas',
                'modul' => 'berkas',
                'deskripsi' => 'Unggah foto/PDF tunggal',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            9 => 
            array (
                'id' => 10,
                'kode' => 'berkas.unggah_massal',
                'nama' => 'Unggah banyak berkas',
                'modul' => 'berkas',
                'deskripsi' => 'Unggah banyak file sekaligus',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            10 => 
            array (
                'id' => 11,
                'kode' => 'sinta_scopus.sinkron',
                'nama' => 'Perbarui data SINTA & Scopus',
                'modul' => 'sinta_scopus',
                'deskripsi' => 'Jalankan sinkronisasi',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            11 => 
            array (
                'id' => 12,
                'kode' => 'log.lihat',
                'nama' => 'Lihat log aktivitas',
                'modul' => 'log',
                'deskripsi' => 'Aktivitas terbaru di dashboard',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            12 => 
            array (
                'id' => 13,
                'kode' => 'dosen.ajukan_perubahan',
                'nama' => 'Ajukan perubahan profil',
                'modul' => 'dosen',
                'deskripsi' => 'UC-03: perubahan lewat persetujuan admin',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            13 => 
            array (
                'id' => 14,
                'kode' => 'profil.kelola',
                'nama' => 'Kelola profil prodi & VMTS',
                'modul' => 'profil',
                'deskripsi' => 'UC-01: VMTS, struktur, akreditasi',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            14 => 
            array (
                'id' => 15,
                'kode' => 'pengaturan.kelola',
                'nama' => 'Kelola pengaturan situs',
                'modul' => 'pengaturan',
                'deskripsi' => 'Kontak, sosial media, tautan',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            15 => 
            array (
                'id' => 16,
                'kode' => 'dokumen_mutu.kelola',
                'nama' => 'Kelola dokumen mutu',
                'modul' => 'dokumen_mutu',
                'deskripsi' => 'Unggah & terbitkan dokumen SPMI',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            16 => 
            array (
                'id' => 17,
                'kode' => 'konten.kelola',
                'nama' => 'Kelola berita & pengumuman',
                'modul' => 'konten',
                'deskripsi' => 'CRUD berita, pengumuman, galeri',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            17 => 
            array (
                'id' => 18,
                'kode' => 'kurikulum.kelola',
                'nama' => 'Kelola kurikulum & kalender',
                'modul' => 'kurikulum',
                'deskripsi' => 'Mata kuliah, RPS, pengampu, kalender',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            18 => 
            array (
                'id' => 19,
                'kode' => 'mahasiswa.kelola',
                'nama' => 'Kelola data mahasiswa',
                'modul' => 'mahasiswa',
                'deskripsi' => 'UC-04: CRUD, impor CSV, sinkron SIAKAD',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            19 => 
            array (
                'id' => 20,
                'kode' => 'prestasi.ajukan',
                'nama' => 'Ajukan prestasi',
                'modul' => 'prestasi',
                'deskripsi' => 'UC-07: oleh mahasiswa',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            20 => 
            array (
                'id' => 21,
                'kode' => 'prestasi.verifikasi',
                'nama' => 'Validasi prestasi',
                'modul' => 'prestasi',
                'deskripsi' => 'UC-07: setujui/tolak prestasi',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            21 => 
            array (
                'id' => 22,
                'kode' => 'kegiatan.kelola',
                'nama' => 'Kelola kegiatan',
                'modul' => 'kegiatan',
                'deskripsi' => 'UC-06: buat/ubah kegiatan & peserta',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            22 => 
            array (
                'id' => 23,
                'kode' => 'kegiatan.review',
                'nama' => 'Review & terbitkan kegiatan',
                'modul' => 'kegiatan',
                'deskripsi' => 'Alur draf -> review -> terbit',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            23 => 
            array (
                'id' => 24,
                'kode' => 'alumni.kelola',
                'nama' => 'Kelola alumni & lowongan',
                'modul' => 'alumni',
                'deskripsi' => 'UC-08: data alumni, lowongan',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            24 => 
            array (
                'id' => 25,
                'kode' => 'tracer.kelola',
                'nama' => 'Kelola tracer study',
                'modul' => 'tracer',
                'deskripsi' => 'UC-09/10: periode, undangan, rekap',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
            25 => 
            array (
                'id' => 26,
                'kode' => 'layanan.kelola',
                'nama' => 'Tangani formulir layanan',
                'modul' => 'layanan',
                'deskripsi' => 'Helpdesk, surat, kerja sama, dst.',
                'created_at' => '2026-12-01 05:36:46.824309+07',
            ),
        ));
        
        
    }
}