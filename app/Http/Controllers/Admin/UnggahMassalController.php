<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Berkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

/**
 * PB-32 · Unggah banyak file sekaligus (Admin Prodi).
 *
 * Alur (satu proses unggah = satu baris batch_unggah):
 *  1. POST /admin/unggah/batch       daftar nama+ukuran file -> batch & item dibuat. Item yang jelas salah
 *                                    (format/ukuran) langsung berstatus 'gagal' dan tidak perlu dikirim.
 *  2. POST /admin/unggah/item/{id}   browser mengirim file SATU PER SATU (progres per file terlihat).
 *                                    Tiap file divalidasi ulang di server. Gagal -> hanya item itu yang 'gagal'.
 *  3. POST /admin/unggah/batch/{id}/selesai  menandai batch selesai + ringkasan berhasil/gagal.
 */
class UnggahMassalController extends Controller
{
    public const MAKS_FILE = 50;

    public function index(Request $request)
    {
        $batch = collect(DB::select("
            SELECT b.id, b.created_at, b.selesai_pada, u.nama AS oleh,
                   count(i.id) AS total,
                   count(i.id) FILTER (WHERE i.status = 'berhasil') AS berhasil,
                   count(i.id) FILTER (WHERE i.status = 'gagal') AS gagal
              FROM batch_unggah b JOIN users u ON u.id = b.diunggah_oleh
              LEFT JOIN batch_unggah_item i ON i.batch_id = b.id
             GROUP BY b.id, u.nama ORDER BY b.created_at DESC, b.id DESC LIMIT 10"));
        $item = $batch->isEmpty() ? collect() : collect(DB::select("
            SELECT i.id, i.batch_id, i.nama_asli, i.status, i.pesan_error, i.ukuran_byte, i.berkas_id, bk.jenis, bk.path_penyimpanan
              FROM batch_unggah_item i LEFT JOIN berkas bk ON bk.id = i.berkas_id
             WHERE i.batch_id IN (" . $batch->pluck('id')->implode(',') . ") ORDER BY i.id"))
            ->map(fn ($i) => (array) $i + ['url' => $this->urlBerkas($i)])->groupBy('batch_id');

        return Inertia::render('Admin/Unggah/Index', [
            'riwayat' => $batch->map(fn ($b) => (array) $b + ['item' => $item->get($b->id, collect())->values()])->values(),
            'aturan' => ['maks_file' => self::MAKS_FILE, 'foto_mb' => 2, 'dokumen_mb' => 5],
            'url' => [
                'batch' => route('admin.unggah.batch'),
                'item' => url('/admin/unggah/item'),
                'selesai' => url('/admin/unggah/batch'),
            ],
        ]);
    }

    private function urlBerkas(object $i): ?string
    {
        if (!$i->berkas_id) {
            return null;
        }
        return Berkas::disk($i->jenis, $i->path_penyimpanan) === 'public'
            ? Storage::disk('public')->url($i->path_penyimpanan)
            : route('admin.berkas.unduh', $i->berkas_id);
    }

    /** Aturan berdasarkan ekstensi nama file (dipakai saat batch dibuat & saat file diterima). */
    public static function periksaMeta(string $nama, int $ukuran): ?string
    {
        $ext = strtolower(pathinfo($nama, PATHINFO_EXTENSION));
        $jenis = in_array($ext, ['jpg', 'jpeg', 'png'], true) ? 'foto' : ($ext === 'pdf' ? 'dokumen' : null);
        if (!$jenis) {
            return "Format .{$ext} tidak diizinkan. Hanya JPG/PNG (foto) atau PDF (dokumen).";
        }
        $maks = $jenis === 'foto' ? 2 : 5;
        if ($ukuran > $maks * 1024 * 1024) {
            return sprintf('Ukuran %.1f MB melebihi batas %d MB untuk %s.', $ukuran / 1048576, $maks, $jenis === 'foto' ? 'foto' : 'PDF');
        }
        if ($ukuran < 1) {
            return 'File kosong (0 byte).';
        }
        return null;
    }

    public function buatBatch(Request $request)
    {
        $data = $request->validate([
            'file' => ['required', 'array', 'min:1', 'max:' . self::MAKS_FILE],
            'file.*.nama' => ['required', 'string', 'max:255'],
            'file.*.ukuran' => ['required', 'integer', 'min:0'],
            'file.*.mime' => ['nullable', 'string', 'max:100'],
            'publik' => ['boolean'],
        ], ['file.max' => 'Maksimal ' . self::MAKS_FILE . ' file per sekali unggah.', 'file.required' => 'Pilih minimal satu file.']);

        $hasil = DB::transaction(function () use ($request, $data) {
            $batchId = DB::table('batch_unggah')->insertGetId(['diunggah_oleh' => $request->user()->id]);
            $item = [];
            foreach ($data['file'] as $f) {
                $salah = self::periksaMeta($f['nama'], (int) $f['ukuran']);
                $id = DB::table('batch_unggah_item')->insertGetId([
                    'batch_id' => $batchId,
                    'nama_asli' => basename($f['nama']),
                    'mime_type' => $f['mime'] ?? null,
                    'ukuran_byte' => (int) $f['ukuran'],
                    'status' => $salah ? 'gagal' : 'menunggu',
                    'pesan_error' => $salah,
                ]);
                $item[] = ['id' => $id, 'status' => $salah ? 'gagal' : 'menunggu', 'pesan' => $salah];
            }
            return ['batch_id' => $batchId, 'item' => $item];
        });
        session()->put("unggah_publik.{$hasil['batch_id']}", $request->boolean('publik'));

        return response()->json($hasil, 201);
    }

    /** Terima satu file. Kegagalan hanya mengubah baris item ini (file lain tetap diproses). */
    public function terimaItem(Request $request, int $id)
    {
        $item = DB::table('batch_unggah_item')->find($id) ?? abort(404);
        $batch = DB::table('batch_unggah')->find($item->batch_id);
        abort_if((int) $batch->diunggah_oleh !== (int) $request->user()->id, 403);
        abort_if($batch->selesai_pada !== null || $item->status !== 'menunggu', 409, 'File ini sudah diproses.');

        $gagal = function (string $pesan) use ($id) {
            DB::table('batch_unggah_item')->where('id', $id)->update(['status' => 'gagal', 'pesan_error' => $pesan, 'updated_at' => now()]);
            return response()->json(['status' => 'gagal', 'pesan' => $pesan], 422);
        };

        $file = $request->file('file');
        if (!$file || !$file->isValid()) {
            return $gagal('File tidak sampai ke server (mungkin melebihi upload_max_filesize di php.ini atau koneksi terputus).');
        }
        if ($salah = self::periksaMeta($file->getClientOriginalName(), (int) $file->getSize())) {
            return $gagal($salah);
        }
        $jenis = Berkas::jenisDari($file);
        $v = Validator::make(['file' => $file], ['file' => Berkas::aturan($jenis, true)]);
        if ($v->fails()) {
            // isi file tidak sesuai ekstensinya (mis. .jpg yang sebenarnya bukan gambar)
            return $gagal(Berkas::PESAN[$jenis] . ' Isi file tidak sesuai formatnya.');
        }

        $fileBaru = [];
        try {
            $berkasId = DB::transaction(function () use ($request, $file, $jenis, $id, $batch, &$fileBaru) {
                $berkasId = Berkas::simpan($file, $jenis, 'unggahan/' . now()->format('Y/m'), $request->user()->id, $fileBaru,
                    publik: (bool) session("unggah_publik.{$batch->id}", false));
                DB::table('batch_unggah_item')->where('id', $id)->update([
                    'status' => 'berhasil', 'berkas_id' => $berkasId, 'pesan_error' => null,
                    'mime_type' => $file->getMimeType(), 'updated_at' => now(),
                ]);
                return $berkasId;
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            report($e);
            return $gagal('File tidak dapat disimpan: ' . \Illuminate\Support\Str::limit($e->getMessage(), 200));
        }

        $b = DB::table('berkas')->find($berkasId);
        return response()->json(['status' => 'berhasil', 'berkas_id' => $berkasId,
            'url' => $this->urlBerkas((object) ['berkas_id' => $berkasId, 'jenis' => $b->jenis, 'path_penyimpanan' => $b->path_penyimpanan])]);
    }

    public function selesai(Request $request, int $id)
    {
        $batch = DB::table('batch_unggah')->find($id) ?? abort(404);
        abort_if((int) $batch->diunggah_oleh !== (int) $request->user()->id, 403);
        // file yang belum sempat dikirim (mis. halaman ditutup) dianggap gagal
        DB::table('batch_unggah_item')->where(['batch_id' => $id, 'status' => 'menunggu'])
            ->update(['status' => 'gagal', 'pesan_error' => 'File tidak terkirim (proses dihentikan).', 'updated_at' => now()]);
        DB::table('batch_unggah')->where('id', $id)->whereNull('selesai_pada')->update(['selesai_pada' => now()]);
        session()->forget("unggah_publik.{$id}");

        $ringkas = DB::selectOne("SELECT count(*) FILTER (WHERE status = 'berhasil') AS berhasil,
                                         count(*) FILTER (WHERE status = 'gagal') AS gagal
                                    FROM batch_unggah_item WHERE batch_id = ?", [$id]);
        ActivityLog::record($request->user()->id, 'unggah', 'batch_unggah', $id,
            "Unggah massal: {$ringkas->berhasil} berhasil, {$ringkas->gagal} gagal");

        return response()->json(['berhasil' => (int) $ringkas->berhasil, 'gagal' => (int) $ringkas->gagal]);
    }
}
