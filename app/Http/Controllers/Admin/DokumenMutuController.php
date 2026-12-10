<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Berkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * UC-01 · Kelola Dokumen Mutu / SPMI (Super Admin & Admin Prodi).
 *  - Kolom sesuai SRS: nomor_dokumen (unik), judul, kategori, versi, tanggal_berlaku, berkas_id (PDF), is_publik, status.
 *  - Hanya status 'terbit' & is_publik = true yang tampil di v_dokumen_mutu_publik.
 */
class DokumenMutuController extends Controller
{
    public const KATEGORI = [
        'kebijakan' => 'Kebijakan',
        'manual' => 'Manual',
        'standar' => 'Standar',
        'formulir' => 'Formulir',
        'sop' => 'SOP',
        'panduan' => 'Panduan',
        'laporan' => 'Laporan',
        'lainnya' => 'Lainnya',
    ];

    public const STATUS = ['draf' => 'Draf', 'terbit' => 'Terbit', 'arsip' => 'Arsip'];

    public function index()
    {
        $dokumen = collect(DB::select(
            'SELECT d.id, d.nomor_dokumen, d.judul, d.kategori, d.versi, d.tanggal_berlaku,
                    d.berkas_id, d.is_publik, d.status, d.updated_at,
                    b.nama_asli AS berkas_nama, b.ukuran_byte, u.nama AS pengunggah
               FROM dokumen_mutu d
               JOIN berkas b ON b.id = d.berkas_id
               JOIN users u ON u.id = d.diunggah_oleh
              ORDER BY d.tanggal_berlaku DESC, d.id DESC'
        ))->map(function ($d) {
            $d->is_publik = (bool) $d->is_publik;
            $d->url_unduh = route('admin.berkas.unduh', $d->berkas_id);
            $d->url_publik = ($d->status === 'terbit' && $d->is_publik) ? route('public.dokumen_mutu_unduh', $d->id) : null;
            return $d;
        });

        $kpi = [
            'total' => $dokumen->count(),
            'terbit_publik' => $dokumen->where('status', 'terbit')->where('is_publik', true)->count(),
            'draf' => $dokumen->where('status', 'draf')->count(),
            'arsip' => $dokumen->where('status', 'arsip')->count(),
        ];

        return Inertia::render('Admin/DokumenMutu/Index', [
            'dokumen' => $dokumen->values(),
            'kpi' => $kpi,
            'kategori' => self::KATEGORI,
            'status' => self::STATUS,
            'url' => [
                'simpan' => route('admin.dokumen_mutu.simpan'),
                'publik' => route('public.dokumen_mutu'),
            ],
        ]);
    }

    public function simpan(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? (DB::table('dokumen_mutu')->find($id) ?? abort(404)) : null;

        $data = $request->validate([
            'nomor_dokumen' => ['required', 'string', 'max:60', Rule::unique('dokumen_mutu', 'nomor_dokumen')->ignore($id)],
            'judul' => ['required', 'string', 'max:255'],
            'kategori' => ['required', Rule::in(array_keys(self::KATEGORI))],
            'versi' => ['required', 'string', 'max:10'],
            'tanggal_berlaku' => ['required', 'date'],
            'is_publik' => ['boolean'],
            'status' => ['required', Rule::in(array_keys(self::STATUS))],
            'berkas' => Berkas::aturan('dokumen', wajib: !$lama),
        ], [
            'required' => ':attribute wajib diisi.',
            'nomor_dokumen.unique' => 'Nomor dokumen sudah digunakan.',
            'berkas.mimes' => Berkas::PESAN['dokumen'],
            'berkas.max' => Berkas::PESAN['dokumen'],
        ], [
            'nomor_dokumen' => 'Nomor dokumen',
            'judul' => 'Judul',
            'kategori' => 'Kategori',
            'versi' => 'Versi',
            'tanggal_berlaku' => 'Tanggal berlaku',
            'status' => 'Status',
            'berkas' => 'Berkas PDF',
        ]);

        unset($data['berkas']);
        $data['is_publik'] = $request->boolean('is_publik');
        $data['updated_at'] = now();

        $fileBaru = [];
        $berkasLama = null;

        try {
            DB::transaction(function () use ($request, &$id, $lama, &$data, &$fileBaru, &$berkasLama) {
                if ($request->hasFile('berkas')) {
                    $data['berkas_id'] = Berkas::simpan(
                        $request->file('berkas'),
                        'dokumen',
                        'dokumen-mutu',
                        $request->user()->id,
                        $fileBaru,
                        publik: $data['is_publik']
                    );
                    $berkasLama = $lama?->berkas_id;
                }

                if ($lama) {
                    DB::table('dokumen_mutu')->where('id', $id)->update($data);
                } else {
                    $id = DB::table('dokumen_mutu')->insertGetId($data + ['diunggah_oleh' => $request->user()->id]);
                }

                ActivityLog::record(
                    $request->user()->id,
                    $lama ? 'ubah' : 'tambah',
                    'dokumen_mutu',
                    $id,
                    "Dokumen Mutu: {$data['nomor_dokumen']} - {$data['judul']} ({$data['status']})"
                );
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }

        Berkas::hapus($berkasLama);

        return redirect()->route('admin.dokumen_mutu')->with(
            'ok',
            $data['status'] === 'terbit'
                ? 'Dokumen mutu disimpan dan diterbitkan.'
                : 'Dokumen mutu disimpan sebagai ' . strtolower(self::STATUS[$data['status']]) . '.'
        );
    }

    public function hapus(Request $request, int $id)
    {
        $d = DB::table('dokumen_mutu')->find($id) ?? abort(404);
        DB::table('dokumen_mutu')->where('id', $id)->delete();
        Berkas::hapus($d->berkas_id);
        ActivityLog::record($request->user()->id, 'hapus', 'dokumen_mutu', $id, "Dokumen Mutu: {$d->nomor_dokumen} - {$d->judul}");

        return redirect()->route('admin.dokumen_mutu')->with('ok', 'Dokumen mutu dihapus.');
    }
}
