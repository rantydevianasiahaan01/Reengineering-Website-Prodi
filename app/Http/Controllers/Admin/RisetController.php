<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Berkas;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * PB-17 · Dosen mengajukan penelitian / publikasi / PkM / HKI (+ bukti) -> status "menunggu".
 *         Dosen melihat status & alasan penolakan miliknya.
 * PB-18 · Admin menyetujui / menolak (catatan wajib) lewat fungsi DB fn_verifikasi_pengajuan.
 *         Yang disetujui tampil di halaman Riset publik & profil dosen (view v_*_publik).
 * PB-19 · Admin mengelola roadmap penelitian.
 *
 * Satu controller untuk 4 jenis: kolom tiap jenis didefinisikan di JENIS -> formulir di Blade dibuat otomatis.
 */
class RisetController extends Controller
{
    /** [kolom => [label, tipe, wajib, pilihan|max]] */
    public const JENIS = [
        'penelitian' => ['label' => 'Penelitian', 'kolom' => [
            'judul' => ['Judul penelitian', 'text', true, 300],
            'skema' => ['Skema', 'select', true, ['internal' => 'Internal PT', 'hibah_nasional' => 'Hibah nasional', 'mandiri' => 'Mandiri', 'kerja_sama' => 'Kerja sama', 'internasional' => 'Internasional']],
            'tahun' => ['Tahun', 'tahun', true, null],
            'peran' => ['Peran dosen', 'select', true, ['ketua' => 'Ketua', 'anggota' => 'Anggota']],
            'sumber_dana' => ['Sumber dana', 'text', false, 150],
            'jumlah_dana' => ['Jumlah dana (Rp)', 'uang', false, null],
            'roadmap_id' => ['Tema roadmap', 'roadmap', false, null],
            'anggota_lain' => ['Anggota lain (dosen/mahasiswa)', 'text', false, 500],
            'tautan' => ['Tautan (laporan / repositori)', 'url', false, 500],
            'abstrak' => ['Abstrak', 'textarea', false, 5000],
        ]],
        'publikasi' => ['label' => 'Publikasi', 'kolom' => [
            'judul' => ['Judul artikel', 'text', true, 400],
            'jenis' => ['Jenis', 'select', true, ['jurnal' => 'Jurnal', 'prosiding' => 'Prosiding', 'majalah' => 'Majalah', 'lainnya' => 'Lainnya']],
            'nama_media' => ['Nama jurnal / prosiding', 'text', true, 250],
            'tahun' => ['Tahun', 'tahun', true, null],
            'indeksasi' => ['Indeksasi', 'select', true, ['scopus' => 'Scopus', 'wos' => 'Web of Science', 'sinta_1' => 'SINTA 1', 'sinta_2' => 'SINTA 2', 'sinta_3' => 'SINTA 3', 'sinta_4' => 'SINTA 4', 'sinta_5' => 'SINTA 5', 'sinta_6' => 'SINTA 6', 'garuda' => 'Garuda', 'tidak_terindeks' => 'Tidak terindeks']],
            'kuartil' => ['Kuartil', 'select', false, ['Q1' => 'Q1', 'Q2' => 'Q2', 'Q3' => 'Q3', 'Q4' => 'Q4']],
            'penerbit' => ['Penerbit', 'text', false, 150],
            'volume' => ['Volume', 'text', false, 20],
            'nomor' => ['Nomor', 'text', false, 20],
            'halaman' => ['Halaman', 'text', false, 30],
            'doi' => ['DOI (mis. 10.1234/abc)', 'doi', false, 150],
            'issn' => ['ISSN (1234-5678)', 'issn', false, 9],
            'anggota_lain' => ['Penulis lain', 'text', false, 500],
            'tautan' => ['Tautan artikel', 'url', false, 500],
        ]],
        'pkm' => ['label' => 'Pengabdian (PkM)', 'kolom' => [
            'judul' => ['Judul kegiatan PkM', 'text', true, 300],
            'tahun' => ['Tahun', 'tahun', true, null],
            'peran' => ['Peran dosen', 'select', true, ['ketua' => 'Ketua', 'anggota' => 'Anggota']],
            'mitra' => ['Mitra', 'text', false, 200],
            'lokasi' => ['Lokasi', 'text', false, 200],
            'sumber_dana' => ['Sumber dana', 'text', false, 150],
            'jumlah_dana' => ['Jumlah dana (Rp)', 'uang', false, null],
            'anggota_lain' => ['Anggota lain', 'text', false, 500],
            'tautan' => ['Tautan dokumentasi', 'url', false, 500],
            'deskripsi' => ['Deskripsi', 'textarea', false, 5000],
        ]],
        'hki' => ['label' => 'HKI', 'kolom' => [
            'judul' => ['Judul ciptaan / invensi', 'text', true, 300],
            'jenis' => ['Jenis HKI', 'select', true, ['paten' => 'Paten', 'paten_sederhana' => 'Paten sederhana', 'hak_cipta' => 'Hak cipta', 'merek' => 'Merek', 'desain_industri' => 'Desain industri', 'lainnya' => 'Lainnya']],
            'nomor_pendaftaran' => ['Nomor pendaftaran', 'text', true, 100],
            'tahun' => ['Tahun', 'tahun', true, null],
            'tahap' => ['Tahap', 'select', true, ['permohonan' => 'Permohonan', 'terdaftar' => 'Terdaftar / granted']],
            'nomor_sertifikat' => ['Nomor sertifikat', 'text', false, 100],
            'tanggal_pendaftaran' => ['Tanggal pendaftaran', 'date', false, null],
            'anggota_lain' => ['Pencipta / inventor lain', 'text', false, 500],
            'tautan' => ['Tautan (PDKI)', 'url', false, 500],
        ]],
    ];

