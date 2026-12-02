<?php

/*
 * Data dosen untuk halaman publik (sementara, sebelum diambil dari tabel `dosen`).
 * - 'daftar'  : kartu di /dosen. 'slug' terisi = punya halaman /dosen/{slug};
 *               slug null = memakai halaman contoh /dosen/detail.
 * - 'profil'  : isi halaman detail per slug. Kunci yang tidak diisi memakai teks contoh.
 * - 'contoh'  : isi halaman contoh /dosen/detail (template untuk dosen yang belum diisi).
 */

$contoh = [
    'inisial' => 'D1',
    'nama' => '[Nama Dosen 1, S.Kom., M.Kom., Ph.D.]',
    'nama_pendek' => '[Nama Dosen 1]',
    'subjudul' => 'Lektor Kepala · KK AI & Sains Data',
    'info' => [
        ['NIDN', '[xxxxxxxxxx]', true],
        ['NIP/NIK', '[xxxxxxxx]', true],
        ['Email', '[nama]@[kampus].ac.id', false],
        ['Ruang', '[Gedung, ruang]', false],
        ['Konsultasi', '[Hari, jam]', false],
        ['Serdos', '[Ya, tahun]', false],
    ],
    'tautan' => ['SINTA' => '#', 'Google Scholar' => '#', 'Scopus' => '#', 'ORCID' => '#'],
    'metrik' => [['[xx]', 'h-index'], ['[xxx]', 'Sitasi'], ['[xxx]', 'Skor SINTA']],
    'sumber_metrik' => null,
    'ringkasan' => '[Biografi singkat dosen: fokus riset, pengalaman industri, dan minat pengajaran.]',
    'minat_riset' => null,
    'pendidikan' => [
        ['S3', '[Ilmu Komputer]', '[Universitas] · [tahun]'],
        ['S2', '[Informatika]', '[Universitas] · [tahun]'],
        ['S1', '[Teknik Informatika]', '[Universitas] · [tahun]'],
    ],
    'jabatan_judul' => 'Riwayat Jabatan Fungsional',
    'jabatan' => null,
    'jabatan_teks' => 'Asisten Ahli ([tahun]) → Lektor ([tahun]) → Lektor Kepala ([tahun])',
];

