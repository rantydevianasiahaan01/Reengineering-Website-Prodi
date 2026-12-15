<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Kelola Kalender Akademik (Super Admin & Admin Prodi).
 *  - Hanya item berstatus 'terbit' yang tampil di view v_kalender_publik (/kalender).
 *  - Halaman publik /kalender menampilkan tahun_akademik terbaru.
 */
class KalenderAkademikController extends Controller
{
    public const PERIODE = [
        'ganjil' => 'Ganjil',
        'genap' => 'Genap',
        'pendek' => 'Pendek',
    ];

    public const KATEGORI = [
        'akademik' => 'Akademik',
        'ujian' => 'Ujian',
        'registrasi' => 'Registrasi',
        'libur' => 'Libur',
        'wisuda' => 'Wisuda',
        'lainnya' => 'Lainnya',
    ];

    public const STATUS = [
        'draf' => 'Draf',
        'terbit' => 'Terbit',
    ];

    public function index()
    {
        $acara = collect(DB::select(
            'SELECT k.id, k.tahun_akademik, k.periode, k.judul, k.kategori,
                    k.tanggal_mulai, k.tanggal_selesai, k.keterangan, k.status,
                    k.updated_at, u.nama AS pembuat
               FROM kalender_akademik k
               JOIN users u ON u.id = k.dibuat_oleh
              ORDER BY k.tahun_akademik DESC, k.tanggal_mulai ASC, k.id ASC'
        ));

        $kpi = [
            'total' => $acara->count(),
            'terbit' => $acara->where('status', 'terbit')->count(),
            'draf' => $acara->where('status', 'draf')->count(),
            'tahun_terbaru' => $acara->where('status', 'terbit')->max('tahun_akademik')
                ?? $acara->max('tahun_akademik'),
        ];

        return Inertia::render('Admin/Kalender/Index', [
            'acara' => $acara->values(),
            'kpi' => $kpi,
            'periode' => self::PERIODE,
            'kategori' => self::KATEGORI,
            'status' => self::STATUS,
            'url' => [
                'simpan' => route('admin.kalender.simpan'),
                'publik' => route('public.kalender'),
            ],
        ]);
    }

    public function simpan(Request $request)
    {
        $id = $request->integer('id') ?: null;
        if ($id && !DB::table('kalender_akademik')->where('id', $id)->exists()) {
            abort(404);
        }

        $data = $request->validate([
            'tahun_akademik' => ['required', 'string', 'regex:/^[0-9]{4}\/[0-9]{4}$/'],
            'periode' => ['required', Rule::in(array_keys(self::PERIODE))],
            'judul' => ['required', 'string', 'max:190'],
            'kategori' => ['required', Rule::in(array_keys(self::KATEGORI))],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'keterangan' => ['nullable', 'string', 'max:300'],
            'status' => ['required', Rule::in(array_keys(self::STATUS))],
        ], [
            'required' => ':attribute wajib diisi.',
            'tahun_akademik.regex' => 'Format tahun akademik harus YYYY/YYYY, misalnya 2026/2027.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ], [
            'tahun_akademik' => 'Tahun akademik',
            'periode' => 'Periode semester',
            'judul' => 'Judul kegiatan',
            'kategori' => 'Kategori',
            'tanggal_mulai' => 'Tanggal mulai',
            'tanggal_selesai' => 'Tanggal selesai',
            'keterangan' => 'Keterangan',
            'status' => 'Status',
        ]);

        $data['judul'] = trim($data['judul']);
        $data['keterangan'] = isset($data['keterangan']) && trim($data['keterangan']) !== ''
            ? trim($data['keterangan'])
            : null;
        $data['tanggal_selesai'] = $data['tanggal_selesai'] ?: null;
        $data['updated_at'] = now();

        if ($id) {
            DB::table('kalender_akademik')->where('id', $id)->update($data);
            $targetId = $id;
        } else {
            $data['dibuat_oleh'] = $request->user()->id;
            $data['created_at'] = now();
            $targetId = DB::table('kalender_akademik')->insertGetId($data);
        }

        ActivityLog::catat($id ? 'kalender.ubah' : 'kalender.tambah', 'kalender_akademik', $targetId, [
            'tahun_akademik' => $data['tahun_akademik'],
            'periode' => $data['periode'],
            'judul' => $data['judul'],
            'status' => $data['status'],
        ]);

        return back()->with('berhasil', $id ? 'Kegiatan kalender akademik diperbarui.' : 'Kegiatan kalender akademik ditambahkan.');
    }

    public function hapus(int $id)
    {
        $lama = DB::table('kalender_akademik')->find($id) ?? abort(404);
        DB::table('kalender_akademik')->where('id', $id)->delete();

        ActivityLog::catat('kalender.hapus', 'kalender_akademik', $id, [
            'tahun_akademik' => $lama->tahun_akademik,
            'judul' => $lama->judul,
        ]);

        return back()->with('berhasil', "Kegiatan \"{$lama->judul}\" dihapus dari kalender akademik.");
    }
}