    /** Id dosen milik user login (null bila user bukan dosen / belum ditautkan). */
    public static function dosenSaya($request): ?int
    {
        return $request->user()->role?->kode === 'dosen'
            ? (DB::selectOne('SELECT id FROM dosen WHERE user_id = ?', [$request->user()->id])?->id ?: null) : null;
    }

    private static function adalahDosen(Request $request): bool
    {
        return $request->user()->role?->kode === 'dosen';
    }

    private function aturan(string $jenis, bool $buktiWajib, bool $pilihDosen): array
    {
        $a = [];
        foreach (self::JENIS[$jenis]['kolom'] as $k => [$label, $tipe, $wajib, $opsi]) {
            $r = [$wajib ? 'required' : 'nullable'];
            $r = array_merge($r, match ($tipe) {
                'text', 'textarea' => ['string', 'max:' . $opsi],
                'select' => [Rule::in(array_keys($opsi))],
                'tahun' => ['integer', 'between:1990,' . (date('Y') + 1)],
                'uang' => ['numeric', 'min:0', 'max:9999999999999'],
                'url' => ['url:http,https', 'max:500'],
                'date' => ['date'],
                'roadmap' => ['integer', 'exists:roadmap_penelitian,id'],
                'doi' => ['regex:/^10\.[0-9]{4,9}\/\S+$/', 'max:150'],
                'issn' => ['regex:/^[0-9]{4}-[0-9]{3}[0-9Xx]$/'],
            });
            $a[$k] = $r;
        }
        $a['bukti'] = Berkas::aturan('bukti', $buktiWajib);
        if ($pilihDosen) {
            $a['dosen_id'] = ['required', 'integer', 'exists:dosen,id'];
        }
        return $a;
    }

    private function namaKolom(string $jenis): array
    {
        return array_map(fn ($k) => $k[0], self::JENIS[$jenis]['kolom']) + ['dosen_id' => 'Dosen', 'bukti' => 'Bukti'];
    }

    /** Ambil satu pengajuan + pastikan dosen hanya menyentuh miliknya. */
    private function ambil(Request $request, string $jenis, int $id): object
    {
        $x = DB::table($jenis)->find($id) ?? abort(404);
        if (self::adalahDosen($request)) {
            abort_unless((int) $x->dosen_id === (int) self::dosenSaya($request), 403, 'Anda hanya dapat mengubah pengajuan milik sendiri.');
        }
        return $x;
    }

