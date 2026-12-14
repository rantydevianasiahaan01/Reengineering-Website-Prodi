<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Kurikulum Tahun 2024 Jenjang S1 Prodi Informatika (75 mata kuliah, Semester I–VIII)
 * beserta deskripsi resmi mata kuliah Semester V dari dokumen RPS.
 *
 *   php artisan db:seed --class=Kurikulum2024Seeder
 *
 * Aman dijalankan berulang (idempoten): mata kuliah di-upsert berdasarkan kode tanpa
 * menimpa `rps_berkas_id` yang sudah dikaitkan oleh Admin Prodi.
 */
class Kurikulum2024Seeder extends Seeder
{
    /**
     * Format per item: [semester, kode, nama, sks, sifat, deskripsi?]
     *
     * @var list<array{0:int,1:string,2:string,3:int,4:string,5?:string}>
     */
    private const MATA_KULIAH = [
        // Semester I (7)
        [1, 'MAS1101', 'Matematika Dasar I', 4, 'wajib'],
        [1, 'KUS1101', 'Bahasa Inggris I', 2, 'wajib'],
        [1, 'KUS1102', 'Pembentukan Karakter Del', 2, 'wajib'],
        [1, 'KUS1001', 'Bahasa Indonesia', 2, 'wajib'],
        [1, '10S1001', 'Matematika Diskrit', 3, 'wajib'],
        [1, '11S1111', 'Pemograman Fungsional (+P)', 3, 'wajib'],
        [1, 'KUS0101', 'Penyelesaian Masalah di Dunia Digital', 2, 'wajib'],

        // Semester II (7)
        [2, 'MAS1201', 'Matematika Dasar II', 4, 'wajib'],
        [2, 'KUS1202', 'Pengantar Rekayasa dan Desain', 2, 'wajib'],
        [2, '11S1221', 'Pemodelan dan Simulasi (+P)', 3, 'wajib'],
        [2, '11S1231', 'Rekayasa Perangkat Lunak', 3, 'wajib'],
        [2, '10S1201', 'Pemograman Prosedural (+P)', 3, 'wajib'],
        [2, 'KUS1201', 'Bahasa Inggris II', 2, 'wajib'],
        [2, 'KUS0001', 'Pancasila', 2, 'wajib'],

        // Semester III (9)
        [3, 'KUS0202', 'Agama', 2, 'wajib'],
        [3, '11S2126', 'Teori Bahasa Formal dan Automata', 3, 'wajib'],
        [3, '10S2001', 'Jaringan Komputer (+P)', 3, 'wajib'],
        [3, '11S2113', 'Pemrograman Berorientasi Objek (+P)', 4, 'wajib'],
        [3, '10S1002', 'Arsitektur dan Organisasi Komputer (+P)', 3, 'wajib'],
        [3, '10S1003', 'Basis Data (+P)', 3, 'wajib'],
        [3, 'KUS0002', 'Agama Kristen', 2, 'pilihan'],
        [3, 'KUS0003', 'Agama Katolik', 2, 'pilihan'],
        [3, 'KUS0004', 'Agama Islam', 2, 'pilihan'],

        // Semester IV (6)
        [4, 'MAS2101', 'Probabilitas dan Statistika', 3, 'wajib'],
        [4, '10S2201', 'Aljabar Linier', 3, 'wajib'],
        [4, '10S2002', 'Sistem Operasi (+P)', 3, 'wajib'],
        [4, '11S2215', 'Algoritma dan Struktur Data (+P)', 4, 'wajib'],
        [4, '11S2223', 'Logika Informatika', 3, 'wajib'],
        [4, '11S2224', 'Interaksi Manusia Komputer', 3, 'wajib'],

        // Semester V (6, dengan deskripsi dari dokumen RPS)
        [
            5,
            '11S3133',
            'Pengembangan Aplikasi Berbasis Web (+P)',
            4,
            'wajib',
            'Mempelajari prinsip dasar teknologi web, perancangan antarmuka, tampilan dan layout halaman web, pemrograman sisi klien (JavaScript, DOM, ReactJS/VueJS/SvelteJS), pemrograman sisi server dan framework (Laravel/Gin) yang berinteraksi dengan basis data, serta pemanfaatan AI Generatif dalam pengembangan aplikasi web dinamis.',
        ],
        [
            5,
            '11S3132',
            'Analisis dan Perancangan Perangkat Lunak',
            3,
            'wajib',
            'Melatih mahasiswa menganalisis dan mendesain perangkat lunak dengan pendekatan berorientasi objek pada proyek skala kecil dan menengah: elisitasi kebutuhan, pemodelan proses bisnis, pemanfaatan asisten AI secara etis, pemodelan UML (Use Case, Class, Sequence diagram), arsitektur aplikasi modern dan integrasi API, desain interaksi (HCI), serta prototyping antarmuka interaktif.',
        ],
        [
            5,
            '10S3001',
            'Kecerdasan Buatan (+P)',
            3,
            'wajib',
            'Mempelajari fondasi agen cerdas (PEAS), pencarian ruang keadaan (Uninformed UCS & Informed A*), optimasi lokal (Genetic Algorithms), Constraint Satisfaction Problems (CSP), paradigma Machine Learning, Computer Vision & OCR, NLP dengan Vector Embeddings & RAG, Agentic AI dengan Model Context Protocol (MCP), serta tata kelola dan observabilitas sistem AI.',
        ],
        [
            5,
            '11S3126',
            'Manajemen Proyek Teknologi Informasi',
            3,
            'wajib',
            'Memperkenalkan konsep, prinsip, dan praktik pengelolaan proyek TI serta dasar manajemen produk mencakup inisiasi, perencanaan lingkup (WBS), penjadwalan (Gantt chart & jalur kritis), manajemen biaya, mutu, SDM, komunikasi, risiko, pengadaan, pemangku kepentingan, serta integrasi AI System Design dan AI Governance.',
        ],
        [
            5,
            '11S3135',
            'Pengujian dan Penjaminan Mutu Perangkat Lunak (+P)',
            3,
            'wajib',
            'Memberikan pengetahuan dasar mengenai peran penjaminan mutu perangkat lunak dan metodologi pengujian dalam SDLC, meliputi Black Box Testing, White Box Testing, Performance Testing, Fault Based Testing, Regression Testing, ATDD/TDD/BDD, pengujian API, serta penggunaan kakas pengujian perangkat lunak.',
        ],
        [
            5,
            '11S3143',
            'Kriptografi dan Keamanan Informasi',
            3,
            'wajib',
            'Memperkenalkan dasar keamanan informasi dalam dunia informatika mencakup prinsip CIA, kriptografi klasik dan modern (Block Cipher, DES, AES, Stream Cipher), teori bilangan, kriptografi kunci publik (RSA, Diffie-Hellman, ElGamal, ECC), fungsi hash, MAC, digital signature, manajemen kunci, serta keamanan jaringan (TLS, email, wireless, IPsec).',
        ],

        // Semester VI (6)
        [6, 'KUS0201', 'Bahasa Inggris III', 2, 'wajib'],
        [6, '11S3244', 'Keamanan Perangkat Lunak', 3, 'wajib'],
        [6, '11S3237', 'Pengembangan Aplikasi Mobile (+P)', 4, 'wajib'],
        [6, '11S3242', 'Pembelajaran Mesin (+P)', 3, 'wajib'],
        [6, '11S3228', 'Proyek Perangkat Lunak (+P)', 4, 'wajib'],
        [6, '11S3246', 'Sistem Paralel dan Terdistribusi (+P)', 3, 'wajib'],

        // Semester VII (19)
        [7, '11S4190', 'Kerja Praktik', 3, 'wajib'],
        [7, '11S4093', 'Tugas Akhir 1', 4, 'wajib'],
        [7, '11S4051', 'Pemograman Berbasis Blok', 3, 'pilihan'],
        [7, '11S4053', 'Pengembangan Aplikasi Platform Khusus', 3, 'pilihan'],
        [7, '11S4055', 'Pengujian Otomasi', 3, 'pilihan'],
        [7, '11S4056', 'Ethical Hacking dan Penetration Testing', 3, 'pilihan'],
        [7, '11S4062', 'Pembelajaran Mesin Lanjut', 3, 'pilihan'],
        [7, 'KUS3061', 'Magang 1', 1, 'pilihan'],
        [7, 'KUS3062', 'Magang 2', 2, 'pilihan'],
        [7, 'KUS3063', 'Magang 3', 3, 'pilihan'],
        [7, 'KUS3064', 'Magang 4', 4, 'pilihan'],
        [7, 'KUS3065', 'Magang 5', 5, 'pilihan'],
        [7, 'KUS3066', 'Magang 6', 6, 'pilihan'],
        [7, 'KUS3071', 'Penelitian 1', 1, 'pilihan'],
        [7, 'KUS3072', 'Penelitian 2', 2, 'pilihan'],
        [7, 'KUS3073', 'Penelitian 3', 3, 'pilihan'],
        [7, 'KUS3074', 'Penelitian 4', 4, 'pilihan'],
        [7, 'KUS3075', 'Penelitian 5', 5, 'pilihan'],
        [7, 'KUS3076', 'Penelitian 6', 6, 'pilihan'],

        // Semester VIII (15)
        [8, 'TIS0001', 'Keteknowiraan', 3, 'wajib'],
        [8, '11S4094', 'Tugas Akhir 2', 4, 'wajib'],
        [8, '11S4195', 'Kapita Selekta', 3, 'wajib'],
        [8, '11S4052', 'Pembangunan Aplikasi Berbasis Service', 3, 'pilihan'],
        [8, '11S4054', 'UI/UX Design', 3, 'pilihan'],
        [8, '11S4057', 'Keamanan Jaringan Siber', 3, 'pilihan'],
        [8, '11S4063', 'Kecerdasan Komputasional', 3, 'pilihan'],
        [8, '11S4064', 'Visi Komputer', 3, 'pilihan'],
        [8, 'KUS3051', 'Studi/Proyek Independen 1', 1, 'pilihan'],
        [8, 'KUS3052', 'Studi/Proyek Independen 2', 2, 'pilihan'],
        [8, 'KUS3053', 'Studi/Proyek Independen 3', 3, 'pilihan'],
        [8, 'KUS3054', 'Studi/Proyek Independen 4', 4, 'pilihan'],
        [8, 'KUS3055', 'Studi/Proyek Independen 5', 5, 'pilihan'],
        [8, 'KUS3056', 'Studi/Proyek Independen 6', 6, 'pilihan'],
        [8, 'KUS0203', 'Kewarganegaraan', 2, 'wajib'],
    ];

