<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Berkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * PB-25 · Lowongan kerja & auto-arsip
 *  - Tambah / ubah / hapus lowongan dengan tanggal tutup.
 *  - Lewat tanggal tutup -> status 'arsip' otomatis oleh fungsi DB arsipkan_lowongan_kedaluwarsa()
 *    (dijalankan terjadwal tiap hari via `php artisan lowongan:arsipkan`, dan juga setiap halaman admin Alumni dibuka).
 *  - Publik hanya membaca view v_lowongan_publik (tayang & belum lewat tanggal tutup).
 */
class LowonganController extends Controller
{
    public const JENIS = ['penuh_waktu' => 'Penuh waktu', 'magang' => 'Magang', 'kontrak' => 'Kontrak', 'paruh_waktu' => 'Paruh waktu'];
    public const SUMBER = ['mitra_industri' => 'Mitra industri', 'alumni' => 'Alumni', 'admin' => 'Admin'];

    public function simpan(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? (DB::table('lowongan')->find($id) ?? abort(404)) : null;
        $data = $request->validate([
            'posisi' => ['required', 'string', 'max:190'],
            'perusahaan' => ['required', 'string', 'max:190'],
            'jenis' => ['required', Rule::in(array_keys(self::JENIS))],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'tanggal_tutup' => ['required', 'date', $lama ? 'date' : 'after_or_equal:today'],
            'tautan_lamaran' => ['required', 'url:http,https', 'max:500'],
            'sumber' => ['required', Rule::in(array_keys(self::SUMBER))],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'logo' => Berkas::aturan('foto'),
        ], [
            'required' => ':attribute wajib diisi.',
            'tanggal_tutup.after_or_equal' => 'Tanggal tutup lowongan baru tidak boleh di masa lalu.',
            'url' => 'Tautan lamaran harus diawali http:// atau https://',
            'logo.mimes' => Berkas::PESAN['foto'], 'logo.max' => Berkas::PESAN['foto'],
        ], ['posisi' => 'Posisi', 'perusahaan' => 'Perusahaan', 'jenis' => 'Jenis', 'tanggal_tutup' => 'Tanggal tutup', 'tautan_lamaran' => 'Tautan lamaran']);
        unset($data['logo']);
        // Tanggal tutup diperpanjang -> tayang lagi; sudah lewat -> langsung arsip
        $data['status'] = $data['tanggal_tutup'] < now()->toDateString() ? 'arsip' : 'tayang';
        $data['updated_at'] = now();

        $fileBaru = [];
        $logoLama = null;
        try {
            DB::transaction(function () use ($request, &$id, $lama, &$data, &$fileBaru, &$logoLama) {
                if ($request->hasFile('logo')) {
                    $data['logo_berkas_id'] = Berkas::simpan($request->file('logo'), 'foto', 'lowongan', $request->user()->id, $fileBaru);
                    $logoLama = $lama?->logo_berkas_id;
                }
                if ($lama) {
                    DB::table('lowongan')->where('id', $id)->update($data);
                } else {
                    $id = DB::table('lowongan')->insertGetId($data + ['dibuat_oleh' => $request->user()->id]);
                }
                ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'lowongan', $id, "Lowongan: {$data['posisi']} — {$data['perusahaan']}");
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }
        Berkas::hapus($logoLama);

        return redirect()->route('admin.alumni', ['tab' => 'loker'])->with('ok', $data['status'] === 'tayang'
            ? 'Lowongan disimpan dan tayang di halaman Alumni.' : 'Lowongan disimpan sebagai arsip karena tanggal tutup sudah lewat.');
    }

    public function hapus(Request $request, int $id)
    {
        $l = DB::table('lowongan')->find($id) ?? abort(404);
        DB::table('lowongan')->where('id', $id)->delete();
        Berkas::hapus($l->logo_berkas_id);
        ActivityLog::record($request->user()->id, 'hapus', 'lowongan', $id, "Lowongan: {$l->posisi} — {$l->perusahaan}");

        return redirect()->route('admin.alumni', ['tab' => 'loker'])->with('ok', 'Lowongan dihapus.');
    }
}
