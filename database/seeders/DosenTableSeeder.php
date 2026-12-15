<?php

namespace Database\Seeders;

class DosenTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('dosen', array (
            0 => 
            array (
                'id' => 2,
                'user_id' => 7,
                'nidn' => '0022039002',
                'nip' => NULL,
                'nama' => 'Siti Rahma',
                'gelar_depan' => NULL,
                'gelar_belakang' => 'M.T.',
                'jenis_kelamin' => NULL,
                'status_kepegawaian' => 'tetap',
                'sertifikasi_dosen' => false,
                'email' => 'siti.rahma@prodi.example.ac.id',
                'no_telepon' => NULL,
                'kelompok_keahlian_id' => 2,
                'bidang_keahlian' => 'Pembelajaran mesin, analitik data',
                'biografi' => NULL,
                'foto_id' => 2,
                'sinta_id' => '6023456',
                'scopus_id' => '00000',
                'url_sinta' => NULL,
                'url_scopus' => NULL,
                'google_scholar' => NULL,
                'orcid' => NULL,
                'garuda_id' => NULL,
                'aktif' => true,
                'tampil_publik' => true,
                'tampil_email' => false,
                'dibuat_oleh' => 1,
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-01 05:36:54.095877+07',
            ),
            1 => 
            array (
                'id' => 1,
                'user_id' => 8,
                'nidn' => '0011028801',
                'nip' => NULL,
                'nama' => 'Budi Santoso',
                'gelar_depan' => 'Dr.',
                'gelar_belakang' => 'M.Kom.',
                'jenis_kelamin' => NULL,
                'status_kepegawaian' => 'tetap',
                'sertifikasi_dosen' => false,
                'email' => 'budi.santoso@prodi.example.ac.id',
                'no_telepon' => NULL,
                'kelompok_keahlian_id' => 1,
                'bidang_keahlian' => 'Rekayasa perangkat lunak, arsitektur sistem',
                'biografi' => NULL,
                'foto_id' => 1,
                'sinta_id' => '601234598',
                'scopus_id' => '57200000001',
                'url_sinta' => 'https://sinta.kemdiktisaintek.go.id/authors/profile/601234598',
                'url_scopus' => 'https://www.scopus.com/authid/detail.uri?authorId=57200000001',
                'google_scholar' => NULL,
                'orcid' => NULL,
                'garuda_id' => NULL,
                'aktif' => true,
                'tampil_publik' => true,
                'tampil_email' => false,
                'dibuat_oleh' => 1,
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-02 08:23:43.192211+07',
            ),
            2 => 
            array (
                'id' => 7,
                'user_id' => NULL,
                'nidn' => '0111019603',
                'nip' => NULL,
                'nama' => 'Ranty Deviana Siahaan',
                'gelar_depan' => NULL,
                'gelar_belakang' => 'S.Kom., M.Eng.',
                'jenis_kelamin' => 'P',
                'status_kepegawaian' => 'tetap',
                'sertifikasi_dosen' => false,
                'email' => 'ranty.siahaan@del.ac.id',
                'no_telepon' => NULL,
                'kelompok_keahlian_id' => 1,
                'bidang_keahlian' => 'Human-Centered AI, Adaptive Digital Learning Systems, Software Engineering, Human-Computer Interaction',
                'biografi' => 'Dosen dan peneliti Informatika dengan keahlian software engineering, human-computer interaction, dan kecerdasan buatan terapan. Aktif dalam supervisi riset mahasiswa, penerbitan karya ilmiah, dan inovasi teknologi pendidikan.

Pengalaman Kerja & Jabatan Struktural:
• 2023 – sekarang: Ketua Program Studi S1 Informatika, Institut Teknologi Del
• 2023 – sekarang: Sekretaris Kelompok Keahlian Software Engineering, FTIE, IT Del
• Agu 2023 – sekarang: Dosen dan Peneliti, Institut Teknologi Del
• Sep 2018 – Jun 2021: Teaching Assistant, Institut Teknologi Del
• 2017: Front-end Developer, GVM Networks',
                'foto_id' => 13,
                'sinta_id' => '6891719',
                'scopus_id' => '58126289100',
                'url_sinta' => 'https://sinta.kemdiktisaintek.go.id/authors/profile/6891719',
                'url_scopus' => 'https://www.scopus.com/authid/detail.uri?authorId=58126289100',
                'google_scholar' => 'https://scholar.google.com/citations?user=CD7Wx6IAAAAJ',
                'orcid' => '0000-0002-2410-4221',
                'garuda_id' => NULL,
                'aktif' => true,
                'tampil_publik' => true,
                'tampil_email' => false,
                'dibuat_oleh' => NULL,
                'created_at' => '2026-12-06 22:34:38.592508+07',
                'updated_at' => '2026-12-13 14:08:39.174789+07',
            ),
            3 => 
            array (
                'id' => 8,
                'user_id' => NULL,
                'nidn' => '0117027901',
                'nip' => NULL,
                'nama' => 'Arlinta Christy Barus',
                'gelar_depan' => 'Dr.',
                'gelar_belakang' => 'ST., M.InfoTech.',
                'jenis_kelamin' => 'P',
                'status_kepegawaian' => 'tetap',
                'sertifikasi_dosen' => false,
                'email' => 'arlinta@del.ac.id',
                'no_telepon' => NULL,
                'kelompok_keahlian_id' => 1,
                'bidang_keahlian' => NULL,
                'biografi' => NULL,
                'foto_id' => 17,
                'sinta_id' => NULL,
                'scopus_id' => NULL,
                'url_sinta' => NULL,
                'url_scopus' => NULL,
                'google_scholar' => NULL,
                'orcid' => NULL,
                'garuda_id' => NULL,
                'aktif' => true,
                'tampil_publik' => true,
                'tampil_email' => false,
                'dibuat_oleh' => NULL,
                'created_at' => '2026-12-13 11:58:06.34945+07',
                'updated_at' => '2026-12-13 14:08:39.571785+07',
            ),
            4 => 
            array (
                'id' => 9,
                'user_id' => NULL,
                'nidn' => '0927028002',
                'nip' => NULL,
                'nama' => 'Arie Satia Dharma',
                'gelar_depan' => NULL,
                'gelar_belakang' => 'S.T., M.Kom.',
                'jenis_kelamin' => 'L',
                'status_kepegawaian' => 'tetap',
                'sertifikasi_dosen' => false,
                'email' => 'ariesatia@del.ac.id',
                'no_telepon' => NULL,
                'kelompok_keahlian_id' => 2,
                'bidang_keahlian' => 'Kecerdasan Buatan, Pembelajaran Mesin, Logika Informatika, Pengembangan Aplikasi Berbasis Web & Platform Khusus',
                'biografi' => NULL,
                'foto_id' => 16,
                'sinta_id' => '6127565',
                'scopus_id' => '57209451123',
                'url_sinta' => 'https://sinta.kemdiktisaintek.go.id/authors/profile/6127565',
                'url_scopus' => 'https://www.scopus.com/authid/detail.uri?authorId=57209451123',
                'google_scholar' => NULL,
                'orcid' => NULL,
                'garuda_id' => NULL,
                'aktif' => true,
                'tampil_publik' => true,
                'tampil_email' => false,
                'dibuat_oleh' => NULL,
                'created_at' => '2026-12-13 12:03:27.596078+07',
                'updated_at' => '2026-12-13 14:08:40.081882+07',
            ),
            5 => 
            array (
                'id' => 10,
                'user_id' => NULL,
                'nidn' => '0119098101',
                'nip' => NULL,
                'nama' => 'Anthon Roberto Tampubolon',
                'gelar_depan' => NULL,
                'gelar_belakang' => 'S.Kom., M.T.',
                'jenis_kelamin' => 'L',
                'status_kepegawaian' => 'tetap',
                'sertifikasi_dosen' => false,
                'email' => 'anthon.roberto@del.ac.id',
                'no_telepon' => NULL,
                'kelompok_keahlian_id' => 2,
                'bidang_keahlian' => NULL,
                'biografi' => NULL,
                'foto_id' => 15,
                'sinta_id' => NULL,
                'scopus_id' => NULL,
                'url_sinta' => NULL,
                'url_scopus' => NULL,
                'google_scholar' => NULL,
                'orcid' => NULL,
                'garuda_id' => NULL,
                'aktif' => true,
                'tampil_publik' => true,
                'tampil_email' => false,
                'dibuat_oleh' => NULL,
                'created_at' => '2026-12-13 12:03:29.829783+07',
                'updated_at' => '2026-12-13 14:08:40.544837+07',
            ),
            6 => 
            array (
                'id' => 11,
                'user_id' => NULL,
                'nidn' => '0121097601',
                'nip' => NULL,
                'nama' => 'Yaya Setiyadi',
                'gelar_depan' => 'Dr.',
                'gelar_belakang' => 'S.Si., M.T.',
                'jenis_kelamin' => 'L',
                'status_kepegawaian' => 'tetap',
                'sertifikasi_dosen' => false,
                'email' => 'yaya@del.ac.id',
                'no_telepon' => NULL,
                'kelompok_keahlian_id' => 2,
                'bidang_keahlian' => NULL,
                'biografi' => NULL,
                'foto_id' => 19,
                'sinta_id' => NULL,
                'scopus_id' => NULL,
                'url_sinta' => NULL,
                'url_scopus' => NULL,
                'google_scholar' => NULL,
                'orcid' => NULL,
                'garuda_id' => NULL,
                'aktif' => true,
                'tampil_publik' => true,
                'tampil_email' => false,
                'dibuat_oleh' => NULL,
                'created_at' => '2026-12-13 12:07:38.696358+07',
                'updated_at' => '2026-12-13 14:09:50.876368+07',
            ),
            7 => 
            array (
                'id' => 12,
                'user_id' => NULL,
                'nidn' => '0116047301',
                'nip' => NULL,
                'nama' => 'Johannes Harungguan Sianipar',
                'gelar_depan' => 'Dr.',
                'gelar_belakang' => 'S.T., M.T.',
                'jenis_kelamin' => 'L',
                'status_kepegawaian' => 'tetap',
                'sertifikasi_dosen' => false,
                'email' => 'johannes@del.ac.id',
                'no_telepon' => NULL,
                'kelompok_keahlian_id' => 3,
                'bidang_keahlian' => 'Virtual Laboratory for Cyber Security e-Learning, Distributed System & Cloud Computing, Security in Cloud Computing, Machine Learning in Cyber Security',
                'biografi' => 'Pengalaman Kerja:
• 2000 – 2002: Instructor of Cisco Networking Academy at ITB
• 2002 – 2013: Lecturer at Institut Teknologi Del (IT Del), Indonesia
• 2002 – 2007: Network Administrator in IT Del
• 2004 – 2007: Head of Computer Engineering Department
• 2011 – 2012: Vice Director of General Administration and Resources at IT Del
• 2013 – 2019: Ph.D. Student at Hasso Plattner Institute

Pelatihan & Sertifikasi Profesional:
• 2001: Cisco Networking Academy Program
• 2002: CCNA, CCDA Certified

Keahlian Profesional:
• Programming Languages: Java, Python, C, Groovy, HTML, JavaScript
• Operating Systems: Windows Server, Linux CentOS & Ubuntu
• Networking & Services: TCP/IP, Wireless LAN, LAN, ATM, Frame Relay, ISDN, RIP, DNS, DHCP, Active Directory, NGINX, NFS, SNMP, NAS
• Hardware: Cisco Catalyst, Cisco Router, Firewall (Cisco PIX, MikroTik, Fortigate), MikroTik Router, Fiber Optic',
                    'foto_id' => 18,
                    'sinta_id' => NULL,
                    'scopus_id' => NULL,
                    'url_sinta' => NULL,
                    'url_scopus' => NULL,
                    'google_scholar' => NULL,
                    'orcid' => NULL,
                    'garuda_id' => NULL,
                    'aktif' => true,
                    'tampil_publik' => true,
                    'tampil_email' => false,
                    'dibuat_oleh' => NULL,
                    'created_at' => '2026-12-13 12:07:39.000302+07',
                    'updated_at' => '2026-12-13 14:08:07.040463+07',
                ),
                8 => 
                array (
                    'id' => 15,
                    'user_id' => NULL,
                    'nidn' => '0118097802',
                    'nip' => NULL,
                    'nama' => 'Lit Malem Ginting',
                    'gelar_depan' => NULL,
                    'gelar_belakang' => 'S.Si., M.T.',
                    'jenis_kelamin' => NULL,
                    'status_kepegawaian' => 'tetap',
                    'sertifikasi_dosen' => false,
                    'email' => 'litmalem.ginting@del.ac.id',
                    'no_telepon' => NULL,
                    'kelompok_keahlian_id' => 3,
                    'bidang_keahlian' => NULL,
                    'biografi' => NULL,
                    'foto_id' => 14,
                    'sinta_id' => NULL,
                    'scopus_id' => NULL,
                    'url_sinta' => NULL,
                    'url_scopus' => NULL,
                    'google_scholar' => NULL,
                    'orcid' => NULL,
                    'garuda_id' => NULL,
                    'aktif' => true,
                    'tampil_publik' => true,
                    'tampil_email' => false,
                    'dibuat_oleh' => NULL,
                    'created_at' => '2026-12-13 12:32:01.172044+07',
                    'updated_at' => '2026-12-13 14:08:40.902379+07',
                ),
                9 => 
                array (
                    'id' => 13,
                    'user_id' => NULL,
                    'nidn' => '0110049302',
                    'nip' => NULL,
                    'nama' => 'Jaya Santoso',
                    'gelar_depan' => NULL,
                    'gelar_belakang' => 'S.Si., M.Si.',
                    'jenis_kelamin' => 'L',
                    'status_kepegawaian' => 'tetap',
                    'sertifikasi_dosen' => false,
                    'email' => 'jaya.santoso@del.ac.id',
                    'no_telepon' => NULL,
                    'kelompok_keahlian_id' => 2,
                    'bidang_keahlian' => 'Graph Analytics and Context-aware Recommender System, Data Science, Applied Mathematics',
                    'biografi' => 'Pengalaman Kerja:
• 2024 – sekarang: Dosen | Asisten Ahli, Institut Teknologi Del

Minat Penelitian:
• Graph Analytics and Context-aware Recommender System
• Data Science
• Applied Mathematics',
                    'foto_id' => NULL,
                    'sinta_id' => '6900520',
                    'scopus_id' => '57201687435',
                    'url_sinta' => 'https://sinta.kemdiktisaintek.go.id/authors/profile/6900520',
                    'url_scopus' => 'https://www.scopus.com/authid/detail.uri?authorId=57201687435',
                    'google_scholar' => 'https://scholar.google.com/citations?user=xWR55VwAAAAJ',
                    'orcid' => '0009-0001-7329-3137',
                    'garuda_id' => NULL,
                    'aktif' => true,
                    'tampil_publik' => true,
                    'tampil_email' => false,
                    'dibuat_oleh' => NULL,
                    'created_at' => '2026-12-13 12:20:27.943759+07',
                    'updated_at' => '2026-12-13 14:10:17.72754+07',
                ),
                10 => 
                array (
                    'id' => 14,
                    'user_id' => NULL,
                    'nidn' => '0124069301',
                    'nip' => NULL,
                    'nama' => 'Herimanto',
                    'gelar_depan' => NULL,
                    'gelar_belakang' => 'S.Kom., M.T.',
                    'jenis_kelamin' => 'L',
                    'status_kepegawaian' => 'tetap',
                    'sertifikasi_dosen' => false,
                    'email' => 'herimanto.pardede@del.ac.id',
                    'no_telepon' => NULL,
                    'kelompok_keahlian_id' => 1,
                'bidang_keahlian' => 'Efficient and Deployable Machine Learning Systems, Software Engineering for Intelligent Systems, Human-Centered Artificial Intelligence (AI + HCI)',
                    'biografi' => 'Pengalaman Kerja:
• 2022 – sekarang: Dosen (Junior Lecturer), Institut Teknologi Del
• 2016 – 2022: Computer Laboratory Technician, Politeknik Negeri Medan

Proyek Riset Aktif:
• LLM-Based Agricultural Assistant for the Lake Toba Region (Qwen3 + RAG)
• Optimization of Lightweight CNN Models for Mobile Deployment (structured pruning + quantization)
• HonestTestV2: Resource-Efficient Digital Examination System
• Campus AI Agent for Academic & Administrative Automation – PUSLIT AI

Supervisi Tugas Akhir:
• 2025–2026: 4 kelompok (10 mahasiswa)
• 2024–2025: 6 kelompok (15 mahasiswa)
• 2023–2024: 7 kelompok (13 mahasiswa)
• 2022–2023: 6 kelompok (12 mahasiswa)',
                        'foto_id' => NULL,
                        'sinta_id' => '6847715',
                        'scopus_id' => '57217872933',
                        'url_sinta' => 'https://sinta.kemdiktisaintek.go.id/authors/profile/6847715',
                        'url_scopus' => 'https://www.scopus.com/authid/detail.uri?authorId=57217872933',
                        'google_scholar' => 'https://scholar.google.com/citations?user=waQkmkcAAAAJ',
                        'orcid' => '0009-0003-7400-9999',
                        'garuda_id' => NULL,
                        'aktif' => true,
                        'tampil_publik' => true,
                        'tampil_email' => false,
                        'dibuat_oleh' => NULL,
                        'created_at' => '2026-12-13 12:20:29.635454+07',
                        'updated_at' => '2026-12-13 14:08:40.732168+07',
                    ),
                ));
        
        
    }
}