return [
    'contoh' => $contoh,

    // [slug, inisial, kk (filter), label KK, nama, jabatan · pendidikan, baris id, keahlian]
    'daftar' => [
        ['romasi-sibarani', 'RG', 'ai', 'AI & Sains Data', 'Romasi Gohanna Sibarani, S.Kom., M.Eng.', 'Dosen · S2', 'SINTA ID 7001535', 'Applied AI, rekayasa perangkat lunak'],
        ['ranty-siahaan', 'RS', 'rpl', 'Rekayasa Perangkat Lunak', 'Ranty Deviana Siahaan, S.Kom., M.Eng.', 'Asisten Ahli · S2 · Ketua Prodi', 'SINTA ID 6891719', 'Human-centered AI, HCI, gamifikasi adaptif'],
        [null, 'D3', 'jarkom', 'Jaringan & Keamanan', '[Nama Dosen 3, gelar]', 'Lektor · S3', 'NIDN [xxxxxxxxxx]', 'Keamanan jaringan, forensik'],
        [null, 'D4', 'iot', 'Sistem Cerdas & IoT', '[Nama Dosen 4, gelar]', 'Asisten Ahli · S2', 'NIDN [xxxxxxxxxx]', 'Embedded system, robotika'],
        [null, 'D5', 'ai', 'AI & Sains Data', '[Nama Dosen 5, gelar]', 'Asisten Ahli · S2', 'NIDN [xxxxxxxxxx]', 'Computer vision'],
        [null, 'D6', 'rpl', 'Rekayasa Perangkat Lunak', '[Nama Dosen 6, gelar]', 'Lektor Kepala · S3', 'NIDN [xxxxxxxxxx]', 'Interaksi manusia & komputer'],
        [null, 'D7', 'jarkom', 'Jaringan & Keamanan', '[Nama Dosen 7, gelar]', 'Asisten Ahli · S2', 'NIDN [xxxxxxxxxx]', 'Cloud computing'],
        [null, 'D8', 'iot', 'Sistem Cerdas & IoT', '[Nama Dosen 8, gelar]', 'Lektor · S3', 'NIDN [xxxxxxxxxx]', 'Sistem tertanam, sensor'],
    ],

    'profil' => [
        'ranty-siahaan' => [
            'inisial' => 'RS',
            'nama' => 'Ranty Deviana Siahaan, S.Kom., M.Eng.',
            'nama_pendek' => 'Ranty Deviana Siahaan',
            'subjudul' => 'Asisten Ahli · Ketua Program Studi S1 Informatika · KK Rekayasa Perangkat Lunak',
            'info' => [
                ['Jabatan', 'Ketua Program Studi S1 Informatika', false],
                ['Jabatan fungsional', 'Asisten Ahli (sejak 1 Des 2024)', false],
                ['Email', 'ranty.siahaan@del.ac.id', false],
                ['Unit', 'Fakultas Informatika dan Teknik Elektro', false],
                ['SINTA ID', '6891719', true],
                ['Scopus ID', '58126289100', true],
            ],
            'metrik' => [['4', 'h-index (Scholar)'], ['34', 'Sitasi (Scholar)'], ['830', 'Skor SINTA']],
            'sumber_metrik' => 'Sumber metrik: profil SINTA & Google Scholar, September 2026.',
            'ringkasan' => 'Dosen dan peneliti Informatika yang bekerja di irisan rekayasa perangkat lunak, interaksi manusia–komputer, dan kecerdasan buatan terapan. Penelitiannya merancang dan menguji sistem pembelajaran cerdas: aplikasi gamifikasi berbasis N-EGM, gamifikasi adaptif berbasis preferensi (LeveLearn), serta kerangka evaluasi e-learning untuk SMA. Menulis 14 publikasi ilmiah, memimpin hibah penelitian nasional dan internal, serta menjadi Dosen Teladan Institut Teknologi Del 2026.',
            'minat_riset' => 'Human-Centered AI untuk sistem pembelajaran adaptif · AI untuk pendidikan rekayasa perangkat lunak · Interaksi Manusia–Komputer (gamifikasi adaptif, agen edukasi berbasis LLM, evaluasi usability/UX, computer vision untuk aksara Batak Toba).',
            'pendidikan' => [
                ['S2', 'M.Eng., Human-Centered Software Engineering — Cum Laude', 'Universitas Gadjah Mada · 2021–2023 · Beasiswa penuh Yayasan Del'],
                ['S1', 'S.Kom., Informatika', 'Institut Teknologi Del · 2014–2018'],
            ],
            'jabatan_judul' => 'Riwayat Jabatan',
            'jabatan' => [
                ['Ketua Program Studi S1 Informatika', 'Institut Teknologi Del · sekarang'],
                ['Sekretaris Gugus Bidang Kajian Software Engineering', 'FITE IT Del · sekarang'],
                ['Dosen & Peneliti — Asisten Ahli', 'Institut Teknologi Del · Agu 2023–sekarang (Asisten Ahli sejak 1 Des 2024; usulan Lektor 300 tahun 2026)'],
                ['Asisten Dosen', 'Institut Teknologi Del · Sep 2018–Jun 2021'],
                ['Front-End Developer', 'GVM Networks · 2017'],
            ],
        ],
        'romasi-sibarani' => [
            'inisial' => 'RG',
            'nama' => 'Romasi Gohanna Sibarani, S.Kom., M.Eng.',
            'nama_pendek' => 'Romasi Gohanna Sibarani',
            'subjudul' => 'Dosen · KK AI & Sains Data',
            'info' => [
                ['Jabatan fungsional', '[Jabatan fungsional]', false],
                ['Email', '[nama]@del.ac.id', false],
                ['Unit', 'Fakultas Informatika dan Teknik Elektro', false],
                ['SINTA ID', '7001535', true],
            ],
            'ringkasan' => '[Biografi singkat: fokus riset Applied AI dan rekayasa perangkat lunak, pengalaman, dan minat pengajaran.]',
            'pendidikan' => [
                ['S2', '[M.Eng., program studi]', '[Universitas] · [tahun]'],
                ['S1', '[S.Kom., program studi]', '[Universitas] · [tahun]'],
            ],
        ],
    ],
];
