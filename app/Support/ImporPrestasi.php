<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Impor prestasi mahasiswa dari CSV / Excel (format rekap Kemahasiswaan "Data Prestasi").
 *
 * Satu baris file = satu mahasiswa. Satu baris tabel `prestasi` = satu capaian, dengan anggota
 * di `prestasi_mahasiswa`. Baris yang ditandai "Anggota tim" pada kolom Catatan digabung ke
 * prestasi baris sebelumnya bila kegiatan, capaian, tingkat, dan tahunnya sama.
 *
 * Kolom (judul tidak peka huruf besar/kecil):
 *   wajib   : Nama Kompetisi / Nama Kegiatan, Capaian / Peringkat (atau Kategori Capaian), Tingkat,
 *             Tahun (atau Tanggal yang memuat tahun), NIM (atau Nama Mahasiswa bila NIM kosong)
 *   opsional: Nama Mahasiswa, Kategori Prestasi, Tanggal, Bukti (URL / hyperlink), Penyelenggara,
 *             Dihitung? ("Tidak ..." = dilewati), Catatan
 *
 * Aman untuk diimpor ulang: kegiatan + capaian + tingkat + tahun + mahasiswa yang sudah ada dilewati.
 */
class ImporPrestasi
{
    public const KOLOM = [
        'nama_kegiatan' => ['nama_kompetisi', 'nama_kegiatan', 'kompetisi', 'kegiatan', 'nama_lomba'],
        'peringkat' => ['capaian', 'peringkat', 'juara'],
        'kategori_capaian' => ['kategori_capaian'],
        'kategori' => ['kategori_prestasi', 'kategori'],
        'tingkat' => ['tingkat'],
        'tahun' => ['tahun'],
        'tanggal' => ['tanggal', 'waktu', 'tanggal_kegiatan'],
        'nim' => ['nim'],
        'nama' => ['nama_mahasiswa', 'nama'],
        'bukti' => ['bukti', 'link_bukti', 'tautan_bukti', 'tautan_portofolio', 'tautan'],
        'penyelenggara' => ['penyelenggara'],
        'dihitung' => ['dihitung'],
        'catatan' => ['catatan', 'keterangan'],
    ];

    private const BULAN = [
        'januari' => 1, 'jan' => 1, 'january' => 1, 'februari' => 2, 'feb' => 2, 'february' => 2, 'maret' => 3, 'mar' => 3,
        'march' => 3, 'april' => 4, 'apr' => 4, 'mei' => 5, 'may' => 5, 'juni' => 6, 'jun' => 6, 'june' => 6, 'juli' => 7,
        'jul' => 7, 'july' => 7, 'agustus' => 8, 'agu' => 8, 'agt' => 8, 'aug' => 8, 'august' => 8, 'september' => 9,
        'sep' => 9, 'sept' => 9, 'oktober' => 10, 'okt' => 10, 'oct' => 10, 'october' => 10, 'november' => 11, 'nov' => 11,
        'desember' => 12, 'des' => 12, 'dec' => 12, 'december' => 12,
    ];

    /** Sheet pertama yang punya kolom nama kegiatan/kompetisi. */
    public static function pilihSheet(array $semuaSheet): ?array
    {
        foreach ($semuaSheet as $nama => $baris) {
            $judul = array_keys($baris[0] ?? []);
            if (array_intersect(self::KOLOM['nama_kegiatan'], $judul)) {
                return ['nama' => (string) $nama, 'baris' => $baris];
            }
        }

        return null;
    }

