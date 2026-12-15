<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\BacaTabel;
use App\Support\ImporPrestasi;
use App\Support\Berkas;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * PB-14 · Prestasi mahasiswa
 *  - Admin mencatat prestasi + bukti (JPG/PNG/PDF). Prestasi baru / yang diubah -> status "menunggu".
 *  - Admin menyetujui / menolak (catatan wajib saat menolak) lewat fungsi DB fn_verifikasi_pengajuan.
 *  - Halaman publik hanya membaca view v_prestasi_publik (status = disetujui).
 */
class PrestasiController extends Controller
{
    public const TINGKAT = ['internasional', 'nasional', 'regional', 'internal'];

    public function simpan(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? DB::table('prestasi')->find($id) : null;
        abort_if($id && !$lama, 404);

        $data = $request->validate([
            'nim_anggota' => ['required', 'string', 'max:500'],
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'penyelenggara' => ['nullable', 'string', 'max:190'],
            'tingkat' => ['required', Rule::in(self::TINGKAT)],
            'kategori' => ['nullable', Rule::in(['akademik', 'non_akademik'])],
            'peringkat' => ['required', 'string', 'max:100'],
            'tanggal' => ['nullable', 'date', 'before_or_equal:today'],
            'pembimbing_id' => ['nullable', 'integer', 'exists:dosen,id'],
            'tautan_portofolio' => ['nullable', 'url:http,https', 'max:500'],
            'bukti' => Berkas::aturan('bukti', !$lama?->bukti_berkas_id && !$request->filled('tautan_portofolio')),
        ], [
            'nim_anggota.required' => 'Isi minimal satu NIM mahasiswa.',
            'bukti.required' => 'Lampirkan bukti (sertifikat/foto) atau isi tautan portofolio.',
            'bukti.mimes' => Berkas::PESAN['bukti'],
            'bukti.max' => Berkas::PESAN['bukti'],
            'required' => ':attribute wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal prestasi tidak boleh di masa depan.',
            'url' => 'Tautan harus diawali http:// atau https://',
        ], ['nama_kegiatan' => 'Nama kegiatan', 'tingkat' => 'Tingkat', 'peringkat' => 'Peringkat']);

        // "IF22001, IF22002" -> id mahasiswa; NIM yang tidak dikenal ditolak dengan pesan jelas
        $nims = collect(preg_split('/[\s,;]+/', strtoupper($data['nim_anggota']), -1, PREG_SPLIT_NO_EMPTY))->unique()->values();
        $mhs = DB::table('mahasiswa')->whereIn(DB::raw('upper(nim)'), $nims->all())->get(['id', 'nim'])
            ->mapWithKeys(fn ($m) => [strtoupper($m->nim) => $m->id]);
        if ($tak = $nims->diff($mhs->keys())->implode(', ')) {
            return back()->withInput()->withErrors(['nim_anggota' => "NIM tidak ditemukan: {$tak}"]);
        }
        unset($data['nim_anggota'], $data['bukti']);

        $fileBaru = [];
        $buktiLama = null;
        try {
            DB::transaction(function () use ($request, &$id, $lama, $data, $mhs, &$fileBaru, &$buktiLama) {
                if ($request->hasFile('bukti')) {
                    $data['bukti_berkas_id'] = Berkas::simpan($request->file('bukti'), Berkas::jenisDari($request->file('bukti')),
                        'prestasi', $request->user()->id, $fileBaru);
                    $buktiLama = $lama?->bukti_berkas_id;
                }
                $data['status'] = 'menunggu';     // baru / diubah -> perlu disetujui (lagi)
                $data['updated_at'] = now();
                if ($lama) {
                    DB::table('prestasi')->where('id', $id)->update($data);
                    DB::table('prestasi_mahasiswa')->where('prestasi_id', $id)->delete();
                } else {
                    $id = DB::table('prestasi')->insertGetId($data + ['dibuat_oleh' => $request->user()->id]);
                }
                DB::table('prestasi_mahasiswa')->insert($mhs->values()->map(fn ($m) => ['prestasi_id' => $id, 'mahasiswa_id' => $m])->all());
                ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'prestasi', $id, "Prestasi: {$data['nama_kegiatan']}");
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }
        Berkas::hapus($buktiLama);

        return redirect()->route('admin.mahasiswa', ['tab' => 'prestasi'])
            ->with('ok', 'Prestasi disimpan dengan status Menunggu persetujuan.');
    }

    /** Setujui / tolak. Aturan (catatan wajib saat menolak, izin verifikator) dijaga fungsi database. */
    public function verifikasi(Request $request, int $id)
    {
        $v = $request->validate([
            'keputusan' => ['required', Rule::in(['disetujui', 'ditolak'])],
            'catatan' => ['nullable', 'required_if:keputusan,ditolak', 'string', 'max:500'],
        ], ['catatan.required_if' => 'Catatan wajib diisi saat menolak prestasi.']);
        abort_unless(DB::table('prestasi')->where('id', $id)->exists(), 404);

        try {
            DB::transaction(fn () => DB::selectOne('SELECT fn_verifikasi_pengajuan(?, ?, ?, ?, ?) AS ok',
                ['prestasi', $id, $request->user()->id, $v['keputusan'], $v['catatan'] ?? null]));
        } catch (QueryException $e) {
            return back()->withErrors(['verifikasi' => 'Verifikasi gagal: ' . (str_contains($e->getMessage(), 'tidak berwenang')
                ? 'Anda tidak berwenang memverifikasi prestasi.' : 'periksa catatan penolakan.')]);
        }

        return redirect()->route('admin.mahasiswa', ['tab' => 'prestasi'])
            ->with('ok', $v['keputusan'] === 'disetujui' ? 'Prestasi disetujui dan tampil di halaman publik.' : 'Prestasi ditolak.');
    }

    public function hapus(Request $request, int $id)
    {
        $p = DB::table('prestasi')->find($id) ?? abort(404);
        DB::table('prestasi')->where('id', $id)->delete();       // prestasi_mahasiswa ikut terhapus (CASCADE)
        Berkas::hapus($p->bukti_berkas_id);
        ActivityLog::record($request->user()->id, 'hapus', 'prestasi', $id, "Prestasi: {$p->nama_kegiatan}");

        return redirect()->route('admin.mahasiswa', ['tab' => 'prestasi'])->with('ok', 'Prestasi dihapus.');
    }

    /** Templat CSV impor prestasi (judul kolom sama dengan rekap Kemahasiswaan). */
    public function templat()
    {
        $judul = ['Tahun', 'NIM', 'Nama Mahasiswa', 'Nama Kompetisi', 'Capaian', 'Kategori Prestasi', 'Tingkat', 'Tanggal', 'Bukti', 'Penyelenggara', 'Catatan'];
        $contoh = [[date('Y'), '11S24001', 'Nama Mahasiswa', 'Gemastik', 'Juara 1', 'Akademik', 'Nasional', '12 - 14 Mei ' . date('Y'), 'https://drive.google.com/...', 'Kemdiktisaintek', ''],
            [date('Y'), '11S24002', 'Anggota Tim', 'Gemastik', 'Juara 1', 'Akademik', 'Nasional', '12 - 14 Mei ' . date('Y'), '', 'Kemdiktisaintek', 'Anggota tim']];
        $isi = "\xEF\xBB\xBF" . implode(';', $judul) . "\r\n" . implode("\r\n", array_map(fn ($r) => implode(';', $r), $contoh)) . "\r\n";

        return response($isi, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="templat-impor-prestasi.csv"',
        ]);
    }

