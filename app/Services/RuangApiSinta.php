<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Sumber SINTA lewat RuangAPI (https://ruangapi.id/api/research/sinta), dipakai SinkronEksternal
 * bila RUANGAPI_KEY diisi. Bila kosong, pembacaan halaman profil SINTA PB-31 tetap dipakai.
 *
 *  - Dipanggil HANYA dari backend (tombol admin). Halaman publik membaca database lokal.
 *  - API key dikirim lewat header x-api-key, hanya dari .env; tidak pernah dicatat/ dikirim ke React.
 *  - Satu panggilan GET /author/{sintaId} per dosen (berbayar per request).
 *
 * Bentuk respons dipetakan dari contoh ASLI (tests/Fixtures/ruangapi/author-*.json):
 *   {project, data:{authorId, name, affiliationId, affiliationName, departmentName,
 *    metrics:{sintaScoreOverall, sintaScore3Yr, indexes:{scopus|googleScholar|webOfScience:
 *    {articles, citations, citedDocuments, hIndex, i10Index, gIndex}}}, view, items:[{title, url,
 *    publicationName, publicationUrl, authors, year, citedByCount, doi, quartile}]}, timestamp}
 */
class RuangApiSinta
{
    public function __construct(private readonly array $config)
    {
    }

    public static function dariConfig(): self
    {
        return new self((array) config('services.ruangapi', []));
    }

    public function siap(): bool
    {
        return filled($this->config['key'] ?? null);
    }

    /** Data mentah author (isi "data"). */
    public function author(string $sintaId): array
    {
        $query = filled($this->config['view'] ?? null) ? ['view' => $this->config['view']] : [];
        try {
            $res = Http::baseUrl(rtrim((string) ($this->config['base_url'] ?? 'https://api.ruangapi.id/v1/research:sinta'), '/'))
                ->withHeaders(['x-api-key' => (string) $this->config['key']])
                ->acceptJson()
                ->timeout(max(1, (int) ($this->config['timeout'] ?? 20)))
                // 3 percobaan total, hanya bila koneksi putus / server 5xx
                ->retry(3, 700, fn ($e) => $e instanceof ConnectionException
                    || ($e instanceof RequestException && $e->response->serverError()), throw: false)
                ->get('/author/' . rawurlencode($sintaId), $query);
        } catch (ConnectionException) {
            throw SinkronEksternal::galat('sumber_tidak_tersedia', 'RuangAPI tidak dapat dihubungi (koneksi gagal / waktu habis).');
        }

        $status = $res->status();
        if ($status === 401 || $status === 403) {
            throw SinkronEksternal::galat('sumber_tidak_tersedia', "API key RuangAPI ditolak (HTTP {$status}). Periksa RUANGAPI_KEY dan paket langganan.");
        }
        if ($status === 402 || $status === 429) {
            throw SinkronEksternal::galat('sumber_tidak_tersedia', "Kuota/batas RuangAPI habis (HTTP {$status}). Coba lagi nanti.");
        }
        if ($status === 404) {
            throw SinkronEksternal::galat('id_tidak_valid', "Profil SINTA dengan ID {$sintaId} tidak ditemukan.");
        }
        $json = $res->json();
        $data = is_array($json) ? ($json['data'] ?? $json['content'] ?? null) : null;
        if (!$res->successful() || !is_array($data)) {
            throw SinkronEksternal::galat('sumber_tidak_tersedia', "RuangAPI membalas galat (HTTP {$status}).");
        }

        return $data;
    }

    /**
     * Petakan data author ke baris tabel lokal.
     *
     * @return array{sinta: array, scopus: array, publikasi: list<array>}
     */
    public function petakan(array $d, string $sintaId): array
    {
        if ((string) ($d['authorId'] ?? '') !== $sintaId || !is_array($d['metrics'] ?? null)) {
            throw SinkronEksternal::galat('id_tidak_valid', "Profil SINTA dengan ID {$sintaId} tidak ditemukan atau formatnya berubah.");
        }

        // pastikan ID SINTA memang milik dosen Informatika IT Del (mencegah salah ketik ID dosen lain)
        $afiliasi = trim((string) ($this->config['affiliation_id'] ?? ''));
        $prodi = trim((string) ($this->config['prodi'] ?? ''));
        if (($afiliasi !== '' && (string) ($d['affiliationId'] ?? '') !== $afiliasi)
            || ($prodi !== '' && !Str::contains((string) ($d['departmentName'] ?? ''), $prodi, true))) {
            throw SinkronEksternal::galat('id_tidak_valid', sprintf('SINTA ID %s milik %s (%s, %s), bukan dosen %s IT Del. Periksa SINTA ID di Data Dosen.',
                $sintaId, $d['name'] ?? '?', $d['affiliationName'] ?? '?', $d['departmentName'] ?? '?', $prodi ?: 'prodi ini'));
        }

        $m = $d['metrics'];
        $indeks = fn (string $k) => is_array($m['indexes'][$k] ?? null) ? $m['indexes'][$k] : [];
        $gs = $indeks('googleScholar');
        $sc = $indeks('scopus');

        return [
            // baris 'sinta': skor SINTA + statistik Google Scholar (sama seperti pembacaan halaman PB-31)
            'sinta' => [
                'skor_keseluruhan' => self::bil($m['sintaScoreOverall'] ?? null),
                'skor_3_tahun' => self::bil($m['sintaScore3Yr'] ?? null),
                'h_index' => self::bulat($gs['hIndex'] ?? null),
                'i10_index' => self::bulat($gs['i10Index'] ?? null),
                'jumlah_dokumen' => self::bulat($gs['articles'] ?? null),
                'jumlah_sitasi' => self::bulat($gs['citations'] ?? null),
            ],
            // baris 'scopus': statistik Scopus versi SINTA (tanpa skor)
            'scopus' => [
                'skor_keseluruhan' => null,
                'skor_3_tahun' => null,
                'h_index' => self::bulat($sc['hIndex'] ?? null),
                'i10_index' => self::bulat($sc['i10Index'] ?? null),
                'jumlah_dokumen' => self::bulat($sc['articles'] ?? null),
                'jumlah_sitasi' => self::bulat($sc['citations'] ?? null),
            ],
            'publikasi' => self::publikasi($d['items'] ?? []),
        ];
    }

    /** Daftar publikasi (tab Google Scholar SINTA): judul+tahun ganda dibuang, yang tanpa tahun dilewati. */
    public static function publikasi(mixed $items): array
    {
        $hasil = [];
        foreach (is_array($items) ? $items : [] as $i) {
            $judul = trim((string) ($i['title'] ?? ''));
            $tahun = (int) ($i['year'] ?? 0);
            if ($judul === '' || $tahun < 1950 || $tahun > 2100) {
                continue;
            }
            // tidak ada ID dokumen di respons -> ID stabil dari judul + tahun
            $id = 'gs:' . substr(sha1(Str::lower(preg_replace('/\s+/', ' ', $judul)) . '|' . $tahun), 0, 32);
            if (isset($hasil[$id])) {
                continue;
            }
            $media = trim((string) ($i['publicationName'] ?? ''));
            // "Procedia Computer Science 289, 610-619, 2026" -> tanpa ", 2026"; buang "…" di ujung
            $media = preg_replace('/[\s,\x{2026}]+$/u', '', preg_replace('/,\s*' . $tahun . '\s*$/', '', $media)) ?: '-';
            $doi = is_string($i['doi'] ?? null) && preg_match('/^10\.\d{4,9}\/\S+$/i', $i['doi']) ? $i['doi'] : null;
            $kuartil = in_array($i['quartile'] ?? null, ['Q1', 'Q2', 'Q3', 'Q4'], true) ? $i['quartile'] : null;

            $hasil[$id] = [
                'id_eksternal' => $id,
                'judul' => Str::limit($judul, 400, ''),
                'jenis' => self::jenis($media),
                'nama_media' => Str::limit($media, 250, ''),
                'tahun' => $tahun,
                'doi' => $doi ? Str::limit($doi, 150, '') : null,
                'kuartil' => $kuartil,
                'indeksasi' => 'tidak_terindeks',   // tab Google Scholar tidak menyebut indeksasi
                'jumlah_sitasi' => max(0, (int) ($i['citedByCount'] ?? 0)),
                'anggota_lain' => filled($i['authors'] ?? null) ? Str::limit(trim($i['authors']), 500, '') : null,
                'tautan' => self::tautan($i['publicationUrl'] ?? $i['url'] ?? null),
            ];
        }

        return array_values($hasil);
    }

    /** Perkiraan jenis dari nama media (perkiraan, bisa dikoreksi admin). */
    public static function jenis(string $media): string
    {
        $m = Str::lower($media);
        if (Str::contains($m, ['conference', 'proceeding', 'procedia', 'prosiding', 'seminar', 'symposium', 'konferensi'])) {
            return 'prosiding';
        }
        if (Str::contains($m, ['journal', 'jurnal', 'transactions', 'review', 'letters'])) {
            return 'jurnal';
        }

        return 'lainnya';
    }

    /** URL dari respons bisa berisi spasi/kutip (tautan pencarian Scholar) -> di-encode agar valid. */
    public static function tautan(mixed $url): ?string
    {
        if (!is_string($url) || !preg_match('#^https?://#i', $url)) {
            return null;
        }
        $url = str_replace([' ', "'", '"'], ['%20', '%27', '%22'], trim($url));

        return strlen($url) <= 500 && preg_match('#^https?://\S+$#i', $url) ? $url : null;
    }

    private static function bil(mixed $v): ?float
    {
        return is_numeric($v) && $v >= 0 ? (float) $v : null;
    }

    private static function bulat(mixed $v): ?int
    {
        return is_numeric($v) && $v >= 0 ? (int) $v : null;
    }
}
