<?php

/*
 * SATU-SATUNYA tempat mendefinisikan peran, hak akses, dan menu (PB-02, PB-03, PB-04).
 * Tambah halaman admin baru = 1 baris di 'access' + 1 baris di 'admin_menu'.
 */

// Kode peran = kolom roles.kode di database (seed V2__trigger_view_seed.sql).
$SUPER = 'super_admin';   // semua modul + Pengguna & Hak Akses + Pengaturan Situs
$ADMIN = 'admin';         // Admin Prodi: semua modul data prodi
$DOSEN = 'dosen';
$EDITOR = 'editor';
$REVIEWER = 'reviewer';   // PB-20: menelaah & menerbitkan kegiatan

// Modul "Lainnya" yang layarnya belum dibuat -> halaman "segera hadir"
$segera = [];

return [
    'roles' => [
        'super_admin' => 'Super Admin',
        'admin'     => 'Admin Prodi',
        'dosen'     => 'Dosen',
        'editor'    => 'Editor',
        'reviewer'  => 'Reviewer',
        'mahasiswa' => 'Mahasiswa',
    ],

    // route admin => peran yang boleh. Route yang TIDAK terdaftar ditolak (deny by default).
    'access' => [
        'admin.dashboard' => [$SUPER, $ADMIN, $DOSEN, $EDITOR, $REVIEWER],
        'admin.profil'    => [$SUPER, $ADMIN],
        'admin.profil.simpan'   => [$SUPER, $ADMIN],   // PB-09
        'admin.profil.pulihkan' => [$SUPER, $ADMIN],   // PB-11
        'admin.profil_saya'        => [$DOSEN],   // PB-08: hanya dosen, hanya profilnya sendiri
        'admin.profil_saya.simpan' => [$DOSEN],
        'admin.buku.simpan'        => [$DOSEN],   // PB-33: buku milik sendiri (dicek di controller)
        'admin.buku.hapus'         => [$DOSEN],
        'admin.dosen'     => [$SUPER, $ADMIN, $DOSEN],
        'admin.dosen.simpan' => [$SUPER, $ADMIN],   // tambah/ubah dosen: hanya admin
        'admin.dosen.hapus'  => [$SUPER, $ADMIN],   // hapus dosen: hanya admin
        'admin.dosen.templat' => [$SUPER, $ADMIN],
        'admin.dosen.impor' => [$SUPER, $ADMIN],
        'admin.dosen.sinkron_cis' => [$SUPER, $ADMIN],
        'admin.dosen.pengajuan.verifikasi' => [$SUPER, $ADMIN],
        'admin.mahasiswa' => [$SUPER, $ADMIN],
        'admin.mahasiswa.simpan' => [$SUPER, $ADMIN],   // PB-12
        'admin.mahasiswa.hapus'  => [$SUPER, $ADMIN],
        'admin.mahasiswa.templat' => [$SUPER, $ADMIN],   // PB-13
        'admin.mahasiswa.impor'   => [$SUPER, $ADMIN],
        'admin.mahasiswa.sinkron_siakad' => [$SUPER, $ADMIN],
        'admin.mahasiswa_bimbingan' => [$DOSEN],
        'admin.prestasi.simpan'     => [$SUPER, $ADMIN],   // PB-14
        'admin.prestasi.impor'      => [$SUPER, $ADMIN],   // impor Excel/CSV prestasi: hanya admin
        'admin.prestasi.templat'    => [$SUPER, $ADMIN],
        'admin.prestasi.verifikasi' => [$SUPER, $ADMIN],
        'admin.prestasi.hapus'      => [$SUPER, $ADMIN],
        'admin.prestasi.lihat'      => [$SUPER, $ADMIN],
        'admin.ta.simpan' => [$SUPER, $ADMIN],             // PB-15
        'admin.ta.hapus'  => [$SUPER, $ADMIN],
        'admin.karya.simpan' => [$SUPER, $ADMIN],          // karya & proyek mahasiswa
        'admin.karya.hapus'  => [$SUPER, $ADMIN],
        'admin.berkas.unduh' => [$SUPER, $ADMIN, $DOSEN, $EDITOR, $REVIEWER],   // PB-28 (dosen: hanya file miliknya)
        'admin.riset'     => [$SUPER, $ADMIN, $DOSEN],
        'admin.riset.simpan'     => [$SUPER, $ADMIN, $DOSEN],   // PB-17 (dosen: hanya miliknya, dicek di controller)
        'admin.riset.hapus'      => [$SUPER, $ADMIN, $DOSEN],
        'admin.riset.lihat'      => [$SUPER, $ADMIN, $DOSEN],
        'admin.riset.verifikasi' => [$SUPER, $ADMIN],           // PB-18
        'admin.riset.roadmap.simpan' => [$SUPER, $ADMIN],       // PB-19
        'admin.riset.roadmap.hapus'  => [$SUPER, $ADMIN],
        'admin.riset.ekspor_akreditasi' => [$SUPER, $ADMIN],
        'admin.kegiatan'  => [$SUPER, $ADMIN, $EDITOR, $REVIEWER],
        'admin.kegiatan.simpan' => [$SUPER, $ADMIN, $EDITOR],             // PB-20 (editor: hanya Draf, dicek di controller)
        'admin.kegiatan.status' => [$SUPER, $ADMIN, $EDITOR, $REVIEWER],  // langkah mana yang boleh -> dicek per peran di controller
        'admin.kegiatan.hapus'  => [$SUPER, $ADMIN, $EDITOR],
        'admin.kegiatan.peserta'        => [$SUPER, $ADMIN, $EDITOR],     // PB-21
        'admin.kegiatan.peserta.ekspor' => [$SUPER, $ADMIN, $EDITOR],
        'admin.kegiatan.peserta.ubah'   => [$SUPER, $ADMIN, $EDITOR],
        'admin.galeri.album.simpan' => [$SUPER, $ADMIN, $EDITOR],         // PB-22
        'admin.galeri.album.hapus'  => [$SUPER, $ADMIN, $EDITOR],
        'admin.galeri.foto.ubah'    => [$SUPER, $ADMIN, $EDITOR],
        'admin.galeri.foto.hapus'   => [$SUPER, $ADMIN, $EDITOR],
        'admin.alumni'    => [$SUPER, $ADMIN],
        'admin.alumni.simpan' => [$SUPER, $ADMIN],
        'admin.alumni.templat_kelulusan' => [$SUPER, $ADMIN],
        'admin.alumni.impor_kelulusan' => [$SUPER, $ADMIN],
        'admin.alumni.kegiatan.simpan' => [$SUPER, $ADMIN],
        'admin.alumni.kegiatan.hapus' => [$SUPER, $ADMIN],
        'admin.tracer.simpan' => [$SUPER, $ADMIN],   // PB-24
        'admin.tracer.hapus'  => [$SUPER, $ADMIN],
        'admin.tracer.ekspor' => [$SUPER, $ADMIN],
        'admin.tracer.undangan' => [$SUPER, $ADMIN],
        'admin.tracer.impor' => [$SUPER, $ADMIN],
        'admin.lowongan.simpan' => [$SUPER, $ADMIN],   // PB-25
        'admin.lowongan.hapus'  => [$SUPER, $ADMIN],
        'admin.berita'            => [$SUPER, $ADMIN, $EDITOR],   // PB-30
        'admin.berita.simpan'     => [$SUPER, $ADMIN, $EDITOR],
        'admin.berita.hapus'      => [$SUPER, $ADMIN, $EDITOR],
        'admin.pengumuman.simpan' => [$SUPER, $ADMIN, $EDITOR],
        'admin.pengumuman.hapus'  => [$SUPER, $ADMIN, $EDITOR],
        'admin.mitra.simpan'      => [$SUPER, $ADMIN, $EDITOR],   // mitra kerja sama (tab Mitra)
        'admin.mitra.hapus'       => [$SUPER, $ADMIN, $EDITOR],
        'admin.kurikulum'         => [$SUPER, $ADMIN],
        'admin.kurikulum.simpan'  => [$SUPER, $ADMIN],
        'admin.kurikulum.hapus'   => [$SUPER, $ADMIN],
        'admin.kurikulum.mk.simpan' => [$SUPER, $ADMIN],
        'admin.kurikulum.mk.hapus'  => [$SUPER, $ADMIN],
        'admin.kurikulum.mk.rps.simpan' => [$SUPER, $ADMIN],
        'admin.kurikulum.mk.rps.hapus'  => [$SUPER, $ADMIN],
        'admin.kalender'                => [$SUPER, $ADMIN],
        'admin.kalender.simpan'         => [$SUPER, $ADMIN],
        'admin.kalender.hapus'          => [$SUPER, $ADMIN],
        'admin.dokumen_mutu'        => [$SUPER, $ADMIN],
        'admin.dokumen_mutu.simpan' => [$SUPER, $ADMIN],
        'admin.dokumen_mutu.hapus'  => [$SUPER, $ADMIN],
        'admin.pesan'               => [$SUPER, $ADMIN],
        'admin.pesan.status'        => [$SUPER, $ADMIN],
        'admin.pesan.hapus'         => [$SUPER, $ADMIN],
        'admin.layanan'             => [$SUPER, $ADMIN],
        'admin.layanan.lihat'       => [$SUPER, $ADMIN],
        'admin.layanan.status'      => [$SUPER, $ADMIN],
        'admin.sinkronisasi'          => [$SUPER, $ADMIN],   // PB-31
        'admin.sinkronisasi.jalankan' => [$SUPER, $ADMIN],
        'admin.unggah'         => [$SUPER, $ADMIN],   // PB-32
        'admin.unggah.batch'   => [$SUPER, $ADMIN],
        'admin.unggah.item'    => [$SUPER, $ADMIN],
        'admin.unggah.selesai' => [$SUPER, $ADMIN],
        'admin.pengguna'             => [$SUPER],   // OIDC Langkah E · hanya super_admin menambah/mencabut admin
        'admin.pengguna.simpan'      => [$SUPER],
        'admin.pengguna.ubah'        => [$SUPER],
        'admin.pengguna.status'      => [$SUPER],
        'admin.pengguna.reset_sandi' => [$SUPER],
        'admin.pengaturan'           => [$SUPER],
        'admin.pengaturan.simpan'    => [$SUPER],
        'admin.log_aktivitas'        => [$SUPER],
        // 'admin.segera' dicek per-slug lewat 'segera' di bawah
    ],

    'segera' => $segera,

    // [teks, nama route, parameter]
    'admin_menu' => [
        'Utama' => [['Dashboard', 'admin.dashboard', []], ['Profil Saya', 'admin.profil_saya', []]],
        'Konten prodi' => [
            ['Profil & Visi Misi', 'admin.profil', []],
            ['Data Dosen', 'admin.dosen', []],
            ['Data Mahasiswa', 'admin.mahasiswa', []],
            ['Mahasiswa Bimbingan', 'admin.mahasiswa_bimbingan', []],
            ['Riset & Publikasi', 'admin.riset', []],
            ['Kegiatan', 'admin.kegiatan', []],
            ['Alumni & Tracer', 'admin.alumni', []],
            ['Berita, Pengumuman & Mitra', 'admin.berita', []],   // PB-30 + mitra
            ['Kurikulum & RPS', 'admin.kurikulum', []],    // PB-30
            ['Kalender Akademik', 'admin.kalender', []],
            ['Dokumen Mutu', 'admin.dokumen_mutu', []],    // UC-01
            ['Pesan Masuk', 'admin.pesan', []],            // REQ-FU-149..152
            ['Layanan Masuk', 'admin.layanan', []],        // Formulir layanan publik
            ['SINTA & Scopus', 'admin.sinkronisasi', []],  // PB-31
            ['Unggah Banyak File', 'admin.unggah', []],     // PB-32
        ],
        'Pengaturan' => [
            ['Pengguna & Hak Akses', 'admin.pengguna', []],
            ['Pengaturan Situs', 'admin.pengaturan', []],
            ['Log Aktivitas', 'admin.log_aktivitas', []],
        ],
        'Lainnya (dikembangkan)' => array_map(
            fn ($slug, $m) => [$m['label'], 'admin.segera', ['slug' => $slug]],
            array_keys($segera), $segera
        ),
    ],

    // [teks, route, route lain yang menandai menu aktif]
    'public_menu' => [
        ['Beranda', 'public.index', []],
        ['Profil', 'public.profil', []],
        ['Dosen', 'public.dosen', ['public.dosen_detail', 'public.dosen_profil']],
        ['Mahasiswa', 'public.mahasiswa', []],
        ['Kegiatan', 'public.kegiatan', ['public.kegiatan_detail', 'public.kegiatan_lihat']],
        ['Berita', 'public.berita', ['public.berita_lihat', 'public.pengumuman', 'public.pengumuman_lihat']],   // PB-30
        ['Riset', 'public.riset', []],
        ['Alumni', 'public.alumni', ['public.tracer']],
        ['Kontak', 'public.kontak', []],
    ],

    // Pembatas percobaan login
    'login_max_attempts' => 5,
    'login_lock_minutes' => 15,
    'min_password_length' => 8,

    // Identitas situs (nanti dipindah ke tabel pengaturan_situs)
    'site' => [
        'universitas' => 'Institut Teknologi Del',
        'fakultas'    => 'Informatika dan Teknik Elektro',
        'prodi'       => 'S1 Informatika',
        'alamat'      => 'Jl. Sisingamangaraja, Desa Sitoluama, Kecamatan Laguboti',
        'kota'        => 'Kabupaten Toba, 22381',
        'kontak'      => '[Telepon] · [Email prodi]',
        'jam_layanan' => '08.00–16.00',
        'tahun'       => '2014',
        // PB-34 · Himpunan Mahasiswa Informatika (HIMASTI) IT Del — ganti lewat HIMASTI_URL di .env bila alamatnya berubah
        'himasti_url' => env('HIMASTI_URL', 'https://www.instagram.com/himasti_itdel/'),
        // Portal Seleksi Penerimaan Mahasiswa Baru (SPMB) IT Del — ganti lewat SPMB_URL di .env bila alamatnya berubah
        'spmb_url'    => env('SPMB_URL', 'https://spmbdel.del.ac.id/'),
        // Campus Information System (CIS) IT Del — ganti lewat CIS_URL di .env bila alamatnya berubah
        'cis_url'     => env('CIS_URL', 'https://cis.del.ac.id/user/login'),
    ],
];
