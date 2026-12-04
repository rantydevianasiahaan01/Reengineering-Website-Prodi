<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Berkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * PB-24 · Tracer study (sisi admin)
 *  - Buat & atur periode: nama, lulusan sasaran, tanggal buka-tutup, status (draf/aktif/selesai/diterbitkan).
 *  - Periode baru otomatis berisi pertanyaan formulir bawaan (lihat PERTANYAAN_BAWAAN).
 *  - Rekap (view v_rekap_tracer) + ekspor CSV satu baris per responden.
 *  Aturan "hanya saat periode aktif" & "sekali per periode" dijaga database (trigger TR001/TR002 + UNIQUE).
 */
class TracerController extends Controller
{
    public const STATUS_KERJA = ['bekerja' => 'Bekerja', 'wirausaha' => 'Wirausaha', 'studi_lanjut' => 'Studi lanjut', 'mencari_kerja' => 'Mencari kerja'];
    public const KESESUAIAN = ['sangat_sesuai' => 'Sangat sesuai', 'sesuai' => 'Sesuai', 'kurang_sesuai' => 'Kurang sesuai', 'tidak_sesuai' => 'Tidak sesuai'];
    public const GAJI = ['lt_3jt' => '< Rp3 juta', '3_5jt' => 'Rp3–5 juta', '5_8jt' => 'Rp5–8 juta', '8_12jt' => 'Rp8–12 juta', 'gt_12jt' => '> Rp12 juta'];

    /** Pertanyaan tambahan formulir bawaan (selain 4 pertanyaan ringkasan yang punya kolom sendiri). */
    public const PERTANYAAN_BAWAAN = [
        ['teks' => 'Nama instansi / perusahaan tempat bekerja atau studi', 'tipe' => 'teks', 'wajib' => false],
        ['teks' => 'Jabatan / posisi', 'tipe' => 'teks', 'wajib' => false],
        ['teks' => 'Seberapa bermanfaat kurikulum prodi untuk pekerjaan Anda? (1 = tidak, 5 = sangat)', 'tipe' => 'skala', 'wajib' => true],
        ['teks' => 'Saran untuk Program Studi Informatika', 'tipe' => 'teks', 'wajib' => false],
    ];

