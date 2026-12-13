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

            DB::transaction(function () use ($d, $data, $kolomOpsional, $jabatanFungsional, $pendidikan, $waktu, &$hasil): void {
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
                        'updated_at' => $waktu,
                    ], $pendidikan);

                    DB::table('riwayat_pendidikan_dosen')->upsert(
                        $barisPendidikan,
                        ['dosen_id', 'jenjang', 'program_studi', 'institusi'],
                        ['negara', 'tahun_masuk', 'tahun_lulus', 'updated_at'],
                    );
                }
            });
        }

        $this->command?->info("Dosen Informatika: {$hasil['baru']} baru, {$hasil['diperbarui']} diperbarui, {$hasil['dilewati']} dilewati.");
    }
}
