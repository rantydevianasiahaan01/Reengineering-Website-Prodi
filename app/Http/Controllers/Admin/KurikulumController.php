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
 * PB-30 · Kelola Kurikulum & Mata Kuliah (Admin Prodi).
 *  - Beberapa versi kurikulum boleh ada, tetapi hanya SATU yang aktif (indeks unik uq_kurikulum_satu_aktif).
 *    Kurikulum aktif yang ditampilkan di halaman publik /kurikulum.
 *  - Mata kuliah ditempatkan per semester (tabel kurikulum_mk). RPS (PDF) bersifat publik.
 *  - total_sks kurikulum dihitung ulang otomatis setiap mata kuliah ditambah/diubah/dikeluarkan.
 */
class KurikulumController extends Controller
{
    public function index(Request $request)
    {
        $daftar = collect(DB::select(
            'SELECT k.id, k.nama, k.tahun_berlaku, k.total_sks, k.aktif, k.sk_berkas_id,
                    (SELECT count(*) FROM kurikulum_mk x WHERE x.kurikulum_id = k.id) AS jumlah_mk
               FROM kurikulum k ORDER BY k.aktif DESC, k.tahun_berlaku DESC, k.id DESC'))
            ->map(function ($k) {
                $k->url_sk = $k->sk_berkas_id ? route('admin.berkas.unduh', $k->sk_berkas_id) : null;
                return $k;
            });
        $pilih = $daftar->firstWhere('id', $request->integer('k')) ?? $daftar->first();

        $mk = $pilih ? collect(DB::select(
            'SELECT mk.id, mk.kode, mk.nama, mk.sks, mk.sifat, mk.deskripsi, mk.rps_berkas_id, km.semester
               FROM kurikulum_mk km JOIN mata_kuliah mk ON mk.id = km.mata_kuliah_id
              WHERE km.kurikulum_id = ? ORDER BY km.semester, mk.kode', [$pilih->id]))
            ->map(function ($m) {
                $m->url_rps = $m->rps_berkas_id ? route('admin.berkas.unduh', $m->rps_berkas_id) : null;
                return $m;
            }) : collect();

        return Inertia::render('Admin/Kurikulum/Index', [
            'daftar' => $daftar->values(),
            'pilih' => $pilih,
            'mataKuliah' => $mk->values(),
            'url' => [
                'index' => route('admin.kurikulum'),
                'simpan' => route('admin.kurikulum.simpan'),
                'simpan_mk' => route('admin.kurikulum.mk.simpan'),
                'publik' => route('public.kurikulum'),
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
        ], [
            'required' => ':attribute wajib diisi.',
            'kode.unique' => 'Kode mata kuliah sudah dipakai.',
            'kode.regex' => 'Kode hanya boleh huruf, angka, dan tanda minus.',
            'rps.mimes' => Berkas::PESAN['dokumen'], 'rps.max' => Berkas::PESAN['dokumen'],
        ], ['kode' => 'Kode', 'nama' => 'Nama mata kuliah', 'sks' => 'SKS', 'semester' => 'Semester']);
        $semester = (int) $data['semester'];
        unset($data['rps'], $data['semester']);
        $data['kode'] = strtoupper($data['kode']);

        $fileBaru = [];
        $rpsLama = null;
        try {
            DB::transaction(function () use ($request, &$id, $lama, &$data, $semester, $kurikulumId, &$fileBaru, &$rpsLama) {
                if ($request->hasFile('rps')) {
                    $data['rps_berkas_id'] = Berkas::simpan($request->file('rps'), 'dokumen', 'rps', $request->user()->id, $fileBaru, publik: true);
                    $rpsLama = $lama?->rps_berkas_id;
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
        Berkas::hapus($rpsLama);

        return redirect()->route('admin.kurikulum', ['k' => $kurikulumId])->with('ok', "Mata kuliah {$data['kode']} disimpan di semester {$semester}.");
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
            Berkas::hapus($m->rps_berkas_id);
        }
        ActivityLog::record($request->user()->id, 'hapus', 'mata_kuliah', $mk, "Mata kuliah {$m->kode} dikeluarkan dari kurikulum");

        return redirect()->route('admin.kurikulum', ['k' => $kurikulum])->with('ok', "Mata kuliah {$m->kode} dikeluarkan dari kurikulum.");
    }
}
