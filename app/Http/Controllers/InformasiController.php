<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\DokumenMutuController;
use App\Http\Controllers\Admin\KontenController;
use App\Support\Berkas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
        $profil = DB::selectOne('SELECT visi FROM v_vmts_aktif');
        $dosen = collect(DB::select('SELECT v.id, d.nama, d.gelar_depan, d.gelar_belakang, v.jabatan_fungsional, d.bidang_keahlian FROM v_dosen_publik v JOIN dosen d ON d.id = v.id ORDER BY v.id LIMIT 4'));
        $penelitianTerbaru = DB::selectOne('SELECT id, judul, tahun AS mulai FROM v_penelitian_publik ORDER BY tahun DESC, id DESC LIMIT 1');
        $publikasiTerbaru = DB::selectOne('SELECT id, judul, jenis, indeksasi AS indeks, tahun FROM v_publikasi_publik ORDER BY tahun DESC, id DESC LIMIT 1');
        $pkmTerbaru = DB::selectOne('SELECT id, judul, tahun AS tanggal FROM v_pkm_publik ORDER BY tahun DESC, id DESC LIMIT 1');
        $kegiatan = collect(DB::select(
            "SELECT id, judul, kategori, mulai, selesai, mode, lokasi_tautan
               FROM v_kegiatan_publik
              WHERE tampil_beranda = true
              ORDER BY mulai ASC
              LIMIT 4"
        ));

        return [
            'profil' => $profil,
            'dosen' => $dosen->values(),
            'penelitianTerbaru' => $penelitianTerbaru,
            'publikasiTerbaru' => $publikasiTerbaru,
            'pkmTerbaru' => $pkmTerbaru,
            'kegiatan' => $kegiatan->values(),
            'berita' => $berita->values(),
            'pengumuman' => $pengumuman->values(),
            'urls' => ['berita' => route('public.berita'), 'pengumuman' => route('public.pengumuman'), 'dokumenMutu' => route('public.dokumen_mutu'), 'kegiatan' => route('public.kegiatan')],
        ] + $this->statistikProdi();
    }

    /**
     * PB-35 · Statistik publik yang dihitung otomatis dari database (hanya angka agregat, tanpa data pribadi):
     *  - kepakaran dosen per kelompok keahlian (view v_statistik_kepakaran)
     *  - jumlah mahasiswa aktif & alumni (alumni = tabel alumni + mahasiswa berstatus lulus, tanpa dobel)
     *  - angka ringkas beranda: peringkat akreditasi, dosen tetap, bergelar doktor, % lulusan bekerja ≤ 6 bulan
     */
    public function statistikProdi(): array
    {
        $kk = collect(DB::select('SELECT kode, nama, jumlah_dosen FROM v_statistik_kepakaran ORDER BY jumlah_dosen DESC, nama'))
            ->map(fn ($k) => ['kode' => $k->kode, 'nama' => $k->nama, 'jumlah' => (int) $k->jumlah_dosen]);
        $tanpaKk = (int) DB::scalar('SELECT count(*) FROM dosen WHERE aktif AND tampil_publik AND kelompok_keahlian_id IS NULL');
        if ($tanpaKk > 0) {
            $kk->push(['kode' => null, 'nama' => 'Belum ditetapkan', 'jumlah' => $tanpaKk]);
        }
        $totalDosen = $kk->sum('jumlah');

        $mahasiswaAktif = (int) DB::scalar("SELECT count(*) FROM mahasiswa WHERE status = 'aktif'");
        $alumni = (int) DB::scalar("SELECT count(*) FROM (SELECT mahasiswa_id FROM alumni
                                                          UNION SELECT id FROM mahasiswa WHERE status = 'lulus') x");

        $akreditasi = DB::table('akreditasi')->where('aktif', true)->value('peringkat');
        $tracer = DB::selectOne("SELECT jumlah_responden, tunggu_maks_6_bulan FROM v_rekap_tracer
                                  WHERE status = 'diterbitkan' AND jumlah_responden > 0 ORDER BY tahun_lulus_sampai DESC, periode_id DESC LIMIT 1");

        return [
            'statistik' => array_filter([
                'akreditasi' => $akreditasi ? (['unggul' => 'Unggul', 'baik_sekali' => 'Baik Sekali', 'baik' => 'Baik'][$akreditasi] ?? $akreditasi) : null,
                'dosen' => (int) DB::scalar("SELECT count(*) FROM dosen WHERE aktif AND status_kepegawaian = 'tetap'"),
                'doktor' => (int) DB::scalar("SELECT count(DISTINCT d.id) FROM dosen d JOIN riwayat_pendidikan_dosen r ON r.dosen_id = d.id
                                               WHERE d.aktif AND r.jenjang = 'S3'"),
                'mahasiswa' => $mahasiswaAktif,
                'tracer' => $tracer ? (int) round($tracer->tunggu_maks_6_bulan * 100 / $tracer->jumlah_responden) : null,
            ], fn ($v) => $v !== null),
            'kepakaran' => [
                'total_dosen' => $totalDosen,
                'per_kk' => $kk->map(fn ($k) => $k + ['persen' => $totalDosen ? (int) round($k['jumlah'] * 100 / $totalDosen) : 0])->values(),
            ],
            'ringkasan' => ['mahasiswa_aktif' => $mahasiswaAktif, 'alumni' => $alumni],
            'kelompokKeahlian' => DB::table('kelompok_keahlian')->orderBy('nama')->get(['kode', 'nama', 'deskripsi']),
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

    /** UC-01 · Halaman publik Dokumen Mutu / SPMI (hanya status 'terbit' dan is_publik = true). */
    public function dokumenMutu(\Illuminate\Http\Request $request)
    {
        $kategori = array_key_exists($request->query('kategori'), DokumenMutuController::KATEGORI)
            ? $request->query('kategori')
            : null;
        $q = trim((string) $request->query('q', ''));

        $dokumen = DB::table('v_dokumen_mutu_publik')
            ->when($kategori, fn ($query) => $query->where('kategori', $kategori))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $like = '%' . mb_strtolower($q) . '%';
                $sub->whereRaw('lower(judul) LIKE ?', [$like])
                    ->orWhereRaw('lower(nomor_dokumen) LIKE ?', [$like]);
            }))
            ->orderByDesc('tanggal_berlaku')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($d) => [
                'id' => $d->id,
                'nomor_dokumen' => $d->nomor_dokumen,
                'judul' => $d->judul,
                'kategori' => $d->kategori,
                'kategori_label' => DokumenMutuController::KATEGORI[$d->kategori] ?? $d->kategori,
                'versi' => $d->versi,
                'tanggal_berlaku' => $d->tanggal_berlaku,
                'ukuran_byte' => (int) $d->ukuran_byte,
                'url_unduh' => route('public.dokumen_mutu_unduh', $d->id),
            ]);

        return Inertia::render('Publik/DokumenMutu', [
            'dokumen' => $dokumen->values(),
            'kategori' => DokumenMutuController::KATEGORI,
            'filter' => ['kategori' => $kategori, 'q' => $q],
            'urlDasar' => route('public.dokumen_mutu'),
        ]);
    }

    /** Unduh berkas PDF dokumen mutu publik (404 bila draf/arsip/internal). */
    public function dokumenMutuUnduh(int $id)
    {
        $d = DB::table('v_dokumen_mutu_publik')->where('id', $id)->first() ?? abort(404);
        $disk = Berkas::disk('dokumen', $d->file_path);
        abort_unless(Storage::disk($disk)->exists($d->file_path), 404);

        $namaUnduh = Str::slug($d->nomor_dokumen . '-' . $d->judul) ?: 'dokumen-mutu';
        return Storage::disk($disk)->download($d->file_path, Str::limit($namaUnduh, 80, '') . '.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