    /**
     * Satu baris file -> data prestasi ternormalisasi (tanpa database).
     *
     * @return array{data: array, nim: ?string, nama: ?string, anggota_tim: bool, lewati: ?string, alasan: list<string>}
     */
    public static function normal(array $r): array
    {
        $ambil = function (string $kunci) use ($r): ?string {
            foreach (self::KOLOM[$kunci] as $k) {
                if (isset($r[$k]) && trim((string) $r[$k]) !== '') {
                    return trim(preg_replace('/\s+/u', ' ', (string) $r[$k]));
                }
            }

            return null;
        };
        $alasan = [];

        $dihitung = $ambil('dihitung');
        $lewati = $dihitung !== null && preg_match('/^tidak/i', $dihitung) ? "Ditandai \"{$dihitung}\" di file" : null;

        $kegiatan = $ambil('nama_kegiatan');
        if ($kegiatan === null) {
            $alasan[] = 'Nama kompetisi/kegiatan wajib diisi.';
        } elseif (mb_strlen($kegiatan) > 255) {
            $alasan[] = 'Nama kompetisi maksimal 255 karakter.';
        }

        $peringkat = $ambil('peringkat') ?? $ambil('kategori_capaian');
        if ($peringkat === null) {
            $alasan[] = 'Capaian/peringkat wajib diisi.';
        }

        $tingkatTeks = $ambil('tingkat');
        $tingkat = self::tingkat($tingkatTeks);
        if ($tingkat === null) {
            $alasan[] = $tingkatTeks === null ? 'Tingkat wajib diisi.'
                : "Tingkat \"{$tingkatTeks}\" tidak dikenal (Internasional, Nasional, Wilayah/Regional, Lokal/Institusi).";
        }

        $tahunTeks = $ambil('tahun');
        $tahun = $tahunTeks !== null && preg_match('/^\d{4}(\.0+)?$/', $tahunTeks) ? (int) $tahunTeks : null;
        if ($tahunTeks !== null && $tahun === null) {
            $alasan[] = "Tahun \"{$tahunTeks}\" tidak valid.";
        }
        $waktu = self::waktu($ambil('tanggal'), $tahun);
        $tahun = $tahun ?? $waktu['tahun'];
        if ($tahun === null) {
            $alasan[] = 'Tahun wajib diisi (kolom Tahun atau Tanggal).';
        } elseif ($tahun < 1990 || $tahun > (int) date('Y') + 1) {
            $alasan[] = "Tahun {$tahun} di luar rentang yang wajar.";
        }

        $nim = $ambil('nim');
        if ($nim !== null && preg_match('/^\d+(\.\d+)?E\+?\d+$/i', $nim)) {
            $nim = sprintf('%.0f', (float) $nim);   // NIM angka yang dibaca Excel sebagai 1.3320056E7
        }
        $nim = $nim !== null ? strtoupper(preg_replace('/\.0+$/', '', $nim)) : null;
        $nama = $ambil('nama');
        if ($nim === null && $nama === null) {
            $alasan[] = 'NIM atau nama mahasiswa wajib diisi.';
        } elseif ($nim !== null && !preg_match('/^[A-Z0-9]{5,20}$/', $nim)) {
            $alasan[] = "Format NIM \"{$nim}\" tidak valid.";
        }

        $catatan = $ambil('catatan');

        return [
            'data' => [
                'nama_kegiatan' => $kegiatan !== null ? mb_substr($kegiatan, 0, 255) : null,
                'penyelenggara' => ($p = $ambil('penyelenggara')) !== null ? mb_substr($p, 0, 190) : null,
                'tingkat' => $tingkat,
                'kategori' => self::kategori($ambil('kategori')),
                'peringkat' => $peringkat !== null ? mb_substr($peringkat, 0, 100) : null,
                'tanggal' => $waktu['tanggal'],
                'tahun' => $tahun,
                'keterangan_waktu' => $waktu['keterangan'],
                'tautan_portofolio' => self::tautan($ambil('bukti')),
            ],
            'nim' => $nim,
            'nama' => $nama,
            'anggota_tim' => $catatan !== null && (bool) preg_match('/^anggota tim/i', $catatan),
            'lewati' => $lewati,
            'alasan' => $alasan,
        ];
    }

    public static function tingkat(?string $teks): ?string
    {
        $t = mb_strtolower((string) $teks);

        return match (true) {
            $t === '' => null,
            str_contains($t, 'internasional'), str_contains($t, 'international') => 'internasional',
            str_contains($t, 'nasional'), str_contains($t, 'national') => 'nasional',
            str_contains($t, 'wilayah'), str_contains($t, 'regional'), str_contains($t, 'provinsi') => 'regional',
            str_contains($t, 'lokal'), str_contains($t, 'institusi'), str_contains($t, 'internal'), str_contains($t, 'kampus') => 'internal',
            default => null,
        };
    }

    public static function kategori(?string $teks): ?string
    {
        $t = preg_replace('/[\s_-]+/', '', mb_strtolower((string) $teks));

        return match ($t) {
            'akademik' => 'akademik',
            'nonakademik' => 'non_akademik',
            default => null,
        };
    }

