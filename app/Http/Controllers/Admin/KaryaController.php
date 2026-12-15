<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Berkas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Karya & proyek mahasiswa (tabel karya_mahasiswa + karya_mahasiswa_anggota).
 * Hanya karya berstatus 'terbit' yang tampil di halaman publik /mahasiswa.
 */
class KaryaController extends Controller
{
    public const JENIS = ['aplikasi' => 'Aplikasi', 'penelitian' => 'Penelitian', 'desain' => 'Desain',
        'startup' => 'Startup', 'lainnya' => 'Lainnya'];
    public const STATUS = ['draf' => 'Draf', 'terbit' => 'Terbit'];

    /** @return array<int, string> NIM unik (huruf besar) dari teks yang dipisah koma/spasi/baris baru. */
    public static function pecahNim(?string $teks): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn ($n) => strtoupper(trim($n)), preg_split('/[\s,;]+/', (string) $teks) ?: []))));
    }

    public function simpan(Request $request): RedirectResponse
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? DB::table('karya_mahasiswa')->find($id) : null;
        abort_if($id && !$lama, 404);

        $nimAnggota = self::pecahNim($request->input('nim_anggota'));
        $mahasiswa = $nimAnggota
            ? DB::table('mahasiswa')->whereIn(DB::raw('upper(nim)'), $nimAnggota)->get(['id', 'nim'])
                ->mapWithKeys(fn ($m) => [strtoupper($m->nim) => $m->id])
            : collect();

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'jenis' => ['required', Rule::in(array_keys(self::JENIS))],
            'tahun' => ['required', 'integer', 'between:2000,' . ((int) date('Y') + 1)],
            'ringkasan' => ['nullable', 'string', 'max:500'],
            'tautan' => ['nullable', 'url:http,https', 'max:500'],
            'tautan_repo' => ['nullable', 'url:http,https', 'max:500'],
            'pembimbing_id' => ['nullable', 'integer', 'exists:dosen,id'],
            'status' => ['required', Rule::in(array_keys(self::STATUS))],
            'nim_anggota' => ['nullable', 'string', 'max:1000', function ($a, $v, $gagal) use ($nimAnggota, $mahasiswa) {
                $tidakAda = array_diff($nimAnggota, $mahasiswa->keys()->all());
                if ($tidakAda) {
                    $gagal('NIM tidak ditemukan di data mahasiswa: ' . implode(', ', $tidakAda) . '.');
                } elseif (count($nimAnggota) > 20) {
                    $gagal('Maksimal 20 anggota tim.');
                }
            }],
            'gambar' => Berkas::aturan('foto'),
        ], [
            'required' => ':attribute wajib diisi.',
            'url' => ':attribute harus diawali http:// atau https://',
            'tahun.between' => 'Tahun harus antara 2000 dan ' . ((int) date('Y') + 1) . '.',
            'gambar.mimes' => Berkas::PESAN['foto'], 'gambar.max' => Berkas::PESAN['foto'],
        ], ['judul' => 'Judul', 'jenis' => 'Jenis', 'tahun' => 'Tahun', 'status' => 'Status',
            'tautan' => 'Tautan demo', 'tautan_repo' => 'Tautan repositori', 'pembimbing_id' => 'Pembimbing']);

        unset($data['nim_anggota'], $data['gambar']);
        foreach (['ringkasan', 'tautan', 'tautan_repo', 'pembimbing_id'] as $k) {
            $data[$k] = $data[$k] ?? null;
        }

        $fileBaru = [];
        $gambarLama = null;
        try {
            DB::transaction(function () use ($request, &$id, $lama, &$data, $mahasiswa, &$fileBaru, &$gambarLama) {
                if ($request->hasFile('gambar')) {
                    $data['gambar_berkas_id'] = Berkas::simpan($request->file('gambar'), 'foto', 'karya', $request->user()->id, $fileBaru);
                    $gambarLama = $lama?->gambar_berkas_id;
                } elseif ($lama && $request->boolean('hapus_gambar')) {
                    $data['gambar_berkas_id'] = null;
                    $gambarLama = $lama->gambar_berkas_id;
                }
                if ($lama) {
                    DB::table('karya_mahasiswa')->where('id', $id)->update($data);
                } else {
                    $id = DB::table('karya_mahasiswa')->insertGetId($data + ['dibuat_oleh' => $request->user()->id]);
                }
                DB::table('karya_mahasiswa_anggota')->where('karya_id', $id)->delete();
                if ($mahasiswa->isNotEmpty()) {
                    DB::table('karya_mahasiswa_anggota')->insert(
                        $mahasiswa->values()->map(fn ($mid) => ['karya_id' => $id, 'mahasiswa_id' => $mid])->all());
                }
                ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'karya_mahasiswa', $id, 'Karya: ' . mb_substr($data['judul'], 0, 200));
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }
        Berkas::hapus($gambarLama);

        return redirect()->route('admin.mahasiswa', ['tab' => 'karya'])->with('ok', $data['status'] === 'terbit'
            ? 'Karya disimpan dan tampil di halaman Mahasiswa.' : 'Karya disimpan sebagai draf (belum tampil di situs).');
    }

    public function hapus(Request $request, int $id): RedirectResponse
    {
        $k = DB::table('karya_mahasiswa')->find($id) ?? abort(404);
        DB::table('karya_mahasiswa')->where('id', $id)->delete();   // anggota ikut terhapus (ON DELETE CASCADE)
        Berkas::hapus($k->gambar_berkas_id);
        ActivityLog::record($request->user()->id, 'hapus', 'karya_mahasiswa', $id, 'Karya: ' . mb_substr($k->judul, 0, 200));

        return redirect()->route('admin.mahasiswa', ['tab' => 'karya'])->with('ok', 'Karya dihapus.');
    }
}
