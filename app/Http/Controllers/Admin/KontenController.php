<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Berkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * PB-30 · Kelola Berita & Pengumuman (Admin Prodi / Editor) + Mitra kerja sama (tab Mitra).
 *  - Status draf / terbit / arsip; hanya 'terbit' yang tampil di situs (view v_berita_publik, v_pengumuman_publik).
 *  - diterbitkan_pada diisi otomatis oleh trigger fn_set_diterbitkan() saat status menjadi 'terbit'.
 *  - Slug dibuat dari judul (unik) untuk URL publik /berita/{slug} dan /pengumuman/{slug}.
 */
class KontenController extends Controller
{
    public const KATEGORI = ['umum' => 'Umum', 'akademik' => 'Akademik', 'prestasi' => 'Prestasi',
        'riset' => 'Riset', 'kegiatan' => 'Kegiatan', 'kerja_sama' => 'Kerja Sama'];
    public const STATUS = ['draf' => 'Draf', 'terbit' => 'Terbit', 'arsip' => 'Arsip'];
    /** Kategori mitra (urutan = urutan tampil di situs). */
    public const KATEGORI_MITRA = ['industri' => 'Mitra Industri & Teknologi', 'perguruan_tinggi' => 'Perguruan Tinggi & Konsorsium Akademik',
        'riset' => 'Lembaga Riset & Keamanan Siber'];

