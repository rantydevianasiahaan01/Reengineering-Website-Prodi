<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Berkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * PB-30, REQ-FU-31, REQ-FU-37 · Kelola Kurikulum, Mata Kuliah & Keterkaitan RPS (Admin Prodi).
 *  - Beberapa versi kurikulum boleh ada, tetapi hanya SATU yang aktif (indeks unik uq_kurikulum_satu_aktif).
 *    Kurikulum aktif yang ditampilkan di halaman publik /kurikulum.
 *  - Daftar kurikulum dan daftar mata kuliah mendukung pencarian, penyaringan, serta paginasi (REQ-FU-31).
 *  - Admin Prodi dapat mengaitkan, mengganti, dan melepas berkas RPS (PDF) pada mata kuliah (REQ-FU-37).
 *  - total_sks kurikulum dihitung ulang otomatis setiap mata kuliah ditambah/diubah/dikeluarkan.
 */
class KurikulumController extends Controller
{
    public const PER_HALAMAN_KURIKULUM = 5;
    public const PER_HALAMAN_MK = 10;

    /** Ambil metadata berkas PDF RPS yang diizinkan untuk dikaitkan ke mata kuliah. */
    private function berkasRpsDiizinkan(int $berkasId): ?object
    {
        $berkas = DB::selectOne(
            "SELECT id, nama_asli, path_penyimpanan, jenis, ekstensi, ukuran_byte, created_at
               FROM berkas
              WHERE id = ?
                AND jenis = 'dokumen'
                AND ekstensi = 'pdf'
                AND (path_penyimpanan LIKE 'publik/rps/%'
                  OR path_penyimpanan LIKE 'publik/unggahan/%'
                  OR path_penyimpanan LIKE 'unggahan/%')",
            [$berkasId]
        );
        if (!$berkas) {
            return null;
        }
        $disk = Berkas::disk($berkas->jenis, $berkas->path_penyimpanan);
        if (!Storage::disk($disk)->exists($berkas->path_penyimpanan)) {
            return null;
        }

        return $berkas;
    }

    /** Hapus berkas RPS hanya jika tidak lagi dipakai oleh mata kuliah, batch unggah, SK, atau dokumen mutu. */
    private function hapusBerkasRpsJikaTidakDipakai(?int $berkasId): void
    {
        if (!$berkasId) {
            return;
        }
        $dipakai = DB::table('mata_kuliah')->where('rps_berkas_id', $berkasId)->exists()
            || DB::table('batch_unggah_item')->where('berkas_id', $berkasId)->exists()
            || DB::table('kurikulum')->where('sk_berkas_id', $berkasId)->exists()
            || DB::table('dokumen_mutu')->where('berkas_id', $berkasId)->exists();
        if (!$dipakai) {
            Berkas::hapus($berkasId);
        }
    }