    /**
     * Impor massal dari CSV / Excel: baris valid disimpan sekaligus (satu transaksi), baris gagal &
     * dilewati dilaporkan beserta alasannya. Hanya admin (config/prodi.php 'access').
     */
    public function impor(Request $request)
    {
        $request->validate([
            'berkas' => ['required', 'file', 'extensions:csv,txt,xlsx', 'max:5120'],
            'setujui' => ['nullable', 'boolean'],
        ], [
            'berkas.required' => 'Pilih file CSV atau Excel (.xlsx) terlebih dahulu.',
            'berkas.extensions' => 'Format file harus CSV atau Excel (.xlsx).',
            'berkas.max' => 'Ukuran file maksimal 5 MB.',
        ]);
        $kembali = fn () => redirect()->route('admin.mahasiswa', ['tab' => 'prestasi']);
        $file = $request->file('berkas');

        try {
            $sheet = ImporPrestasi::pilihSheet(BacaTabel::bacaSemua($file->getRealPath(), strtolower($file->getClientOriginalExtension()), true));
            if (!$sheet) {
                return $kembali()->withErrors(['berkas_prestasi' => 'Kolom "Nama Kompetisi" / "Nama Kegiatan" tidak ditemukan. Gunakan templat impor prestasi.']);
            }
            $hasil = ImporPrestasi::jalankan($sheet['baris'], $request->user()->id, $request->boolean('setujui', true));
        } catch (\RuntimeException $e) {
            return $kembali()->withErrors(['berkas_prestasi' => $e->getMessage()]);
        } catch (QueryException $e) {
            report($e);

            return $kembali()->withErrors(['berkas_prestasi' => 'Impor dibatalkan karena data tidak dapat disimpan; tidak ada data yang masuk. Periksa isi file lalu coba lagi.']);
        }

        return $kembali()
            ->with('ok', "Impor prestasi selesai: {$hasil['berhasil']} baris berhasil ({$hasil['prestasi']} prestasi), "
                . count($hasil['dilewati']) . ' dilewati, ' . count($hasil['gagal']) . ' gagal.')
            ->with('impor_prestasi', [
                'sheet' => $sheet['nama'],
                'berhasil' => $hasil['berhasil'],
                'prestasi' => $hasil['prestasi'],
                'dilewati' => array_slice($hasil['dilewati'], 0, 300),
                'gagal' => array_slice($hasil['gagal'], 0, 300),
                'lewat_nama' => array_slice($hasil['lewat_nama'], 0, 300),
            ]);
    }
}
