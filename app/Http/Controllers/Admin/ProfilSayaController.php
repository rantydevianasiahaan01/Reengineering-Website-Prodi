<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Berkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * PB-08 · Dosen mengedit profilnya SENDIRI (tanpa lewat admin).
 * Data dosen dicari dari akun yang sedang login (dosen.user_id), bukan dari parameter URL,
 * sehingga dosen tidak mungkin mengedit profil dosen lain.
 * Kolom kepegawaian (NIDN, status, jabatan, kelompok keahlian) tetap diatur Admin Prodi.
 */
class ProfilSayaController extends Controller
{
    private function dosenSaya(Request $request): ?object
    {
        return DB::table('dosen')->where('user_id', $request->user()->id)->first();
    }

    public function tampil(Request $request)
    {
        $dosen = $this->dosenSaya($request);
        $pengajuanTerakhir = null;
        $riwayatPengajuan = [];
        if ($dosen) {
            $dosen->foto_path = $dosen->foto_id ? DB::table('berkas')->where('id', $dosen->foto_id)->value('path_penyimpanan') : null;
            $dosen->foto_url = Berkas::urlFoto($dosen->foto_path);
            $dosen->nama_lengkap = \App\Support\Label::namaDosen($dosen);
            $dosen->url_publik = route('public.dosen_profil', $dosen->id);
            $riwayatPengajuan = DB::table('pengajuan_perubahan_dosen')
                ->where('dosen_id', $dosen->id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(5)
                ->get(['id', 'status', 'catatan_penolakan', 'created_at', 'diverifikasi_pada'])
                ->all();
            $pengajuanTerakhir = $riwayatPengajuan[0] ?? null;
        }

        return \Inertia\Inertia::render('Admin/ProfilSaya', [
            'dosen' => $dosen,
            'pengajuanTerakhir' => $pengajuanTerakhir,
            'riwayatPengajuan' => $riwayatPengajuan,
            'urlSimpan' => route('admin.profil_saya.simpan'),
            // PB-33 · buku milik dosen ini
            'buku' => $dosen ? DB::table('buku')->where('dosen_id', $dosen->id)
                ->orderByDesc('tahun')->orderByDesc('id')->get(['id', 'judul', 'penerbit', 'tahun', 'isbn', 'tautan']) : [],
            'urlBuku' => route('admin.buku.simpan'),
        ]);
    }

    public function simpan(Request $request)
    {
        $dosen = $this->dosenSaya($request);
        abort_if(!$dosen, 403, 'Akun Anda belum terhubung ke data dosen.');

        $data = $request->validate([
            'gelar_depan' => ['nullable', 'string', 'max:30'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'no_telepon' => ['nullable', 'regex:/^[+]?[0-9 -]{8,19}$/'],
            'bidang_keahlian' => ['required', 'string', 'max:255'],
            'biografi' => ['nullable', 'string', 'max:5000'],
            'sinta_id' => ['nullable', 'regex:/^[0-9]+$/', 'max:20'],
            'scopus_id' => ['nullable', 'regex:/^[0-9]+$/', 'max:20'],
            'google_scholar' => ['nullable', 'url:http,https', 'max:255'],
            'orcid' => ['nullable', 'regex:/^[0-9]{4}-[0-9]{4}-[0-9]{4}-[0-9]{3}[0-9X]$/'],
            'garuda_id' => ['nullable', 'string', 'max:20'],
            'foto' => Berkas::aturan('foto'),
        ], [
            'required' => ':attribute wajib diisi.',
            'regex' => 'Format :attribute tidak valid.',
            'url' => ':attribute harus diawali http:// atau https://.',
            'foto.mimes' => Berkas::PESAN['foto'], 'foto.max' => Berkas::PESAN['foto'], 'foto.file' => Berkas::PESAN['foto'],
            'max' => ':attribute terlalu panjang.',
        ], [
            'bidang_keahlian' => 'Bidang keahlian', 'no_telepon' => 'No. telepon', 'sinta_id' => 'ID SINTA',
            'scopus_id' => 'Scopus Author ID', 'google_scholar' => 'Google Scholar URL', 'orcid' => 'ORCID',
            'biografi' => 'Biografi',
        ]);

        $fileBaru = [];
        try {
            DB::transaction(function () use ($request, $data, $dosen, &$fileBaru) {
                $perubahan = [
                    'gelar_depan' => $data['gelar_depan'] ?? null,
                    'gelar_belakang' => $data['gelar_belakang'] ?? null,
                    'no_telepon' => $data['no_telepon'] ?? null,
                    'bidang_keahlian' => trim($data['bidang_keahlian']),
                    'biografi' => $data['biografi'] ?? null,
                    'sinta_id' => $data['sinta_id'] ?? null,
                    'scopus_id' => $data['scopus_id'] ?? null,
                    'google_scholar' => $data['google_scholar'] ?? null,
                    'orcid' => $data['orcid'] ?? null,
                    'garuda_id' => $data['garuda_id'] ?? null,
                    'tampil_email' => $request->boolean('tampil_email'),
                    'url_sinta' => ($data['sinta_id'] ?? null) ? 'https://sinta.kemdiktisaintek.go.id/authors/profile/' . $data['sinta_id'] : null,
                    'url_scopus' => ($data['scopus_id'] ?? null) ? 'https://www.scopus.com/authid/detail.uri?authorId=' . $data['scopus_id'] : null,
                ];
                if ($request->hasFile('foto')) {
                    $perubahan['foto_id'] = Berkas::simpan($request->file('foto'), 'foto', 'dosen', $request->user()->id, $fileBaru);
                }

                $menunggu = DB::table('pengajuan_perubahan_dosen')
                    ->where('dosen_id', $dosen->id)
                    ->where('status', 'menunggu')
                    ->first();

                if ($menunggu) {
                    DB::table('pengajuan_perubahan_dosen')->where('id', $menunggu->id)->update([
                        'data_perubahan' => json_encode($perubahan, JSON_UNESCAPED_UNICODE),
                        'alasan' => $request->input('alasan') ?: null,
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('pengajuan_perubahan_dosen')->insert([
                        'dosen_id' => $dosen->id,
                        'data_perubahan' => json_encode($perubahan, JSON_UNESCAPED_UNICODE),
                        'alasan' => $request->input('alasan') ?: null,
                        'status' => 'menunggu',
                        'dibuat_oleh' => $request->user()->id,
                    ]);
                }
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }

        return redirect()->route('admin.profil_saya')->with('ok', 'Perubahan profil diajukan dan menunggu verifikasi Admin Prodi.');
    }
}
