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
    ];

    public function run(): void
    {
        $hasil = ['baru' => 0, 'diperbarui' => 0, 'dilewati' => 0];

        foreach (self::DOSEN as $d) {
            if (!preg_match('/^\d{10}$/', (string) $d['nidn'])) {
                $this->command?->warn("Dilewati {$d['nama']}: NIDN belum diisi / bukan 10 digit.");
                $hasil['dilewati']++;
                continue;
            }

            // jangan menimpa dosen lain: email/SINTA ID sama tapi NIDN berbeda -> laporkan
            $bentrok = DB::table('dosen')->where('nidn', '<>', $d['nidn'])
                ->where(fn ($q) => $q->whereRaw('lower(email) = ?', [Str::lower($d['email'])])->orWhere('sinta_id', $d['sinta_id']))
                ->value('nama');
            if ($bentrok) {
                $this->command?->warn("Dilewati {$d['nama']}: email/SINTA ID sudah dipakai dosen \"{$bentrok}\" dengan NIDN lain. Periksa di Data Dosen.");
                $hasil['dilewati']++;
                continue;
            }

            $data = $d + [
                'url_sinta' => "https://sinta.kemdiktisaintek.go.id/authors/profile/{$d['sinta_id']}",
                'url_scopus' => "https://www.scopus.com/authid/detail.uri?authorId={$d['scopus_id']}",
                'updated_at' => now(),
            ];
            unset($data['nidn']);

            if (DB::table('dosen')->where('nidn', $d['nidn'])->exists()) {
                DB::table('dosen')->where('nidn', $d['nidn'])->update($data);
                $hasil['diperbarui']++;
            } else {
                DB::table('dosen')->insert($data + [
                    'nidn' => $d['nidn'], 'status_kepegawaian' => 'tetap',
                    'aktif' => true, 'tampil_publik' => true, 'tampil_email' => false,
                ]);
                $hasil['baru']++;
            }
        }

        $this->command?->info("Dosen Informatika: {$hasil['baru']} baru, {$hasil['diperbarui']} diperbarui, {$hasil['dilewati']} dilewati.");
    }
}