    /**
     * Keterangan waktu bebas -> tanggal pasti (bila ada), tahun, dan teks asli.
     *  "21 Maret 2020" -> 2020-03-21 · "23-24 Juni 2021" / "20 Oct - 16 Dec 2026" -> tanggal awal + teks
     *  "April 2020", "Semester I Tahun 2021" -> tanpa tanggal, tahun 2020/2021 + teks · angka Excel 46124 -> tanggal
     *
     * @return array{tanggal: ?string, tahun: ?int, keterangan: ?string}
     */
    public static function waktu(?string $teks, ?int $tahunKolom = null): array
    {
        $kosong = ['tanggal' => null, 'tahun' => null, 'keterangan' => null];
        if ($teks === null || trim($teks) === '') {
            return $kosong;
        }
        $teks = trim($teks);
        $tanggal = null;
        $rentang = false;

        if (preg_match('/^\d{5}(\.\d+)?$/', $teks) && (int) $teks > 20000 && (int) $teks < 80000) {
            $tanggal = (new \DateTimeImmutable('1899-12-30'))->modify('+' . (int) $teks . ' days')->format('Y-m-d');   // nomor seri tanggal Excel
        } elseif (preg_match('/^(19|20)\d{2}$/', $teks)) {
            return ['tanggal' => null, 'tahun' => (int) $teks, 'keterangan' => null];
        } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $teks, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $tanggal = "{$m[1]}-{$m[2]}-{$m[3]}";
        } elseif (preg_match('#^(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})$#', $teks, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            $tanggal = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);   // "23-04-2024" (hari-bulan-tahun)
        } elseif (preg_match('/^(\d{1,2})\s*(?:[-–—]\s*\d{1,2}\s*)?([[:alpha:]]+)\.?\s+(\d{4})$/u', $teks, $m)) {
            // "21 Maret 2020", "23-24 Juni 2021", "11 – 16 Agustus 2025"
            $tanggal = self::buatTanggal((int) $m[1], $m[2], (int) $m[3]);
            $rentang = (bool) preg_match('/[-–—]/u', $teks);
        } elseif (preg_match('/^(\d{1,2})\s+([[:alpha:]]+)\.?\s*[-–—]\s*\d{1,2}\s+[[:alpha:]]+\.?\s+(\d{4})$/u', $teks, $m)) {
            // "20 Oct - 16 Dec 2026"
            $tanggal = self::buatTanggal((int) $m[1], $m[2], (int) $m[3]);
            $rentang = true;
        }

        if ($tanggal !== null && $tanggal > date('Y-m-d')) {
            $tanggal = null;   // tanggal masa depan tidak disimpan sebagai tanggal pasti
        }
        $tahun = $tanggal !== null ? (int) substr($tanggal, 0, 4)
            : (preg_match('/\b((?:19|20)\d{2})\b/', $teks, $m) ? (int) $m[1] : $tahunKolom);

