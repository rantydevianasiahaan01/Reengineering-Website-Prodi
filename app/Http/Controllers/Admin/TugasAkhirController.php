<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Berkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * PB-15 · Tugas akhir: judul, mahasiswa, pembimbing, penguji, jadwal sidang, tahap & status progres, naskah PDF.
 * Satu mahasiswa hanya punya satu tugas akhir (constraint uq_ta_mahasiswa).
 */
class TugasAkhirController extends Controller
{
    public const TAHAP = ['pengajuan_judul', 'proposal', 'seminar_hasil', 'sidang', 'revisi', 'selesai'];
    public const STATUS = ['berjalan', 'lulus', 'tidak_lulus'];

    public function simpan(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? DB::table('tugas_akhir')->find($id) : null;
        abort_if($id && !$lama, 404);

        $request->merge(['nim' => strtoupper(trim((string) $request->input('nim')))]);
        $mhsId = DB::table('mahasiswa')->whereRaw('upper(nim) = ?', [$request->input('nim')])->value('id');

        $data = $request->validate([
            'nim' => ['required', function ($a, $v, $gagal) use ($mhsId, $id) {
                if (!$mhsId) {
                    $gagal('NIM tidak ditemukan di data mahasiswa.');
                } elseif (DB::table('tugas_akhir')->where('mahasiswa_id', $mhsId)->when($id, fn ($q) => $q->where('id', '<>', $id))->exists()) {
                    $gagal('Mahasiswa ini sudah memiliki data tugas akhir.');
                }
            }],
            'judul' => ['required', 'string', 'max:500'],
            'pembimbing1_id' => ['required', 'integer', 'exists:dosen,id'],
            'pembimbing2_id' => ['nullable', 'integer', 'exists:dosen,id', 'different:pembimbing1_id'],
            'penguji_id' => ['nullable', 'integer', 'exists:dosen,id'],
            'tahap' => ['required', Rule::in(self::TAHAP)],
            'status' => ['required', Rule::in(self::STATUS)],
            'tanggal_sidang' => ['nullable', 'date'],
            'nilai' => ['nullable', 'numeric', 'between:0,100'],
            'naskah' => Berkas::aturan('dokumen'),
        ], [
            'required' => ':attribute wajib diisi.',
            'pembimbing2_id.different' => 'Pembimbing 2 harus berbeda dari Pembimbing 1.',
            'nilai.between' => 'Nilai berupa angka 0–100.',
            'naskah.mimes' => Berkas::PESAN['dokumen'], 'naskah.max' => Berkas::PESAN['dokumen'],
        ], ['nim' => 'NIM', 'judul' => 'Judul', 'pembimbing1_id' => 'Pembimbing 1', 'tahap' => 'Tahap', 'status' => 'Status']);

        unset($data['nim'], $data['naskah']);
        $data['mahasiswa_id'] = $mhsId;
        $data['updated_at'] = now();

        $fileBaru = [];
        $naskahLama = null;
        try {
            DB::transaction(function () use ($request, &$id, $lama, &$data, &$fileBaru, &$naskahLama) {
                if ($request->hasFile('naskah')) {
                    $data['naskah_berkas_id'] = Berkas::simpan($request->file('naskah'), 'dokumen', 'tugas-akhir', $request->user()->id, $fileBaru);
                    $naskahLama = $lama?->naskah_berkas_id;
                }
                if ($lama) {
                    DB::table('tugas_akhir')->where('id', $id)->update($data);
                } else {
                    $id = DB::table('tugas_akhir')->insertGetId($data);
                }
                ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'tugas_akhir', $id, 'TA: ' . mb_substr($data['judul'], 0, 200));
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }
        Berkas::hapus($naskahLama);

        return redirect()->route('admin.mahasiswa', ['tab' => 'ta'])->with('ok', 'Data tugas akhir disimpan.');
    }

    public function hapus(Request $request, int $id)
    {
        $t = DB::table('tugas_akhir')->find($id) ?? abort(404);
        DB::table('tugas_akhir')->where('id', $id)->delete();
        Berkas::hapus($t->naskah_berkas_id);
        ActivityLog::record($request->user()->id, 'hapus', 'tugas_akhir', $id, 'TA: ' . mb_substr($t->judul, 0, 200));

        return redirect()->route('admin.mahasiswa', ['tab' => 'ta'])->with('ok', 'Data tugas akhir dihapus.');
    }
}
