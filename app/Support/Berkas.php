<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * PB-28 · Layanan unggah berkas terpusat (dipakai semua modul).
 *
 *  - Hanya format yang diizinkan: foto = JPG/PNG (≤ 2 MB), dokumen = PDF (≤ 5 MB)
 *  - Nama file di disk diganti UUID (nama asli hanya dicatat di database) -> aman dari
 *    path traversal, nama ganda, dan karakter aneh
 *  - Foto disimpan di disk 'public' (bisa tampil di situs); dokumen di disk 'local' (privat,
 *    hanya bisa diunduh lewat route berkas.unduh setelah login), KECUALI dokumen yang memang
 *    untuk publik (sertifikat akreditasi, SK, RPS, dokumen mutu) -> $publik = true -> folder publik/
 *  - Setiap file dicatat di tabel `berkas` (+ checksum SHA-256)
 */
class Berkas
{
    public const ATURAN = [
        'foto' => ['file', 'mimes:jpg,jpeg,png', 'max:2048'],
        'dokumen' => ['file', 'mimes:pdf', 'max:5120'],
        // bukti (sertifikat/scan): foto ATAU PDF. Foto > 2 MB tetap ditolak lewat aturan tambahan di aturan()
        'bukti' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
    ];

    public const PESAN = [
        'foto' => 'Foto harus JPG atau PNG, maksimal 2 MB.',
        'dokumen' => 'Dokumen harus PDF, maksimal 5 MB.',
        'bukti' => 'Bukti harus JPG/PNG (maks. 2 MB) atau PDF (maks. 5 MB).',
    ];

    /** Aturan validasi Laravel untuk satu jenis berkas (opsional / wajib). */
    public static function aturan(string $jenis, bool $wajib = false): array
    {
        $aturan = array_merge([$wajib ? 'required' : 'nullable'], self::ATURAN[$jenis]);
        if ($jenis === 'bukti') {
            $aturan[] = function ($attr, $f, $gagal) {
                if ($f instanceof UploadedFile && self::jenisDari($f) === 'foto' && $f->getSize() > 2048 * 1024) {
                    $gagal(self::PESAN['bukti']);
                }
            };
        }
        return $aturan;
    }

    /** 'foto' untuk JPG/PNG, 'dokumen' untuk PDF (dipakai berkas campuran seperti bukti prestasi). */
    public static function jenisDari(UploadedFile $f): string
    {
        return in_array(strtolower($f->getClientOriginalExtension()), ['jpg', 'jpeg', 'png'], true) ? 'foto' : 'dokumen';
    }

    /** Disk penyimpanan: foto & dokumen publik -> 'public', dokumen lain -> 'local' (privat). */
    public static function disk(string $jenis, string $path = ''): string
    {
        return $jenis === 'foto' || str_starts_with($path, 'publik/') ? 'public' : 'local';
    }

    /**
     * Simpan file ke disk + catat di tabel berkas. Mengembalikan berkas.id.
     * $fileBaru diisi [disk, path] agar pemanggil bisa menghapus file bila transaksinya gagal.
     */
    public static function simpan(UploadedFile $f, string $jenis, string $folder, int $userId, array &$fileBaru = [], bool $publik = false): int
    {
        $folder = ($publik && $jenis !== 'foto' ? 'publik/' : '') . trim($folder, '/');
        $ekstensi = strtolower($f->getClientOriginalExtension());
        $ekstensi = $ekstensi === 'jpeg' ? 'jpg' : $ekstensi;
        $nama = Str::uuid() . '.' . $ekstensi;
        $disk = self::disk($jenis, $folder . '/');

        // Foto diperkecil & dikompres dulu (lihat App\Support\Gambar) agar halaman tetap ringan
        $optimasi = $jenis === 'foto' ? Gambar::optimasi($f->getRealPath(), $ekstensi) : null;
        if ($optimasi) {
            $path = trim($folder . '/' . $nama, '/');
            $stream = fopen($optimasi, 'r');
            Storage::disk($disk)->put($path, $stream);
            fclose($stream);
            $sumber = $optimasi;
        } else {
            $path = $f->storeAs($folder, $nama, $disk);
            $sumber = $f->getRealPath();
        }
        $fileBaru[] = [$disk, $path];

        try {
            return DB::table('berkas')->insertGetId([
                'nama_asli' => Str::limit(basename($f->getClientOriginalName()), 250, ''),
                'nama_tersimpan' => $nama,
                'path_penyimpanan' => $path,
                'jenis' => $jenis,
                'mime_type' => $f->getMimeType(),
                'ekstensi' => $ekstensi,
                'ukuran_byte' => filesize($sumber),
                'checksum_sha256' => hash_file('sha256', $sumber),
                'diunggah_oleh' => $userId,
            ]);
        } finally {
            if ($optimasi) {
                @unlink($optimasi);
            }
        }
    }

    /** Hapus file fisik yang sudah terlanjur ditulis (dipakai saat transaksi gagal). */
    public static function hapusFisik(array $fileBaru): void
    {
        foreach ($fileBaru as [$disk, $path]) {
            Storage::disk($disk)->delete($path);
        }
    }

    /**
     * Hapus baris berkas + file fisiknya bila tidak dirujuk tabel lain.
     * Mengembalikan true bila terhapus.
     */
    public static function hapus(?int $id): bool
    {
        if (!$id || !($b = DB::table('berkas')->find($id))) {
            return false;
        }
        try {
            DB::transaction(fn () => DB::table('berkas')->where('id', $id)->delete());
        } catch (\Illuminate\Database\QueryException) {
            return false;   // masih dipakai tempat lain (FK menolak)
        }
        Storage::disk(self::disk($b->jenis, $b->path_penyimpanan))->delete($b->path_penyimpanan);
        return true;
    }

    /** URL publik untuk foto / dokumen publik (null bila tidak ada / file hilang). */
    public static function urlFoto(?string $path): ?string
    {
        return $path && Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : null;
    }
}
