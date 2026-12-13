<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Riwayat pengajaran dosen Prodi S1 Informatika IT Del dari CIS.
 *
 *   php artisan db:seed --class=RiwayatPengajaranSeeder
 *
 *  - Aman dijalankan berulang (idempoten): mata kuliah baru di-insertOrIgnore (tidak menimpa
 *    mata kuliah kurikulum yang sudah ada), pengampu di-upsert berdasarkan
 *    (mata_kuliah_id, dosen_id, tahun_akademik, periode).
 *  - Baris CIS tanpa kode/nama mata kuliah (mis. "(not set)") dilewati.
 *  - Kelas paralel di semester & tahun ajaran yang sama digabungkan (koordinator = OR).
 */
class RiwayatPengajaranSeeder extends Seeder
{
    private const PERIODE = [
        1 => 'ganjil',
        2 => 'genap',
        3 => 'pendek',
    ];

    /**
     * Format per item: [kode, nama, role, tahun_ajaran, semester]
     *
     * @var array<string, list<array{0:string,1:string,2:string,3:int,4:int}>>
     */
    private const DATA = [
        // Dr. Arlinta Christy Barus, ST., M.InfoTech. (129 item valid; baris #114 "(not set)" dilewati)
        '0117027901' => [
            ['51M1104', 'Metodologi Riset, Etika Kecerdasan Buatan, dan Berpikir Sistem Kecerdasan Buatan', 'Koordinator', 2026, 1],
            ['11S2113', 'Pemrograman Berorientasi Objek (+P)', 'Lecturer', 2026, 1],
            ['11S3135', 'Pengujian dan Penjaminan Mutu Perangkat Lunak (+P)', 'Koordinator', 2026, 1],
            ['11S2215', 'Algoritma dan Struktur Data (+P)', 'Koordinator', 2025, 2],
            ['12S2201', 'Analisis dan Perancangan Sistem', 'Lecturer', 2025, 2],
            ['4232201', 'Pengujian dan Kualitas Perangkat Lunak', 'Lecturer', 2025, 2],
            ['11S3228', 'Proyek Perangkat Lunak (+P)', 'Koordinator', 2025, 2],
            ['11S1231', 'Rekayasa Perangkat Lunak', 'Koordinator', 2025, 2],
            ['4143201', 'UI/UX Design', 'Lecturer', 2025, 2],
            ['11S2113', 'Pemrograman Berorientasi Objek (+P)', 'Koordinator', 2025, 1],
            ['11S3135', 'Pengujian dan Penjaminan Mutu Perangkat Lunak (+P)', 'Koordinator', 2025, 1],
            ['11S4055', 'Pengujian Otomasi', 'Koordinator', 2025, 1],
            ['11S2215', 'Algoritma dan Struktur Data (+P)', 'Koordinator', 2024, 2],
            ['12S2201', 'Analisis dan Perancangan Sistem', 'Lecturer', 2024, 2],
            ['4232201', 'Pengujian dan Kualitas Perangkat Lunak', 'Lecturer', 2024, 2],
            ['11S3228', 'Proyek Perangkat Lunak (+P)', 'Koordinator', 2024, 2],
            ['11S1231', 'Rekayasa Perangkat Lunak', 'Koordinator', 2024, 2],
            ['4143201', 'UI/UX Design', 'Lecturer', 2024, 2],
            ['11S2113', 'Pemrograman Berorientasi Objek (+P)', 'Koordinator', 2024, 1],
            ['11S3135', 'Pengujian dan Penjaminan Mutu Perangkat Lunak (+P)', 'Koordinator', 2024, 1],
            ['11S4055', 'Pengujian Otomasi', 'Koordinator', 2024, 1],
            ['10S2102', 'Algoritma dan Struktur Data', 'Koordinator', 2023, 2],
            ['12S2201', 'Analisis dan Desain Sistem', 'Lecturer', 2023, 2],
            ['11S3208', 'Manajemen Proyek Perangkat Lunak', 'Koordinator', 2023, 2],
            ['11S1213', 'Rekayasa Perangkat Lunak', 'Koordinator', 2023, 2],
            ['11S3101', 'Analisis dan Perancangan Perangkat Lunak', 'Koordinator', 2023, 1],
            ['11S2110', 'Pemrograman Berorientasi Objek', 'Koordinator', 2023, 1],
            ['11S3112', 'Pengujian dan Penjaminan Mutu Perangkat Lunak', 'Koordinator', 2023, 1],
            ['11S1213', 'Rekayasa Perangkat Lunak', 'Koordinator', 2023, 1],
            ['10S2102', 'Algoritma dan Struktur Data', 'Lecturer', 2022, 2],
            ['12S2201', 'Analisis dan Desain Sistem', 'Lecturer', 2022, 2],
            ['11S3208', 'Manajemen Proyek Perangkat Lunak', 'Koordinator', 2022, 2],
            ['11S4025', 'Pembangunan Aplikasi Berbasis Service', 'Lecturer', 2022, 2],
            ['1132204', 'Pengujian dan Kualitas Perangkat Lunak', 'Lecturer', 2022, 2],
            ['11S1213', 'Rekayasa Perangkat Lunak', 'Koordinator', 2022, 2],
            ['1042102', 'Algoritma dan Struktur Data', 'Lecturer', 2022, 1],
            ['11S3101', 'Analisis dan Perancangan Perangkat Lunak', 'Koordinator', 2022, 1],
            ['11S2110', 'Pemrograman Berorientasi Objek', 'Lecturer', 2022, 1],
            ['11S3112', 'Pengujian dan Penjaminan Mutu Perangkat Lunak', 'Koordinator', 2022, 1],
            ['11S1213', 'Rekayasa Perangkat Lunak', 'Koordinator', 2022, 1],
            ['10S2102', 'Algoritma dan Struktur Data', 'Koordinator', 2021, 2],
            ['12S2201', 'Analisis dan Desain Sistem', 'Lecturer', 2021, 2],
            ['21S4203', 'Inovasi Model Bisnis', 'Lecturer', 2021, 2],
            ['11S3208', 'Manajemen Proyek Perangkat Lunak', 'Koordinator', 2021, 2],
            ['1132204', 'Pengujian dan Kualitas Perangkat Lunak', 'Koordinator', 2021, 2],
            ['11S1213', 'Rekayasa Perangkat Lunak', 'Lecturer', 2021, 2],
            ['KU41101', 'Pembentukan Karakter Del', 'Koordinator', 2021, 1],
            ['KUS1102', 'Pembentukan Karakter Del', 'Koordinator', 2021, 1],
            ['KU31102', 'Pembentukan Karakter Del', 'Koordinator', 2021, 1],
            ['11S4026', 'Pengembangan Aplikasi Platform Khusus', 'Koordinator', 2021, 1],
            ['11S3112', 'Pengujian dan Penjaminan Mutu Perangkat Lunak', 'Koordinator', 2021, 1],
            ['11S1213', 'Rekayasa Perangkat Lunak', 'Koordinator', 2021, 1],
            ['12S2201', 'Analisis dan Desain Sistem', 'Lecturer', 2020, 2],
            ['11S3208', 'Manajemen Proyek Perangkat Lunak', 'Koordinator', 2020, 2],
            ['11S1213', 'Rekayasa Perangkat Lunak', 'Lecturer', 2020, 2],
            ['KUS1102', 'Pembentukan Karakter Del', 'Lecturer', 2020, 1],
            ['KU41101', 'Pembentukan Karakter Del', 'Koordinator', 2020, 1],
            ['KU31102', 'Pembentukan Karakter Del', 'Lecturer', 2020, 1],
            ['11S3112', 'Pengujian dan Penjaminan Mutu Perangkat Lunak', 'Koordinator', 2020, 1],
            ['11S1213', 'Rekayasa Perangkat Lunak', 'Koordinator', 2020, 1],
            ['10S2101', 'Algoritma dan Struktur Data', 'Lecturer', 2019, 2],
            ['11S3208', 'Manajemen Proyek Perangkat Lunak', 'Koordinator', 2019, 2],
            ['11S4030', 'UI/UX Design', 'Lecturer', 2019, 2],
            ['KU41101', 'Pembentukan Karakter Del', 'Lecturer', 2019, 1],
            ['KU31102', 'Pembentukan Karakter Del', 'Lecturer', 2019, 1],
            ['KUS1102', 'Pembentukan Karakter Del', 'Lecturer', 2019, 1],
            ['11S3112', 'Pengujian dan Penjaminan Mutu Perangkat Lunak', 'Koordinator', 2019, 1],
            ['IFS1202', 'Dasar Rekayasa Perangkat Lunak', 'Lecturer', 2018, 2],
            ['IFS1202', 'Dasar Rekayasa Perangkat Lunak', 'Koordinator', 2018, 2],
            ['IFS3202', 'Manajemen Proyek Perangkat Lunak', 'Koordinator', 2018, 2],
            ['IFS3204', 'Socio-Informatika dan Profesionalisme', 'Lecturer', 2018, 2],
            ['ISS3204', 'Socio-Informatika dan Profesionalisme', 'Lecturer', 2018, 2],
            ['IF44103', 'Kualitas Perangkat Lunak', 'Koordinator', 2018, 1],
            ['IFS4026', 'Pengujian Perangkat Lunak', 'Koordinator', 2018, 1],
            ['IFS1202', 'Dasar Rekayasa Perangkat Lunak', 'Koordinator', 2017, 2],
            ['IFS3202', 'Manajemen Proyek Perangkat Lunak', 'Koordinator', 2017, 2],
            ['IF42204', 'Pengujian Perangkat Lunak', 'Koordinator', 2017, 2],
            ['IF32204', 'Pengujian Perangkat Lunak', 'Koordinator', 2017, 2],
            ['IF31290', 'Proyek Akhir Tahun I', 'Koordinator', 2017, 2],
            ['CE31290', 'Proyek Akhir Tahun I', 'Koordinator', 2017, 2],
            ['IF42290', 'Proyek Akhir Tahun II', 'Koordinator', 2017, 2],
            ['IF32290', 'Proyek Akhir Tahun II', 'Koordinator', 2017, 2],
            ['IFS3204', 'Socio-Informatika dan Profesionalisme', 'Koordinator', 2017, 2],
            ['ISS3204', 'Socio-Informatika dan Profesionalisme', 'Koordinator', 2017, 2],
            ['IF44103', 'Kualitas Perangkat Lunak', 'Koordinator', 2017, 1],
            ['IFS4026', 'Pengujian Perangkat Lunak', 'Koordinator', 2017, 1],
            ['IFS4101', 'Rekayasa Perangkat Lunak Spesifik Domain', 'Lecturer', 2017, 1],
            ['IFS3202', 'Manajemen Proyek Perangkat Lunak', 'Lecturer', 2016, 2],
            ['IFS3204', 'Socio-Informatika dan Profesionalisme', 'Koordinator', 2016, 2],
            ['ISS3204', 'Socio-Informatika dan Profesionalisme', 'Koordinator', 2016, 2],
            ['IF431315', 'Pengujian Perangkat Lunak', 'Lecturer', 2016, 1],
            ['IE331315', 'Pengujian Perangkat Lunak', 'Lecturer', 2016, 1],
            ['IF431315', 'Pengujian Perangkat Lunak', 'Lecturer', 2015, 1],
            ['IE331315', 'Pengujian Perangkat Lunak', 'Lecturer', 2015, 1],
            ['IF430323', 'Otomata', 'Lecturer', 2014, 2],
            ['IF431322', 'Proyek Akhir Tahun III', 'Koordinator', 2014, 2],
            ['KUS1101', 'Pembentukan Karakter Del', 'Lecturer', 2014, 1],
            ['IF431315', 'Pengujian Perangkat Lunak', 'Lecturer', 2014, 1],
            ['IE331315', 'Pengujian Perangkat Lunak', 'Lecturer', 2014, 1],
            ['IF421325', 'Analisis Kebutuhan Perangkat Lunak', 'Koordinator', 2013, 2],
            ['IE321325', 'Analisis Kebutuhan Perangkat Lunak', 'Koordinator', 2013, 2],
            ['IE31312', 'Topik Khusus', 'Lecturer', 2013, 2],
            ['IF321418', 'Komunikasi Interpersonal', 'Koordinator', 2013, 1],
            ['IF421418', 'Komunikasi Interpersonal', 'Koordinator', 2013, 1],
            ['IE31315', 'Pengujian dan Kualitas Perangkat Lunak', 'Koordinator', 2013, 1],
            ['IF311326', 'Struktur Data', 'Koordinator', 2012, 2],
            ['IF411326', 'Struktur Data', 'Koordinator', 2012, 2],
            ['IF421418', 'Komunikasi Interpersonal', 'Koordinator', 2012, 1],
            ['IE31315', 'Pengujian dan Kualitas Perangkat Lunak', 'Koordinator', 2012, 1],
            ['IE31312', 'Topik Khusus', 'Lecturer', 2011, 2],
            ['IE31413', 'Manajemen Proyek Pengembangan Sistem', 'Koordinator', 2011, 1],
            ['IE31315', 'Pengujian dan Kualitas Perangkat Lunak', 'Koordinator', 2011, 1],
            ['IE31312', 'Topik Khusus', 'Koordinator', 2010, 2],
            ['IF21213', 'Analisis Sistem Informasi', 'Lecturer', 2010, 1],
            ['IE31413', 'Manajemen Proyek Pengembangan Sistem', 'Koordinator', 2010, 1],
            ['IE31321', 'Pengembangan Perangkat Lunak Berbasis Framework & Komponen', 'Lecturer', 2010, 1],
            ['IS31321', 'Pengembangan Perangkat Lunak Berbasis Framework & Komponen', 'Lecturer', 2010, 1],
            ['IE31315', 'Pengujian dan Kualitas Perangkat Lunak', 'Koordinator', 2010, 1],
            ['IF21323', 'Rekayasa Perangkat Lunak', 'Lecturer', 2010, 1],
            ['IE31314', 'Large Scale Application Development', 'Koordinator', 2009, 2],
            ['IE31316', 'Software Testing', 'Koordinator', 2009, 2],
            ['IF31306', 'Kerja Praktek', 'Lecturer', 2004, 2],
            ['IF21108', 'Pemrograman Sistem Terdistribusi', 'Lecturer', 2004, 2],
            ['IF11314', 'Pengembangan Aplikasi Secara Cepat Berbasis Windows', 'Koordinator', 2004, 2],
            ['IF21302', 'Proyek Akhir 2', 'Lecturer', 2004, 2],
            ['IS31303', 'Manajemen Proyek Sistem Informasi', 'Koordinator', 2003, 1],
            ['IF21103', 'Pengantar Sistem Informasi', 'Lecturer', 2003, 1],
            ['IF11102', 'Pengembangan Aplikasi Secara Cepat Berbasis Windows', 'Lecturer', 2002, 2],
            ['IF21302', 'Proyek Akhir 2', 'Lecturer', 2002, 2],
        ],

        // Arie Satia Dharma, S.T., M.Kom. (152 item)
        '0927028002' => [
            ['10S3001', 'Kecerdasan Buatan (+P)', 'Koordinator', 2026, 1],
            ['11S3133', 'Pengembangan Aplikasi Berbasis Web (+P)', 'Koordinator', 2026, 1],
            ['11S2223', 'Logika Informatika', 'Koordinator', 2025, 2],
            ['KUS3061', 'Magang 1', 'Koordinator', 2025, 2],
            ['KUS3062', 'Magang 2', 'Koordinator', 2025, 2],
            ['KUS3063', 'Magang 3', 'Koordinator', 2025, 2],
            ['KUS3064', 'Magang 4', 'Koordinator', 2025, 2],
            ['KUS3065', 'Magang 5', 'Koordinator', 2025, 2],
            ['KUS3066', 'Magang 6', 'Koordinator', 2025, 2],
            ['11S3242', 'Pembelajaran Mesin (+P)', 'Koordinator', 2025, 2],
            ['10S3001', 'Kecerdasan Buatan (+P)', 'Lecturer', 2025, 1],
            ['KUS3061', 'Magang 1', 'Koordinator', 2025, 1],
            ['KUS3062', 'Magang 2', 'Koordinator', 2025, 1],
            ['KUS3063', 'Magang 3', 'Koordinator', 2025, 1],
            ['KUS3064', 'Magang 4', 'Koordinator', 2025, 1],
            ['KUS3065', 'Magang 5', 'Koordinator', 2025, 1],
            ['11S3133', 'Pengembangan Aplikasi Berbasis Web (+P)', 'Koordinator', 2025, 1],
            ['11S4195', 'Kapita Selekta', 'Koordinator', 2024, 2],
            ['11S2223', 'Logika Informatika', 'Koordinator', 2024, 2],
            ['11S3242', 'Pembelajaran Mesin (+P)', 'Koordinator', 2024, 2],
            ['11S4053', 'Pengembangan Aplikasi Platform Khusus', 'Koordinator', 2024, 2],
            ['10S3001', 'Kecerdasan Buatan (+P)', 'Koordinator', 2024, 1],
            ['11S3133', 'Pengembangan Aplikasi Berbasis Web (+P)', 'Koordinator', 2024, 1],
            ['11S4095', 'Kapita Selekta', 'Koordinator', 2023, 2],
            ['11S2206', 'Logika Informatika', 'Lecturer', 2023, 2],
            ['11S3207', 'Pembelajaran Mesin', 'Koordinator', 2023, 2],
            ['KUS3052', 'Studi/Proyek Independen 2', 'Koordinator', 2023, 1],
            ['11S4096', 'International Student Program', 'Koordinator', 2023, 1],
            ['10S3109', 'Kecerdasan Buatan', 'Koordinator', 2023, 1],
            ['11S4081', 'Magang 1', 'Koordinator', 2023, 1],
            ['11S4082', 'Magang 2', 'Koordinator', 2023, 1],
            ['11S4083', 'Magang 3', 'Koordinator', 2023, 1],
            ['11S4084', 'Magang 4', 'Koordinator', 2023, 1],
            ['11S4085', 'Magang 5', 'Koordinator', 2023, 1],
            ['11S4086', 'Magang 6', 'Koordinator', 2023, 1],
            ['KUS3071', 'Penelitian 1', 'Koordinator', 2023, 1],
            ['KUS3072', 'Penelitian 2', 'Koordinator', 2023, 1],
            ['KUS3073', 'Penelitian 3', 'Koordinator', 2023, 1],
            ['KUS3074', 'Penelitian 4', 'Koordinator', 2023, 1],
            ['KUS3075', 'Penelitian 5', 'Koordinator', 2023, 1],
            ['11S3109', 'Pengembangan Aplikasi Berbasis Web', 'Koordinator', 2023, 1],
            ['11S4026', 'Pengembangan Aplikasi Platform Khusus', 'Koordinator', 2023, 1],
            ['KUS3051', 'Studi/Proyek Independen 1', 'Koordinator', 2023, 1],
            ['KUS3053', 'Studi/Proyek Independen 3', 'Koordinator', 2023, 1],
            ['KUS3054', 'Studi/Proyek Independen 4', 'Koordinator', 2023, 1],
            ['KUS3055', 'Studi/Proyek Independen 5', 'Koordinator', 2023, 1],
            ['11S4095', 'Kapita Selekta', 'Koordinator', 2022, 2],
            ['11S2206', 'Logika Informatika', 'Koordinator', 2022, 2],
            ['11S4025', 'Pembangunan Aplikasi Berbasis Service', 'Koordinator', 2022, 2],
            ['11S3207', 'Pembelajaran Mesin', 'Koordinator', 2022, 2],
            ['11S3211', 'Pengembangan Aplikasi Mobile', 'Koordinator', 2022, 2],
            ['KUS3052', 'Studi/Proyek Independen 2', 'Koordinator', 2022, 1],
            ['10S3109', 'Kecerdasan Buatan', 'Koordinator', 2022, 1],
            ['11S4081', 'Magang 1', 'Koordinator', 2022, 1],
            ['11S4082', 'Magang 2', 'Koordinator', 2022, 1],
            ['11S4083', 'Magang 3', 'Koordinator', 2022, 1],
            ['11S4084', 'Magang 4', 'Koordinator', 2022, 1],
            ['11S4085', 'Magang 5', 'Koordinator', 2022, 1],
            ['11S4086', 'Magang 6', 'Koordinator', 2022, 1],
            ['11S2180', 'Pengantar Pemrograman', 'Koordinator', 2022, 1],
            ['11S3109', 'Pengembangan Aplikasi Berbasis Web', 'Koordinator', 2022, 1],
            ['11S4026', 'Pengembangan Aplikasi Platform Khusus', 'Koordinator', 2022, 1],
            ['KUS3051', 'Studi/Proyek Independen 1', 'Koordinator', 2022, 1],
            ['KUS3053', 'Studi/Proyek Independen 3', 'Koordinator', 2022, 1],
            ['KUS3054', 'Studi/Proyek Independen 4', 'Koordinator', 2022, 1],
            ['KUS3055', 'Studi/Proyek Independen 5', 'Koordinator', 2022, 1],
            ['KUS3056', 'Studi/Proyek Independen 6', 'Koordinator', 2022, 1],
            ['11S3116', 'Teori Bahasa Formal dan Automata', 'Koordinator', 2022, 1],
            ['KUS3052', 'Studi/Proyek Independen 2', 'Koordinator', 2021, 2],
            ['10S1201', 'Dasar Pemograman', 'Koordinator', 2021, 2],
            ['11S4095', 'Kapita Selekta', 'Koordinator', 2021, 2],
            ['11S3207', 'Pembelajaran Mesin', 'Lecturer', 2021, 2],
            ['11S1213', 'Rekayasa Perangkat Lunak', 'Koordinator', 2021, 2],
            ['KUS3053', 'Studi/Proyek Independen 3', 'Koordinator', 2021, 2],
            ['KUS3055', 'Studi/Proyek Independen 5', 'Koordinator', 2021, 2],
            ['KUS3052', 'Studi/Proyek Independen 2', 'Koordinator', 2021, 1],
            ['10S3109', 'Kecerdasan Buatan', 'Koordinator', 2021, 1],
            ['11S3109', 'Pengembangan Aplikasi Berbasis Web', 'Koordinator', 2021, 1],
            ['11S4026', 'Pengembangan Aplikasi Platform Khusus', 'Lecturer', 2021, 1],
            ['KUS3051', 'Studi/Proyek Independen 1', 'Koordinator', 2021, 1],
            ['KUS3053', 'Studi/Proyek Independen 3', 'Koordinator', 2021, 1],
            ['KUS3054', 'Studi/Proyek Independen 4', 'Koordinator', 2021, 1],
            ['KUS3055', 'Studi/Proyek Independen 5', 'Koordinator', 2021, 1],
            ['KUS3056', 'Studi/Proyek Independen 6', 'Koordinator', 2021, 1],
            ['11S4035', 'Interpretasi dan Pengolahan Citra', 'Koordinator', 2020, 2],
            ['11S4025', 'Pembangunan Aplikasi Berbasis Service', 'Koordinator', 2020, 2],
            ['1141204', 'Pengembangan Situs Web II', 'Lecturer', 2020, 2],
            ['11S1213', 'Rekayasa Perangkat Lunak', 'Koordinator', 2020, 2],
            ['11S4071', 'Studi/Proyek Mandiri 1', 'Koordinator', 2020, 2],
            ['11S4072', 'Studi/Proyek Mandiri 2', 'Koordinator', 2020, 2],
            ['11S4073', 'Studi/Proyek Mandiri 3', 'Koordinator', 2020, 2],
            ['10S3109', 'Kecerdasan Buatan', 'Lecturer', 2020, 1],
            ['11S3109', 'Pengembangan Aplikasi Berbasis Web', 'Koordinator', 2020, 1],
            ['11S4094', 'Tugas Akhir 2', 'Koordinator', 2020, 1],
            ['11S3204', 'Keamanan Perangkat Lunak', 'Lecturer', 2019, 2],
            ['1143204', 'Komputer dan Masyarakat', 'Koordinator', 2019, 2],
            ['11S1213', 'Rekayasa Perangkat Lunak', 'Koordinator', 2019, 2],
            ['11S1213', 'Rekayasa Perangkat Lunak', 'Koordinator', 2019, 2],
            ['10S3109', 'Kecerdasan Buatan', 'Koordinator', 2019, 1],
            ['11S3109', 'Pengembangan Aplikasi Berbasis Web', 'Koordinator', 2019, 1],
            ['11S3112', 'Pengujian dan Penjaminan Mutu Perangkat Lunak', 'Lecturer', 2019, 1],
            ['IFS1202', 'Dasar Rekayasa Perangkat Lunak', 'Koordinator', 2018, 2],
            ['IFS1202', 'Dasar Rekayasa Perangkat Lunak', 'Lecturer', 2018, 2],
            ['IF44290', 'Kapita Selekta', 'Koordinator', 2018, 2],
            ['IFS4020', 'Pembangunan Aplikasi Berbasis Service', 'Koordinator', 2018, 2],
            ['IFS2180', 'Pengantar Pemrograman', 'Koordinator', 2018, 1],
            ['IFS1101', 'Pengantar Teknologi Informasi', 'Koordinator', 2018, 1],
            ['IF32180', 'Pengembangan Aplikasi Berbasis Internet', 'Koordinator', 2018, 1],
            ['IFS3103', 'Pengembangan Aplikasi Berbasis Web', 'Koordinator', 2018, 1],
            ['IFS1202', 'Dasar Rekayasa Perangkat Lunak', 'Koordinator', 2017, 2],
            ['IF44290', 'Kapita Selekta', 'Koordinator', 2017, 2],
            ['KU43203', 'Komputer dan Masyarakat', 'Koordinator', 2017, 2],
            ['KU33203', 'Komputer dan Masyarakat', 'Koordinator', 2017, 2],
            ['IFS4020', 'Pembangunan Aplikasi Berbasis Service', 'Koordinator', 2017, 2],
            ['IF41101', 'Pengantar Teknologi Informasi', 'Koordinator', 2017, 1],
            ['IFS1101', 'Pengantar Teknologi Informasi', 'Koordinator', 2017, 1],
            ['IF31101', 'Pengantar Teknologi Informasi', 'Koordinator', 2017, 1],
            ['IF31101', 'Pengantar Teknologi Informasi', 'Koordinator', 2017, 1],
            ['IF31180', 'Pengembangan Situs Web', 'Koordinator', 2017, 1],
            ['IF41103', 'Pengembangan Situs Web I', 'Koordinator', 2017, 1],
            ['IF31103', 'Pengembangan Situs Web I', 'Koordinator', 2017, 1],
            ['IF441321', 'Kapita Selekta', 'Koordinator', 2016, 2],
            ['IF331526', 'Komputer dan Masyarakat', 'Koordinator', 2016, 2],
            ['IF431526', 'Komputer dan Masyarakat', 'Koordinator', 2016, 2],
            ['IFS2280', 'Pemecahan Masalah dengan C', 'Koordinator', 2016, 2],
            ['IFS2180', 'Pengantar Pemrograman', 'Koordinator', 2016, 1],
            ['IF31101', 'Pengantar Teknologi Informasi', 'Koordinator', 2016, 1],
            ['IF31101', 'Pengantar Teknologi Informasi', 'Koordinator', 2016, 1],
            ['IFS1101', 'Pengantar Teknologi Informasi', 'Lecturer', 2016, 1],
            ['IF41101', 'Pengantar Teknologi Informasi', 'Koordinator', 2016, 1],
            ['IF321313', 'Pengembangan Aplikasi Berbasis Internet', 'Lecturer', 2016, 1],
            ['IFS2201', 'Interaksi Manusia dan Komputer', 'Lecturer', 2015, 2],
            ['IF331526', 'Komputer dan Masyarakat', 'Lecturer', 2015, 2],
            ['IF431526', 'Komputer dan Masyarakat', 'Koordinator', 2015, 2],
            ['IF421323', 'Pemrograman Berbasis Komponen dan Framework', 'Lecturer', 2015, 2],
            ['IE321323', 'Pemrograman Berbasis Komponen dan Framework', 'Lecturer', 2015, 2],
            ['IF421324', 'Proyek Akhir Tahun II', 'Koordinator', 2015, 2],
            ['IE321324', 'Proyek Akhir Tahun II', 'Koordinator', 2015, 2],
            ['CE321326', 'Proyek Akhir Tahun II', 'Koordinator', 2015, 2],
            ['IFS1101', 'Pengantar Teknologi Informasi', 'Lecturer', 2015, 1],
            ['IF421313', 'Pengembangan Aplikasi Berbasis Internet', 'Koordinator', 2015, 1],
            ['IF321313', 'Pengembangan Aplikasi Berbasis Internet', 'Koordinator', 2015, 1],
            ['IF411315', 'Pengembangan Situs Web', 'Koordinator', 2015, 1],
            ['IF311315', 'Pengembangan Situs Web', 'Koordinator', 2015, 1],
            ['IF311323', 'Perancangan Antarmuka Pengguna', 'Koordinator', 2014, 2],
            ['IF411323', 'Perancangan Antarmuka Pengguna', 'Koordinator', 2014, 2],
            ['IF311427', 'Proyek Akhir Tahun I', 'Lecturer', 2014, 2],
            ['IF411427', 'Proyek Akhir Tahun I', 'Lecturer', 2014, 2],
            ['IF311315', 'Pengembangan Situs Web', 'Koordinator', 2014, 1],
            ['IF411315', 'Pengembangan Situs Web', 'Koordinator', 2014, 1],
            ['IF411323', 'Perancangan Antarmuka Pengguna', 'Lecturer', 2013, 2],
            ['IF311323', 'Perancangan Antarmuka Pengguna', 'Lecturer', 2013, 2],
        ],

        // Anthon Roberto Tampubolon, S.Kom., M.T. (72 item)
        '0119098101' => [
            ['10S1201', 'Dasar Pemograman', 'Lecturer', 2020, 2],
            ['11S4025', 'Pembangunan Aplikasi Berbasis Service', 'Lecturer', 2020, 2],
            ['11S4036', 'Pembelajaran Mesin Lanjut', 'Koordinator', 2020, 2],
            ['11S4071', 'Studi/Proyek Mandiri 1', 'Lecturer', 2020, 2],
            ['11S4072', 'Studi/Proyek Mandiri 2', 'Lecturer', 2020, 2],
            ['11S4073', 'Studi/Proyek Mandiri 3', 'Lecturer', 2020, 2],
            ['TI31101', 'Inovasi Digital', 'Lecturer', 2020, 1],
            ['TIS1101', 'Inovasi Digital', 'Koordinator', 2020, 1],
            ['TI41101', 'Inovasi Digital', 'Lecturer', 2020, 1],
            ['10S3109', 'Kecerdasan Buatan', 'Koordinator', 2020, 1],
            ['1331105', 'Pengenalan Rekayasa Perangkat Lunak', 'Lecturer', 2020, 1],
            ['11S1213', 'Rekayasa Perangkat Lunak', 'Lecturer', 2020, 1],
            ['10S2202', 'Jaringan Komputer', 'Lecturer', 2019, 2],
            ['11S3207', 'Pembelajaran Mesin', 'Lecturer', 2019, 2],
            ['TIS1101', 'Inovasi Digital', 'Koordinator', 2019, 1],
            ['10S3109', 'Kecerdasan Buatan', 'Lecturer', 2019, 1],
            ['12S1102', 'Pemrograman Visual', 'Lecturer', 2019, 1],
            ['11S2180', 'Pengantar Pemrograman', 'Koordinator', 2019, 1],
            ['11S1213', 'Rekayasa Perangkat Lunak', 'Lecturer', 2019, 1],
            ['IF41202', 'Analisis Kebutuhan Perangkat Lunak', 'Koordinator', 2018, 2],
            ['IF31202', 'Analisis Kebutuhan Perangkat Lunak', 'Koordinator', 2018, 2],
            ['IF44206', 'Kecerdasan Buatan', 'Koordinator', 2018, 2],
            ['IFS4027', 'Pembelajaran Mesin Lanjut', 'Koordinator', 2018, 2],
            ['IFS4021', 'Rekayasa Perangkat Lunak Berbasis Komponen', 'Lecturer', 2018, 2],
            ['IF44104', 'Arsitektur dan Perancangan Perangkat Lunak', 'Koordinator', 2018, 1],
            ['IF44101', 'Business Process Reengineering', 'Koordinator', 2018, 1],
            ['IFS3101', 'Kecerdasan Buatan', 'Koordinator', 2018, 1],
            ['IF31180', 'Pengembangan Situs Web', 'Lecturer', 2018, 1],
            ['IF32201', 'Pemrograman Berorientasi Objek', 'Koordinator', 2017, 3],
            ['IF44206', 'Kecerdasan Buatan', 'Koordinator', 2017, 2],
            ['IF44207', 'Pembelajaran Mesin', 'Koordinator', 2017, 2],
            ['IF31290', 'Proyek Akhir Tahun I', 'Lecturer', 2017, 2],
            ['IF32290', 'Proyek Akhir Tahun II', 'Lecturer', 2017, 2],
            ['IFS2202', 'Strategi Algoritma', 'Lecturer', 2017, 2],
            ['IF44292', 'Studi Mandiri/Sertifikasi Profesional', 'Koordinator', 2017, 2],
            ['IF33291', 'Tugas Akhir II', 'Koordinator', 2017, 2],
            ['IF44104', 'Arsitektur dan Perancangan Perangkat Lunak', 'Koordinator', 2017, 1],
            ['IF44101', 'Business Process Reengineering', 'Koordinator', 2017, 1],
            ['IFS3101', 'Kecerdasan Buatan', 'Koordinator', 2017, 1],
            ['IF44105', 'Manajemen Proyek', 'Lecturer', 2017, 1],
            ['IFS4025', 'Pembelajaran Mesin', 'Koordinator', 2017, 1],
            ['IFS1202', 'Dasar Rekayasa Perangkat Lunak', 'Koordinator', 2016, 2],
            ['IFS1202', 'Dasar Rekayasa Perangkat Lunak', 'Koordinator', 2016, 2],
            ['IFS3101', 'Kecerdasan Buatan', 'Koordinator', 2016, 2],
            ['IF430329', 'Manajemen Proses Bisnis', 'Koordinator', 2016, 2],
            ['IF31290', 'Proyek Akhir Tahun I', 'Koordinator', 2016, 2],
            ['IF41290', 'Proyek Akhir Tahun I', 'Koordinator', 2016, 2],
            ['CE31290', 'Proyek Akhir Tahun I', 'Koordinator', 2016, 2],
            ['IF421324', 'Proyek Akhir Tahun II', 'Koordinator', 2016, 2],
            ['IE321324', 'Proyek Akhir Tahun II', 'Koordinator', 2016, 2],
            ['CE321326', 'Proyek Akhir Tahun II', 'Koordinator', 2016, 2],
            ['IF441323', 'Studi Mandiri/Sertifikasi Profesional', 'Koordinator', 2016, 2],
            ['IFS3101', 'Kecerdasan Buatan', 'Koordinator', 2016, 1],
            ['ISS3102', 'Kecerdasan Buatan', 'Koordinator', 2016, 1],
            ['MAS2102', 'Matematika Diskrit', 'Koordinator', 2016, 1],
            ['MA31101', 'Matematika Diskrit', 'Koordinator', 2016, 1],
            ['MA31101', 'Matematika Diskrit', 'Koordinator', 2016, 1],
            ['MA41101', 'Matematika Diskrit', 'Koordinator', 2016, 1],
            ['IF321316', 'Pengenalan Rekayasa Perangkat Lunak', 'Lecturer', 2016, 1],
            ['IF41104', 'Pengenalan Rekayasa Perangkat Lunak', 'Lecturer', 2016, 1],
            ['IF421317', 'Pengenalan Rekayasa Perangkat Lunak', 'Lecturer', 2016, 1],
            ['IF31104', 'Pengenalan Rekayasa Perangkat Lunak', 'Lecturer', 2016, 1],
            ['IE321325', 'Analisis Kebutuhan Perangkat Lunak', 'Lecturer', 2015, 2],
            ['IF421325', 'Analisis Kebutuhan Perangkat Lunak', 'Lecturer', 2015, 2],
            ['IFS1202', 'Dasar Rekayasa Perangkat Lunak', 'Koordinator', 2015, 2],
            ['IFS1202', 'Dasar Rekayasa Perangkat Lunak', 'Koordinator', 2015, 2],
            ['IF430329', 'Manajemen Proses Bisnis', 'Koordinator', 2015, 2],
            ['IF440312', 'Arsitektur dan Perancangan Perangkat Lunak', 'Koordinator', 2015, 1],
            ['IFS2102', 'Logika Informatika', 'Koordinator', 2015, 1],
            ['MAS2102', 'Matematika Diskrit', 'Koordinator', 2015, 1],
            ['IF321316', 'Pengenalan Rekayasa Perangkat Lunak', 'Lecturer', 2015, 1],
            ['IF421317', 'Pengenalan Rekayasa Perangkat Lunak', 'Lecturer', 2015, 1],
        ],
    ];