    public function index(Request $request)
    {
        $qk = trim(mb_substr((string) $request->query('qk', ''), 0, 100));
        $whereK = ['TRUE'];
        $bindK = [];
        if ($qk !== '') {
            $likeK = '%' . addcslashes($qk, '%_\\') . '%';
            $whereK[] = '(k.nama ILIKE ? OR CAST(k.tahun_berlaku AS TEXT) ILIKE ?)';
            $bindK[] = $likeK;
            $bindK[] = $likeK;
        }
        $kondisiK = implode(' AND ', $whereK);
        $perK = self::PER_HALAMAN_KURIKULUM;
        $totalK = (int) DB::scalar("SELECT count(*) FROM kurikulum k WHERE {$kondisiK}", $bindK);
        $terakhirK = max(1, (int) ceil($totalK / $perK));
        $halamanK = min(max(1, $request->integer('hk') ?: 1), $terakhirK);
        $offsetK = ($halamanK - 1) * $perK;

        $daftar = collect(DB::select(
            "SELECT k.id, k.nama, k.tahun_berlaku, k.total_sks, k.aktif, k.sk_berkas_id,
                    (SELECT count(*) FROM kurikulum_mk x WHERE x.kurikulum_id = k.id) AS jumlah_mk
               FROM kurikulum k
              WHERE {$kondisiK}
              ORDER BY k.aktif DESC, k.tahun_berlaku DESC, k.id DESC
              LIMIT {$perK} OFFSET {$offsetK}",
            $bindK
        ))->map(function (object $k): object {
            $k->url_sk = $k->sk_berkas_id ? route('admin.berkas.unduh', $k->sk_berkas_id) : null;

            return $k;
        });

        $kId = $request->integer('k');
        $pilih = null;
        if ($kId > 0) {
            $pilih = DB::selectOne(
                'SELECT k.id, k.nama, k.tahun_berlaku, k.total_sks, k.aktif, k.sk_berkas_id,
                        (SELECT count(*) FROM kurikulum_mk x WHERE x.kurikulum_id = k.id) AS jumlah_mk
                   FROM kurikulum k
                  WHERE k.id = ?',
                [$kId]
            );
        }
        if (!$pilih) {
            $pilih = DB::selectOne(
                'SELECT k.id, k.nama, k.tahun_berlaku, k.total_sks, k.aktif, k.sk_berkas_id,
                        (SELECT count(*) FROM kurikulum_mk x WHERE x.kurikulum_id = k.id) AS jumlah_mk
                   FROM kurikulum k
                  ORDER BY k.aktif DESC, k.tahun_berlaku DESC, k.id DESC
                  LIMIT 1'
            );
        }
        if ($pilih) {
            $pilih->url_sk = $pilih->sk_berkas_id ? route('admin.berkas.unduh', $pilih->sk_berkas_id) : null;
        }

        $q = trim(mb_substr((string) $request->query('q', ''), 0, 100));
        $smtRaw = $request->integer('semester');
        $filterSemester = ($smtRaw >= 1 && $smtRaw <= 14) ? $smtRaw : null;
        $filterSifat = in_array($request->query('sifat'), ['wajib', 'pilihan'], true) ? (string) $request->query('sifat') : null;
        $filterRps = in_array($request->query('rps'), ['ada', 'belum'], true) ? (string) $request->query('rps') : null;

        $ringkasanMk = ['total_mk' => 0, 'total_sks' => 0, 'jumlah_rps' => 0];
        $semesterPilihan = [];
        $mk = collect();
        $perMk = self::PER_HALAMAN_MK;
        $totalMk = 0;
        $terakhirMk = 1;
        $halamanMk = 1;

        if ($pilih) {
            $stat = DB::selectOne(
                'SELECT count(*) AS total_mk,
                        COALESCE(sum(mk.sks), 0) AS total_sks,
                        count(mk.rps_berkas_id) AS jumlah_rps
                   FROM kurikulum_mk km
                   JOIN mata_kuliah mk ON mk.id = km.mata_kuliah_id
                  WHERE km.kurikulum_id = ?',
                [$pilih->id]
            );
            $ringkasanMk = [
                'total_mk' => (int) ($stat->total_mk ?? 0),
                'total_sks' => (int) ($stat->total_sks ?? 0),
                'jumlah_rps' => (int) ($stat->jumlah_rps ?? 0),
            ];
            $semesterPilihan = DB::table('kurikulum_mk')
                ->where('kurikulum_id', $pilih->id)
                ->distinct()
                ->orderBy('semester')
                ->pluck('semester')
                ->map(fn ($s): int => (int) $s)
                ->values()
                ->all();

            $whereMk = ['km.kurikulum_id = ?'];
            $bindMk = [$pilih->id];
            if ($q !== '') {
                $likeMk = '%' . addcslashes($q, '%_\\') . '%';
                $whereMk[] = "(mk.kode ILIKE ? OR mk.nama ILIKE ? OR COALESCE(mk.deskripsi, '') ILIKE ?)";
                array_push($bindMk, $likeMk, $likeMk, $likeMk);
            }
            if ($filterSemester !== null) {
                $whereMk[] = 'km.semester = ?';
                $bindMk[] = $filterSemester;
            }
            if ($filterSifat !== null) {
                $whereMk[] = 'mk.sifat = ?';
                $bindMk[] = $filterSifat;
            }
            if ($filterRps === 'ada') {
                $whereMk[] = 'mk.rps_berkas_id IS NOT NULL';
            } elseif ($filterRps === 'belum') {
                $whereMk[] = 'mk.rps_berkas_id IS NULL';
            }
            $kondisiMk = implode(' AND ', $whereMk);

            $totalMk = (int) DB::scalar(
                "SELECT count(*)
                   FROM kurikulum_mk km
                   JOIN mata_kuliah mk ON mk.id = km.mata_kuliah_id
                  WHERE {$kondisiMk}",
                $bindMk
            );
            $terakhirMk = max(1, (int) ceil($totalMk / $perMk));
            $halamanMk = min(max(1, $request->integer('halaman') ?: 1), $terakhirMk);
            $offsetMk = ($halamanMk - 1) * $perMk;

            $mk = collect(DB::select(
                "SELECT mk.id, mk.kode, mk.nama, mk.sks, mk.sifat, mk.deskripsi, mk.rps_berkas_id, km.semester,
                        r.nama_asli AS rps_nama, r.ukuran_byte AS rps_ukuran, r.created_at AS rps_dibuat
                   FROM kurikulum_mk km
                   JOIN mata_kuliah mk ON mk.id = km.mata_kuliah_id
                   LEFT JOIN berkas r ON r.id = mk.rps_berkas_id
                  WHERE {$kondisiMk}
                  ORDER BY km.semester ASC, mk.kode ASC
                  LIMIT {$perMk} OFFSET {$offsetMk}",
                $bindMk
            ))->map(function (object $m): object {
                $m->url_rps = $m->rps_berkas_id ? route('admin.berkas.unduh', $m->rps_berkas_id) : null;

                return $m;
            });
        }

        $berkasRpsTersedia = collect(DB::select(
            "SELECT b.id, b.nama_asli, b.path_penyimpanan, b.ukuran_byte, b.created_at,
                    (SELECT count(*) FROM mata_kuliah m WHERE m.rps_berkas_id = b.id) AS dipakai_count
               FROM berkas b
              WHERE b.jenis = 'dokumen'
                AND b.ekstensi = 'pdf'
                AND (b.path_penyimpanan LIKE 'publik/rps/%'
                  OR b.path_penyimpanan LIKE 'publik/unggahan/%'
                  OR b.path_penyimpanan LIKE 'unggahan/%')
              ORDER BY b.created_at DESC, b.id DESC
              LIMIT 100"
        ))->map(function (object $b): array {
            return [
                'id' => (int) $b->id,
                'nama_asli' => $b->nama_asli,
                'ukuran_byte' => (int) $b->ukuran_byte,
                'created_at' => $b->created_at,
                'dipakai_count' => (int) $b->dipakai_count,
                'url' => route('admin.berkas.unduh', $b->id),
            ];
        })->values();

        return Inertia::render('Admin/Kurikulum/Index', [
            'daftar' => $daftar->values(),
            'paginasiKurikulum' => [
                'halaman' => $halamanK,
                'total' => $totalK,
                'per' => $perK,
                'terakhir' => $terakhirK,
                'dari' => $totalK > 0 ? (($halamanK - 1) * $perK + 1) : 0,
                'sampai' => $totalK > 0 ? min($totalK, $halamanK * $perK) : 0,
            ],
            'filterKurikulum' => ['qk' => $qk],
            'pilih' => $pilih,
            'ringkasanMk' => $ringkasanMk,
            'semesterPilihan' => $semesterPilihan,
            'mataKuliah' => $mk->values(),
            'paginasiMk' => [
                'halaman' => $halamanMk,
                'total' => $totalMk,
                'per' => $perMk,
                'terakhir' => $terakhirMk,
                'dari' => $totalMk > 0 ? (($halamanMk - 1) * $perMk + 1) : 0,
                'sampai' => $totalMk > 0 ? min($totalMk, $halamanMk * $perMk) : 0,
            ],
            'filterMk' => [
                'q' => $q,
                'semester' => $filterSemester,
                'sifat' => $filterSifat,
                'rps' => $filterRps,
            ],
            'berkasRpsTersedia' => $berkasRpsTersedia,
            'url' => [
                'index' => route('admin.kurikulum'),
                'simpan' => route('admin.kurikulum.simpan'),
                'simpan_mk' => route('admin.kurikulum.mk.simpan'),
                'publik' => route('public.kurikulum'),
                'unggah' => route('admin.unggah'),
            ],
        ]);
    }