    public function simpan(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? (DB::table('tracer_periode')->find($id) ?? abort(404)) : null;
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'tahun_lulus_dari' => ['required', 'integer', 'between:2000,2100'],
            'tahun_lulus_sampai' => ['required', 'integer', 'between:2000,2100', 'gte:tahun_lulus_dari'],
            'tanggal_buka' => ['required', 'date'],
            'tanggal_tutup' => ['required', 'date', 'after_or_equal:tanggal_buka'],
            'tautan_kuesioner' => ['nullable', 'url:http,https', 'max:255'],
            'pengingat' => ['required', Rule::in(['mingguan', 'dua_mingguan', 'tidak'])],
            'pesan_undangan' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', Rule::in(['draf', 'aktif', 'selesai', 'diterbitkan'])],
            'laporan' => Berkas::aturan('dokumen'),
        ], [
            'required' => ':attribute wajib diisi.',
            'tahun_lulus_sampai.gte' => 'Tahun lulus "sampai" tidak boleh sebelum "dari".',
            'tanggal_tutup.after_or_equal' => 'Tanggal tutup tidak boleh sebelum tanggal buka.',
            'laporan.mimes' => Berkas::PESAN['dokumen'], 'laporan.max' => Berkas::PESAN['dokumen'],
        ], ['nama' => 'Nama periode', 'tahun_lulus_dari' => 'Tahun lulus dari', 'tahun_lulus_sampai' => 'Tahun lulus sampai',
            'tanggal_buka' => 'Tanggal buka', 'tanggal_tutup' => 'Tanggal tutup']);
        unset($data['laporan']);
        $data['updated_at'] = now();

        $fileBaru = [];
        $laporanLama = null;
        try {
            DB::transaction(function () use ($request, &$id, $lama, &$data, &$fileBaru, &$laporanLama) {
                if ($request->hasFile('laporan')) {        // laporan akhir boleh diunduh publik -> disk publik
                    $data['laporan_berkas_id'] = Berkas::simpan($request->file('laporan'), 'dokumen', 'tracer', $request->user()->id, $fileBaru, true);
                    $laporanLama = $lama?->laporan_berkas_id;
                }
                if ($lama) {
                    DB::table('tracer_periode')->where('id', $id)->update($data);
                } else {
                    $id = DB::table('tracer_periode')->insertGetId($data + ['dibuat_oleh' => $request->user()->id]);
                    foreach (self::PERTANYAAN_BAWAAN as $i => $q) {
                        DB::table('tracer_pertanyaan')->insert($q + ['periode_id' => $id, 'urutan' => $i + 1]);
                    }
                }
                ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'tracer_periode', $id, 'Tracer: ' . $data['nama']);
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }
        Berkas::hapus($laporanLama);

        $bukaHariIni = $data['status'] === 'aktif' && now()->toDateString() >= $data['tanggal_buka'] && now()->toDateString() <= $data['tanggal_tutup'];
        return redirect()->route('admin.alumni', ['tab' => 'tracer', 'periode' => $id])->with('ok', 'Periode tracer disimpan.'
            . ($data['status'] === 'aktif' ? ($bukaHariIni ? ' Formulir sudah bisa diisi alumni di /alumni/tracer.' : ' Formulir terbuka otomatis pada tanggal buka.') : ''));
    }

    public function hapus(Request $request, int $id)
    {
        $p = DB::table('tracer_periode')->find($id) ?? abort(404);
        if (DB::table('tracer_respons')->where('periode_id', $id)->exists()) {
            return back()->withErrors(['hapus' => 'Periode sudah memiliki jawaban alumni sehingga tidak dapat dihapus. Ubah statusnya menjadi Selesai.']);
        }
        DB::table('tracer_periode')->where('id', $id)->delete();
        Berkas::hapus($p->laporan_berkas_id);
        ActivityLog::record($request->user()->id, 'hapus', 'tracer_periode', $id, 'Tracer: ' . $p->nama);

        return redirect()->route('admin.alumni', ['tab' => 'tracer'])->with('ok', 'Periode tracer dihapus.');
    }

    /** PB-24 #4 · Ekspor rekap jawaban: satu baris per alumni, satu kolom per pertanyaan (dibuka di Excel). */
    public function ekspor(int $id)
    {
        $p = DB::table('tracer_periode')->find($id) ?? abort(404);
        $tanya = DB::table('tracer_pertanyaan')->where('periode_id', $id)->orderBy('urutan')->get();
        $respons = DB::select('SELECT r.*, a.nim, a.nama, a.angkatan, a.tahun_lulus FROM tracer_respons r
                                 JOIN alumni a ON a.id = r.alumni_id WHERE r.periode_id = ? ORDER BY r.diisi_pada', [$id]);
        $jawab = [];
        foreach (DB::select('SELECT j.* FROM tracer_jawaban j JOIN tracer_respons r ON r.id = j.respons_id WHERE r.periode_id = ?', [$id]) as $j) {
            $jawab[$j->respons_id][$j->pertanyaan_id] = $j->nilai;
        }

        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, array_merge(['NIM', 'Nama', 'Angkatan', 'Tahun lulus', 'Diisi pada', 'Status kerja', 'Masa tunggu (bulan)',
            'Kesesuaian bidang', 'Rentang gaji'], $tanya->pluck('teks')->all()), ';', '"', '');
        foreach ($respons as $r) {
            fputcsv($f, array_merge([$r->nim, $r->nama, $r->angkatan, $r->tahun_lulus, $r->diisi_pada,
                self::STATUS_KERJA[$r->status_kerja] ?? '', $r->masa_tunggu_bulan, self::KESESUAIAN[$r->kesesuaian_bidang] ?? '',
                self::GAJI[$r->rentang_gaji] ?? ''], $tanya->map(fn ($q) => $jawab[$r->id][$q->id] ?? '')->all()), ';', '"', '');
        }
        rewind($f);
        return response(stream_get_contents($f), 200, ['Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="rekap-tracer-' . $id . '.csv"']);
    }
}
