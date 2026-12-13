<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Data dosen asli Prodi S1 Informatika IT Del (dari CV yang diberikan pemilik data).
 *
 *   php artisan db:seed --class=DosenInformatikaSeeder
 *
 *  - Aman dijalankan berulang: dicocokkan lewat NIDN (diperbarui, tidak digandakan).
 *  - Dosen yang NIDN-nya belum diisi DILEWATI (NIDN wajib 10 digit; tidak ada di CV/SINTA -> cek PDDikti).
 *  - Hanya data profil yang dibutuhkan website. Nomor HP, alamat, dan data pribadi lain TIDAK disimpan.
 *  - Dosen contoh (seed bawaan) tidak diubah.
 *  - Setelah ini: Admin > SINTA & Scopus > tombol SINTA untuk mengambil skor & publikasi lewat RuangAPI.
 */
class DosenInformatikaSeeder extends Seeder
{
    /** Isi NIDN (10 digit) sebelum menjalankan seeder. */
    private const DOSEN = [
        [
            'nidn' => '0111019603',
            'nama' => 'Ranty Deviana Siahaan',
            'gelar_depan' => null,
            'gelar_belakang' => 'S.Kom., M.Eng.',
            'email' => 'ranty.siahaan@del.ac.id',
            'bidang_keahlian' => 'Human-Centered AI, Adaptive Digital Learning Systems, Software Engineering, Human-Computer Interaction',
            'sinta_id' => '6891719',
            'scopus_id' => '58126289100',
            'orcid' => '0000-0002-2410-4221',
            'google_scholar' => 'https://scholar.google.com/citations?user=CD7Wx6IAAAAJ',
        ],
        [
            'nidn' => '',   // TODO: isi NIDN (10 digit) — cek pddikti.kemdiktisaintek.go.id
            'nama' => 'Romasi Gohanna Sibarani',
            'gelar_depan' => null,
            'gelar_belakang' => 'S.Kom., M.Eng.',
            'email' => 'romasi.sibarani@del.ac.id',
            'bidang_keahlian' => 'Applied Artificial Intelligence, Software Engineering',
            'sinta_id' => '7001535',
            'scopus_id' => '60422292600',   // dari CV; awalan 60 tidak lazim untuk ID penulis Scopus -> sebaiknya dicek
            'orcid' => '0009-0009-3348-253X',
            'google_scholar' => 'https://scholar.google.com/citations?user=zv13akkAAAAJ',
        ],
        [
            'nidn' => '0117027901',
            'nama' => 'Arlinta Christy Barus',
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'ST., M.InfoTech.',
            'jenis_kelamin' => 'P',
            'email' => 'arlinta@del.ac.id',
            'bidang_keahlian' => null,
            'sinta_id' => null,
            'scopus_id' => null,
            'orcid' => null,
            'google_scholar' => null,
            'jabatan_fungsional' => [
                'jabatan' => 'Lektor Kepala',
                'tmt' => '2002-11-29',
            ],
            'pendidikan' => [
                [
                    'jenjang' => 'S1',
                    'institusi' => 'Institut Teknologi Bandung',
                    'program_studi' => 'Teknik Informatika',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 1998,
                    'tahun_lulus' => 2002,
                ],
                [
                    'jenjang' => 'S2',
                    'institusi' => 'University of Wollongong, Australia',
                    'program_studi' => 'Information and Communication',
                    'negara' => 'Australia',
                    'tahun_masuk' => 2002,
                    'tahun_lulus' => 2004,
                ],
                [
                    'jenjang' => 'S3',
                    'institusi' => 'Swinburne University of Technology',
                    'program_studi' => 'Information and Communication Technology',
                    'negara' => 'Australia',
                    'tahun_masuk' => 2006,
                    'tahun_lulus' => 2010,
                ],
            ],
        ],
        [
            'nidn' => '0927028002',
            'nama' => 'Arie Satia Dharma',
            'gelar_depan' => null,
            'gelar_belakang' => 'S.T., M.Kom.',
            'jenis_kelamin' => 'L',
            'email' => 'ariesatia@del.ac.id',
            'bidang_keahlian' => 'Kecerdasan Buatan, Pembelajaran Mesin, Logika Informatika, Pengembangan Aplikasi Berbasis Web & Platform Khusus',
            'sinta_id' => '6127565',
            'scopus_id' => '57209451123',
            'orcid' => null,
            'google_scholar' => null,
            'jabatan_fungsional' => [
                'jabatan' => 'Lektor',
                'tmt' => '2013-09-19',
            ],
            'pendidikan' => [
                [
                    'jenjang' => 'S1',
                    'institusi' => 'Universitas Kristen Maranatha',
                    'program_studi' => 'Teknik Elektro',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 2001,
                    'tahun_lulus' => 2005,
                    'judul_tugas_akhir' => 'Studi Tentang Akses Gateway (AG) Sebagai Interworking Function Antara Media Gateway Controller (MGC) dan Akses Network (AN)',
                ],
                [
                    'jenjang' => 'S2',
                    'institusi' => 'Universitas Sumatera Utara',
                    'program_studi' => 'Teknik Informatika',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 2011,
                    'tahun_lulus' => 2014,
                    'judul_tugas_akhir' => 'Performance Algoritma Naive Bayes Menggunakan Metode Selection Bayesian Classifier (SBC)',
                ],
            ],
            'publikasi' => [
                ['judul' => 'Comparison Feature Extraction using ANN on Smoker Prediction', 'jenis' => 'jurnal', 'nama_media' => 'JURTEKSI', 'tahun' => 2024],
                ['judul' => 'Comparison of ResNet-50 and CNN for Fruit Image Classification', 'jenis' => 'jurnal', 'nama_media' => 'Sinkron', 'tahun' => 2023],
                ['judul' => 'Comparison of Feature Extraction Methods on Sentiment Analysis with SVM in Hotel Reviews', 'jenis' => 'jurnal', 'nama_media' => 'Sinkron', 'tahun' => 2022],
                ['judul' => 'Penerapan Model Pembelajaran dengan Reinforcement Learning Menggunakan Simulator Carla', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal Media Informatika Budidarma', 'tahun' => 2021],
                ['judul' => 'Drug Stock Prediction at Balige HKBP Hospital Using ANFIS', 'jenis' => 'jurnal', 'nama_media' => 'Sinkron', 'tahun' => 2020],
                ['judul' => 'Perbandingan Algoritma Naive Bayes, Id3, dan Tan pada Klasifikasi SMS Spam', 'jenis' => 'jurnal', 'nama_media' => 'JME', 'tahun' => 2019],
                ['judul' => 'User Personalization with KNN for Recommender System', 'jenis' => 'jurnal', 'nama_media' => 'Sinkron', 'tahun' => 2019],
                ['judul' => 'Comparative of YOLO and SSD-MobileNet in Detecting Damaged Roads', 'jenis' => 'prosiding', 'nama_media' => 'SEMNASTIK 2024 (UMI Medan)', 'tahun' => 2024],
                ['judul' => 'Predictions using SVM with PSO for Candidates PKH', 'jenis' => 'prosiding', 'nama_media' => 'SEMNASTIK 2023 (UMM Malang)', 'tahun' => 2023],
                ['judul' => 'Face Recognition with Edge Detection and LBP Feature Extraction', 'jenis' => 'prosiding', 'nama_media' => 'ICoSNIKOM 2022 (IT Del Toba)', 'penerbit' => 'IEEE', 'tahun' => 2022],
                ['judul' => 'Analisis Perbandingan Algoritma PSO dan Kelelawar dalam Mengoptimasi Parameter ARIMA', 'jenis' => 'prosiding', 'nama_media' => 'CITEE (UGM, Online)', 'tahun' => 2020],
                ['judul' => 'Dynamic Partitioning and Additional Branch Coverage for Test Case Selection', 'jenis' => 'prosiding', 'nama_media' => 'Recent Advancement Intl. Conf. (UPH Medan)', 'tahun' => 2017],
            ],
            'penelitian' => [
                ['judul' => 'Pengembangan Metode Deteksi Objek Menggunakan RCNN dan Scaling RPN', 'skema' => 'internal', 'sumber_dana' => 'LPPM IT Del', 'tahun' => 2024],
                ['judul' => 'Pengembangan Metode Pengenalan Wajah Menggunakan Jaringan Syaraf Tiruan', 'skema' => 'internal', 'sumber_dana' => 'LPPM IT Del', 'tahun' => 2023],
                ['judul' => 'Motifs Classification of Ulos Batak Toba and Karo Using CNN', 'skema' => 'hibah_nasional', 'sumber_dana' => 'Matching Fund Kedaireka', 'tahun' => 2021],
                ['judul' => 'Pengenalan Objek Pada Sebuah Citra Menggunakan Machine Learning', 'skema' => 'mandiri', 'sumber_dana' => 'Mandiri', 'tahun' => 2021],
                ['judul' => 'Personalisasi Sistem Rekomendasi Menggunakan Hybrid Collaboration Filtering', 'skema' => 'internal', 'sumber_dana' => 'Hibah Internal IT Del', 'tahun' => 2019],
            ],
            'pkm' => [
                ['judul' => 'Re-Engineering dan Pelatihan Website SMA Negeri 1 Balige', 'mitra' => 'SMA Negeri 1 Balige', 'lokasi' => 'Balige', 'sumber_dana' => 'LPPM IT Del', 'tahun' => 2024],
                ['judul' => 'Sosialisasi dan Penyuluhan Pengelolaan Website Desa Pardinggaran', 'mitra' => 'Pemerintah Desa Pardinggaran', 'lokasi' => 'Desa Pardinggaran', 'sumber_dana' => 'IT Del', 'tahun' => 2023],
                ['judul' => 'Development of Swadesain DiTenun x Kaldera Merchandise using Agile Scrum', 'mitra' => 'DiTenun x Kaldera', 'lokasi' => null, 'sumber_dana' => 'Matching Fund Kedaireka', 'tahun' => 2022],
                ['judul' => 'Pembinaan Pengguna Aplikasi DiTenun di Kabupaten Humbang Hasundutan', 'mitra' => 'Pengguna Aplikasi DiTenun', 'lokasi' => 'Kabupaten Humbang Hasundutan', 'sumber_dana' => 'DiTenun', 'tahun' => 2021],
                ['judul' => 'Pelatihan TIK bagi Aparatur Pemerintahan Desa Sigumpar Barat', 'mitra' => 'Pemerintahan Desa Sigumpar Barat', 'lokasi' => 'Desa Sigumpar Barat', 'sumber_dana' => 'Hibah Internal IT Del', 'tahun' => 2019],
                ['judul' => 'Pelatihan Pemanfaatan TIK bagi Perangkat Desa se-Kab. Toba Samosir', 'mitra' => 'Perangkat Desa se-Kab. Toba Samosir', 'lokasi' => 'Kabupaten Toba Samosir', 'sumber_dana' => 'Hibah Internal IT Del', 'tahun' => 2016],
            ],
            'hki' => [
                [
                    'judul' => 'Karyawan IT Del 10 Tahun – Institut Teknologi Del',
                    'jenis' => 'lainnya',
                    'nomor_pendaftaran' => 'PENGHARGAAN-ITDEL-10TH-2023',
                    'tahun' => 2023,
                ],
            ],
        ],
        [
            'nidn' => '0119098101',
            'nama' => 'Anthon Roberto Tampubolon',
            'gelar_depan' => null,
            'gelar_belakang' => 'S.Kom., M.T.',
            'jenis_kelamin' => 'L',
            'email' => 'anthon.roberto@del.ac.id',
            'bidang_keahlian' => null,
            'sinta_id' => null,
            'scopus_id' => null,
            'orcid' => null,
            'google_scholar' => null,
            'jabatan_fungsional' => [
                'jabatan' => 'Asisten Ahli',
                'tmt' => '2015-07-01',
            ],
            'pendidikan' => [
                [
                    'jenjang' => 'S1',
                    'institusi' => 'STIKOM UYELINDO KUPANG',
                    'program_studi' => 'Teknik Informatika',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 2005,
                    'tahun_lulus' => 2009,
                    'judul_tugas_akhir' => 'Sistem Pendukung keputusan dalam penerimaan siswa baru SMK Uyelindo Kupang',
                ],
                [
                    'jenjang' => 'S2',
                    'institusi' => 'Institut Teknologi Bandung',
                    'program_studi' => 'Teknologi Informasi',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 2010,
                    'tahun_lulus' => 2012,
                    'judul_tugas_akhir' => 'Enterprise Resourche Planning Pada Perusahaan Perkebunan',
                ],
            ],
            'publikasi' => [
                [
                    'judul' => 'Implementation of Sentiment Analysis on Twitter Using Naive Bayes Algorithm to Know the People Responses to the Debate of DKI Jakarta Governor Election',
                    'jenis' => 'prosiding',
                    'nama_media' => 'The 2017 3rd Recent Advancement in Informatics, Electrical and Electronics Engineering International Conference (RAIEIC)',
                    'tahun' => 2017,
                ],
            ],
        ],
    ];

    public function run(): void
    {
        $hasil = ['baru' => 0, 'diperbarui' => 0, 'dilewati' => 0];
        $kolomOpsional = [
            'bidang_keahlian',
            'sinta_id',
            'scopus_id',
            'url_sinta',
            'url_scopus',
            'orcid',
            'google_scholar',
            'jenis_kelamin',
        ];
        $adminId = DB::table('users')
            ->join('roles', 'roles.id', '=', 'users.role_id')
            ->whereIn('roles.kode', ['super_admin', 'admin'])
            ->orderByRaw("CASE WHEN roles.kode = 'super_admin' THEN 0 ELSE 1 END")
            ->value('users.id')
            ?? DB::table('users')->orderBy('id')->value('id');

        foreach (self::DOSEN as $d) {
            if (!preg_match('/^\d{10}$/', (string) $d['nidn'])) {
                $this->command?->warn("Dilewati {$d['nama']}: NIDN belum diisi / bukan 10 digit.");
                $hasil['dilewati']++;
                continue;
            }

            // jangan menimpa dosen lain: email/SINTA ID sama tapi NIDN berbeda -> laporkan
            $bentrok = DB::table('dosen')
                ->where('nidn', '<>', $d['nidn'])
                ->where(function ($q) use ($d): void {
                    $q->whereRaw('lower(email) = ?', [Str::lower($d['email'])]);
                    if (filled($d['sinta_id'] ?? null)) {
                        $q->orWhere('sinta_id', $d['sinta_id']);
                    }
                })
                ->value('nama');
            if ($bentrok) {
                $this->command?->warn("Dilewati {$d['nama']}: email/SINTA ID sudah dipakai dosen \"{$bentrok}\" dengan NIDN lain. Periksa di Data Dosen.");
                $hasil['dilewati']++;
                continue;
            }

            $jabatanFungsional = $d['jabatan_fungsional'] ?? null;
            $pendidikan = $d['pendidikan'] ?? [];
            $publikasi = $d['publikasi'] ?? [];
            $penelitian = $d['penelitian'] ?? [];
            $pkm = $d['pkm'] ?? [];
            $hki = $d['hki'] ?? [];
            $waktu = now();

            $data = [
                'nama' => $d['nama'],
                'gelar_depan' => $d['gelar_depan'] ?? null,
                'gelar_belakang' => $d['gelar_belakang'] ?? null,
                'jenis_kelamin' => $d['jenis_kelamin'] ?? null,
                'email' => $d['email'],
                'bidang_keahlian' => $d['bidang_keahlian'] ?? null,
                'sinta_id' => $d['sinta_id'] ?? null,
                'scopus_id' => $d['scopus_id'] ?? null,
                'orcid' => $d['orcid'] ?? null,
                'google_scholar' => $d['google_scholar'] ?? null,
                'url_sinta' => filled($d['sinta_id'] ?? null)
                    ? "https://sinta.kemdiktisaintek.go.id/authors/profile/{$d['sinta_id']}"
                    : null,
                'url_scopus' => filled($d['scopus_id'] ?? null)
                    ? "https://www.scopus.com/authid/detail.uri?authorId={$d['scopus_id']}"
                    : null,
                'updated_at' => $waktu,
            ];

            DB::transaction(function () use (
                $d,
                $data,
                $kolomOpsional,
                $jabatanFungsional,
                $pendidikan,
                $publikasi,
                $penelitian,
                $pkm,
                $hki,
                $adminId,
                $waktu,
                &$hasil,
            ): void {
                $dosenId = DB::table('dosen')->where('nidn', $d['nidn'])->value('id');

                if ($dosenId) {
                    $dataUpdate = array_filter(
                        $data,
                        fn (mixed $nilai, string $kolom): bool => !in_array($kolom, $kolomOpsional, true) || $nilai !== null,
                        ARRAY_FILTER_USE_BOTH,
                    );
                    DB::table('dosen')->where('id', $dosenId)->update($dataUpdate);
                    $hasil['diperbarui']++;
                } else {
                    $dosenId = DB::table('dosen')->insertGetId($data + [
                        'nidn' => $d['nidn'],
                        'status_kepegawaian' => 'tetap',
                        'aktif' => true,
                        'tampil_publik' => true,
                        'tampil_email' => false,
                    ]);
                    $hasil['baru']++;
                }

                if (is_array($jabatanFungsional) && filled($jabatanFungsional['jabatan'] ?? null) && filled($jabatanFungsional['tmt'] ?? null)) {
                    DB::table('riwayat_jabatan_fungsional')->upsert(
                        [[
                            'dosen_id' => $dosenId,
                            'jabatan' => $jabatanFungsional['jabatan'],
                            'tmt' => $jabatanFungsional['tmt'],
                            'updated_at' => $waktu,
                        ]],
                        ['dosen_id', 'jabatan'],
                        ['tmt', 'updated_at'],
                    );
                }

                if ($pendidikan !== []) {
                    $barisPendidikan = array_map(fn (array $p): array => [
                        'dosen_id' => $dosenId,
                        'jenjang' => $p['jenjang'],
                        'program_studi' => $p['program_studi'],
                        'institusi' => $p['institusi'],
                        'negara' => $p['negara'] ?? 'Indonesia',
                        'tahun_masuk' => $p['tahun_masuk'] ?? null,
                        'tahun_lulus' => $p['tahun_lulus'],
                        'judul_tugas_akhir' => $p['judul_tugas_akhir'] ?? null,
                        'updated_at' => $waktu,
                    ], $pendidikan);

                    DB::table('riwayat_pendidikan_dosen')->upsert(
                        $barisPendidikan,
                        ['dosen_id', 'jenjang', 'program_studi', 'institusi'],
                        ['negara', 'tahun_masuk', 'tahun_lulus', 'judul_tugas_akhir', 'updated_at'],
                    );
                }

                if (!$adminId && ($publikasi !== [] || $penelitian !== [] || $pkm !== [] || $hki !== [])) {
                    $this->command?->warn("Melewati rekam jejak {$d['nama']}: belum ada akun di tabel users.");
                    return;
                }

                foreach ($publikasi as $pub) {
                    $barisPub = [
                        'jenis' => $pub['jenis'],
                        'nama_media' => $pub['nama_media'],
                        'penerbit' => $pub['penerbit'] ?? null,
                        'status' => 'disetujui',
                        'diverifikasi_oleh' => $adminId,
                        'diverifikasi_pada' => $waktu,
                        'updated_at' => $waktu,
                    ];
                    $idAda = DB::table('publikasi')
                        ->where('dosen_id', $dosenId)
                        ->whereRaw('lower(judul) = ?', [Str::lower($pub['judul'])])
                        ->where('tahun', $pub['tahun'])
                        ->value('id');

                    if ($idAda) {
                        DB::table('publikasi')->where('id', $idAda)->update($barisPub);
                    } else {
                        DB::table('publikasi')->insert($barisPub + [
                            'dosen_id' => $dosenId,
                            'judul' => $pub['judul'],
                            'tahun' => $pub['tahun'],
                            'indeksasi' => 'tidak_terindeks',
                            'sumber' => 'manual',
                            'dibuat_oleh' => $adminId,
                        ]);
                    }
                }

                foreach ($penelitian as $pen) {
                    $barisPen = [
                        'skema' => $pen['skema'],
                        'sumber_dana' => $pen['sumber_dana'] ?? null,
                        'status' => 'disetujui',
                        'diverifikasi_oleh' => $adminId,
                        'diverifikasi_pada' => $waktu,
                        'updated_at' => $waktu,
                    ];
                    $idAda = DB::table('penelitian')
                        ->where('dosen_id', $dosenId)
                        ->whereRaw('lower(judul) = ?', [Str::lower($pen['judul'])])
                        ->where('tahun', $pen['tahun'])
                        ->value('id');

                    if ($idAda) {
                        DB::table('penelitian')->where('id', $idAda)->update($barisPen);
                    } else {
                        DB::table('penelitian')->insert($barisPen + [
                            'dosen_id' => $dosenId,
                            'judul' => $pen['judul'],
                            'tahun' => $pen['tahun'],
                            'peran' => 'ketua',
                            'dibuat_oleh' => $adminId,
                        ]);
                    }
                }

                foreach ($pkm as $keg) {
                    $barisPkm = [
                        'mitra' => $keg['mitra'] ?? null,
                        'lokasi' => $keg['lokasi'] ?? null,
                        'sumber_dana' => $keg['sumber_dana'] ?? null,
                        'status' => 'disetujui',
                        'diverifikasi_oleh' => $adminId,
                        'diverifikasi_pada' => $waktu,
                        'updated_at' => $waktu,
                    ];
                    $idAda = DB::table('pkm')
                        ->where('dosen_id', $dosenId)
                        ->whereRaw('lower(judul) = ?', [Str::lower($keg['judul'])])
                        ->where('tahun', $keg['tahun'])
                        ->value('id');

                    if ($idAda) {
                        DB::table('pkm')->where('id', $idAda)->update($barisPkm);
                    } else {
                        DB::table('pkm')->insert($barisPkm + [
                            'dosen_id' => $dosenId,
                            'judul' => $keg['judul'],
                            'tahun' => $keg['tahun'],
                            'peran' => 'ketua',
                            'dibuat_oleh' => $adminId,
                        ]);
                    }
                }

                if ($hki !== []) {
                    $barisHki = array_map(fn (array $item): array => [
                        'dosen_id' => $dosenId,
                        'judul' => $item['judul'],
                        'jenis' => $item['jenis'],
                        'nomor_pendaftaran' => $item['nomor_pendaftaran'],
                        'tahun' => $item['tahun'],
                        'tahap' => 'terdaftar',
                        'status' => 'disetujui',
                        'diverifikasi_oleh' => $adminId,
                        'diverifikasi_pada' => $waktu,
                        'dibuat_oleh' => $adminId,
                        'updated_at' => $waktu,
                    ], $hki);

                    DB::table('hki')->upsert(
                        $barisHki,
                        ['dosen_id', 'jenis', 'nomor_pendaftaran'],
                        ['judul', 'tahun', 'tahap', 'status', 'diverifikasi_oleh', 'diverifikasi_pada', 'updated_at'],
                    );
                }
            });
        }

        $this->command?->info("Dosen Informatika: {$hasil['baru']} baru, {$hasil['diperbarui']} diperbarui, {$hasil['dilewati']} dilewati.");
    }
}