    public function index(Request $request)
    {
        $berita = collect(DB::select(
            'SELECT b.id, b.judul, b.slug, b.kategori, b.ringkasan, b.isi, b.status, b.diterbitkan_pada, b.updated_at,
                    b.gambar_berkas_id, g.path_penyimpanan AS gambar_path, u.nama AS penulis
               FROM berita b JOIN users u ON u.id = b.penulis_id LEFT JOIN berkas g ON g.id = b.gambar_berkas_id
              ORDER BY COALESCE(b.diterbitkan_pada, b.created_at) DESC, b.id DESC'))
            ->map(function ($b) {
                $b->gambar_url = $b->gambar_path && Storage::disk('public')->exists($b->gambar_path) ? Storage::disk('public')->url($b->gambar_path) : null;
                $b->url_publik = $b->status === 'terbit' ? route('public.berita_lihat', $b->slug) : null;
                return $b;
            });
        $pengumuman = collect(DB::select(
            'SELECT p.id, p.judul, p.slug, p.isi, p.penting, p.berlaku_sampai, p.status, p.diterbitkan_pada,
                    p.lampiran_berkas_id, u.nama AS penulis
               FROM pengumuman p JOIN users u ON u.id = p.penulis_id
              ORDER BY COALESCE(p.diterbitkan_pada, p.created_at) DESC, p.id DESC'))
            ->map(function ($p) {
                $p->url_publik = $p->status === 'terbit' ? route('public.pengumuman_lihat', $p->slug) : null;
                $p->url_lampiran = $p->lampiran_berkas_id ? route('admin.berkas.unduh', $p->lampiran_berkas_id) : null;
                $p->kedaluwarsa = $p->berlaku_sampai && $p->berlaku_sampai < now()->toDateString();
                return $p;
            });

        $mitra = collect(DB::select(
            "SELECT m.id, m.kategori, m.nama, m.bentuk_kerja_sama, m.tautan, m.urutan, m.tampil, m.logo_berkas_id, m.logo_statis,
                    g.path_penyimpanan AS logo_path
               FROM mitra m LEFT JOIN berkas g ON g.id = m.logo_berkas_id
              ORDER BY array_position(ARRAY['industri','perguruan_tinggi','riset']::varchar[], m.kategori), m.urutan, m.nama"))
            ->map(function ($m) {
                $m->logo_url = \App\Support\Mitra::urlLogo($m->logo_path, $m->logo_statis);
                unset($m->logo_path, $m->logo_statis);
                return $m;
            });

        return Inertia::render('Admin/Konten/Index', [
            'tab' => in_array($request->query('tab'), ['pengumuman', 'mitra'], true) ? $request->query('tab') : 'berita',
            'berita' => $berita->values(),
            'pengumuman' => $pengumuman->values(),
            'mitra' => $mitra->values(),
            'kategori' => self::KATEGORI,
            'kategoriMitra' => self::KATEGORI_MITRA,
            'status' => self::STATUS,
            'url' => [
                'simpan_berita' => route('admin.berita.simpan'),
                'simpan_pengumuman' => route('admin.pengumuman.simpan'),
                'simpan_mitra' => route('admin.mitra.simpan'),
                'mitra_publik' => route('public.profil') . '#mitra',
                'berita_publik' => route('public.berita'),
                'pengumuman_publik' => route('public.pengumuman'),
            ],
        ]);
    }

    /** Slug unik dari judul; slug lama dipertahankan saat mengubah agar tautan yang sudah dibagikan tidak rusak. */
    private function slug(string $tabel, string $judul, ?object $lama): string
    {
        if ($lama) {
            return $lama->slug;
        }
        $dasar = Str::limit(Str::slug($judul), 240, '') ?: 'konten';
        $slug = $dasar;
        for ($i = 2; DB::table($tabel)->where('slug', $slug)->exists(); $i++) {
            $slug = "{$dasar}-{$i}";
        }
        return $slug;
    }

    public function simpanBerita(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? (DB::table('berita')->find($id) ?? abort(404)) : null;
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'kategori' => ['required', Rule::in(array_keys(self::KATEGORI))],
            'ringkasan' => ['nullable', 'string', 'max:500'],
            'isi' => ['required', 'string', 'max:50000'],
            'status' => ['required', Rule::in(array_keys(self::STATUS))],
            'gambar' => Berkas::aturan('foto'),
        ], [
            'required' => ':attribute wajib diisi.',
            'gambar.mimes' => Berkas::PESAN['foto'], 'gambar.max' => Berkas::PESAN['foto'],
        ], ['judul' => 'Judul', 'isi' => 'Isi berita', 'kategori' => 'Kategori', 'status' => 'Status']);
        unset($data['gambar']);
        $data['slug'] = $this->slug('berita', $data['judul'], $lama);

        $fileBaru = [];
        $gambarLama = null;
        try {
            DB::transaction(function () use ($request, &$id, $lama, &$data, &$fileBaru, &$gambarLama) {
                if ($request->hasFile('gambar')) {
                    $data['gambar_berkas_id'] = Berkas::simpan($request->file('gambar'), 'foto', 'berita', $request->user()->id, $fileBaru);
                    $gambarLama = $lama?->gambar_berkas_id;
                }
                if ($lama) {
                    DB::table('berita')->where('id', $id)->update($data);
                } else {
                    $id = DB::table('berita')->insertGetId($data + ['penulis_id' => $request->user()->id]);
                }
                ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'berita', $id, "Berita: {$data['judul']} ({$data['status']})");
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }
        Berkas::hapus($gambarLama);

        return redirect()->route('admin.berita')->with('ok', $data['status'] === 'terbit'
            ? 'Berita disimpan dan terbit di situs.' : 'Berita disimpan sebagai ' . strtolower(self::STATUS[$data['status']]) . ' (belum tampil di situs).');
    }

    public function hapusBerita(Request $request, int $id)
    {
        $b = DB::table('berita')->find($id) ?? abort(404);
        DB::table('berita')->where('id', $id)->delete();
        Berkas::hapus($b->gambar_berkas_id);
        ActivityLog::record($request->user()->id, 'hapus', 'berita', $id, "Berita: {$b->judul}");

        return redirect()->route('admin.berita')->with('ok', 'Berita dihapus.');
    }

    public function simpanPengumuman(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? (DB::table('pengumuman')->find($id) ?? abort(404)) : null;
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string', 'max:20000'],
            'penting' => ['boolean'],
            'berlaku_sampai' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(self::STATUS))],
            'lampiran' => Berkas::aturan('dokumen'),
        ], [
            'required' => ':attribute wajib diisi.',
            'lampiran.mimes' => Berkas::PESAN['dokumen'], 'lampiran.max' => Berkas::PESAN['dokumen'],
        ], ['judul' => 'Judul', 'isi' => 'Isi pengumuman', 'status' => 'Status']);
        unset($data['lampiran']);
        $data['penting'] = $request->boolean('penting');
        $data['berlaku_sampai'] = $data['berlaku_sampai'] ?? null;
        $data['slug'] = $this->slug('pengumuman', $data['judul'], $lama);

        $fileBaru = [];
        $lampiranLama = null;
        try {
            DB::transaction(function () use ($request, &$id, $lama, &$data, &$fileBaru, &$lampiranLama) {
                if ($request->hasFile('lampiran')) {
                    // lampiran pengumuman untuk publik -> disimpan di folder publik
                    $data['lampiran_berkas_id'] = Berkas::simpan($request->file('lampiran'), 'dokumen', 'pengumuman', $request->user()->id, $fileBaru, publik: true);
                    $lampiranLama = $lama?->lampiran_berkas_id;
                }
                if ($lama) {
                    DB::table('pengumuman')->where('id', $id)->update($data);
                } else {
                    $id = DB::table('pengumuman')->insertGetId($data + ['penulis_id' => $request->user()->id]);
                }
                ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'pengumuman', $id, "Pengumuman: {$data['judul']} ({$data['status']})");
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }
        Berkas::hapus($lampiranLama);

        return redirect()->route('admin.berita', ['tab' => 'pengumuman'])->with('ok', $data['status'] === 'terbit'
            ? 'Pengumuman disimpan dan terbit di situs.' : 'Pengumuman disimpan (belum tampil di situs).');
    }

    public function hapusPengumuman(Request $request, int $id)
    {
        $p = DB::table('pengumuman')->find($id) ?? abort(404);
        DB::table('pengumuman')->where('id', $id)->delete();
        Berkas::hapus($p->lampiran_berkas_id);
        ActivityLog::record($request->user()->id, 'hapus', 'pengumuman', $id, "Pengumuman: {$p->judul}");

        return redirect()->route('admin.berita', ['tab' => 'pengumuman'])->with('ok', 'Pengumuman dihapus.');
    }

    public function simpanMitra(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? (DB::table('mitra')->find($id) ?? abort(404)) : null;
        $data = $request->validate([
            'kategori' => ['required', Rule::in(array_keys(self::KATEGORI_MITRA))],
            'nama' => ['required', 'string', 'max:190', function ($atribut, $nilai, $gagal) use ($request, $id) {
                // sama dengan indeks unik ux_mitra_kategori_nama (kategori, lower(nama))
                $ada = DB::table('mitra')->where('kategori', (string) $request->input('kategori'))
                    ->whereRaw('lower(nama) = lower(?)', [trim((string) $nilai)])
                    ->when($id, fn ($q) => $q->where('id', '<>', $id))->exists();
                if ($ada) {
                    $gagal('Mitra dengan nama ini sudah ada di kategori tersebut.');
                }
            }],
            'bentuk_kerja_sama' => ['required', 'string', 'max:1000'],
            'tautan' => ['nullable', 'url:http,https', 'max:500'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'tampil' => ['boolean'],
            'logo' => Berkas::aturan('foto'),
        ], [
            'required' => ':attribute wajib diisi.',
            'url' => 'Tautan harus diawali http:// atau https://',
            'logo.mimes' => Berkas::PESAN['foto'], 'logo.max' => Berkas::PESAN['foto'],
        ], ['kategori' => 'Kategori', 'nama' => 'Nama mitra', 'bentuk_kerja_sama' => 'Bentuk kerja sama']);
        unset($data['logo']);
        $data['tampil'] = $request->boolean('tampil', true);
        $data['urutan'] = (int) ($data['urutan'] ?? 0);
        $data['tautan'] = $data['tautan'] ?? null;

        $fileBaru = [];
        $logoLama = null;
        try {
            DB::transaction(function () use ($request, &$id, $lama, &$data, &$fileBaru, &$logoLama) {
                if ($request->hasFile('logo')) {
                    $data['logo_berkas_id'] = Berkas::simpan($request->file('logo'), 'foto', 'mitra', $request->user()->id, $fileBaru);
                    $logoLama = $lama?->logo_berkas_id;
                } elseif ($lama && $request->boolean('hapus_logo')) {
                    $data['logo_berkas_id'] = null;
                    $data['logo_statis'] = null;   // logo bawaan ikut dilepas
                    $logoLama = $lama->logo_berkas_id;
                }
                if ($lama) {
                    DB::table('mitra')->where('id', $id)->update($data);
                } else {
                    $id = DB::table('mitra')->insertGetId($data + ['dibuat_oleh' => $request->user()->id]);
                }
                ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'mitra', $id, "Mitra: {$data['nama']}");
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }
        Berkas::hapus($logoLama);

        return redirect()->route('admin.berita', ['tab' => 'mitra'])->with('ok', $data['tampil']
            ? 'Mitra disimpan dan tampil di situs.' : 'Mitra disimpan (disembunyikan dari situs).');
    }

    public function hapusMitra(Request $request, int $id)
    {
        $m = DB::table('mitra')->find($id) ?? abort(404);
        DB::table('mitra')->where('id', $id)->delete();
        Berkas::hapus($m->logo_berkas_id);
        ActivityLog::record($request->user()->id, 'hapus', 'mitra', $id, "Mitra: {$m->nama}");

        return redirect()->route('admin.berita', ['tab' => 'mitra'])->with('ok', 'Mitra dihapus.');
    }
}