    public function run(): void
    {
        $waktu = now();
        $dosenMap = DB::table('dosen')->whereIn('nidn', array_keys(self::DATA))->pluck('id', 'nidn');

        foreach (array_keys(self::DATA) as $nidn) {
            if (!isset($dosenMap[$nidn])) {
                $this->command?->warn("NIDN {$nidn} belum ada di tabel dosen. Jalankan DosenInformatikaSeeder terlebih dahulu.");
                return;
            }
        }

        // Kumpulkan mata kuliah unik (insertOrIgnore agar data kurikulum yang sudah ada tidak tertimpa)
        $mkUnik = [];
        foreach (self::DATA as $barisList) {
            foreach ($barisList as [$kode, $nama]) {
                $kode = trim((string) $kode);
                $nama = trim((string) $nama);
                if ($kode === '' || $nama === '') {
                    continue;
                }
                if (!isset($mkUnik[$kode])) {
                    $mkUnik[$kode] = [
                        'kode' => $kode,
                        'nama' => $nama,
                        'sks' => 0,
                        'sifat' => 'wajib',
                        'created_at' => $waktu,
                        'updated_at' => $waktu,
                    ];
                }
            }
        }

        DB::transaction(function () use ($mkUnik, $dosenMap): void {
            foreach (array_chunk(array_values($mkUnik), 100) as $potongan) {
                DB::table('mata_kuliah')->insertOrIgnore($potongan);
            }

            $semuaKode = array_map('strval', array_column(array_values($mkUnik), 'kode'));
            $mkIdByKode = DB::table('mata_kuliah')
                ->whereIn('kode', $semuaKode)
                ->pluck('id', 'kode');

            $pengampuUnik = [];
            $duplikatParalel = 0;

            foreach (self::DATA as $nidn => $barisList) {
                $dosenId = (int) $dosenMap[(string) $nidn];
                foreach ($barisList as [$kode, $nama, $role, $tahun, $semester]) {
                    $mkId = $mkIdByKode[trim((string) $kode)] ?? null;
                    $periode = self::PERIODE[$semester] ?? null;
                    if (!$mkId || !$periode) {
                        continue;
                    }
                    $tahunAkademik = sprintf('%04d/%04d', $tahun, $tahun + 1);
                    $koordinator = strcasecmp(trim($role), 'Koordinator') === 0;
                    $kunci = "{$mkId}|{$dosenId}|{$tahunAkademik}|{$periode}";

                    if (isset($pengampuUnik[$kunci])) {
                        $duplikatParalel++;
                        $pengampuUnik[$kunci]['koordinator'] = $pengampuUnik[$kunci]['koordinator'] || $koordinator;
                        continue;
                    }

                    $pengampuUnik[$kunci] = [
                        'mata_kuliah_id' => (int) $mkId,
                        'dosen_id' => $dosenId,
                        'tahun_akademik' => $tahunAkademik,
                        'periode' => $periode,
                        'koordinator' => $koordinator,
                    ];
                }
            }

            foreach (array_chunk(array_values($pengampuUnik), 100) as $potongan) {
                DB::table('pengampu')->upsert(
                    $potongan,
                    ['mata_kuliah_id', 'dosen_id', 'tahun_akademik', 'periode'],
                    ['koordinator'],
                );
            }

            $this->command?->info(sprintf(
                'Riwayat Pengajaran: %d mata kuliah dicek, %d entri pengampu disimpan (%d kelas paralel digabungkan).',
                count($mkUnik),
                count($pengampuUnik),
                $duplikatParalel,
            ));
        });
    }
}