        return [
            'tanggal' => $tanggal,
            'tahun' => $tahun,
            // simpan teks asli bila bukan satu tanggal pasti (bulan saja, semester, rentang, dll.)
            'keterangan' => ($tanggal === null || $rentang) && !preg_match('/^\d+(\.\d+)?$/', $teks) ? mb_substr($teks, 0, 100) : null,
        ];
    }

    private static function buatTanggal(int $hari, string $bulan, int $tahun): ?string
    {
        $b = self::BULAN[mb_strtolower($bulan)] ?? null;

        return $b && checkdate($b, $hari, $tahun) ? sprintf('%04d-%02d-%02d', $tahun, $b, $hari) : null;
    }

    public static function tautan(?string $url): ?string
    {
        if ($url === null || !preg_match('#^https?://#i', $url)) {
            return null;   // "Belum ada", "Lihat bukti" tanpa hyperlink, dll.
        }
        $url = str_replace([' ', '"'], ['%20', '%22'], trim($url));

        return strlen($url) <= 500 ? $url : null;
    }

    public static function kunci(array $d): string
    {
        return mb_strtolower(implode('|', [$d['nama_kegiatan'], $d['peringkat'], $d['tingkat'], $d['tahun']]));
    }

    private static function namaNormal(?string $nama): string
    {
        return preg_replace('/\s+/u', ' ', mb_strtolower(trim((string) $nama)));
    }

    /**
     * Validasi + simpan semua baris dalam SATU transaksi.
     *
     * @param list<array> $baris   baris dari BacaTabel (judul kolom sudah dinormalkan)
     * @return array{berhasil: int, prestasi: int, dilewati: list<array>, gagal: list<array>, lewat_nama: list<array>}
     */
    public static function jalankan(array $baris, int $userId, bool $setujui = true): array
    {
        $nimKeId = DB::table('mahasiswa')->get(['id', 'nim'])->mapWithKeys(fn ($m) => [strtoupper($m->nim) => (int) $m->id])->all();
        $namaKeId = [];
        foreach (DB::table('mahasiswa')->get(['id', 'nama']) as $m) {
            $namaKeId[self::namaNormal($m->nama)][] = (int) $m->id;
        }
        $sudahAda = [];
        foreach (DB::select("SELECT lower(p.nama_kegiatan) AS k, lower(p.peringkat) AS r, p.tingkat AS t,
                                    COALESCE(p.tahun, EXTRACT(YEAR FROM p.tanggal)::int) AS th, pm.mahasiswa_id AS m
                               FROM prestasi p JOIN prestasi_mahasiswa pm ON pm.prestasi_id = p.id") as $x) {
            $sudahAda["{$x->k}|{$x->r}|{$x->t}|{$x->th}#{$x->m}"] = true;
        }

        $grup = [];
        $dilewati = $gagal = $lewatNama = [];
        $berhasil = 0;

        foreach ($baris as $i => $r) {
            $nomor = $i + 2;   // +1 judul, +1 mulai dari 1
            $n = self::normal($r);
            $label = $n['nim'] ?? ($n['nama'] ?? '–');

            if ($n['lewati']) {
                $dilewati[] = ['baris' => $nomor, 'mahasiswa' => $label, 'alasan' => $n['lewati']];
                continue;
            }
            $alasan = $n['alasan'];
            $mhsId = null;
            if (!$alasan) {
                if ($n['nim'] !== null) {
                    $mhsId = $nimKeId[$n['nim']] ?? null;
                    if (!$mhsId) {
                        $alasan[] = "NIM {$n['nim']} belum terdaftar di Data Mahasiswa.";
                    }
                } else {
                    $calon = $namaKeId[self::namaNormal($n['nama'])] ?? [];
                    if (count($calon) === 1) {
                        $mhsId = $calon[0];
                        $lewatNama[] = ['baris' => $nomor, 'mahasiswa' => $n['nama']];
                    } else {
                        $alasan[] = count($calon) > 1
                            ? "NIM kosong dan ada lebih dari satu mahasiswa bernama \"{$n['nama']}\"; isi NIM."
                            : "NIM kosong dan nama \"{$n['nama']}\" tidak ditemukan di Data Mahasiswa; isi NIM.";
                    }
                }
            }
            if ($alasan) {
                $gagal[] = ['baris' => $nomor, 'mahasiswa' => $label, 'alasan' => implode(' ', $alasan)];
                continue;
            }

            $kunci = self::kunci($n['data']);
            if (isset($sudahAda["{$kunci}#{$mhsId}"])) {
                $dilewati[] = ['baris' => $nomor, 'mahasiswa' => $label, 'alasan' => 'Prestasi ini sudah tercatat untuk mahasiswa tersebut.'];
                continue;
            }
            $sudahAda["{$kunci}#{$mhsId}"] = true;   // ganda di file yang sama -> dilewati juga

            $akhir = array_key_last($grup);
            if ($n['anggota_tim'] && $akhir !== null && $grup[$akhir]['kunci'] === $kunci) {
                $grup[$akhir]['mhs'][] = $mhsId;
                if (!$grup[$akhir]['data']['tautan_portofolio'] && $n['data']['tautan_portofolio']) {
                    $grup[$akhir]['data']['tautan_portofolio'] = $n['data']['tautan_portofolio'];
                }
            } else {
                $grup[] = ['kunci' => $kunci, 'data' => $n['data'], 'mhs' => [$mhsId]];
            }
            $berhasil++;
        }

        if ($grup) {
            DB::transaction(function () use ($grup, $userId, $setujui) {
                $sekarang = now();
                foreach ($grup as $g) {
                    $id = DB::table('prestasi')->insertGetId($g['data'] + [
                        'status' => $setujui ? 'disetujui' : 'menunggu',
                        'diverifikasi_oleh' => $setujui ? $userId : null,
                        'diverifikasi_pada' => $setujui ? $sekarang : null,
                        'dibuat_oleh' => $userId,
                    ]);
                    DB::table('prestasi_mahasiswa')->insert(array_map(fn ($m) => ['prestasi_id' => $id, 'mahasiswa_id' => $m], $g['mhs']));
                }
            });
        }

        ActivityLog::record($userId, 'impor', 'prestasi', null, sprintf('Impor prestasi: %d baris berhasil (%d prestasi), %d dilewati, %d gagal.',
            $berhasil, count($grup), count($dilewati), count($gagal)));

        return ['berhasil' => $berhasil, 'prestasi' => count($grup), 'dilewati' => $dilewati, 'gagal' => $gagal, 'lewat_nama' => $lewatNama];
    }
}
