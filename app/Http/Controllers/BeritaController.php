<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman publik Berita & Pengumuman (desain Figma Sprint 3).
 *
 * Controller ini SENGAJA tipis: hanya menyiapkan props untuk React.
 * TODO (backend - Niko/Edwin): ganti dataDummy() dengan query model Berita, contoh:
 *   Berita::where('status', 'terbit')
 *       ->when($kategori, fn ($q) => $q->where('kategori', $kategori))
 *       ->when($cari, fn ($q) => $q->where('judul', 'ilike', "%{$cari}%"))
 *       ->latest('terbit_pada')->paginate(6)
 * Bentuk props yang dibaca React ada di komentar setiap method.
 */
class BeritaController extends Controller
{
    /** Kategori chip filter (urutan sesuai Figma). */
    private const KATEGORI = ['berita' => 'Berita', 'pengumuman' => 'Pengumuman', 'prestasi' => 'Prestasi', 'akademik' => 'Akademik', 'beasiswa' => 'Beasiswa'];

    private const PER_HALAMAN = 6;

    /**
     * GET /berita?kategori=&q=&halaman=
     * Props: berita[] {slug, judul, ringkas, kategori, kategori_label, tanggal, foto_url, url},
     *        paginasi {total, halaman, terakhir, dari, sampai}, filter {kategori, q}, kategoriPilihan[], urlDasar
     */
    public function index(Request $request): Response
    {
        $kategori = array_key_exists($request->query('kategori'), self::KATEGORI) ? $request->query('kategori') : '';
        $cari = trim((string) $request->query('q', ''));

        $semua = collect($this->dataDummy())
            ->when($kategori, fn ($c) => $c->where('kategori', $kategori))
            ->when($cari !== '', fn ($c) => $c->filter(fn ($b) => str_contains(mb_strtolower($b['judul']), mb_strtolower($cari))))
            ->sortByDesc('tanggal')
            ->values();

        $total = $semua->count();
        $terakhir = max(1, (int) ceil($total / self::PER_HALAMAN));
        $halaman = min(max(1, (int) $request->query('halaman', 1)), $terakhir);
        $isi = $semua->slice(($halaman - 1) * self::PER_HALAMAN, self::PER_HALAMAN)->values();

        return Inertia::render('Publik/Berita/Index', [
            'berita' => $isi->map(fn ($b) => $this->ringkas($b)),
            'paginasi' => [
                'total' => $total,
                'halaman' => $halaman,
                'terakhir' => $terakhir,
                'dari' => $total ? ($halaman - 1) * self::PER_HALAMAN + 1 : 0,
                'sampai' => ($halaman - 1) * self::PER_HALAMAN + $isi->count(),
            ],
            'filter' => ['kategori' => $kategori, 'q' => $cari],
            'kategoriPilihan' => collect(self::KATEGORI)->map(fn ($label, $nilai) => compact('nilai', 'label'))->values(),
            'urlDasar' => route('public.berita'),
        ]);
    }

    /**
     * GET /berita/{slug}
     * Props: berita {judul, kategori_label, tanggal, penulis, menit_baca, foto_url, paragraf[], tag[]},
     *        lainnya[] {judul, tanggal, url}, urlDaftar, urlHalaman
     */
    public function show(string $slug): Response
    {
        $data = collect($this->dataDummy());
        $b = $data->firstWhere('slug', $slug) ?? abort(404);

        return Inertia::render('Publik/Berita/Detail', [
            'berita' => $this->ringkas($b) + [
                'penulis' => $b['penulis'],
                'menit_baca' => $b['menit_baca'],
                'paragraf' => $b['paragraf'],
                'tag' => $b['tag'],
            ],
            'lainnya' => $data->where('slug', '!=', $slug)->sortByDesc('tanggal')->take(3)->values()
                ->map(fn ($x) => ['judul' => $x['judul'], 'tanggal' => $x['tanggal'], 'url' => route('public.berita_detail', $x['slug'])]),
            'urlDaftar' => route('public.berita'),
            'urlHalaman' => route('public.berita_detail', $slug),
        ]);
    }

    private function ringkas(array $b): array
    {
        return [
            'slug' => $b['slug'],
            'judul' => $b['judul'],
            'ringkas' => $b['ringkas'],
            'kategori' => $b['kategori'],
            'kategori_label' => self::KATEGORI[$b['kategori']],
            'tanggal' => $b['tanggal'],
            'foto_url' => $b['foto'] ? asset('storage/' . $b['foto']) : null,
            'url' => route('public.berita_detail', $b['slug']),
        ];
    }

    /** TODO (backend): data contoh sesuai teks Figma — hapus setelah tabel berita tersedia. */
    private function dataDummy(): array
    {
        $isi = [
            ['Batas pengisian KRS semester Genap [20xx/20xx]', 'pengumuman', '2026-11-24', 'Mahasiswa wajib mengisi KRS di SIAKAD dan berkonsultasi dengan dosen wali sebelum batas waktu.'],
            ['Tim mahasiswa Informatika juara kompetisi pemrograman nasional', 'prestasi', '2026-11-20', 'Tim [nama tim] meraih juara 1 pada [nama kompetisi] tingkat nasional.'],
            ['Kuliah tamu: penerapan AI di industri perbankan', 'berita', '2026-11-17', 'Prodi menghadirkan praktisi [nama perusahaan] untuk berbagi pengalaman penerapan AI.'],
            ['Jadwal seminar proposal tugas akhir periode [bulan]', 'akademik', '2026-11-12', 'Pendaftaran seminar proposal dibuka hingga [tanggal]; berkas diunggah melalui SIAKAD.'],
            ['Visitasi akreditasi Program Studi S1 Informatika', 'berita', '2026-11-05', 'Asesor [lembaga] melakukan visitasi daring dan luring pada [tanggal].'],
            ['Pendaftaran Program Magang Bersertifikat batch [x]', 'pengumuman', '2026-11-01', 'Mahasiswa semester 5 ke atas dapat mendaftar melalui laman resmi MBKM.'],
            ['Pembukaan beasiswa [nama beasiswa] tahun [20xx]', 'beasiswa', '2026-10-28', 'Beasiswa untuk mahasiswa aktif dengan IPK minimal [x,xx]; berkas dikumpulkan ke sekretariat prodi.'],
        ];

        return array_map(fn ($r) => [
            'slug' => \Illuminate\Support\Str::slug($r[0]),
            'judul' => $r[0],
            'kategori' => $r[1],
            'tanggal' => $r[2],
            'ringkas' => $r[3],
            'foto' => null,
            'penulis' => '[Nama Editor]',
            'menit_baca' => 3,
            'paragraf' => [
                '[Paragraf pembuka: ringkasan peristiwa — siapa, apa, kapan, di mana.]',
                '[Paragraf isi: kronologi, kutipan dosen pembimbing atau Ketua Prodi, serta dampak bagi prodi.]',
                '[Paragraf penutup: rencana lanjutan dan ucapan terima kasih kepada mitra.]',
            ],
            'tag' => [self::KATEGORI[$r[1]], 'S1 Informatika'],
        ], $isi);
    }
}
