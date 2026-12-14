<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kelola pengajuan layanan publik (tabel pengajuan_layanan) untuk Super Admin dan Admin Prodi.
 */
class LayananController extends Controller
{
    public const STATUS = [
        'baru' => 'Baru',
        'diproses' => 'Diproses',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];

    public const JENIS = [
        'jaringan-alumni' => 'Jaringan Alumni',
        'kerja-sama' => 'Kerja Sama',
        'layanan-surat' => 'Layanan Surat',
        'minat-pmb' => 'Minat PMB',
        'helpdesk' => 'Helpdesk',
        'saran-pengaduan' => 'Saran & Pengaduan',
    ];

    public function index(Request $request): Response
    {
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 100));
        $status = array_key_exists((string) $request->query('status', ''), self::STATUS)
            ? (string) $request->query('status')
            : null;
        $jenis = array_key_exists((string) $request->query('jenis', ''), self::JENIS)
            ? (string) $request->query('jenis')
            : null;

        $where = ['TRUE'];
        $bindings = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(l.nomor_tiket ILIKE ? OR l.nama ILIKE ? OR l.email ILIKE ? OR COALESCE(l.instansi, \'\') ILIKE ?)';
            array_push($bindings, $like, $like, $like, $like);
        }
        if ($status !== null) {
            $where[] = 'l.status = ?';
            $bindings[] = $status;
        }
        if ($jenis !== null) {
            $where[] = 'l.jenis = ?';
            $bindings[] = $jenis;
        }
        $kondisi = implode(' AND ', $where);

        $perHalaman = 15;
        $total = (int) DB::scalar("SELECT count(*) FROM pengajuan_layanan l WHERE {$kondisi}", $bindings);
        $terakhir = max(1, (int) ceil($total / $perHalaman));
        $halaman = min(max(1, $request->integer('halaman') ?: 1), $terakhir);
        $offset = ($halaman - 1) * $perHalaman;

        $daftar = collect(DB::select(
            "SELECT l.id, l.nomor_tiket, l.jenis, l.nama, l.email, l.hp, l.instansi, l.status,
                    l.catatan_admin, l.created_at, l.updated_at, u.nama AS penangan
               FROM pengajuan_layanan l
               LEFT JOIN users u ON u.id = l.ditangani_oleh
              WHERE {$kondisi}
              ORDER BY (l.status = 'baru') DESC, l.created_at DESC, l.id DESC
              LIMIT {$perHalaman} OFFSET {$offset}",
            $bindings
        ))->map(fn ($r) => [
            'id' => (int) $r->id,
            'nomor_tiket' => $r->nomor_tiket,
            'jenis' => $r->jenis,
            'jenis_label' => self::JENIS[$r->jenis] ?? $r->jenis,
            'nama' => $r->nama,
            'email' => $r->email,
            'hp' => $r->hp,
            'instansi' => $r->instansi,
            'status' => $r->status,
            'catatan_admin' => $r->catatan_admin,
            'penangan' => $r->penangan,
            'created_at' => $r->created_at,
        ])->values();

        $detail = null;
        if ($bukaId = $request->integer('buka')) {
            $row = DB::selectOne(
                'SELECT l.*, u.nama AS penangan FROM pengajuan_layanan l LEFT JOIN users u ON u.id = l.ditangani_oleh WHERE l.id = ?',
                [$bukaId]
            );
            abort_if(!$row, 404);
            $detail = [
                'id' => (int) $row->id,
                'nomor_tiket' => $row->nomor_tiket,
                'jenis' => $row->jenis,
                'jenis_label' => self::JENIS[$row->jenis] ?? $row->jenis,
                'nama' => $row->nama,
                'email' => $row->email,
                'hp' => $row->hp,
                'instansi' => $row->instansi,
                'data' => json_decode((string) $row->data, true) ?: [],
                'status' => $row->status,
                'catatan_admin' => $row->catatan_admin,
                'penangan' => $row->penangan,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ];
        }

        $stat = DB::selectOne(
            "SELECT count(*) AS total,
                    count(*) FILTER (WHERE status = 'baru') AS baru,
                    count(*) FILTER (WHERE status = 'diproses') AS diproses,
                    count(*) FILTER (WHERE status = 'selesai') AS selesai
               FROM pengajuan_layanan"
        );

        return Inertia::render('Admin/Layanan/Index', [
            'layanan' => $daftar,
            'detail' => $detail,
            'kpi' => [
                'total' => (int) ($stat->total ?? 0),
                'baru' => (int) ($stat->baru ?? 0),
                'diproses' => (int) ($stat->diproses ?? 0),
                'selesai' => (int) ($stat->selesai ?? 0),
            ],
            'paginasi' => [
                'halaman' => $halaman,
                'total' => $total,
                'per' => $perHalaman,
                'terakhir' => $terakhir,
                'dari' => $total > 0 ? $offset + 1 : 0,
                'sampai' => $total > 0 ? min($total, $halaman * $perHalaman) : 0,
            ],
            'filter' => ['q' => $q, 'status' => $status, 'jenis' => $jenis],
            'statusPilihan' => self::STATUS,
            'jenisPilihan' => self::JENIS,
            'url' => [
                'index' => route('admin.layanan'),
                'publik' => route('public.formulir'),
            ],
        ]);
    }

    public function ubahStatus(Request $request, int $id): RedirectResponse
    {
        $row = DB::table('pengajuan_layanan')->find($id) ?? abort(404);
        $v = $request->validate([
            'status' => ['required', Rule::in(array_keys(self::STATUS))],
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);

        DB::table('pengajuan_layanan')->where('id', $id)->update([
            'status' => $v['status'],
            'catatan_admin' => filled($v['catatan_admin'] ?? null) ? trim((string) $v['catatan_admin']) : null,
            'ditangani_oleh' => $request->user()->id,
            'updated_at' => now(),
        ]);

        ActivityLog::record(
            $request->user()->id,
            'status',
            'pengajuan_layanan',
            $id,
            "Tiket {$row->nomor_tiket} diubah ke status {$v['status']}"
        );

        return redirect()->route('admin.layanan', ['buka' => $id])
            ->with('ok', "Status tiket {$row->nomor_tiket} diperbarui menjadi " . self::STATUS[$v['status']] . '.');
    }
}