    private function hitungSks(int $kurikulumId): void
    {
        DB::update('UPDATE kurikulum SET total_sks = (SELECT COALESCE(sum(mk.sks), 0) FROM kurikulum_mk km
                      JOIN mata_kuliah mk ON mk.id = km.mata_kuliah_id WHERE km.kurikulum_id = ?) WHERE id = ?', [$kurikulumId, $kurikulumId]);
    }

    public function simpan(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? (DB::table('kurikulum')->find($id) ?? abort(404)) : null;
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'tahun_berlaku' => ['required', 'integer', 'between:2000,2100'],
            'aktif' => ['boolean'],
            'sk' => Berkas::aturan('dokumen'),
        ], [
            'required' => ':attribute wajib diisi.',
            'sk.mimes' => Berkas::PESAN['dokumen'], 'sk.max' => Berkas::PESAN['dokumen'],
        ], ['nama' => 'Nama kurikulum', 'tahun_berlaku' => 'Tahun berlaku']);
        unset($data['sk']);
        $data['aktif'] = $request->boolean('aktif');

        $fileBaru = [];
        $skLama = null;
        try {
            DB::transaction(function () use ($request, &$id, $lama, &$data, &$fileBaru, &$skLama) {
                if ($data['aktif']) {
                    // hanya satu kurikulum aktif: nonaktifkan yang lain dulu
                    DB::table('kurikulum')->where('aktif', true)->when($id, fn ($q) => $q->where('id', '<>', $id))->update(['aktif' => false]);
                }
                if ($request->hasFile('sk')) {
                    $data['sk_berkas_id'] = Berkas::simpan($request->file('sk'), 'dokumen', 'kurikulum', $request->user()->id, $fileBaru, publik: true);
                    $skLama = $lama?->sk_berkas_id;
                }
                if ($lama) {
                    DB::table('kurikulum')->where('id', $id)->update($data);
                } else {
                    $id = DB::table('kurikulum')->insertGetId($data + ['total_sks' => 0]);
                }
                ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'kurikulum', $id,
                    "Kurikulum: {$data['nama']}" . ($data['aktif'] ? ' (aktif)' : ''));
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }
        Berkas::hapus($skLama);

        return redirect()->route('admin.kurikulum', ['k' => $id])->with('ok', $data['aktif']
            ? 'Kurikulum disimpan dan menjadi kurikulum aktif di situs.' : 'Kurikulum disimpan.');
    }

    public function hapus(Request $request, int $id)
    {
        $k = DB::table('kurikulum')->find($id) ?? abort(404);
        if ($k->aktif) {
            return back()->withErrors(['kurikulum' => 'Kurikulum aktif tidak bisa dihapus. Aktifkan kurikulum lain terlebih dahulu.']);
        }
        DB::table('kurikulum')->where('id', $id)->delete();   // kurikulum_mk ikut terhapus (ON DELETE CASCADE)
        Berkas::hapus($k->sk_berkas_id);
        ActivityLog::record($request->user()->id, 'hapus', 'kurikulum', $id, "Kurikulum: {$k->nama}");

        return redirect()->route('admin.kurikulum')->with('ok', 'Kurikulum dihapus.');
    }

    /** Tambah / ubah mata kuliah di sebuah kurikulum (beserta semesternya). */
    public function simpanMk(Request $request)
    {
        $kurikulumId = $request->integer('kurikulum_id');
        abort_unless(DB::table('kurikulum')->where('id', $kurikulumId)->exists(), 404);
        $id = $request->integer('id') ?: null;
        $lama = $id ? (DB::table('mata_kuliah')->find($id) ?? abort(404)) : null;
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/', Rule::unique('mata_kuliah', 'kode')->ignore($id)],
            'nama' => ['required', 'string', 'max:190'],
            'sks' => ['required', 'integer', 'between:1,12'],
            'sifat' => ['required', Rule::in(['wajib', 'pilihan'])],
            'semester' => ['required', 'integer', 'between:1,14'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'rps' => Berkas::aturan('dokumen'),
            'rps_berkas_id' => ['nullable', 'integer'],
            'hapus_rps' => ['boolean'],
        ], [
            'required' => ':attribute wajib diisi.',
            'kode.unique' => 'Kode mata kuliah sudah dipakai.',
            'kode.regex' => 'Kode hanya boleh huruf, angka, dan tanda minus.',
            'rps.mimes' => Berkas::PESAN['dokumen'], 'rps.max' => Berkas::PESAN['dokumen'],
        ], ['kode' => 'Kode', 'nama' => 'Nama mata kuliah', 'sks' => 'SKS', 'semester' => 'Semester']);
        $semester = (int) $data['semester'];
        $berkasDipilih = null;
        if (!$request->hasFile('rps') && $request->filled('rps_berkas_id')) {
            $berkasDipilih = $this->berkasRpsDiizinkan((int) $data['rps_berkas_id']);
            if (!$berkasDipilih) {
                return back()->withErrors(['rps_berkas_id' => 'Berkas RPS yang dipilih tidak ditemukan atau tidak diizinkan.']);
            }
        }
        $hapusRps = $request->boolean('hapus_rps');
        unset($data['rps'], $data['semester'], $data['rps_berkas_id'], $data['hapus_rps']);
        $data['kode'] = strtoupper($data['kode']);

        $fileBaru = [];
        $rpsLama = null;
        $rpsBaruId = $lama?->rps_berkas_id;
        try {
            DB::transaction(function () use ($request, &$id, $lama, &$data, $semester, $kurikulumId, $berkasDipilih, $hapusRps, &$fileBaru, &$rpsLama, &$rpsBaruId) {
                if ($request->hasFile('rps')) {
                    $data['rps_berkas_id'] = Berkas::simpan($request->file('rps'), 'dokumen', 'rps', $request->user()->id, $fileBaru, publik: true);
                    $rpsLama = $lama?->rps_berkas_id;
                    $rpsBaruId = $data['rps_berkas_id'];
                } elseif ($berkasDipilih) {
                    $data['rps_berkas_id'] = (int) $berkasDipilih->id;
                    $rpsLama = $lama?->rps_berkas_id;
                    $rpsBaruId = $data['rps_berkas_id'];
                } elseif ($hapusRps && $lama?->rps_berkas_id) {
                    $data['rps_berkas_id'] = null;
                    $rpsLama = $lama->rps_berkas_id;
                    $rpsBaruId = null;
                }
                if ($lama) {
                    DB::table('mata_kuliah')->where('id', $id)->update($data);
                } else {
                    $id = DB::table('mata_kuliah')->insertGetId($data);
                }
                DB::table('kurikulum_mk')->updateOrInsert(
                    ['kurikulum_id' => $kurikulumId, 'mata_kuliah_id' => $id], ['semester' => $semester]);
                $this->hitungSks($kurikulumId);
                ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'mata_kuliah', $id,
                    "Mata kuliah {$data['kode']} {$data['nama']} (semester {$semester})");
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }
        if ($rpsLama && $rpsLama !== $rpsBaruId) {
            $this->hapusBerkasRpsJikaTidakDipakai((int) $rpsLama);
        }

        return redirect()->route('admin.kurikulum', ['k' => $kurikulumId])->with('ok', "Mata kuliah {$data['kode']} disimpan di semester {$semester}.");
    }

    /** Kaitkan atau perbarui berkas RPS (PDF) pada mata kuliah (REQ-FU-37). */
    public function simpanRps(Request $request, int $mk)
    {
        $m = DB::table('mata_kuliah')->find($mk) ?? abort(404);
        $data = $request->validate([
            'kurikulum_id' => ['nullable', 'integer'],
            'rps' => Berkas::aturan('dokumen'),
            'rps_berkas_id' => ['nullable', 'integer'],
        ], [
            'rps.mimes' => Berkas::PESAN['dokumen'],
            'rps.max' => Berkas::PESAN['dokumen'],
        ]);

        $kurikulumId = !empty($data['kurikulum_id']) ? (int) $data['kurikulum_id'] : null;
        if ($kurikulumId) {
            abort_unless(DB::table('kurikulum')->where('id', $kurikulumId)->exists(), 404);
        }

        $hasFile = $request->hasFile('rps');
        $hasExisting = $request->filled('rps_berkas_id');
        if (!$hasFile && !$hasExisting) {
            return back()->withErrors(['rps' => 'Pilih berkas PDF untuk diunggah atau pilih dari daftar berkas RPS yang tersedia.']);
        }

        $berkasDipilih = null;
        if (!$hasFile && $hasExisting) {
            $berkasDipilih = $this->berkasRpsDiizinkan((int) $data['rps_berkas_id']);
            if (!$berkasDipilih) {
                return back()->withErrors(['rps_berkas_id' => 'Berkas RPS yang dipilih tidak ditemukan atau tidak diizinkan.']);
            }
        }

        $fileBaru = [];
        $rpsLama = $m->rps_berkas_id ? (int) $m->rps_berkas_id : null;
        $berkasIdBaru = null;

        try {
            DB::transaction(function () use ($request, $m, $mk, $hasFile, $berkasDipilih, &$fileBaru, &$berkasIdBaru): void {
                if ($hasFile) {
                    $berkasIdBaru = Berkas::simpan($request->file('rps'), 'dokumen', 'rps', $request->user()->id, $fileBaru, publik: true);
                } else {
                    $berkasIdBaru = (int) $berkasDipilih->id;
                }

                DB::table('mata_kuliah')->where('id', $mk)->update([
                    'rps_berkas_id' => $berkasIdBaru,
                    'updated_at' => now(),
                ]);

                ActivityLog::record(
                    $request->user()->id,
                    'ubah',
                    'mata_kuliah',
                    $mk,
                    "Kaitkan berkas RPS pada {$m->kode} {$m->nama}"
                );
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }

        if ($rpsLama && $rpsLama !== $berkasIdBaru) {
            $this->hapusBerkasRpsJikaTidakDipakai($rpsLama);
        }

        return redirect()->route('admin.kurikulum', $kurikulumId ? ['k' => $kurikulumId] : [])
            ->with('ok', "Berkas RPS berhasil dikaitkan pada mata kuliah {$m->kode}.");
    }

    /** Lepas keterkaitan berkas RPS dari mata kuliah (REQ-FU-37). */
    public function hapusRps(Request $request, int $mk)
    {
        $m = DB::table('mata_kuliah')->find($mk) ?? abort(404);
        $kurikulumId = $request->integer('k') ?: ($request->integer('kurikulum_id') ?: null);
        $rpsLama = $m->rps_berkas_id ? (int) $m->rps_berkas_id : null;

        if ($rpsLama) {
            DB::transaction(function () use ($request, $m, $mk): void {
                DB::table('mata_kuliah')->where('id', $mk)->update([
                    'rps_berkas_id' => null,
                    'updated_at' => now(),
                ]);

                ActivityLog::record(
                    $request->user()->id,
                    'hapus',
                    'mata_kuliah',
                    $mk,
                    "Lepas berkas RPS dari {$m->kode} {$m->nama}"
                );
            });
            $this->hapusBerkasRpsJikaTidakDipakai($rpsLama);
        }

        return redirect()->route('admin.kurikulum', $kurikulumId ? ['k' => $kurikulumId] : [])
            ->with('ok', "Berkas RPS dilepas dari mata kuliah {$m->kode}.");
    }

    /** Keluarkan mata kuliah dari kurikulum; data mata kuliah ikut dihapus bila tidak dipakai di tempat lain. */
    public function hapusMk(Request $request, int $kurikulum, int $mk)
    {
        $m = DB::table('mata_kuliah')->find($mk) ?? abort(404);
        DB::transaction(function () use ($kurikulum, $mk) {
            DB::table('kurikulum_mk')->where(['kurikulum_id' => $kurikulum, 'mata_kuliah_id' => $mk])->delete();
            $this->hitungSks($kurikulum);
        });
        $dipakai = DB::table('kurikulum_mk')->where('mata_kuliah_id', $mk)->exists() || DB::table('pengampu')->where('mata_kuliah_id', $mk)->exists();
        if (!$dipakai) {
            DB::table('mata_kuliah')->where('id', $mk)->delete();
            $this->hapusBerkasRpsJikaTidakDipakai($m->rps_berkas_id ? (int) $m->rps_berkas_id : null);
        }
        ActivityLog::record($request->user()->id, 'hapus', 'mata_kuliah', $mk, "Mata kuliah {$m->kode} dikeluarkan dari kurikulum");

        return redirect()->route('admin.kurikulum', ['k' => $kurikulum])->with('ok', "Mata kuliah {$m->kode} dikeluarkan dari kurikulum.");
    }
}