    public function run(): void
    {
        $waktu = now();

        DB::transaction(function () use ($waktu): void {
            $kurikulum = DB::table('kurikulum')
                ->where('nama', 'Kurikulum 2024 S1 Informatika')
                ->where('tahun_berlaku', 2024)
                ->first();

            if ($kurikulum) {
                $kurikulumId = (int) $kurikulum->id;
                DB::table('kurikulum')
                    ->where('aktif', true)
                    ->where('id', '<>', $kurikulumId)
                    ->update(['aktif' => false, 'updated_at' => $waktu]);
                DB::table('kurikulum')
                    ->where('id', $kurikulumId)
                    ->update(['aktif' => true, 'updated_at' => $waktu]);
            } else {
                DB::table('kurikulum')
                    ->where('aktif', true)
                    ->update(['aktif' => false, 'updated_at' => $waktu]);
                $kurikulumId = (int) DB::table('kurikulum')->insertGetId([
                    'nama' => 'Kurikulum 2024 S1 Informatika',
                    'tahun_berlaku' => 2024,
                    'total_sks' => 0,
                    'aktif' => true,
                    'created_at' => $waktu,
                    'updated_at' => $waktu,
                ]);
            }

            foreach (self::MATA_KULIAH as $item) {
                $semester = $item[0];
                $kode = $item[1];
                $nama = $item[2];
                $sks = $item[3];
                $sifat = $item[4];
                $deskripsi = $item[5] ?? null;

                $existing = DB::table('mata_kuliah')->where('kode', $kode)->first();
                if ($existing) {
                    $update = [
                        'nama' => $nama,
                        'sks' => $sks,
                        'sifat' => $sifat,
                        'updated_at' => $waktu,
                    ];
                    if ($deskripsi !== null) {
                        $update['deskripsi'] = $deskripsi;
                    }
                    DB::table('mata_kuliah')->where('id', $existing->id)->update($update);
                    $mkId = (int) $existing->id;
                } else {
                    $mkId = (int) DB::table('mata_kuliah')->insertGetId([
                        'kode' => $kode,
                        'nama' => $nama,
                        'sks' => $sks,
                        'sifat' => $sifat,
                        'deskripsi' => $deskripsi,
                        'created_at' => $waktu,
                        'updated_at' => $waktu,
                    ]);
                }

                DB::table('kurikulum_mk')->updateOrInsert(
                    ['kurikulum_id' => $kurikulumId, 'mata_kuliah_id' => $mkId],
                    ['semester' => $semester]
                );
            }

            DB::update(
                'UPDATE kurikulum
                    SET total_sks = (
                        SELECT COALESCE(sum(mk.sks), 0)
                          FROM kurikulum_mk km
                          JOIN mata_kuliah mk ON mk.id = km.mata_kuliah_id
                         WHERE km.kurikulum_id = ?
                    ),
                        updated_at = ?
                  WHERE id = ?',
                [$kurikulumId, $waktu, $kurikulumId]
            );

            $this->command?->info(sprintf(
                'Kurikulum 2024 S1 Informatika: %d mata kuliah berhasil disinkronkan.',
                count(self::MATA_KULIAH)
            ));
        });
    }
}