    public function simpan(Request $request, string $jenis)
    {
        abort_unless(isset(self::JENIS[$jenis]), 404);
        $dosen = self::adalahDosen($request);
        $dosenSaya = self::dosenSaya($request);
        if ($dosen && !$dosenSaya) {
            return back()->withErrors(['dosen' => 'Akun Anda belum ditautkan ke data dosen. Hubungi Admin Prodi.']);
        }
        $id = $request->integer('id') ?: null;
        $lama = $id ? $this->ambil($request, $jenis, $id) : null;

        $data = $request->validate($this->aturan($jenis, !$lama?->bukti_berkas_id, !$dosen), [
            'required' => ':attribute wajib diisi.',
            'bukti.required' => 'Lampirkan bukti (PDF/JPG/PNG).',
            'bukti.mimes' => Berkas::PESAN['bukti'], 'bukti.max' => Berkas::PESAN['bukti'],
            'doi.regex' => 'Format DOI: 10.xxxx/yyyy (tanpa https://doi.org/).',
            'issn.regex' => 'Format ISSN: 1234-5678.',
            'url' => ':attribute harus diawali http:// atau https://',
            'tahun.between' => 'Tahun tidak valid.',
        ], $this->namaKolom($jenis));
        unset($data['bukti']);
        $data['dosen_id'] = $dosen ? $dosenSaya : $data['dosen_id'];
        // Pengajuan baru selalu "menunggu". Saat diubah dosen -> diajukan ulang (menunggu lagi).
        // Admin yang merapikan data tidak mengubah status verifikasinya.
        if (!$lama || $dosen) {
            $data['status'] = 'menunggu';
        }
        $data['updated_at'] = now();

        $fileBaru = [];
        $buktiLama = null;
        try {
            DB::transaction(function () use ($request, $jenis, &$id, $lama, &$data, &$fileBaru, &$buktiLama) {
                if ($request->hasFile('bukti')) {
                    $data['bukti_berkas_id'] = Berkas::simpan($request->file('bukti'), Berkas::jenisDari($request->file('bukti')),
                        "riset/{$jenis}", $request->user()->id, $fileBaru);
                    $buktiLama = $lama?->bukti_berkas_id;
                }
                if ($lama) {
                    DB::table($jenis)->where('id', $id)->update($data);
                } else {
                    $id = DB::table($jenis)->insertGetId($data + ['dibuat_oleh' => $request->user()->id]);
                }
                ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', $jenis, $id, mb_substr($data['judul'], 0, 250));
            });
        } catch (QueryException $e) {
            Berkas::hapusFisik($fileBaru);
            if ($e->getCode() === '23505') {
                return back()->withInput()->withErrors(['nomor_pendaftaran' => 'Nomor pendaftaran HKI ini sudah tercatat untuk dosen tersebut.']);
            }
            throw $e;
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }
        Berkas::hapus($buktiLama);

        $label = self::JENIS[$jenis]['label'];
        return redirect()->route('admin.riset', ['tab' => $jenis])->with('ok', ($data['status'] ?? null) === 'menunggu'
            ? "{$label} tersimpan dan menunggu verifikasi Admin Prodi." : "{$label} diperbarui.");
    }

    /** PB-18 · setujui / tolak (catatan wajib saat menolak — dijaga juga oleh fungsi & CHECK database). */
    public function verifikasi(Request $request, string $jenis, int $id)
    {
        abort_unless(isset(self::JENIS[$jenis]), 404);
        $v = $request->validate([
            'keputusan' => ['required', Rule::in(['disetujui', 'ditolak'])],
            'catatan' => ['nullable', 'required_if:keputusan,ditolak', 'string', 'max:500'],
        ], ['catatan.required_if' => 'Catatan wajib diisi saat menolak pengajuan.']);
        abort_unless(DB::table($jenis)->where('id', $id)->exists(), 404);

        try {
            DB::transaction(fn () => DB::selectOne('SELECT fn_verifikasi_pengajuan(?, ?, ?, ?, ?) AS ok',
                [$jenis, $id, $request->user()->id, $v['keputusan'], $v['catatan'] ?? null]));
        } catch (QueryException $e) {
            return back()->withErrors(['verifikasi' => str_contains($e->getMessage(), 'tidak berwenang')
                ? 'Anda tidak berwenang memverifikasi pengajuan.' : 'Verifikasi gagal: periksa catatan penolakan.']);
        }

        return redirect()->route('admin.riset', ['tab' => $request->input('kembali') === 'antrean' ? 'antrean' : $jenis])
            ->with('ok', self::JENIS[$jenis]['label'] . ($v['keputusan'] === 'disetujui' ? ' disetujui — kini tampil di halaman publik & profil dosen.' : ' ditolak. Dosen dapat melihat alasannya.'));
    }

    public function hapus(Request $request, string $jenis, int $id)
    {
        abort_unless(isset(self::JENIS[$jenis]), 404);
        $x = $this->ambil($request, $jenis, $id);
        if (self::adalahDosen($request) && $x->status === 'disetujui') {
            return back()->withErrors(['hapus' => 'Data yang sudah disetujui hanya dapat dihapus Admin Prodi.']);
        }
        DB::table($jenis)->where('id', $id)->delete();
        Berkas::hapus($x->bukti_berkas_id);
        ActivityLog::record($request->user()->id, 'hapus', $jenis, $id, mb_substr($x->judul, 0, 250));

        return redirect()->route('admin.riset', ['tab' => $jenis])->with('ok', self::JENIS[$jenis]['label'] . ' dihapus.');
    }

    /* ---------------- PB-19 · Roadmap penelitian (admin) ---------------- */

