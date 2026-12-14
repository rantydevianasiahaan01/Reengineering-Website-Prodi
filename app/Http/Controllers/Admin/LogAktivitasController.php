<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * US-09 · Log Aktivitas lengkap (khusus Super Admin) dengan pencarian, filter modul, dan paginasi.
 */
class LogAktivitasController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 100));
        $modul = trim(mb_substr((string) $request->query('modul', ''), 0, 60));

        $where = ['TRUE'];
        $bindings = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(l.aksi ILIKE ? OR l.modul ILIKE ? OR COALESCE(l.deskripsi, \'\') ILIKE ? OR COALESCE(u.nama, \'\') ILIKE ? OR COALESCE(u.email, \'\') ILIKE ?)';
            array_push($bindings, $like, $like, $like, $like, $like);
        }
        if ($modul !== '') {
            $where[] = 'l.modul = ?';
            $bindings[] = $modul;
        }
        $kondisi = implode(' AND ', $where);

        $perHalaman = 20;
        $total = (int) DB::scalar(
            "SELECT count(*) FROM log_aktivitas l LEFT JOIN users u ON u.id = l.user_id WHERE {$kondisi}",
            $bindings
        );
        $terakhir = max(1, (int) ceil($total / $perHalaman));
        $halaman = min(max(1, $request->integer('halaman') ?: 1), $terakhir);
        $offset = ($halaman - 1) * $perHalaman;

        $daftar = collect(DB::select(
            "SELECT l.id, l.aksi, l.modul, l.entitas_id, l.deskripsi, l.created_at,
                    COALESCE(u.nama, '(pengguna dihapus)') AS pelaku, u.email AS pelaku_email
               FROM log_aktivitas l
               LEFT JOIN users u ON u.id = l.user_id
              WHERE {$kondisi}
              ORDER BY l.created_at DESC, l.id DESC
              LIMIT {$perHalaman} OFFSET {$offset}",
            $bindings
        ))->map(fn ($r) => [
            'id' => (int) $r->id,
            'aksi' => $r->aksi,
            'modul' => $r->modul,
            'entitas_id' => $r->entitas_id,
            'deskripsi' => $r->deskripsi,
            'pelaku' => $r->pelaku,
            'pelaku_email' => $r->pelaku_email,
            'created_at' => $r->created_at,
        ])->values();

        $modulPilihan = DB::table('log_aktivitas')
            ->select('modul')
            ->distinct()
            ->orderBy('modul')
            ->pluck('modul')
            ->values();

        return Inertia::render('Admin/LogAktivitas/Index', [
            'logs' => $daftar,
            'modulPilihan' => $modulPilihan,
            'filter' => ['q' => $q, 'modul' => $modul],
            'paginasi' => [
                'halaman' => $halaman,
                'total' => $total,
                'per' => $perHalaman,
                'terakhir' => $terakhir,
                'dari' => $total > 0 ? $offset + 1 : 0,
                'sampai' => $total > 0 ? min($total, $halaman * $perHalaman) : 0,
            ],
            'url' => [
                'index' => route('admin.log_aktivitas'),
            ],
        ]);
    }
}
