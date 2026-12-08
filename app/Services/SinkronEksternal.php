<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * PB-31 · Pembaruan data SINTA & Scopus berdasarkan ID yang tersimpan di tabel dosen.
 *
 *  SINTA  : bila RUANGAPI_KEY diisi -> RuangAPI (RuangApiSinta): skor, statistik Google Scholar & Scopus,
 *           dan daftar publikasi dalam satu panggilan. Bila kosong -> halaman profil
 *           https://sinta.kemdiktisaintek.go.id/authors/profile/{id} dibaca (cara PB-31).
 *  Scopus : Elsevier API (butuh SCOPUS_API_KEY di .env, gratis di https://dev.elsevier.com)
 *           - Author Retrieval API  -> h-index, jumlah dokumen, jumlah sitasi
 *           - Scopus Search API     -> daftar publikasi terbaru (disimpan ke tabel publikasi, sumber = 'scopus')
 *
 *  Aturan penting (AC-3): bila ID tidak valid / sumber tidak bisa diakses, metrik & publikasi LAMA TIDAK dihapus.
 *  Data baru hanya ditulis setelah semua pengambilan berhasil (dalam satu transaksi). Setiap percobaan
 *  dicatat di tabel sinkronisasi_eksternal (berhasil / gagal + jenis galat + pesan).
 */
class SinkronEksternal
{
    public const SUMBER = ['sinta', 'scopus'];

    /** Galat yang pesannya aman ditampilkan ke admin. */
    public static function galat(string $jenis, string $pesan): GalatSinkron
    {
        return new GalatSinkron($jenis, $pesan);
    }

    /**
     * Jalankan pembaruan satu sumber untuk satu dosen. Mengembalikan baris sinkronisasi_eksternal.
     */
    public function jalankan(int $dosenId, string $sumber, ?int $userId): object
    {
        $dosen = DB::table('dosen')->find($dosenId) ?? throw new \InvalidArgumentException('Dosen tidak ditemukan.');
        $mulai = now();
        $hasil = ['baru' => 0, 'diperbarui' => 0];

        try {
            $id = trim((string) ($sumber === 'sinta' ? $dosen->sinta_id : $dosen->scopus_id));
            if ($id === '') {
                throw self::galat('id_tidak_valid', ($sumber === 'sinta' ? 'SINTA ID' : 'Scopus Author ID') . ' dosen belum diisi.');
            }
            if (!preg_match('/^\d{3,15}$/', $id)) {
                throw self::galat('id_tidak_valid', "ID \"{$id}\" tidak valid (harus berupa angka).");
            }

            // 1) ambil semua data dulu (belum menyentuh database)
            $tambahan = [];   // baris metrik sumber lain dari panggilan yang sama (RuangAPI)
            $ruang = RuangApiSinta::dariConfig();
            if ($sumber === 'sinta' && $ruang->siap()) {
                // RUANGAPI_KEY diisi -> SINTA lewat RuangAPI: skor + statistik + publikasi dalam 1 panggilan
                $h = $ruang->petakan($ruang->author($id), $id);
                [$metrik, $publikasi] = [$h['sinta'], $h['publikasi']];
                if (blank(config('services.scopus.key'))) {
                    $tambahan['scopus'] = $h['scopus'];   // tanpa kunci Elsevier: statistik Scopus versi SINTA
                }
            } else {
                // PB-31: baca halaman profil SINTA / Elsevier API
                [$metrik, $publikasi] = $sumber === 'sinta' ? [$this->ambilSinta($id), []] : $this->ambilScopus($id);
            }

            // 2) baru tulis, sekaligus, dalam satu transaksi
            DB::transaction(function () use ($dosenId, $sumber, $metrik, $tambahan, $publikasi, $userId, &$hasil) {
                foreach ([$sumber => $metrik] + $tambahan as $sumberMetrik => $nilai) {
                    DB::table('metrik_penulis')->upsert(
                        [$nilai + ['dosen_id' => $dosenId, 'sumber' => $sumberMetrik, 'diperbarui_pada' => now()]],
                        ['dosen_id', 'sumber'],
                        ['skor_keseluruhan', 'skor_3_tahun', 'h_index', 'i10_index', 'jumlah_dokumen', 'jumlah_sitasi', 'diperbarui_pada']
                    );
                }
                foreach ($publikasi as $p) {
                    $kunci = ['dosen_id' => $dosenId, 'sumber' => $sumber, 'id_eksternal' => $p['id_eksternal']];
                    $ada = DB::table('publikasi')->where($kunci)->first();
                    if ($ada) {
                        DB::table('publikasi')->where('id', $ada->id)->update(array_diff_key($p, $kunci) + ['disinkronkan_pada' => now()]);
                        $hasil['diperbarui']++;
                    } else {
                        // data dari basis data resmi -> langsung berstatus disetujui (tampil di profil)
                        DB::table('publikasi')->insert($p + $kunci + [
                            'status' => 'disetujui', 'disinkronkan_pada' => now(),
                            'dibuat_oleh' => $userId ?? DB::table('dosen')->where('id', $dosenId)->value('user_id') ?? DB::table('users')->min('id'),
                            'diverifikasi_oleh' => $userId, 'diverifikasi_pada' => now(),
                        ]);
                        $hasil['baru']++;
                    }
                }
            });

            $log = ['status' => 'berhasil', 'jenis_galat' => null, 'pesan_error' => null];
        } catch (ConnectionException $e) {
            $log = ['status' => 'gagal', 'jenis_galat' => 'sumber_tidak_tersedia',
                'pesan_error' => strtoupper($sumber) . ' tidak dapat dihubungi (koneksi gagal / waktu habis). Data lama tetap dipakai.'];
        } catch (GalatSinkron $e) {
            $log = ['status' => 'gagal', 'jenis_galat' => $e->jenis,
                'pesan_error' => Str::limit($e->getMessage(), 480) . ' Data lama tetap dipakai.'];
        } catch (\Throwable $e) {
            report($e);
            $log = ['status' => 'gagal', 'jenis_galat' => 'lainnya',
                'pesan_error' => Str::limit('Kesalahan tak terduga: ' . $e->getMessage(), 480) . ' Data lama tetap dipakai.'];
        }

        $logId = DB::table('sinkronisasi_eksternal')->insertGetId($log + [
            'dosen_id' => $dosenId, 'sumber' => $sumber, 'dijalankan_oleh' => $userId,
            'publikasi_baru' => $hasil['baru'], 'publikasi_diperbarui' => $hasil['diperbarui'],
            'mulai_pada' => $mulai, 'selesai_pada' => now(),
        ]);

        return DB::table('sinkronisasi_eksternal')->find($logId);
    }

    /* ------------------------------------------------------------------ SINTA */

    /** Angka gaya Indonesia: "1.234" -> 1234, "12,5" -> 12.5 */
    public static function angka(?string $s): ?float
    {
        if ($s === null || trim($s) === '') {
            return null;
        }
        return (float) str_replace(['.', ','], ['', '.'], trim($s));
    }

    public function ambilSinta(string $id): array
    {
        $res = Http::timeout(15)->withHeaders(['User-Agent' => 'WebsiteProdiInformatika/1.0'])
            ->get(rtrim(config('services.sinta.url'), '/') . "/authors/profile/{$id}");
        if ($res->status() === 404) {
            throw self::galat('id_tidak_valid', "Profil SINTA dengan ID {$id} tidak ditemukan.");
        }
        if ($res->failed()) {
            throw self::galat('sumber_tidak_tersedia', "SINTA sedang tidak dapat diakses (HTTP {$res->status()}).");
        }
        return self::uraiSinta($res->body(), $id);
    }

    /** Ambil skor & statistik dari HTML profil SINTA (public static agar mudah diuji). */
    public static function uraiSinta(string $html, string $id = ''): array
    {
        $teks = preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html))));
        $skor = fn (string $label) => preg_match('/([\d.,]+)\s*' . preg_quote($label, '/') . '/i', $teks, $m) ? self::angka($m[1]) : null;
        $overall = $skor('SINTA Score Overall');
        $tigaTahun = $skor('SINTA Score 3Yr');
        if ($overall === null && $tigaTahun === null) {
            // halaman terbuka tetapi bukan profil penulis (ID salah -> SINTA mengalihkan ke halaman lain)
            throw self::galat('id_tidak_valid', "Profil SINTA dengan ID {$id} tidak ditemukan atau formatnya berubah.");
        }

        // Tabel statistik: baris "H-Index | Scopus | GScholar | WOS" -> dipakai kolom Google Scholar
        $baris = function (string $label) use ($teks) {
            return preg_match('/\b' . preg_quote($label, '/') . '\s+([\d.,]+)\s+([\d.,]+)\s+([\d.,]+)/i', $teks, $m)
                ? (int) self::angka($m[2]) : null;
        };

        return [
            'skor_keseluruhan' => $overall,
            'skor_3_tahun' => $tigaTahun,
            'h_index' => $baris('H-Index'),
            'i10_index' => $baris('i10-Index'),
            'jumlah_dokumen' => $baris('Article'),
            'jumlah_sitasi' => $baris('Citation'),
        ];
    }

    /* ----------------------------------------------------------------- SCOPUS */

    private function scopus(string $path, array $query = []): array
    {
        $kunci = config('services.scopus.key');
        if (blank($kunci)) {
            throw self::galat('sumber_tidak_tersedia', 'Kunci API Scopus belum diatur (isi SCOPUS_API_KEY di file .env).');
        }
        $res = Http::timeout(20)->acceptJson()
            ->withHeaders(['X-ELS-APIKey' => $kunci])
            ->get(rtrim(config('services.scopus.url'), '/') . $path, $query);

        if ($res->status() === 404 || $res->status() === 400) {
            throw self::galat('id_tidak_valid', 'Scopus Author ID tidak ditemukan.');
        }
        if (in_array($res->status(), [401, 403], true)) {
            throw self::galat('sumber_tidak_tersedia', 'Kunci API Scopus ditolak (tidak valid atau tidak punya akses).');
        }
        if ($res->status() === 429) {
            throw self::galat('sumber_tidak_tersedia', 'Batas permintaan API Scopus tercapai. Coba lagi nanti.');
        }
        if ($res->failed()) {
            throw self::galat('sumber_tidak_tersedia', "Scopus sedang tidak dapat diakses (HTTP {$res->status()}).");
        }
        return $res->json() ?? [];
    }

    /** @return array{0: array, 1: array<int, array>} [metrik, daftar publikasi] */
    public function ambilScopus(string $id): array
    {
        $penulis = $this->scopus("/content/author/author_id/{$id}", ['view' => 'METRICS'])['author-retrieval-response'][0] ?? null;
        if (!$penulis || ($penulis['@status'] ?? 'found') !== 'found') {
            throw self::galat('id_tidak_valid', "Scopus Author ID {$id} tidak ditemukan.");
        }
        $core = $penulis['coredata'] ?? [];
        $metrik = [
            'skor_keseluruhan' => null,
            'skor_3_tahun' => null,
            'h_index' => isset($penulis['h-index']) ? (int) $penulis['h-index'] : null,
            'i10_index' => null,
            'jumlah_dokumen' => isset($core['document-count']) ? (int) $core['document-count'] : null,
            'jumlah_sitasi' => isset($core['citation-count']) ? (int) $core['citation-count']
                : (isset($core['cited-by-count']) ? (int) $core['cited-by-count'] : null),
        ];

        $entri = $this->scopus('/content/search/scopus', [
            'query' => "AU-ID({$id})", 'sort' => '-coverDate', 'count' => 25,
        ])['search-results']['entry'] ?? [];

        $publikasi = collect($entri)
            ->filter(fn ($e) => !isset($e['error']) && !empty($e['eid']) && !empty($e['dc:title']))
            ->map(fn ($e) => self::petakanScopus($e))
            ->filter()
            ->values()->all();

        return [$metrik, $publikasi];
    }

    /** Satu entri Scopus Search API -> kolom tabel publikasi. */
    public static function petakanScopus(array $e): ?array
    {
        $tahun = (int) substr((string) ($e['prism:coverDate'] ?? ''), 0, 4);
        if ($tahun < 1950 || $tahun > 2100) {
            return null;
        }
        $jenis = match (strtolower($e['prism:aggregationType'] ?? '')) {
            'journal' => 'jurnal',
            'conference proceeding' => 'prosiding',
            'trade journal' => 'majalah',
            default => 'lainnya',
        };
        $doi = $e['prism:doi'] ?? null;
        $issn = preg_replace('/[^0-9Xx]/', '', (string) ($e['prism:issn'] ?? $e['prism:eIssn'] ?? ''));
        $tautan = collect($e['link'] ?? [])->firstWhere('@ref', 'scopus')['@href'] ?? null;

        return [
            'id_eksternal' => Str::limit($e['eid'], 100, ''),
            'judul' => Str::limit(trim($e['dc:title']), 400, ''),
            'jenis' => $jenis,
            'nama_media' => Str::limit($e['prism:publicationName'] ?? '-', 250, ''),
            'tahun' => $tahun,
            'volume' => Str::limit($e['prism:volume'] ?? '', 20, '') ?: null,
            'nomor' => Str::limit($e['prism:issueIdentifier'] ?? '', 20, '') ?: null,
            'halaman' => Str::limit($e['prism:pageRange'] ?? '', 30, '') ?: null,
            'doi' => $doi && preg_match('/^10\.\d{4,9}\/\S+$/i', $doi) ? Str::limit($doi, 150, '') : null,
            'issn' => strlen($issn) === 8 ? substr($issn, 0, 4) . '-' . substr($issn, 4) : null,
            'indeksasi' => 'scopus',
            'jumlah_sitasi' => max(0, (int) ($e['citedby-count'] ?? 0)),
            'tautan' => $tautan && preg_match('#^https?://\S+$#', $tautan) ? Str::limit($tautan, 500, '') : null,
        ];
    }
}
