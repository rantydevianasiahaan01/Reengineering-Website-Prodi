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
            'jenis_kelamin' => 'P',
            'email' => 'ranty.siahaan@del.ac.id',
            'bidang_keahlian' => 'Human-Centered AI, Adaptive Digital Learning Systems, Software Engineering, Human-Computer Interaction',
            'biografi' => "Dosen dan peneliti Informatika dengan keahlian software engineering, human-computer interaction, dan kecerdasan buatan terapan. Aktif dalam supervisi riset mahasiswa, penerbitan karya ilmiah, dan inovasi teknologi pendidikan.\n\nPengalaman Kerja & Jabatan Struktural:\n• 2023 – sekarang: Ketua Program Studi S1 Informatika, Institut Teknologi Del\n• 2023 – sekarang: Sekretaris Kelompok Keahlian Software Engineering, FTIE, IT Del\n• Agu 2023 – sekarang: Dosen dan Peneliti, Institut Teknologi Del\n• Sep 2018 – Jun 2021: Teaching Assistant, Institut Teknologi Del\n• 2017: Front-end Developer, GVM Networks",
            'sinta_id' => '6891719',
            'scopus_id' => '58126289100',
            'orcid' => '0000-0002-2410-4221',
            'google_scholar' => 'https://scholar.google.com/citations?user=CD7Wx6IAAAAJ',
            'jabatan_fungsional' => [
                'jabatan' => 'Asisten Ahli',
                'tmt' => '2023-08-16',
            ],
            'pendidikan' => [
                [
                    'jenjang' => 'S1',
                    'institusi' => 'Institut Teknologi Del',
                    'program_studi' => 'Informatika',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 2014,
                    'tahun_lulus' => 2018,
                    'judul_tugas_akhir' => 'Performance Evaluation of a Deep Learning Based Personal Recommender System Using Sentiment Analysis and Time-Series Adaptive Learning',
                ],
                [
                    'jenjang' => 'S2',
                    'institusi' => 'Universitas Gadjah Mada',
                    'program_studi' => 'Teknologi Informasi (bidang ilmu: Human-centered Software Engineering)',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 2021,
                    'tahun_lulus' => 2023,
                    'judul_tugas_akhir' => 'Heuristics Evaluation of Moodle E-Learning Using Specialized Educational Usability Indicators',
                ],
            ],
            'publikasi' => [
                ['judul' => 'Enhancing Mobile Library App User Experience Using HCD and Usability Metrics', 'jenis' => 'jurnal', 'nama_media' => 'Journal of Information Systems and Informatics', 'indeksasi' => 'sinta_3', 'tahun' => 2025],
                ['judul' => 'YOLOv8-based detection and BFS-based word tracing for Batak Toba script recognition', 'jenis' => 'jurnal', 'nama_media' => 'IJEECS', 'indeksasi' => 'scopus', 'kuartil' => 'Q3', 'tahun' => 2025],
                ['judul' => 'Enhancing real-time herbal plant detection with YOLOv8', 'jenis' => 'jurnal', 'nama_media' => 'Journal of Information Systems and Informatics', 'indeksasi' => 'sinta_3', 'tahun' => 2024],
                ['judul' => 'Equivalence partitioning and cognitive walkthrough testing on the training prama website', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal Mantik', 'indeksasi' => 'sinta_4', 'tahun' => 2025],
                ['judul' => 'Sistem Pakar Diagnosis Penyakit Kulit Menggunakan Forward Chaining dengan Python', 'jenis' => 'jurnal', 'nama_media' => 'JITET', 'indeksasi' => 'sinta_5', 'tahun' => 2024],
            ],
            'penelitian' => [
                ['judul' => 'Adaptive Gamification pada Aplikasi Levelearn', 'skema' => 'internal', 'sumber_dana' => 'Hibah Internal PDP', 'jumlah_dana' => 10000000, 'tahun' => 2026],
                ['judul' => 'Sistem Pelaporan dan Monitoring Pengangkutan Sampah Berbasis Agile Scrum', 'skema' => 'internal', 'sumber_dana' => 'Hibah Internal PDP', 'jumlah_dana' => 10000000, 'tahun' => 2026],
                ['judul' => 'Open-Ended Q&A Generation System Using Ensemble LLMs', 'skema' => 'internal', 'sumber_dana' => 'Hibah Internal PDP', 'jumlah_dana' => 10000000, 'tahun' => 2025],
                ['judul' => 'Pengembangan dan Validasi Kerangka Evaluasi Aplikasi E-Learning untuk SMA', 'skema' => 'hibah_nasional', 'sumber_dana' => 'Hibah BIMA PDP', 'jumlah_dana' => 38610000, 'tahun' => 2025],
                ['judul' => 'Pengembangan Aplikasi Pembelajaran Pemrograman Mobile dengan Gamifikasi N-EGM', 'skema' => 'internal', 'sumber_dana' => 'Hibah Internal PDP', 'jumlah_dana' => 10000000, 'tahun' => 2025],
                ['judul' => 'Pengembangan Metode Deteksi Objek Menggunakan RCNN dan Scaling RPN', 'skema' => 'internal', 'sumber_dana' => 'Hibah Internal PDUPT', 'jumlah_dana' => 17500000, 'tahun' => 2024],
                ['judul' => 'Analisis dan Pembangunan Pengenalan Aksara Batak Berbasis Mobile (YOLOv7)', 'skema' => 'internal', 'sumber_dana' => 'Hibah Internal PDP', 'jumlah_dana' => 9787872, 'tahun' => 2024],
                ['judul' => 'Pengenalan Tanaman Herbal Menggunakan Algoritma YOLO', 'skema' => 'internal', 'sumber_dana' => 'Hibah Internal PDP', 'jumlah_dana' => 9520000, 'tahun' => 2024],
            ],
            'hki' => [
                ['judul' => 'Dosen Role Model Terbaik FTIE IT Del', 'jenis' => 'lainnya', 'nomor_pendaftaran' => 'PENGHARGAAN-FTIE-2025', 'tahun' => 2025, 'tahap' => 'terdaftar'],
                ['judul' => 'Penerima BIMA Grant – Penelitian Dosen Pemula', 'jenis' => 'lainnya', 'nomor_pendaftaran' => 'PENGHARGAAN-BIMA-2025', 'tahun' => 2025, 'tahap' => 'terdaftar'],
                ['judul' => 'Penghargaan Studi Lanjut Tepat Waktu – Yayasan Del', 'jenis' => 'lainnya', 'nomor_pendaftaran' => 'PENGHARGAAN-YDEL-2023', 'tahun' => 2023, 'tahap' => 'terdaftar'],
                ['judul' => 'Beasiswa Penuh Program Magister – Yayasan Del (2021–2023)', 'jenis' => 'lainnya', 'nomor_pendaftaran' => 'PENGHARGAAN-BEASISWA-2021', 'tahun' => 2021, 'tahap' => 'terdaftar'],
                ['judul' => 'Anggota APTIKOM (2023–sekarang)', 'jenis' => 'lainnya', 'nomor_pendaftaran' => 'ANGGOTA-APTIKOM-2023', 'tahun' => 2023, 'tahap' => 'terdaftar'],
                ['judul' => 'Kecerdasan Buatan', 'jenis' => 'hak_cipta', 'nomor_pendaftaran' => 'HKI-KB-2024', 'tahun' => 2024, 'tahap' => 'terdaftar'],
                ['judul' => 'Computational Thinking', 'jenis' => 'hak_cipta', 'nomor_pendaftaran' => 'HKI-CT-2026', 'tahun' => 2026, 'tahap' => 'terdaftar'],
                ['judul' => 'Metode Penelitian', 'jenis' => 'hak_cipta', 'nomor_pendaftaran' => 'HKI-MP-ONGOING', 'tahun' => 2026, 'tahap' => 'permohonan'],
                ['judul' => 'Dasar Komputer', 'jenis' => 'hak_cipta', 'nomor_pendaftaran' => 'HKI-DK-ONGOING', 'tahun' => 2026, 'tahap' => 'permohonan'],
            ],
        ],
        [
            'nidn' => '',   // TODO: isi NIDN (10 digit) — cek pddikti.kemdiktisaintek.go.id
            'nama' => 'Romasi Gohanna Sibarani',
            'gelar_depan' => null,
            'gelar_belakang' => 'S.Kom., M.Eng.',
            'jenis_kelamin' => 'P',
            'email' => 'romasi.sibarani@del.ac.id',
            'bidang_keahlian' => 'Applied Artificial Intelligence, Software Engineering',
            'sinta_id' => '7001535',
            'scopus_id' => '60422292600',   // dari CV; awalan 60 tidak lazim untuk ID penulis Scopus -> sebaiknya dicek
            'orcid' => '0009-0009-3348-253X',
            'google_scholar' => 'https://scholar.google.com/citations?user=zv13akkAAAAJ',
            'jabatan_fungsional' => [
                'jabatan' => 'Tenaga Pengajar',
                'tmt' => '2026-02-19',
            ],
            'pendidikan' => [
                [
                    'jenjang' => 'S1',
                    'institusi' => 'Institut Teknologi Del',
                    'program_studi' => 'Teknik Informatika',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 2014,
                    'tahun_lulus' => 2018,
                ],
                [
                    'jenjang' => 'S2',
                    'institusi' => 'Universitas Gadjah Mada',
                    'program_studi' => 'Teknologi Informasi',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 2024,
                    'tahun_lulus' => 2026,
                ],
            ],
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
        [
            'nidn' => '0121097601',
            'nama' => 'Yaya Setiyadi',
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'S.Si., M.T.',
            'jenis_kelamin' => 'L',
            'email' => 'yaya@del.ac.id',
            'bidang_keahlian' => null,
            'sinta_id' => null,
            'scopus_id' => null,
            'orcid' => null,
            'google_scholar' => null,
            'jabatan_fungsional' => [
                'jabatan' => 'Asisten Ahli',
                'tmt' => '2002-12-02',
            ],
            'pendidikan' => [
                [
                    'jenjang' => 'S1',
                    'institusi' => 'Institut Teknologi Bandung',
                    'program_studi' => 'Matematika',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 1995,
                    'tahun_lulus' => 2000,
                ],
                [
                    'jenjang' => 'S2',
                    'institusi' => 'Institut Teknologi Bandung',
                    'program_studi' => 'Informatika',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 2009,
                    'tahun_lulus' => 2011,
                ],
                [
                    'jenjang' => 'S3',
                    'institusi' => 'Institut Teknologi Bandung',
                    'program_studi' => '-',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 2021,
                    'tahun_lulus' => 2026,
                    'judul_tugas_akhir' => 'Strategi Pembobotan Hibrida untuk Optimasi Multi-Objektif pada Generative Adversarial Networks',
                ],
            ],
        ],
        [
            'nidn' => '0116047301',
            'nama' => 'Johannes Harungguan Sianipar',
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'S.T., M.T.',
            'jenis_kelamin' => 'L',
            'email' => 'johannes@del.ac.id',
            'bidang_keahlian' => 'Virtual Laboratory for Cyber Security e-Learning, Distributed System & Cloud Computing, Security in Cloud Computing, Machine Learning in Cyber Security',
            'biografi' => "Pengalaman Kerja:\n• 2000 – 2002: Instructor of Cisco Networking Academy at ITB\n• 2002 – 2013: Lecturer at Institut Teknologi Del (IT Del), Indonesia\n• 2002 – 2007: Network Administrator in IT Del\n• 2004 – 2007: Head of Computer Engineering Department\n• 2011 – 2012: Vice Director of General Administration and Resources at IT Del\n• 2013 – 2019: Ph.D. Student at Hasso Plattner Institute\n\nPelatihan & Sertifikasi Profesional:\n• 2001: Cisco Networking Academy Program\n• 2002: CCNA, CCDA Certified\n\nKeahlian Profesional:\n• Programming Languages: Java, Python, C, Groovy, HTML, JavaScript\n• Operating Systems: Windows Server, Linux CentOS & Ubuntu\n• Networking & Services: TCP/IP, Wireless LAN, LAN, ATM, Frame Relay, ISDN, RIP, DNS, DHCP, Active Directory, NGINX, NFS, SNMP, NAS\n• Hardware: Cisco Catalyst, Cisco Router, Firewall (Cisco PIX, MikroTik, Fortigate), MikroTik Router, Fiber Optic",
            'sinta_id' => null,
            'scopus_id' => null,
            'orcid' => null,
            'google_scholar' => null,
            'riwayat_jabatan' => [
                ['jabatan' => 'Asisten Ahli', 'tmt' => '2004-01-01'],
                ['jabatan' => 'Lektor', 'tmt' => '2012-01-01'],
            ],
            'pendidikan' => [
                [
                    'jenjang' => 'S1',
                    'institusi' => 'STT Telkom (Telkom University)',
                    'program_studi' => 'Teknik Elektro (Faculty of Telecommunication Engineering)',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 1993,
                    'tahun_lulus' => 2000,
                    'judul_tugas_akhir' => 'TDMA based MAC Protocol for ATM-PON',
                ],
                [
                    'jenjang' => 'S2',
                    'institusi' => 'Institut Teknologi Bandung',
                    'program_studi' => 'Teknik Informatika (Faculty of Informatics)',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 2007,
                    'tahun_lulus' => 2010,
                    'judul_tugas_akhir' => 'Log Analysis Application Development for User Access Control on Internet Proxy Server',
                ],
                [
                    'jenjang' => 'S3',
                    'institusi' => 'Hasso Plattner Institut, University of Potsdam, Germany',
                    'program_studi' => 'Systems Engineering',
                    'negara' => 'Germany',
                    'tahun_masuk' => 2013,
                    'tahun_lulus' => 2020,
                    'judul_tugas_akhir' => 'Towards Scalable & Secure Virtual Laboratory for Cybersecurity e-Learning',
                ],
            ],
            'publikasi' => [
                [
                    'judul' => 'Web Usage Mining Log Akses Proxy Server Untuk Pengelolaan Akses Internet',
                    'jenis' => 'prosiding',
                    'nama_media' => 'Proceeding SNEEMO 2011',
                    'penerbit' => 'Politeknik Manufaktur Astra Jakarta',
                    'tahun' => 2011,
                ],
                [
                    'judul' => 'Sistem Informasi Pelaporan Penggunaan Sumber Daya Jaringan di Politeknik Informatika Del',
                    'jenis' => 'prosiding',
                    'nama_media' => 'Proceeding SNEEMO 2011',
                    'penerbit' => 'Politeknik Manufaktur Astra Jakarta',
                    'tahun' => 2011,
                ],
                [
                    'judul' => 'Construction of Agent-Based Trust in Cloud Infrastructure',
                    'jenis' => 'prosiding',
                    'nama_media' => 'Proceedings of the 2014 IEEE/ACM 7th International Conference on Utility and Cloud Computing',
                    'penerbit' => 'IEEE Computer Society',
                    'halaman' => '941-946',
                    'anggota_lain' => 'Saleh, E., Meinel, C.',
                    'tahun' => 2014,
                ],
                [
                    'judul' => 'SecPlace: A Security-Aware Placement Model for Multi-tenant SaaS Environments',
                    'jenis' => 'prosiding',
                    'nama_media' => 'Proceedings of IEEE 11th Intl Conf on Autonomic and Trusted Computing',
                    'penerbit' => 'IEEE ACT',
                    'anggota_lain' => 'Saleh, E., Meinel, C.',
                    'tahun' => 2014,
                ],
                [
                    'judul' => 'A verification mechanism for cloud brokerage system',
                    'jenis' => 'prosiding',
                    'nama_media' => 'Proceedings of 2015 Second International Conference on Computer Science, Computer Engineering, and Social Media (CSCESM)',
                    'penerbit' => 'IEEE',
                    'halaman' => '143-148',
                    'anggota_lain' => 'Meinel, C.',
                    'tahun' => 2015,
                ],
                [
                    'judul' => 'A container-based virtual laboratory for internet security e-learning',
                    'jenis' => 'jurnal',
                    'nama_media' => 'International Journal of Learning and Teaching (IJLT)',
                    'volume' => '2',
                    'nomor' => '2',
                    'halaman' => '121-128',
                    'anggota_lain' => 'Willems, C., Meinel, C.',
                    'tahun' => 2016,
                ],
                [
                    'judul' => 'Crowdresourcing Virtual Laboratory Architecture On Hybrid Cloud',
                    'jenis' => 'prosiding',
                    'nama_media' => 'INTED2016 Proceedings, 10th International Technology, Education and Development Conference',
                    'penerbit' => 'IATED',
                    'halaman' => '2940-2949',
                    'anggota_lain' => 'Willems, C., Meinel, C.',
                    'tahun' => 2016,
                ],
                [
                    'judul' => 'Signed URL for an Isolated Web Server in a Virtual Laboratory',
                    'jenis' => 'prosiding',
                    'nama_media' => 'Proceedings of the 2017 9th International Conference on Education Technology and Computers',
                    'penerbit' => 'ACM',
                    'halaman' => '218-222',
                    'anggota_lain' => 'Willems, C., Meinel, C.',
                    'tahun' => 2017,
                ],
                [
                    'judul' => 'Team Placement in Crowd-Resourcing Virtual Laboratory for IT Security e-Learning',
                    'jenis' => 'prosiding',
                    'nama_media' => 'Proceedings of the 2017 International Conference on Cloud and Big Data Computing',
                    'penerbit' => 'ACM',
                    'halaman' => '60-66',
                    'anggota_lain' => 'Willems, C., Meinel, C.',
                    'tahun' => 2017,
                ],
                [
                    'judul' => 'Virtual Machine Integrity Verification in Crowd-Resourcing Virtual Laboratory',
                    'jenis' => 'prosiding',
                    'nama_media' => '2018 IEEE 11th Conference on Service-Oriented Computing and Applications (SOCA)',
                    'penerbit' => 'ACM',
                    'halaman' => '169-176',
                    'anggota_lain' => 'Willems, C., Meinel, C.',
                    'tahun' => 2018,
                ],
                [
                    'judul' => 'Moving Sensitive Data Against Live Memory Dumping, Spectre and Meltdown Attacks',
                    'jenis' => 'prosiding',
                    'nama_media' => '2018 26th International Conference on Systems Engineering (ICSEng)',
                    'penerbit' => 'IEEE',
                    'anggota_lain' => 'Sukmana, M., Meinel, C.',
                    'tahun' => 2018,
                ],
                [
                    'judul' => 'Virtual Machine Integration & Fault Recovery in Crowd-Resourcing Virtual Laboratory',
                    'jenis' => 'prosiding',
                    'nama_media' => 'Proceedings of the 2019 7th International Conference on Computer and Communications Management (ICCCM 2019)',
                    'penerbit' => 'ACM',
                    'halaman' => '224-230',
                    'anggota_lain' => 'Meinel, C.',
                    'tahun' => 2019,
                ],
            ],
        ],
        [
            'nidn' => '0110049302',
            'nama' => 'Jaya Santoso',
            'gelar_depan' => null,
            'gelar_belakang' => 'S.Si., M.Si.',
            'jenis_kelamin' => 'L',
            'email' => 'jaya.santoso@del.ac.id',
            'bidang_keahlian' => 'Graph Analytics and Context-aware Recommender System, Data Science, Applied Mathematics',
            'biografi' => "Pengalaman Kerja:\n• 2024 – sekarang: Dosen | Asisten Ahli, Institut Teknologi Del\n\nMinat Penelitian:\n• Graph Analytics and Context-aware Recommender System\n• Data Science\n• Applied Mathematics",
            'sinta_id' => '6900520',
            'scopus_id' => '57201687435',
            'orcid' => '0009-0001-7329-3137',
            'google_scholar' => 'https://scholar.google.com/citations?user=xWR55VwAAAAJ',
            'jabatan_fungsional' => [
                'jabatan' => 'Asisten Ahli',
                'tmt' => '2024-03-25',
            ],
            'pendidikan' => [
                [
                    'jenjang' => 'S2',
                    'institusi' => 'Institut Teknologi Sepuluh Nopember (ITS)',
                    'program_studi' => 'Graph / Matematika',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 2016,
                    'tahun_lulus' => 2018,
                    'judul_tugas_akhir' => 'The Metric Dimension and Partition Dimension of Cycle Book Graphs',
                ],
            ],
            'publikasi' => [
                ['judul' => 'A Composite Centrality Framework for Evacuation Planning in Meso-Scale Spatial Networks with Semi-Structured Connectivity', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal Terindeks Scopus Q3', 'indeksasi' => 'scopus', 'kuartil' => 'Q3', 'tahun' => 2026],
                ['judul' => 'Pengembangan Sistem Informasi Desa Berbasis Web untuk Monitoring Kependudukan dan Pertanian Desa', 'jenis' => 'jurnal', 'nama_media' => 'Amal Ilmiah', 'indeksasi' => 'sinta_3', 'tahun' => 2026],
                ['judul' => 'Fuzzy Based Evaluation of Digital Connectivity Across Countries Using Mamdani Fuzzy Inference System', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal Terindeks SINTA 3', 'indeksasi' => 'sinta_3', 'tahun' => 2026],
                ['judul' => 'Deteksi Plagiarisme Dokumen Tugas Menggunakan Algoritma Shingling dan MD5 Fingerprint', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal Terindeks SINTA 2', 'indeksasi' => 'sinta_2', 'tahun' => 2026],
                ['judul' => 'The Metric Dimension of Cycle Book Graphs Bcm,n Formed by a Common Path P2', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal Terindeks Scopus Q4', 'indeksasi' => 'scopus', 'kuartil' => 'Q4', 'tahun' => 2026],
                ['judul' => 'Analysis of High School Students’ Reasoning Ability in Solving Higher Order Thinking Skill Type Mathematics Problems', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal Terindeks SINTA 3', 'indeksasi' => 'sinta_3', 'tahun' => 2025],
                ['judul' => 'Redefining Academic Recruitment Using Fuzzy Tahani Logic: A Multi-Criteria Model for Calculus Teaching Assistants’ Selection', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal Terindeks SINTA 3', 'indeksasi' => 'sinta_3', 'tahun' => 2025],
                ['judul' => 'On the Chromatic Number of Cycle Books Graph', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal Terindeks SINTA 4', 'indeksasi' => 'sinta_4', 'tahun' => 2025],
                ['judul' => 'The Partition Dimension of Cycle Books Graph Bm,n with a Common Path P2', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal Terindeks Scopus Q4', 'indeksasi' => 'scopus', 'kuartil' => 'Q4', 'tahun' => 2025],
                ['judul' => 'Application of Tahani Fuzzy Logic in Participant Selection for ONMIPA PT: A Case Study at Institut Teknologi Del', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal Terindeks SINTA 3', 'indeksasi' => 'sinta_3', 'tahun' => 2025],
                ['judul' => 'Dari Sitoluama untuk Indonesia: Menumbuhkan Generasi Ilmuwan Melalui DMSC 2024', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal Terindeks SINTA 4', 'indeksasi' => 'sinta_4', 'tahun' => 2025],
            ],
            'buku' => [
                [
                    'judul' => 'Matematika Diskrit: Teori dan Konsep',
                    'penerbit' => 'Star Digital Publishing',
                    'tahun' => 2025,
                    'isbn' => '9786347265746',
                ],
            ],
            'penelitian' => [
                ['judul' => 'Analisis Titik Evakuasi dan Jalur Evakuasi Kampus dengan Pendekatan Algoritma Graph Centrality', 'skema' => 'internal', 'sumber_dana' => 'Hibah Internal', 'tahun' => 2025],
                ['judul' => 'Optimalisasi Deteksi Objek Berbasis Deep Learning Menggunakan Teknik Structured Pruning', 'skema' => 'internal', 'sumber_dana' => 'Hibah Internal', 'tahun' => 2025],
                ['judul' => 'Robot Klasifikasi dan Pemisahan Buah Jeruk Terinfestasi Bactrocera Dorsalis Berdasarkan Bintik Hitam Menggunakan Algoritma YOLOv5', 'skema' => 'internal', 'sumber_dana' => 'Hibah Internal', 'tahun' => 2026],
                ['judul' => 'Optimasi Hyperparameter YOLOv12 untuk Meningkatkan Akurasi Klasifikasi Tanaman Pangan pada Citra Berlatar Kompleks', 'skema' => 'internal', 'sumber_dana' => 'Hibah Internal', 'tahun' => 2026],
            ],
        ],
        [
            'nidn' => '0124069301',
            'nama' => 'Herimanto',
            'gelar_depan' => null,
            'gelar_belakang' => 'S.Kom., M.T.',
            'jenis_kelamin' => 'L',
            'email' => 'herimanto.pardede@del.ac.id',
            'bidang_keahlian' => 'Efficient and Deployable Machine Learning Systems, Software Engineering for Intelligent Systems, Human-Centered Artificial Intelligence (AI + HCI)',
            'biografi' => "Pengalaman Kerja:\n• 2022 – sekarang: Dosen (Junior Lecturer), Institut Teknologi Del\n• 2016 – 2022: Computer Laboratory Technician, Politeknik Negeri Medan\n\nProyek Riset Aktif:\n• LLM-Based Agricultural Assistant for the Lake Toba Region (Qwen3 + RAG)\n• Optimization of Lightweight CNN Models for Mobile Deployment (structured pruning + quantization)\n• HonestTestV2: Resource-Efficient Digital Examination System\n• Campus AI Agent for Academic & Administrative Automation – PUSLIT AI\n\nSupervisi Tugas Akhir:\n• 2025–2026: 4 kelompok (10 mahasiswa)\n• 2024–2025: 6 kelompok (15 mahasiswa)\n• 2023–2024: 7 kelompok (13 mahasiswa)\n• 2022–2023: 6 kelompok (12 mahasiswa)",
            'sinta_id' => '6847715',
            'scopus_id' => '57217872933',
            'orcid' => '0009-0003-7400-9999',
            'google_scholar' => 'https://scholar.google.com/citations?user=waQkmkcAAAAJ',
            'jabatan_fungsional' => [
                'jabatan' => 'Lektor',
                'tmt' => '2022-08-30',
            ],
            'pendidikan' => [
                [
                    'jenjang' => 'S1',
                    'institusi' => 'Universitas Sumatera Utara',
                    'program_studi' => 'Ilmu Komputer',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 2014,
                    'tahun_lulus' => 2017,
                    'judul_tugas_akhir' => 'Implementasi Algoritma Backtracking dalam Penyelesaian Permainan Puzzle Sudoku Berbasis Android',
                ],
                [
                    'jenjang' => 'S2',
                    'institusi' => 'Universitas Sumatera Utara',
                    'program_studi' => 'Teknik Informatika',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 2019,
                    'tahun_lulus' => 2021,
                    'judul_tugas_akhir' => 'Analisis Kinerja Algoritma Genetika pada Persoalan NP-Complete',
                ],
            ],
            'publikasi' => [
                ['judul' => 'Bayesian Hyperparameter Optimization of Lightweight CNNs for Facial Dermatological Classification', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal RESTI', 'indeksasi' => 'scopus', 'kuartil' => 'Q3', 'tahun' => 2026],
                ['judul' => 'Optimized CNN-NDRE Model for Detecting Diseased Regions in Potato Fields Using Drone Imagery', 'jenis' => 'jurnal', 'nama_media' => 'JOIV', 'indeksasi' => 'scopus', 'kuartil' => 'Q2', 'tahun' => 2026],
                ['judul' => 'Pengembangan Sistem Informasi Desa Berbasis Web untuk Monitoring Kependudukan', 'jenis' => 'jurnal', 'nama_media' => 'Amal Ilmiah', 'indeksasi' => 'sinta_3', 'tahun' => 2026],
                ['judul' => 'Performance Trade-off of Anchor-Based and Anchor-Free Faster R-CNN for Face Detection', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal Sinkron', 'indeksasi' => 'sinta_3', 'tahun' => 2026],
                ['judul' => 'HonesTest: Cross-Platform Offline Examination System with AI-Based Proctoring', 'jenis' => 'prosiding', 'nama_media' => 'GEnCITy 2025', 'penerbit' => 'IEEE', 'indeksasi' => 'scopus', 'tahun' => 2025],
                ['judul' => 'Performance Analysis of CNN and SVM for Text-Based Emotion Classification', 'jenis' => 'prosiding', 'nama_media' => 'ICoDSE 2025', 'penerbit' => 'IEEE', 'indeksasi' => 'scopus', 'tahun' => 2025],
                ['judul' => 'Development of Mobile-Based Batak Script Recognition Using YOLOv8', 'jenis' => 'jurnal', 'nama_media' => 'IJEECS', 'indeksasi' => 'scopus', 'kuartil' => 'Q3', 'tahun' => 2025],
                ['judul' => 'Enhancing Real-time Herbal Plant Detection with YOLOv8', 'jenis' => 'jurnal', 'nama_media' => 'Journal of Information Systems and Informatics', 'indeksasi' => 'sinta_3', 'tahun' => 2025],
                ['judul' => 'A Comparative Analysis of Content-Based Filtering and TF-IDF for Sports Recommendation', 'jenis' => 'jurnal', 'nama_media' => 'INNOVATICS', 'indeksasi' => 'sinta_3', 'tahun' => 2024],
                ['judul' => 'Performance Analysis of MobileNetV3 CNN for Facial Skin Disorder Classification', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal RESTI', 'indeksasi' => 'scopus', 'kuartil' => 'Q3', 'tahun' => 2024],
                ['judul' => 'Comparison of SVR and ANN in Predicting Student Registrants', 'jenis' => 'prosiding', 'nama_media' => 'ICoDSE 2023', 'penerbit' => 'IEEE', 'indeksasi' => 'scopus', 'tahun' => 2023],
                ['judul' => 'Perbandingan Matriks Loss Pada Model Deep Learning ResNet50 dan Xception', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal Media Informatika Budidarma', 'indeksasi' => 'sinta_3', 'tahun' => 2023],
            ],
            'penelitian' => [
                ['judul' => 'Sistem Desain Motif Ulos: Metaheuristik Multi-Objektif Berbasis LLM', 'skema' => 'hibah_nasional', 'sumber_dana' => 'BIMA Kemdiktisaintek', 'jumlah_dana' => 244000000, 'tahun' => 2026],
                ['judul' => 'Adaptive Gamification pada Aplikasi Levelearn', 'skema' => 'internal', 'sumber_dana' => 'LPPM IT Del', 'jumlah_dana' => 10000000, 'tahun' => 2026],
                ['judul' => 'Accelerating Mobile Facial Expression Detection via Structured Pruning & Quantization', 'skema' => 'internal', 'sumber_dana' => 'LPPM IT Del', 'jumlah_dana' => 10000000, 'tahun' => 2026],
                ['judul' => 'Sistem Desain Motif Ulos: Metaheuristik Multi-Objektif Berbasis LLM', 'skema' => 'hibah_nasional', 'sumber_dana' => 'BIMA Kemdiktisaintek', 'jumlah_dana' => 198000000, 'tahun' => 2025],
                ['judul' => 'Pengembangan Model CNN-NDRE untuk Deteksi Area Lahan Sakit pada Kentang via Drone', 'skema' => 'hibah_nasional', 'sumber_dana' => 'BIMA Kemdiktisaintek', 'jumlah_dana' => 98000000, 'tahun' => 2025],
                ['judul' => 'Optimalisasi Deteksi Objek Berbasis Deep Learning Menggunakan Structured Pruning', 'skema' => 'internal', 'sumber_dana' => 'LPPM IT Del', 'jumlah_dana' => 10000000, 'tahun' => 2025],
                ['judul' => 'Pengembangan Aplikasi Pembelajaran Pemrograman Mobile dengan Gamifikasi N-EGM', 'skema' => 'internal', 'sumber_dana' => 'LPPM IT Del', 'jumlah_dana' => 10000000, 'tahun' => 2025],
                ['judul' => 'Pengenalan Tanaman Herbal Menggunakan Algoritma YOLO', 'skema' => 'internal', 'sumber_dana' => 'LPPM IT Del', 'jumlah_dana' => 9500000, 'tahun' => 2024],
                ['judul' => 'Analisis dan Pembangunan Pengenalan Aksara Batak Berbasis Mobile (YOLOv7)', 'skema' => 'internal', 'sumber_dana' => 'LPPM IT Del', 'jumlah_dana' => 9700000, 'tahun' => 2024],
                ['judul' => 'Analisis Kinerja CNN MobileNetV3 untuk Klasifikasi Gangguan Kulit Wajah', 'skema' => 'internal', 'sumber_dana' => 'LPPM IT Del', 'jumlah_dana' => 9500000, 'tahun' => 2024],
            ],
        ],
        [
            'nidn' => '0118097802',
            'nama' => 'Lit Malem Ginting',
            'gelar_depan' => null,
            'gelar_belakang' => 'S.Si., M.T.',
            'jenis_kelamin' => null,
            'email' => 'litmalem.ginting@del.ac.id',
            'bidang_keahlian' => null,
            'sinta_id' => null,
            'scopus_id' => null,
            'orcid' => null,
            'google_scholar' => null,
            'jabatan_fungsional' => [
                'jabatan' => 'Asisten Ahli',
                'tmt' => '2014-01-07',
            ],
            'pendidikan' => [
                [
                    'jenjang' => 'S1',
                    'institusi' => 'Institut Teknologi Bandung',
                    'program_studi' => 'Fisika',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 1999,
                    'tahun_lulus' => 2005,
                    'judul_tugas_akhir' => 'Simulasi Reservoir Panas Bumi Fasa tunggal',
                ],
                [
                    'jenjang' => 'S2',
                    'institusi' => 'Institut Teknologi Bandung',
                    'program_studi' => 'Informatika',
                    'negara' => 'Indonesia',
                    'tahun_masuk' => 2010,
                    'tahun_lulus' => 2012,
                    'judul_tugas_akhir' => 'Optimasi Pendapatan Operator Telekomunikasi',
                ],
            ],
            'publikasi' => [
                [
                    'judul' => 'Kajian Algoritma Craig Raynold pada Kerumunan (Flocking)',
                    'jenis' => 'prosiding',
                    'nama_media' => 'Seminar Nasional Teknologi Informasi dan Komunikasi di Daerah Rural (SNaTIKRa) 2017',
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
            'biografi',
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

            $jabatanFungsional = $d['riwayat_jabatan'] ?? (isset($d['jabatan_fungsional']) ? [$d['jabatan_fungsional']] : []);
            $pendidikan = $d['pendidikan'] ?? [];
            $publikasi = $d['publikasi'] ?? [];
            $penelitian = $d['penelitian'] ?? [];
            $pkm = $d['pkm'] ?? [];
            $hki = $d['hki'] ?? [];
            $buku = $d['buku'] ?? [];
            $waktu = now();

            $data = [
                'nama' => $d['nama'],
                'gelar_depan' => $d['gelar_depan'] ?? null,
                'gelar_belakang' => $d['gelar_belakang'] ?? null,
                'jenis_kelamin' => $d['jenis_kelamin'] ?? null,
                'email' => $d['email'],
                'bidang_keahlian' => $d['bidang_keahlian'] ?? null,
                'biografi' => $d['biografi'] ?? null,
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
                $buku,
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

                $barisJafung = array_values(array_filter(
                    array_map(function (mixed $jf) use ($dosenId, $waktu): ?array {
                        if (!is_array($jf) || !filled($jf['jabatan'] ?? null) || !filled($jf['tmt'] ?? null)) {
                            return null;
                        }
                        return [
                            'dosen_id' => $dosenId,
                            'jabatan' => $jf['jabatan'],
                            'tmt' => $jf['tmt'],
                            'updated_at' => $waktu,
                        ];
                    }, $jabatanFungsional),
                ));
                if ($barisJafung !== []) {
                    DB::table('riwayat_jabatan_fungsional')->upsert(
                        $barisJafung,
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

                foreach ($buku as $bk) {
                    $barisBuku = [
                        'judul' => $bk['judul'],
                        'penerbit' => $bk['penerbit'],
                        'tahun' => $bk['tahun'],
                        'isbn' => $bk['isbn'] ?? null,
                        'tautan' => $bk['tautan'] ?? null,
                        'updated_at' => $waktu,
                    ];
                    $idBuku = filled($bk['isbn'] ?? null)
                        ? DB::table('buku')->where('dosen_id', $dosenId)->where('isbn', $bk['isbn'])->value('id')
                        : DB::table('buku')->where('dosen_id', $dosenId)
                            ->whereRaw('lower(judul) = ?', [Str::lower($bk['judul'])])
                            ->where('tahun', $bk['tahun'])
                            ->value('id');

                    if ($idBuku) {
                        DB::table('buku')->where('id', $idBuku)->update($barisBuku);
                    } else {
                        DB::table('buku')->insert($barisBuku + ['dosen_id' => $dosenId]);
                    }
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
                        'volume' => $pub['volume'] ?? null,
                        'nomor' => $pub['nomor'] ?? null,
                        'halaman' => $pub['halaman'] ?? null,
                        'indeksasi' => $pub['indeksasi'] ?? 'tidak_terindeks',
                        'kuartil' => $pub['kuartil'] ?? null,
                        'anggota_lain' => $pub['anggota_lain'] ?? null,
                        'status' => 'disetujui',
                        'diverifikasi_oleh' => $adminId,
                        'diverifikasi_pada' => $waktu,
                        'updated_at' => $waktu,
                    ];
                    $ada = DB::table('publikasi')
                        ->where('dosen_id', $dosenId)
                        ->whereRaw('lower(judul) = ?', [Str::lower($pub['judul'])])
                        ->where('tahun', $pub['tahun'])
                        ->first(['id', 'sumber']);

                    if ($ada) {
                        if ($ada->sumber !== 'manual') {
                            continue;
                        }
                        DB::table('publikasi')->where('id', $ada->id)->update($barisPub);
                    } else {
                        DB::table('publikasi')->insert($barisPub + [
                            'dosen_id' => $dosenId,
                            'judul' => $pub['judul'],
                            'tahun' => $pub['tahun'],
                            'sumber' => 'manual',
                            'dibuat_oleh' => $adminId,
                        ]);
                    }
                }

                foreach ($penelitian as $pen) {
                    $barisPen = [
                        'skema' => $pen['skema'],
                        'sumber_dana' => $pen['sumber_dana'] ?? null,
                        'jumlah_dana' => $pen['jumlah_dana'] ?? null,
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
                        'tahap' => $item['tahap'] ?? 'terdaftar',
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
