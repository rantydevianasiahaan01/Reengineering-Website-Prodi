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
 * PB-30 · Kelola Berita & Pengumuman (Admin Prodi / Editor).
 *  - Status draf / terbit / arsip; hanya 'terbit' yang tampil di situs (view v_berita_publik, v_pengumuman_publik).
 *  - diterbitkan_pada diisi otomatis oleh trigger fn_set_diterbitkan() saat status menjadi 'terbit'.
 *  - Slug dibuat dari judul (unik) untuk URL publik /berita/{slug} dan /pengumuman/{slug}.
 */
class KontenController extends Controller
{
    public const KATEGORI = ['umum' => 'Umum', 'akademik' => 'Akademik', 'prestasi' => 'Prestasi',
        'riset' => 'Riset', 'kegiatan' => 'Kegiatan', 'kerja_sama' => 'Kerja Sama'];
    public const STATUS = ['draf' => 'Draf', 'terbit' => 'Terbit', 'arsip' => 'Arsip'];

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

        return Inertia::render('Admin/Konten/Index', [
            'tab' => $request->query('tab') === 'pengumuman' ? 'pengumuman' : 'berita',
            'berita' => $berita->values(),
            'pengumuman' => $pengumuman->values(),
            'kategori' => self::KATEGORI,
            'status' => self::STATUS,
            'url' => [
                'simpan_berita' => route('admin.berita.simpan'),
                'simpan_pengumuman' => route('admin.pengumuman.simpan'),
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
}
