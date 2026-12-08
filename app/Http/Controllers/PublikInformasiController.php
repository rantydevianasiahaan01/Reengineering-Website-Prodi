<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman publik Galeri, Kontak, dan Kalender Akademik (desain Figma Sprint 3).
 * Berita, Pengumuman, Kurikulum, dan Beranda ditangani InformasiController (PB-30) — tidak diduplikasi di sini.
 *
 * Membaca struktur database yang sudah ada, tanpa model dan tanpa migrasi baru:
 *   - album / foto / berkas : galeri (hanya album berstatus 'terbit')
 *   - pengaturan_situs      : alamat, email, telepon, jam layanan (baris id = 1)
 *   - v_kalender_publik     : kalender akademik berstatus 'terbit'
 * Path berkas ditampilkan sebagai /storage/<path_penyimpanan>, sama seperti halaman Kegiatan.
 */
class PublikInformasiController extends Controller
{
    private const PER_HALAMAN_FOTO = 12;

    /** GET /galeri?album=<id>&halaman= — foto dari album berstatus 'terbit'. */
    public function galeri(Request $request): Response
    {
        $albumTerbit = DB::table('album as a')
            ->where('a.status', 'terbit')
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('foto as f')->whereColumn('f.album_id', 'a.id'))
            ->orderBy('a.nama')
            ->get(['a.id', 'a.nama']);

        $album = (int) $request->query('album', 0);
        if (! $albumTerbit->contains('id', $album)) {
            $album = 0;
        }

        $foto = DB::table('foto as f')
            ->join('album as a', 'a.id', '=', 'f.album_id')
            ->join('berkas as b', 'b.id', '=', 'f.berkas_id')
            ->where('a.status', 'terbit')
            ->when($album > 0, fn ($q) => $q->where('a.id', $album))
            ->orderByDesc('f.created_at')
            ->orderBy('f.urutan')
            ->select('f.id', 'f.alt_text', 'f.keterangan', 'f.created_at', 'a.id as album_id', 'a.nama as album', 'a.kredit', 'b.path_penyimpanan as file')
            ->paginate(self::PER_HALAMAN_FOTO, ['*'], 'halaman')
            ->withQueryString();

        return Inertia::render('Publik/Galeri', [
            'foto' => collect($foto->items())->map(fn ($f) => [
                'id' => (int) $f->id,
                'file' => $f->file,
                'alt_text' => $f->alt_text,
                'keterangan' => $f->keterangan,
                'album' => $f->album,
                'kredit' => $f->kredit,
                'tanggal' => $f->created_at,
            ])->values(),
            'albumPilihan' => $albumTerbit->map(fn ($a) => ['nilai' => (int) $a->id, 'label' => $a->nama])->values(),
            'filter' => ['album' => $album ?: null],
            'paginasi' => [
                'total' => $foto->total(),
                'halaman' => $foto->currentPage(),
                'terakhir' => $foto->lastPage(),
                'dari' => $foto->firstItem() ?? 0,
                'sampai' => $foto->lastItem() ?? 0,
            ],
            'urlDasar' => route('public.galeri'),
        ]);
    }

    /** GET /kontak — info kontak dari pengaturan_situs (kolom kosong tidak ditampilkan). */
    public function kontak(): Response
    {
        $s = DB::table('pengaturan_situs')->where('id', 1)->first();

        return Inertia::render('Publik/Kontak', [
            'info' => [
                'alamat' => $s?->alamat,
                'email' => $s?->email_kontak,
                'telepon' => $s?->telepon,
                'jam_layanan' => $s?->jam_layanan,
            ],
        ]);
    }

    /** GET /kalender — kalender tahun akademik terbaru dari v_kalender_publik. */
    public function kalender(): Response
    {
        $tahun = DB::table('v_kalender_publik')->max('tahun_akademik');
        $acara = $tahun ? DB::table('v_kalender_publik')->where('tahun_akademik', $tahun)
            ->orderBy('tanggal_mulai')->get(['id', 'periode', 'judul', 'kategori', 'tanggal_mulai', 'tanggal_selesai', 'keterangan']) : collect();

        return Inertia::render('Publik/Kalender', [
            'tahunAkademik' => $tahun,
            'acara' => $acara->map(fn ($a) => array_merge((array) $a, ['id' => (int) $a->id]))->values(),
        ]);
    }
}
