<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\KontenController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

/**
 * PB-30 · Halaman publik (tanpa login) untuk Berita, Pengumuman, dan Kurikulum,
 * plus data berita/pengumuman terbaru di Beranda.
 *  - Sumber data: view v_berita_publik / v_pengumuman_publik / v_kurikulum_aktif
 *    (hanya konten berstatus 'terbit' dan kurikulum yang aktif).
 *  - Urutan terbaru lebih dulu + paginasi.
 */
class InformasiController extends Controller
{
    public const PER_HALAMAN_BERITA = 9;
    public const PER_HALAMAN_PENGUMUMAN = 10;

    private function urlPublik(?string $path): ?string
    {
        return $path && Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : null;
    }

    private function kartuBerita(object $b): array
    {
        return [
            'id' => $b->id,
            'judul' => $b->judul,
            'kategori' => KontenController::KATEGORI[$b->kategori] ?? $b->kategori,
            'ringkasan' => $b->ringkasan ?: \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $b->isi), 180),
            'terbit_pada' => $b->diterbitkan_pada,
            'gambar_url' => $this->urlPublik($b->gambar_path),
            'url' => route('public.berita_lihat', $b->slug),
        ];
    }

    private function barisPengumuman(object $p): array
    {
        return [
            'id' => $p->id,
            'judul' => $p->judul,
            'penting' => (bool) $p->penting,
            'berlaku_sampai' => $p->berlaku_sampai,
            'terbit_pada' => $p->diterbitkan_pada,
            'lampiran_url' => $this->urlPublik($p->lampiran_path),
            'url' => route('public.pengumuman_lihat', $p->slug),
        ];
    }

    /** Beranda: berita & pengumuman terbaru (data lain beranda ditambah di PB-35). */
    public function beranda()
    {
        return Inertia::render('Publik/Index', $this->dataBeranda());
    }

    protected function dataBeranda(): array
    {
        $berita = DB::table('v_berita_publik')->orderByDesc('diterbitkan_pada')->orderByDesc('id')->limit(3)->get()
            ->map(fn ($b) => $this->kartuBerita($b));
        $pengumuman = DB::table('v_pengumuman_publik')->orderByDesc('penting')->orderByDesc('diterbitkan_pada')->orderByDesc('id')->limit(5)->get()
            ->map(fn ($p) => $this->barisPengumuman($p));

        return [
            'berita' => $berita->values(),
            'pengumuman' => $pengumuman->values(),
            'urls' => ['berita' => route('public.berita'), 'pengumuman' => route('public.pengumuman')],
        ];
    }

    public function berita(\Illuminate\Http\Request $request)
    {
        $kategori = array_key_exists($request->query('kategori'), KontenController::KATEGORI) ? $request->query('kategori') : null;
        $halaman = DB::table('v_berita_publik')
            ->when($kategori, fn ($q) => $q->where('kategori', $kategori))
            ->orderByDesc('diterbitkan_pada')->orderByDesc('id')
            ->paginate(self::PER_HALAMAN_BERITA)->withQueryString()
            ->through(fn ($b) => $this->kartuBerita($b));

        return Inertia::render('Publik/Berita/Index', [
            'berita' => $halaman,
            'kategori' => KontenController::KATEGORI,
            'kategoriAktif' => $kategori,
            'urlDasar' => route('public.berita'),
        ]);
    }

    public function beritaLihat(string $slug)
    {
        $b = DB::table('v_berita_publik')->where('slug', $slug)->first() ?? abort(404);
        $lain = DB::table('v_berita_publik')->where('id', '<>', $b->id)->orderByDesc('diterbitkan_pada')->limit(3)->get()
            ->map(fn ($x) => $this->kartuBerita($x));

        return Inertia::render('Publik/Berita/Detail', [
            'berita' => $this->kartuBerita($b) + ['isi' => $b->isi, 'penulis' => $b->penulis],
            'lainnya' => $lain->values(),
            'urlDaftar' => route('public.berita'),
        ]);
    }

    public function pengumuman()
    {
        $halaman = DB::table('v_pengumuman_publik')
            ->orderByDesc('penting')->orderByDesc('diterbitkan_pada')->orderByDesc('id')
            ->paginate(self::PER_HALAMAN_PENGUMUMAN)->withQueryString()
            ->through(fn ($p) => $this->barisPengumuman($p));

        return Inertia::render('Publik/Pengumuman/Index', ['pengumuman' => $halaman]);
    }

    public function pengumumanLihat(string $slug)
    {
        $p = DB::table('v_pengumuman_publik')->where('slug', $slug)->first() ?? abort(404);

        return Inertia::render('Publik/Pengumuman/Detail', [
            'pengumuman' => $this->barisPengumuman($p) + ['isi' => $p->isi],
            'urlDaftar' => route('public.pengumuman'),
        ]);
    }

    /** Kurikulum aktif, dikelompokkan per semester beserta mata kuliahnya. */
    public function kurikulum()
    {
        $k = DB::table('kurikulum')->where('aktif', true)->first();
        $mk = collect(DB::select(
            "SELECT v.semester, v.mata_kuliah_id, v.kode, v.nama, v.sks, v.sifat, v.deskripsi, v.rps_path,
                    (SELECT string_agg(DISTINCT d.nama, ', ') FROM pengampu p JOIN dosen d ON d.id = p.dosen_id
                      WHERE p.mata_kuliah_id = v.mata_kuliah_id AND p.koordinator) AS koordinator
               FROM v_kurikulum_aktif v ORDER BY v.semester, v.kode"))
            ->map(fn ($m) => [
                'kode' => $m->kode, 'nama' => $m->nama, 'sks' => (int) $m->sks, 'sifat' => $m->sifat,
                'semester' => (int) $m->semester, 'deskripsi' => $m->deskripsi,
                'koordinator' => $m->koordinator, 'rps_url' => $this->urlPublik($m->rps_path),
            ]);
        $semester = $mk->groupBy('semester')->map(fn ($daftar, $s) => [
            'semester' => (int) $s,
            'sks' => $daftar->sum('sks'),
            'mataKuliah' => $daftar->values(),
        ])->sortKeys()->values();
        $sk = $k?->sk_berkas_id ? DB::table('berkas')->find($k->sk_berkas_id) : null;

        return Inertia::render('Publik/Kurikulum', [
            'kurikulum' => $k ? [
                'nama' => $k->nama,
                'tahun' => $k->tahun_berlaku,
                'total_sks' => $mk->sum('sks'),
                'jumlah_mk' => $mk->count(),
                'jumlah_semester' => max(8, (int) $mk->max('semester')),
                'sk_url' => $this->urlPublik($sk?->path_penyimpanan),
            ] : null,
            'semester' => $semester,
        ]);
    }
}
