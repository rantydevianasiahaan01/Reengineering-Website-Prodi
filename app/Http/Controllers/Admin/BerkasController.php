<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Berkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * PB-28 butir 4 · Melihat / mengunduh kembali file yang diunggah.
 * File privat (disk local) hanya bisa diambil lewat route ini setelah login.
 * Dosen hanya boleh membuka file yang ia unggah sendiri; peran admin boleh semua.
 */
class BerkasController extends Controller
{
    public function unduh(Request $request, int $id)
    {
        $b = DB::table('berkas')->find($id) ?? abort(404);
        $peran = $request->user()->role?->kode;
        abort_if(!in_array($peran, ['super_admin', 'admin', 'editor', 'reviewer'], true) && (int) $b->diunggah_oleh !== (int) $request->user()->id, 403);

        $disk = Storage::disk(Berkas::disk($b->jenis, $b->path_penyimpanan));
        abort_unless($disk->exists($b->path_penyimpanan), 404, 'File tidak ditemukan di penyimpanan.');

        // PDF & foto dibuka di browser (inline); nama asli dipakai saat disimpan
        return $disk->response($b->path_penyimpanan, $b->nama_asli, [
            'Content-Type' => $b->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ], $request->boolean('unduh') ? 'attachment' : 'inline');
    }
}
