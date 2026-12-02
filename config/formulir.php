<?php

/*
 * Formulir layanan publik (desain Sprint 3). Satu template: resources/views/public/formulir-isi.blade.php
 * Kolom: [label, name, tipe, wajib, placeholder atau daftar opsi]
 *   tipe: text | email | tel | url | select | textarea
 * Catatan: formulir masih prototipe (data-demo) — belum disimpan ke database.
 */

$tahun = ['[20xx]'];

return [
    'tracer-study' => [
        'judul' => 'Tracer Study',
        'ringkas' => 'Isi survei lulusan untuk meningkatkan kualitas prodi.',
        'judul_form' => 'Tracer Study',
        'deskripsi' => 'Bantu prodi meningkatkan kualitas lulusan. Pengisian ±10 menit.',
        'tombol' => 'Kirim tracer study',
        'kolom' => [
            ['Nama lengkap', 'nama', 'text', true, '[Nama]'],
            ['NIM', 'nim', 'text', true, '[NIM]'],
            ['Tahun lulus', 'tahun_lulus', 'select', true, $tahun],
            ['Status saat ini', 'status', 'select', true, ['Bekerja', 'Wirausaha', 'Studi lanjut', 'Belum bekerja']],
            ['Nama instansi', 'instansi', 'text', false, '[Perusahaan/instansi]'],
            ['Masa tunggu kerja pertama', 'masa_tunggu', 'select', false, ['< 3 bulan', '3–6 bulan', '6–12 bulan', '> 12 bulan']],
            ['Kesesuaian bidang kerja', 'kesesuaian', 'select', false, ['Sangat sesuai', 'Sesuai', 'Kurang sesuai', 'Tidak sesuai']],
            ['Email', 'email', 'email', true, '[email]'],
            ['Saran untuk prodi', 'saran', 'textarea', false, '[Saran]'],
        ],
    ],
    'jaringan-alumni' => [
        'judul' => 'Jaringan Alumni',
        'ringkas' => 'Bergabung dengan jejaring alumni dan info lowongan.',
        'judul_form' => 'Gabung Jaringan Alumni',
        'deskripsi' => 'Terhubung dengan sesama alumni dan dapatkan info lowongan.',
        'tombol' => 'Gabung sekarang',
        'kolom' => [
            ['Nama lengkap', 'nama', 'text', true, '[Nama]'],
            ['Angkatan', 'angkatan', 'select', true, $tahun],
            ['Email', 'email', 'email', true, '[email]'],
            ['LinkedIn', 'linkedin', 'url', false, 'https://linkedin.com/in/...'],
            ['Bidang keahlian', 'bidang', 'text', false, '[Bidang]'],
            ['Kota domisili', 'kota', 'text', false, '[Kota]'],
        ],
    ],
    'kerja-sama' => [
        'judul' => 'Kerja Sama',
        'ringkas' => 'Ajukan kemitraan magang, riset, atau kuliah tamu.',
        'judul_form' => 'Ajukan Kerja Sama',
        'deskripsi' => 'Untuk industri, instansi, dan sekolah yang ingin berkolaborasi dengan prodi.',
        'tombol' => 'Kirim pengajuan',
        'kolom' => [
            ['Nama instansi', 'instansi', 'text', true, '[Instansi]'],
            ['Nama narahubung', 'narahubung', 'text', true, '[Nama]'],
            ['Email', 'email', 'email', true, '[email]'],
            ['Bentuk kerja sama', 'bentuk', 'select', true, ['Magang / KP', 'Riset bersama', 'Kuliah tamu', 'MBKM', 'Lainnya']],
            ['Deskripsi singkat', 'deskripsi', 'textarea', false, '[Rencana kerja sama]'],
        ],
    ],
    'layanan-surat' => [
        'judul' => 'Layanan Surat',
        'ringkas' => 'Surat aktif kuliah, rekomendasi, dan izin riset.',
        'judul_form' => 'Layanan Surat',
        'deskripsi' => 'Surat dapat diambil di sekretariat prodi dalam [x] hari kerja.',
        'tombol' => 'Ajukan surat',
        'kolom' => [
            ['Nama', 'nama', 'text', true, '[Nama]'],
            ['NIM', 'nim', 'text', true, '[NIM]'],
            ['Jenis surat', 'jenis', 'select', true, ['Surat aktif kuliah', 'Surat rekomendasi', 'Surat izin riset']],
            ['Keperluan', 'keperluan', 'text', true, '[Keperluan]'],
            ['Catatan', 'catatan', 'textarea', false, '[Catatan]'],
        ],
    ],
    'daftar-kegiatan' => [
        'judul' => 'Daftar Kegiatan',
        'ringkas' => 'Daftar seminar, workshop, dan kompetisi prodi.',
        'judul_form' => 'Pendaftaran Kegiatan',
        'deskripsi' => 'Daftar seminar, workshop, kuliah tamu, atau kompetisi prodi.',
        'tombol' => 'Daftar kegiatan',
        'kolom' => [
            ['Nama', 'nama', 'text', true, '[Nama]'],
            ['Email', 'email', 'email', true, '[email]'],
            ['Kegiatan', 'kegiatan', 'select', true, ['[Seminar nasional informatika]', '[Workshop]', '[Kuliah tamu]', '[Kompetisi]']],
            ['Asal instansi', 'instansi', 'text', false, '[Instansi/kampus]'],
        ],
    ],
    'minat-pmb' => [
        'judul' => 'Minat PMB',
        'ringkas' => 'Calon mahasiswa: tinggalkan kontak Anda.',
        'judul_form' => 'Formulir Minat PMB',
        'deskripsi' => 'Tinggalkan kontak Anda; tim PMB akan menghubungi untuk langkah berikutnya.',
        'tombol' => 'Kirim formulir',
        'kolom' => [
            ['Nama lengkap', 'nama', 'text', true, '[Nama]'],
            ['Asal sekolah', 'sekolah', 'text', true, '[Sekolah]'],
            ['Email', 'email', 'email', true, '[email]'],
            ['No. WhatsApp', 'whatsapp', 'tel', true, '08xx'],
            ['Jalur yang diminati', 'jalur', 'select', true, ['Jalur Prestasi (PMDK)', 'Ujian Saringan Masuk (USM)', 'Jalur Kerja Sama / Beasiswa']],
        ],
    ],
    'helpdesk' => [
        'judul' => 'Helpdesk',
        'ringkas' => 'Kendala SIAKAD, KRS, nilai, dan layanan akademik.',
        'judul_form' => 'Helpdesk Akademik',
        'deskripsi' => 'Kendala SIAKAD, KRS, nilai, atau layanan akademik lainnya.',
        'tombol' => 'Kirim tiket',
        'kolom' => [
            ['Nama', 'nama', 'text', true, '[Nama]'],
            ['NIM', 'nim', 'text', true, '[NIM]'],
            ['Kategori', 'kategori', 'select', true, ['SIAKAD', 'KRS', 'Nilai', 'Layanan akademik lainnya']],
            ['Email', 'email', 'email', true, '[email]'],
            ['Uraikan kendala', 'kendala', 'textarea', true, '[Kendala]'],
        ],
    ],
    'saran-pengaduan' => [
        'judul' => 'Saran & Pengaduan',
        'ringkas' => 'Sampaikan masukan atau pengaduan secara rahasia.',
        'judul_form' => 'Kotak Saran & Pengaduan',
        'deskripsi' => 'Identitas Anda dijaga kerahasiaannya.',
        'tombol' => 'Kirim saran',
        'kolom' => [
            ['Nama (opsional)', 'nama', 'text', false, '[Nama]'],
            ['Status', 'status', 'select', false, ['Mahasiswa', 'Dosen', 'Tenaga kependidikan', 'Alumni', 'Umum']],
            ['Kategori', 'kategori', 'select', true, ['Saran', 'Pengaduan', 'Apresiasi']],
            ['Email (opsional)', 'email', 'email', false, '[email]'],
            ['Isi saran / pengaduan', 'isi', 'textarea', true, '[Tulis di sini]'],
        ],
    ],
];