    public function simpanRoadmap(Request $request)
    {
        $id = $request->integer('id') ?: null;
        abort_if($id && !DB::table('roadmap_penelitian')->where('id', $id)->exists(), 404);
        $data = $request->validate([
            'tema' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string', 'max:3000'],
            'tahun_mulai' => ['required', 'integer', 'between:2000,2100'],
            'tahun_selesai' => ['required', 'integer', 'between:2000,2100', 'gte:tahun_mulai'],
            'kelompok_keahlian_id' => ['nullable', 'integer', 'exists:kelompok_keahlian,id'],
            'urutan' => ['nullable', 'integer', 'between:0,999'],
        ], ['required' => ':attribute wajib diisi.', 'tahun_selesai.gte' => 'Tahun selesai tidak boleh sebelum tahun mulai.'],
            ['tema' => 'Tema', 'tahun_mulai' => 'Tahun mulai', 'tahun_selesai' => 'Tahun selesai']);
        $data['urutan'] = $data['urutan'] ?? 0;
        $data['aktif'] = $request->boolean('aktif', true);
        $data['updated_at'] = now();
        if ($id) {
            DB::table('roadmap_penelitian')->where('id', $id)->update($data);
        } else {
            $id = DB::table('roadmap_penelitian')->insertGetId($data + ['dibuat_oleh' => $request->user()->id]);
        }
        ActivityLog::record($request->user()->id, 'ubah', 'roadmap_penelitian', $id, 'Roadmap: ' . $data['tema']);

        return redirect()->route('admin.riset', ['tab' => 'roadmap'])->with('ok', 'Roadmap penelitian disimpan.');
    }

    public function hapusRoadmap(Request $request, int $id)
    {
        $r = DB::table('roadmap_penelitian')->find($id) ?? abort(404);
        DB::table('roadmap_penelitian')->where('id', $id)->delete();   // penelitian terkait: roadmap_id -> NULL
        ActivityLog::record($request->user()->id, 'hapus', 'roadmap_penelitian', $id, 'Roadmap: ' . $r->tema);

        return redirect()->route('admin.riset', ['tab' => 'roadmap'])->with('ok', 'Tema roadmap dihapus.');
    }

    /** Ekspor rekap riset terverifikasi (penelitian, publikasi, PkM, HKI) untuk akreditasi (TC-M05-10). */
    public function eksporAkreditasi()
    {
        $baris = [];
        $penelitian = DB::table('penelitian AS x')
            ->join('dosen AS d', 'd.id', '=', 'x.dosen_id')
            ->where('x.status', 'disetujui')
            ->orderByDesc('x.tahun')
            ->get(['x.judul', 'd.nama AS dosen', 'x.tahun', 'x.skema', 'x.jumlah_dana', 'x.sumber_dana']);
        foreach ($penelitian as $r) {
            $baris[] = ['Penelitian', $r->judul, $r->dosen, $r->tahun, $r->skema . ($r->sumber_dana ? ' / ' . $r->sumber_dana : ''), $r->jumlah_dana ?? 0];
        }

        $publikasi = DB::table('publikasi AS x')
            ->join('dosen AS d', 'd.id', '=', 'x.dosen_id')
            ->where('x.status', 'disetujui')
            ->orderByDesc('x.tahun')
            ->get(['x.judul', 'd.nama AS dosen', 'x.tahun', 'x.jenis', 'x.nama_media', 'x.indeksasi']);
        foreach ($publikasi as $r) {
            $baris[] = ['Publikasi', $r->judul, $r->dosen, $r->tahun, $r->jenis . ' - ' . $r->nama_media . ' (' . $r->indeksasi . ')', ''];
        }

        $pkm = DB::table('pkm AS x')
            ->join('dosen AS d', 'd.id', '=', 'x.dosen_id')
            ->where('x.status', 'disetujui')
            ->orderByDesc('x.tahun')
            ->get(['x.judul', 'd.nama AS dosen', 'x.tahun', 'x.mitra', 'x.jumlah_dana']);
        foreach ($pkm as $r) {
            $baris[] = ['PkM', $r->judul, $r->dosen, $r->tahun, $r->mitra ?? '', $r->jumlah_dana ?? 0];
        }

        $hki = DB::table('hki AS x')
            ->join('dosen AS d', 'd.id', '=', 'x.dosen_id')
            ->where('x.status', 'disetujui')
            ->orderByDesc('x.tahun')
            ->get(['x.judul', 'd.nama AS dosen', 'x.tahun', 'x.jenis', 'x.nomor_pendaftaran']);
        foreach ($hki as $r) {
            $baris[] = ['HKI', $r->judul, $r->dosen, $r->tahun, $r->jenis . ' / ' . $r->nomor_pendaftaran, ''];
        }

        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, ['Kategori', 'Judul', 'Dosen', 'Tahun', 'Keterangan', 'Dana (Rp)'], ';');
        foreach ($baris as $b) {
            fputcsv($f, $b, ';');
        }
        rewind($f);
        $csv = stream_get_contents($f);
        fclose($f);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="rekap-riset-akreditasi.csv"',
        ]);
    }
}
