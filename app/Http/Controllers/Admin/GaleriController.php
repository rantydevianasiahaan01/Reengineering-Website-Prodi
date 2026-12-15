<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Berkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * PB-22 · Galeri dokumentasi
 *  - Album (boleh dikaitkan dengan kegiatan) + unggah SATU ATAU BEBERAPA foto sekaligus (JPG/PNG ≤ 2 MB per foto).
 *  - Tiap foto punya teks alternatif (aksesibilitas) & keterangan; dapat diubah / dihapus.
 *  - Album "terbit" tampil di halaman Kegiatan publik & detail kegiatannya.
 */
class GaleriController extends Controller
{
    public const MAKS_FOTO = 20;

    public function simpanAlbum(Request $request)
    {
        $id = $request->integer('album_id') ?: null;
        $lama = $id ? (DB::table('album')->find($id) ?? abort(404)) : null;

        $data = $request->validate([
            'nama' => [$lama ? 'nullable' : 'required', 'string', 'max:190'],
            'kegiatan_id' => ['nullable', 'integer', 'exists:kegiatan,id'],
            'alt_text_umum' => [$lama ? 'nullable' : 'required', 'string', 'max:255'],
            'kredit' => ['nullable', 'string', 'max:150'],
            'status' => ['required', Rule::in(['draf', 'terbit'])],
            'foto' => [$lama ? 'nullable' : 'required', 'array', 'max:' . self::MAKS_FOTO],
            'foto.*' => Berkas::ATURAN['dokumentasi'],   // foto dokumentasi: JPG/PNG <= 5 MB
        ], [
            'required' => ':attribute wajib diisi.',
            'foto.required' => 'Pilih minimal satu foto.',
            'foto.max' => 'Maksimal ' . self::MAKS_FOTO . ' foto per unggahan.',
            'foto.*.mimes' => 'Foto ke-:position: ' . Berkas::PESAN['dokumentasi'],
            'foto.*.max' => 'Foto ke-:position: ' . Berkas::PESAN['dokumentasi'],
            // file > upload_max_filesize di php.ini ditolak PHP sebelum sampai ke Laravel
            'foto.*.file' => 'Foto ke-:position gagal diunggah (mungkin melebihi batas unggah server, lihat upload_max_filesize di php.ini).',
            'foto.*.uploaded' => 'Foto ke-:position gagal diunggah (mungkin melebihi batas unggah server, lihat upload_max_filesize di php.ini).',
        ], ['nama' => 'Nama album', 'alt_text_umum' => 'Deskripsi gambar (teks alternatif)']);

        $fileBaru = [];
        try {
            DB::transaction(function () use ($request, &$id, $lama, $data, &$fileBaru) {
                $album = array_filter([
                    'nama' => $data['nama'] ?? null, 'kegiatan_id' => $data['kegiatan_id'] ?? null,
                    'alt_text_umum' => $data['alt_text_umum'] ?? null, 'kredit' => $data['kredit'] ?? null,
                ], fn ($v) => $v !== null) + ['status' => $data['status'], 'tampil_beranda' => $request->boolean('tampil_beranda'), 'updated_at' => now()];
                if (!$lama) {
                    $id = DB::table('album')->insertGetId($album + ['diunggah_oleh' => $request->user()->id]);
                } else {
                    if (!$request->filled('kegiatan_id')) {
                        $album['kegiatan_id'] = null;
                    }
                    DB::table('album')->where('id', $id)->update($album);
                }
                $alt = $data['alt_text_umum'] ?? $lama->alt_text_umum;
                $urut = (int) DB::table('foto')->where('album_id', $id)->max('urutan');
                foreach ($request->file('foto', []) as $i => $f) {
                    $berkasId = Berkas::simpan($f, 'foto', 'galeri', $request->user()->id, $fileBaru);
                    DB::table('foto')->insert(['album_id' => $id, 'berkas_id' => $berkasId, 'alt_text' => mb_substr($alt, 0, 240) . ' (' . ($urut + $i + 1) . ')',
                        'keterangan' => $request->input('keterangan_umum') ?: null, 'urutan' => $urut + $i + 1]);
                }
                ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'album', $id,
                    'Album: ' . ($data['nama'] ?? $lama->nama) . ' (+' . count($request->file('foto', [])) . ' foto)');
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }

        $n = count($request->file('foto', []));
        return redirect()->route('admin.kegiatan', ['tab' => 'galeri', 'album' => $id])
            ->with('ok', $lama ? "Album diperbarui" . ($n ? ", {$n} foto ditambahkan." : '.') : "Album dibuat dengan {$n} foto.");
    }

    public function ubahFoto(Request $request, int $id)
    {
        $f = DB::table('foto')->find($id) ?? abort(404);
        $v = $request->validate([
            'alt_text' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'urutan' => ['nullable', 'integer', 'between:0,9999'],
        ], ['alt_text.required' => 'Teks alternatif wajib diisi (dibacakan pembaca layar).']);
        DB::table('foto')->where('id', $id)->update(['alt_text' => $v['alt_text'], 'keterangan' => $v['keterangan'] ?? null, 'urutan' => $v['urutan'] ?? $f->urutan]);

        return redirect()->route('admin.kegiatan', ['tab' => 'galeri', 'album' => $f->album_id])->with('ok', 'Keterangan foto disimpan.');
    }

    public function hapusFoto(Request $request, int $id)
    {
        $f = DB::table('foto')->find($id) ?? abort(404);
        DB::table('foto')->where('id', $id)->delete();
        Berkas::hapus($f->berkas_id);
        ActivityLog::record($request->user()->id, 'hapus', 'foto', $id, 'Foto galeri dihapus');

        return redirect()->route('admin.kegiatan', ['tab' => 'galeri', 'album' => $f->album_id])->with('ok', 'Foto dihapus.');
    }

    public function hapusAlbum(Request $request, int $id)
    {
        $a = DB::table('album')->find($id) ?? abort(404);
        $berkas = DB::table('foto')->where('album_id', $id)->pluck('berkas_id');
        DB::table('album')->where('id', $id)->delete();               // foto ikut terhapus (CASCADE)
        $berkas->each(fn ($b) => Berkas::hapus($b));
        ActivityLog::record($request->user()->id, 'hapus', 'album', $id, 'Album: ' . $a->nama);

        return redirect()->route('admin.kegiatan', ['tab' => 'galeri'])->with('ok', 'Album beserta ' . $berkas->count() . ' foto dihapus.');
    }
}
