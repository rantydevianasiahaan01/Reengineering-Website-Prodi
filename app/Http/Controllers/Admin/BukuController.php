<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * PB-33 · Rekam jejak buku dosen (izin buku.kelola_sendiri).
 * Dosen menambah, mengubah, dan menghapus buku MILIKNYA SENDIRI dari menu Profil Saya.
 * Buku tampil di tab "Buku" pada profil publik dosen (view v_rekam_jejak_dosen juga memuatnya).
 */
class BukuController extends Controller
{
    private function dosenId(Request $request): int
    {
        $id = DB::table('dosen')->where('user_id', $request->user()->id)->value('id');
        abort_if(!$id, 403, 'Akun Anda belum terhubung ke data dosen.');
        return (int) $id;
    }

    /** ISBN tanpa tanda hubung/spasi; valid bila ISBN-10 atau ISBN-13 dengan digit pemeriksa yang benar. */
    public static function isbnValid(string $isbn): bool
    {
        $s = strtoupper(preg_replace('/[\s-]/', '', $isbn));
        if (preg_match('/^\d{9}[\dX]$/', $s)) {
            $total = 0;
            for ($i = 0; $i < 10; $i++) {
                $total += ($s[$i] === 'X' ? 10 : (int) $s[$i]) * (10 - $i);
            }
            return $total % 11 === 0;
        }
        if (preg_match('/^97[89]\d{10}$/', $s)) {
            $total = 0;
            for ($i = 0; $i < 13; $i++) {
                $total += (int) $s[$i] * ($i % 2 ? 3 : 1);
            }
            return $total % 10 === 0;
        }
        return false;
    }

    public function simpan(Request $request)
    {
        $dosenId = $this->dosenId($request);
        $id = $request->integer('id') ?: null;
        if ($id) {
            $lama = DB::table('buku')->find($id) ?? abort(404);
            abort_if((int) $lama->dosen_id !== $dosenId, 403, 'Anda hanya boleh mengubah buku milik sendiri.');
        }
        $request->merge(['isbn' => filled($request->input('isbn')) ? strtoupper(preg_replace('/[\s-]/', '', $request->input('isbn'))) : null]);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:300', 'not_regex:/^\s*$/'],
            'penerbit' => ['required', 'string', 'max:150'],
            'tahun' => ['required', 'integer', 'between:1900,' . (now()->year + 1)],
            'isbn' => ['nullable', 'string', 'max:20',
                fn ($a, $v, $gagal) => self::isbnValid($v) ? null : $gagal('ISBN tidak valid. Gunakan ISBN-10 atau ISBN-13 (contoh 978-602-xxxx-xx-x).'),
                Rule::unique('buku', 'isbn')->where('dosen_id', $dosenId)->ignore($id)],
            'tautan' => ['nullable', 'url:http,https', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.',
            'tahun.between' => 'Tahun terbit harus antara 1900 dan ' . (now()->year + 1) . '.',
            'isbn.unique' => 'Buku dengan ISBN ini sudah ada di daftar Anda.',
            'url' => 'Tautan harus diawali http:// atau https://.',
        ], ['judul' => 'Judul buku', 'penerbit' => 'Penerbit', 'tahun' => 'Tahun terbit', 'isbn' => 'ISBN']);
        $data['judul'] = trim($data['judul']);
        $data['penerbit'] = trim($data['penerbit']);

        if ($id) {
            DB::table('buku')->where('id', $id)->update($data);
        } else {
            $id = DB::table('buku')->insertGetId($data + ['dosen_id' => $dosenId]);
        }
        ActivityLog::record($request->user()->id, $request->integer('id') ? 'ubah' : 'tambah', 'buku', $id, "Buku: {$data['judul']} ({$data['tahun']})");

        return redirect()->to(route('admin.profil_saya') . '#buku')->with('ok', 'Buku disimpan dan tampil di profil publik Anda.');
    }

    public function hapus(Request $request, int $id)
    {
        $b = DB::table('buku')->find($id) ?? abort(404);
        abort_if((int) $b->dosen_id !== $this->dosenId($request), 403, 'Anda hanya boleh menghapus buku milik sendiri.');
        DB::table('buku')->where('id', $id)->delete();
        ActivityLog::record($request->user()->id, 'hapus', 'buku', $id, "Buku: {$b->judul}");

        return redirect()->to(route('admin.profil_saya') . '#buku')->with('ok', 'Buku dihapus.');
    }
}
