<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Berkas;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * PB-14 · Prestasi mahasiswa
 *  - Admin mencatat prestasi + bukti (JPG/PNG/PDF). Prestasi baru / yang diubah -> status "menunggu".
 *  - Admin menyetujui / menolak (catatan wajib saat menolak) lewat fungsi DB fn_verifikasi_pengajuan.
 *  - Halaman publik hanya membaca view v_prestasi_publik (status = disetujui).
 */
class PrestasiController extends Controller
{
    public const TINGKAT = ['internasional', 'nasional', 'regional', 'internal'];

    public function simpan(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? DB::table('prestasi')->find($id) : null;
        abort_if($id && !$lama, 404);

        $data = $request->validate([
            'nim_anggota' => ['required', 'string', 'max:500'],
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'penyelenggara' => ['nullable', 'string', 'max:190'],
            'tingkat' => ['required', Rule::in(self::TINGKAT)],
            'kategori' => ['nullable', Rule::in(['akademik', 'non_akademik'])],
            'peringkat' => ['required', 'string', 'max:100'],
            'tanggal' => ['nullable', 'date', 'before_or_equal:today'],
            'pembimbing_id' => ['nullable', 'integer', 'exists:dosen,id'],
            'tautan_portofolio' => ['nullable', 'url:http,https', 'max:500'],
            'bukti' => Berkas::aturan('bukti', !$lama?->bukti_berkas_id && !$request->filled('tautan_portofolio')),
            'foto' => Berkas::aturan('foto'),                 // foto dokumentasi (tampil publik), opsional
        ], [
            'nim_anggota.required' => 'Isi minimal satu NIM mahasiswa.',
            'bukti.required' => 'Lampirkan bukti (sertifikat/foto) atau isi tautan portofolio.',
            'bukti.mimes' => Berkas::PESAN['bukti'],
            'bukti.max' => Berkas::PESAN['bukti'],
            'foto.mimes' => 'Foto: ' . Berkas::PESAN['foto'], 'foto.max' => 'Foto: ' . Berkas::PESAN['foto'],
            'required' => ':attribute wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal prestasi tidak boleh di masa depan.',
            'url' => 'Tautan harus diawali http:// atau https://',
        ], ['nama_kegiatan' => 'Nama kegiatan', 'tingkat' => 'Tingkat', 'peringkat' => 'Peringkat']);

        // "IF22001, IF22002" -> id mahasiswa; NIM yang tidak dikenal ditolak dengan pesan jelas
        $nims = collect(preg_split('/[\s,;]+/', strtoupper($data['nim_anggota']), -1, PREG_SPLIT_NO_EMPTY))->unique()->values();
        $mhs = DB::table('mahasiswa')->whereIn(DB::raw('upper(nim)'), $nims->all())->get(['id', 'nim'])
            ->mapWithKeys(fn ($m) => [strtoupper($m->nim) => $m->id]);
        if ($tak = $nims->diff($mhs->keys())->implode(', ')) {
            return back()->withInput()->withErrors(['nim_anggota' => "NIM tidak ditemukan: {$tak}"]);
        }
        unset($data['nim_anggota'], $data['bukti'], $data['foto']);

        $fileBaru = [];
        $buktiLama = null;
        $fotoLama = null;
        try {
            DB::transaction(function () use ($request, &$id, $lama, $data, $mhs, &$fileBaru, &$buktiLama, &$fotoLama) {
                if ($request->hasFile('bukti')) {
                    $data['bukti_berkas_id'] = Berkas::simpan($request->file('bukti'), Berkas::jenisDari($request->file('bukti')),
                        'prestasi', $request->user()->id, $fileBaru);
                    $buktiLama = $lama?->bukti_berkas_id;
                }
                if ($request->hasFile('foto')) {
                    $data['foto_berkas_id'] = Berkas::simpan($request->file('foto'), 'foto', 'prestasi', $request->user()->id, $fileBaru);
                    $fotoLama = $lama?->foto_berkas_id;
                } elseif ($lama && $request->boolean('hapus_foto')) {
                    $data['foto_berkas_id'] = null;
                    $fotoLama = $lama->foto_berkas_id;
                }
                $data['status'] = 'menunggu';     // baru / diubah -> perlu disetujui (lagi)
                $data['updated_at'] = now();
                if ($lama) {
                    DB::table('prestasi')->where('id', $id)->update($data);
                    DB::table('prestasi_mahasiswa')->where('prestasi_id', $id)->delete();
                } else {
                    $id = DB::table('prestasi')->insertGetId($data + ['dibuat_oleh' => $request->user()->id]);
                }
                DB::table('prestasi_mahasiswa')->insert($mhs->values()->map(fn ($m) => ['prestasi_id' => $id, 'mahasiswa_id' => $m])->all());
                ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'prestasi', $id, "Prestasi: {$data['nama_kegiatan']}");
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }
        Berkas::hapus($buktiLama);
        Berkas::hapus($fotoLama);

        return redirect()->route('admin.mahasiswa', ['tab' => 'prestasi'])
            ->with('ok', 'Prestasi disimpan dengan status Menunggu persetujuan.');
    }

    /** Setujui / tolak. Aturan (catatan wajib saat menolak, izin verifikator) dijaga fungsi database. */
    public function verifikasi(Request $request, int $id)
    {
        $v = $request->validate([
            'keputusan' => ['required', Rule::in(['disetujui', 'ditolak'])],
            'catatan' => ['nullable', 'required_if:keputusan,ditolak', 'string', 'max:500'],
        ], ['catatan.required_if' => 'Catatan wajib diisi saat menolak prestasi.']);
        abort_unless(DB::table('prestasi')->where('id', $id)->exists(), 404);

        try {
            DB::transaction(fn () => DB::selectOne('SELECT fn_verifikasi_pengajuan(?, ?, ?, ?, ?) AS ok',
                ['prestasi', $id, $request->user()->id, $v['keputusan'], $v['catatan'] ?? null]));
        } catch (QueryException $e) {
            return back()->withErrors(['verifikasi' => 'Verifikasi gagal: ' . (str_contains($e->getMessage(), 'tidak berwenang')
                ? 'Anda tidak berwenang memverifikasi prestasi.' : 'periksa catatan penolakan.')]);
        }

        return redirect()->route('admin.mahasiswa', ['tab' => 'prestasi'])
            ->with('ok', $v['keputusan'] === 'disetujui' ? 'Prestasi disetujui dan tampil di halaman publik.' : 'Prestasi ditolak.');
    }

    public function hapus(Request $request, int $id)
    {
        $p = DB::table('prestasi')->find($id) ?? abort(404);
        DB::table('prestasi')->where('id', $id)->delete();       // prestasi_mahasiswa ikut terhapus (CASCADE)
        Berkas::hapus($p->bukti_berkas_id);
        Berkas::hapus($p->foto_berkas_id ?? null);
        ActivityLog::record($request->user()->id, 'hapus', 'prestasi', $id, "Prestasi: {$p->nama_kegiatan}");

        return redirect()->route('admin.mahasiswa', ['tab' => 'prestasi'])->with('ok', 'Prestasi dihapus.');
    }
}
