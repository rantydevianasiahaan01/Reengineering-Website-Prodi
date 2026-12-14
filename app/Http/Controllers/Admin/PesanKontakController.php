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
 * REQ-FU-149..152 · Kelola Pesan Masuk dari halaman Kontak (Admin Prodi & Super Admin).
 *  - Daftar pesan dengan pencarian pengirim/subjek, filter status, dan paginasi.
 *  - Rincian pesan dan perubahan status (Dibaca / Selesai).
 *  - Hapus pesan beserta pencatatan log aktivitas.
 */
class PesanKontakController extends Controller
{
    public const PER_HALAMAN = 15;

    /** @var array<string, string> */
    public const STATUS = [
        'baru' => 'Baru',
        'dibaca' => 'Dibaca',
        'selesai' => 'Selesai',
    ];

    /** Tampilkan daftar pesan masuk, KPI status, filter pencarian, dan rincian pesan bila dipilih. */
    public function index(Request $request): Response
    {
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 100));
        $statusRaw = (string) $request->query('status', '');
        $status = array_key_exists($statusRaw, self::STATUS) ? $statusRaw : null;
        $lihatId = $request->integer('lihat') ?: null;

        $stat = DB::selectOne(
            "SELECT count(*) AS total,
                    count(*) FILTER (WHERE status = 'baru') AS baru,
                    count(*) FILTER (WHERE status = 'dibaca') AS dibaca,
                    count(*) FILTER (WHERE status = 'selesai') AS selesai
               FROM pesan_kontak"
        );
        $kpi = [
            'total' => (int) ($stat->total ?? 0),
            'baru' => (int) ($stat->baru ?? 0),
            'dibaca' => (int) ($stat->dibaca ?? 0),
            'selesai' => (int) ($stat->selesai ?? 0),
        ];

        $where = ['TRUE'];
        $bindings = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(p.nama ILIKE ? OR p.email ILIKE ? OR p.subjek ILIKE ?)';
            array_push($bindings, $like, $like, $like);
        }
        if ($status !== null) {
            $where[] = 'p.status = ?';
            $bindings[] = $status;
        }
        $kondisi = implode(' AND ', $where);

        $perHalaman = self::PER_HALAMAN;
        $total = (int) DB::scalar("SELECT count(*) FROM pesan_kontak p WHERE {$kondisi}", $bindings);
        $terakhir = max(1, (int) ceil($total / $perHalaman));
        $halaman = min(max(1, $request->integer('halaman') ?: 1), $terakhir);
        $offset = ($halaman - 1) * $perHalaman;
        $dari = $total > 0 ? ($offset + 1) : 0;
        $sampai = $total > 0 ? min($total, $halaman * $perHalaman) : 0;

        $pesan = collect(DB::select(
            "SELECT p.id, p.nama, p.email, p.subjek, p.pesan, p.status,
                    p.dibaca_pada, p.created_at, p.updated_at, u.nama AS penangan
               FROM pesan_kontak p
               LEFT JOIN users u ON u.id = p.ditangani_oleh
              WHERE {$kondisi}
              ORDER BY CASE p.status WHEN 'baru' THEN 0 WHEN 'dibaca' THEN 1 ELSE 2 END,
                       p.created_at DESC,
                       p.id DESC
              LIMIT {$perHalaman} OFFSET {$offset}",
            $bindings
        ))->map(function (object $p): array {
            return [
                'id' => (int) $p->id,
                'nama' => $p->nama,
                'email' => $p->email,
                'subjek' => $p->subjek,
                'pesan' => $p->pesan,
                'status' => $p->status,
                'dibaca_pada' => $p->dibaca_pada,
                'penangan' => $p->penangan,
                'created_at' => $p->created_at,
                'updated_at' => $p->updated_at,
            ];
        })->values();

        $detail = null;
        if ($lihatId) {
            $row = DB::selectOne(
                'SELECT p.id, p.nama, p.email, p.subjek, p.pesan, p.status,
                        p.dibaca_pada, p.created_at, p.updated_at, u.nama AS penangan
                   FROM pesan_kontak p
                   LEFT JOIN users u ON u.id = p.ditangani_oleh
                  WHERE p.id = ?',
                [$lihatId]
            );
            abort_if(!$row, 404);
            $detail = [
                'id' => (int) $row->id,
                'nama' => $row->nama,
                'email' => $row->email,
                'subjek' => $row->subjek,
                'pesan' => $row->pesan,
                'status' => $row->status,
                'dibaca_pada' => $row->dibaca_pada,
                'penangan' => $row->penangan,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ];
        }

        return Inertia::render('Admin/Pesan/Index', [
            'pesan' => $pesan,
            'detail' => $detail,
            'kpi' => $kpi,
            'paginasi' => [
                'halaman' => $halaman,
                'total' => $total,
                'per' => $perHalaman,
                'terakhir' => $terakhir,
                'dari' => $dari,
                'sampai' => $sampai,
            ],
            'filter' => [
                'q' => $q,
                'status' => $status,
            ],
            'statusPilihan' => self::STATUS,
            'url' => [
                'index' => route('admin.pesan'),
                'publik' => route('public.kontak'),
            ],
        ]);
    }

    /** Ubah status pesan menjadi 'dibaca' atau 'selesai' (REQ-FU-150). */
    public function ubahStatus(Request $request, int $id): RedirectResponse
    {
        $p = DB::table('pesan_kontak')->find($id) ?? abort(404);
        $data = $request->validate([
            'status' => ['required', Rule::in(['dibaca', 'selesai'])],
        ], [
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status pesan hanya boleh Dibaca atau Selesai.',
        ]);

        $waktu = now();
        DB::table('pesan_kontak')->where('id', $id)->update([
            'status' => $data['status'],
            'dibaca_pada' => $p->dibaca_pada ?? $waktu,
            'ditangani_oleh' => $request->user()->id,
            'updated_at' => $waktu,
        ]);

        ActivityLog::record(
            $request->user()->id,
            'ubah',
            'pesan_kontak',
            $id,
            "Status pesan dari {$p->nama} diubah menjadi {$data['status']}"
        );

        $query = array_filter([
            'lihat' => $id,
            'q' => trim((string) $request->input('q', '')),
            'status' => $request->input('filter_status'),
            'halaman' => $request->integer('halaman') > 1 ? $request->integer('halaman') : null,
        ], fn ($v): bool => $v !== null && $v !== '');

        return redirect()->route('admin.pesan', $query)
            ->with('ok', 'Status pesan ditandai sebagai ' . self::STATUS[$data['status']] . '.');
    }

    /** Hapus pesan masuk (REQ-FU-152). */
    public function hapus(Request $request, int $id): RedirectResponse
    {
        $p = DB::table('pesan_kontak')->find($id) ?? abort(404);

        DB::transaction(function () use ($request, $id, $p): void {
            DB::table('pesan_kontak')->where('id', $id)->delete();
            ActivityLog::record(
                $request->user()->id,
                'hapus',
                'pesan_kontak',
                $id,
                "Hapus pesan dari {$p->nama}: {$p->subjek}"
            );
        });

        return redirect()->route('admin.pesan')
            ->with('ok', "Pesan dari {$p->nama} berhasil dihapus.");
    }
}
