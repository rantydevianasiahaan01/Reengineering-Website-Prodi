<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SinkronEksternal;
use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * PB-31 · Admin Prodi menjalankan pembaruan data SINTA & Scopus per dosen (atau semua dosen sekaligus)
 * berdasarkan SINTA ID / Scopus Author ID yang tersimpan di data dosen.
 */
class SinkronisasiController extends Controller
{
    public function index()
    {
        $dosen = collect(DB::select("
            SELECT d.id, d.nama, d.gelar_depan, d.gelar_belakang, d.sinta_id, d.scopus_id,
                   ms.skor_keseluruhan AS sinta_skor, ms.skor_3_tahun AS sinta_skor_3, ms.h_index AS sinta_h, ms.diperbarui_pada AS sinta_pada,
                   mc.h_index AS scopus_h, mc.jumlah_dokumen AS scopus_dokumen, mc.jumlah_sitasi AS scopus_sitasi, mc.diperbarui_pada AS scopus_pada
              FROM dosen d
              LEFT JOIN metrik_penulis ms ON ms.dosen_id = d.id AND ms.sumber = 'sinta'
              LEFT JOIN metrik_penulis mc ON mc.dosen_id = d.id AND mc.sumber = 'scopus'
             WHERE d.aktif ORDER BY d.nama"));

        // percobaan terakhir per dosen per sumber
        $terakhir = collect(DB::select("
            SELECT DISTINCT ON (dosen_id, sumber) dosen_id, sumber, status, jenis_galat, pesan_error, selesai_pada
              FROM sinkronisasi_eksternal ORDER BY dosen_id, sumber, mulai_pada DESC, id DESC"))
            ->groupBy('dosen_id');

        $riwayat = DB::select("
            SELECT s.id, s.sumber, s.status, s.jenis_galat, s.pesan_error, s.publikasi_baru, s.publikasi_diperbarui,
                   s.selesai_pada, d.nama AS dosen, u.nama AS oleh
              FROM sinkronisasi_eksternal s JOIN dosen d ON d.id = s.dosen_id LEFT JOIN users u ON u.id = s.dijalankan_oleh
             ORDER BY s.mulai_pada DESC, s.id DESC LIMIT 30");

        return Inertia::render('Admin/Sinkronisasi/Index', [
            'dosen' => $dosen->map(fn ($d) => (array) $d + [
                'terakhir' => collect($terakhir->get($d->id, []))->keyBy('sumber'),
            ])->values(),
            'riwayat' => $riwayat,
            'scopusSiap' => filled(config('services.scopus.key')),
            'url' => ['jalankan' => route('admin.sinkronisasi.jalankan'), 'dosen' => route('admin.dosen')],
        ]);
    }

    public function jalankan(Request $request, SinkronEksternal $layanan)
    {
        $data = $request->validate([
            'dosen_id' => ['nullable', 'integer', 'exists:dosen,id'],
            'sumber' => ['required', Rule::in(['sinta', 'scopus', 'semua'])],
        ]);
        @set_time_limit(300);
        $sumber = $data['sumber'] === 'semua' ? SinkronEksternal::SUMBER : [$data['sumber']];

        // satu dosen, atau semua dosen aktif yang punya ID
        $daftar = DB::table('dosen')->where('aktif', true)
            ->when($data['dosen_id'] ?? null, fn ($q, $id) => $q->where('id', $id))
            ->get(['id', 'nama', 'sinta_id', 'scopus_id']);

        $berhasil = 0;
        $gagal = [];
        foreach ($daftar as $d) {
            foreach ($sumber as $s) {
                $punyaId = filled($s === 'sinta' ? $d->sinta_id : $d->scopus_id);
                if (!$punyaId && !($data['dosen_id'] ?? null)) {
                    continue;   // mode "semua dosen": lewati yang belum punya ID
                }
                $log = $layanan->jalankan($d->id, $s, $request->user()->id);
                $log->status === 'berhasil' ? $berhasil++ : $gagal[] = "{$d->nama} (" . strtoupper($s) . "): {$log->pesan_error}";
            }
        }
        ActivityLog::record($request->user()->id, 'sinkron', 'metrik_penulis', $data['dosen_id'] ?? null,
            "Pembaruan " . strtoupper($data['sumber']) . ": {$berhasil} berhasil, " . count($gagal) . ' gagal');

        $kembali = redirect()->route('admin.sinkronisasi');
        if ($berhasil === 0 && !$gagal) {
            return $kembali->withErrors(['sinkron' => 'Tidak ada dosen dengan SINTA ID / Scopus ID yang bisa diperbarui. Isi ID di menu Data Dosen.']);
        }
        if ($gagal) {
            // satu kunci per pesan agar semuanya tampil (Inertia hanya mengirim pesan pertama per kunci)
            $pesan = collect(array_slice($gagal, 0, 10))->mapWithKeys(fn ($p, $i) => ["sinkron_{$i}" => $p]);
            $kembali = $kembali->withErrors($pesan->all());
        }
        return $kembali->with('ok', $berhasil ? "{$berhasil} pembaruan berhasil disimpan." : null);
    }
}
