<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Berkas;
use App\Support\SertifikatPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * PB-20 · Alur kegiatan Draf -> Review -> Terbit
 *   Editor/Admin membuat kegiatan (Draf) -> Ajukan review -> Reviewer/Admin: Terbitkan, atau Kembalikan ke Draf + catatan.
 *   Setiap perpindahan dicatat di kegiatan_riwayat_status. Publik hanya membaca v_kegiatan_publik (status terbit).
 * PB-21 · Daftar pendaftar per kegiatan + ekspor CSV (pendaftaran publik ada di PublikController).
 */
class KegiatanController extends Controller
{
    public const KATEGORI = ['kuliah_tamu' => 'Kuliah tamu', 'seminar' => 'Seminar', 'workshop' => 'Workshop', 'kompetisi' => 'Kompetisi',
        'pengabdian' => 'Pengabdian', 'akademik' => 'Akademik', 'kunjungan_industri' => 'Kunjungan industri'];
    public const SASARAN = ['mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen', 'umum' => 'Umum', 'alumni' => 'Alumni', 'siswa_sma' => 'Siswa SMA'];

    private static function peran(Request $r): ?string
    {
        return $r->user()->role?->kode;
    }

    /** Admin & super admin boleh semua langkah; editor = penulis; reviewer = penelaah. */
    private static function bisa(Request $r, string $aksi): bool
    {
        $p = self::peran($r);
        return in_array($p, ['super_admin', 'admin'], true) || match ($aksi) {
            'tulis' => $p === 'editor',
            'review' => $p === 'reviewer',
            default => false,
        };
    }

    private function catatRiwayat(int $id, ?string $dari, string $ke, int $oleh, ?string $catatan = null): void
    {
        DB::table('kegiatan_riwayat_status')->insert(['kegiatan_id' => $id, 'dari_status' => $dari, 'ke_status' => $ke,
            'oleh' => $oleh, 'catatan' => $catatan]);
    }

    private function slugUnik(string $judul, ?int $abaikan = null): string
    {
        $dasar = Str::limit(Str::slug($judul), 260, '') ?: 'kegiatan';
        $slug = $dasar;
        for ($i = 2; DB::table('kegiatan')->where('slug', $slug)->when($abaikan, fn ($q) => $q->where('id', '<>', $abaikan))->exists(); $i++) {
            $slug = "{$dasar}-{$i}";
        }
        return $slug;
    }

    public function simpan(Request $request)
    {
        abort_unless(self::bisa($request, 'tulis'), 403);
        $id = $request->integer('id') ?: null;
        $lama = $id ? (DB::table('kegiatan')->find($id) ?? abort(404)) : null;
        // Editor hanya boleh mengubah kegiatan yang masih Draf (yang sudah review/terbit dikunci)
        if ($lama && self::peran($request) === 'editor' && $lama->status !== 'draf') {
            return back()->withErrors(['status' => 'Kegiatan berstatus ' . $lama->status . ' tidak dapat diubah editor. Minta reviewer mengembalikannya ke Draf.']);
        }

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'kategori' => ['required', Rule::in(array_keys(self::KATEGORI))],
            'mulai' => ['required', 'date'],
            'selesai' => ['nullable', 'date', 'after_or_equal:mulai'],
            'mode' => ['nullable', Rule::in(['luring', 'daring', 'hibrida'])],
            'lokasi_tautan' => ['nullable', 'string', 'max:255'],
            'penyelenggara' => ['nullable', 'string', 'max:190'],
            'penanggung_jawab_id' => ['nullable', 'integer', 'exists:dosen,id'],
            'pembicara' => ['nullable', 'string', 'max:255'],
            'mitra' => ['nullable', 'string', 'max:255'],
            'sasaran' => ['nullable', 'array'],
            'sasaran.*' => [Rule::in(array_keys(self::SASARAN))],
            'kuota' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'jumlah_hadir' => ['nullable', 'integer', 'min:0'],
            'tautan_rekaman' => ['nullable', 'url:http,https', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:10000'],
            'batas_pendaftaran' => ['nullable', 'date', 'before_or_equal:mulai'],
            'poster' => Berkas::aturan('foto'),
        ], [
            'required' => ':attribute wajib diisi.',
            'selesai.after_or_equal' => 'Waktu selesai tidak boleh sebelum waktu mulai.',
            'batas_pendaftaran.before_or_equal' => 'Batas pendaftaran harus sebelum / sama dengan waktu mulai.',
            'poster.mimes' => Berkas::PESAN['foto'], 'poster.max' => Berkas::PESAN['foto'],
        ], ['judul' => 'Judul', 'kategori' => 'Kategori', 'mulai' => 'Waktu mulai']);

        unset($data['poster']);
        $sasaran = $data['sasaran'] ?? [];
        $data['sasaran'] = $sasaran ? '{' . implode(',', $sasaran) . '}' : null;   // kolom TEXT[] PostgreSQL
        foreach (['buka_pendaftaran', 'e_sertifikat', 'tampil_beranda'] as $b) {
            $data[$b] = $request->boolean($b);
        }
        $data['slug'] = $this->slugUnik($data['judul'], $id);
        $data['updated_at'] = now();

        $fileBaru = [];
        $posterLama = null;
        try {
            DB::transaction(function () use ($request, &$id, $lama, &$data, &$fileBaru, &$posterLama) {
                if ($request->hasFile('poster')) {
                    $data['poster_berkas_id'] = Berkas::simpan($request->file('poster'), 'foto', 'kegiatan', $request->user()->id, $fileBaru);
                    $posterLama = $lama?->poster_berkas_id;
                }
                if ($lama) {
                    DB::table('kegiatan')->where('id', $id)->update($data);
                } else {
                    $id = DB::table('kegiatan')->insertGetId($data + ['status' => 'draf', 'dibuat_oleh' => $request->user()->id]);
                    $this->catatRiwayat($id, null, 'draf', $request->user()->id, 'Dibuat');
                }
                ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'kegiatan', $id, 'Kegiatan: ' . $data['judul']);
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }
        Berkas::hapus($posterLama);

        return redirect()->route('admin.kegiatan', ['edit' => $id])->with('ok', $lama ? 'Kegiatan diperbarui.' : 'Kegiatan disimpan sebagai Draf. Klik "Ajukan review" bila sudah siap.');
    }

    /** Draf -> Review | Review -> Terbit | Review -> Draf (+catatan wajib) | Terbit -> Arsip | Arsip -> Draf */
    public function ubahStatus(Request $request, int $id)
    {
        $k = DB::table('kegiatan')->find($id) ?? abort(404);
        $aksi = $request->validate([
            'aksi' => ['required', Rule::in(['ajukan', 'terbitkan', 'kembalikan', 'arsipkan', 'buka_draf'])],
            'catatan' => ['nullable', 'required_if:aksi,kembalikan', 'string', 'max:500'],
        ], ['catatan.required_if' => 'Catatan wajib diisi saat mengembalikan kegiatan ke Draf.'])['aksi'];

        [$dari, $ke, $izin] = match ($aksi) {
            'ajukan' => ['draf', 'review', 'tulis'],
            'terbitkan' => ['review', 'terbit', 'review'],
            'kembalikan' => ['review', 'draf', 'review'],
            'arsipkan' => ['terbit', 'arsip', 'admin'],
            'buka_draf' => ['arsip', 'draf', 'admin'],
        };
        abort_unless(self::bisa($request, $izin), 403);
        if ($k->status !== $dari) {
            return back()->withErrors(['status' => "Aksi tidak dapat dilakukan: status kegiatan saat ini \"{$k->status}\"."]);
        }

        $catatan = $request->input('catatan');
        DB::transaction(function () use ($request, $id, $dari, $ke, $catatan, $k) {
            $ubah = ['status' => $ke, 'updated_at' => now()];
            if ($ke === 'terbit') {
                $ubah['diterbitkan_oleh'] = $request->user()->id;        // diterbitkan_pada diisi trigger DB
                $ubah['catatan_review'] = null;
            }
            if ($dari === 'review' && $ke === 'draf') {
                $ubah['catatan_review'] = $catatan;
            }
            DB::table('kegiatan')->where('id', $id)->update($ubah);
            $this->catatRiwayat($id, $dari, $ke, $request->user()->id, $catatan);
            ActivityLog::record($request->user()->id, 'status', 'kegiatan', $id, "Kegiatan {$k->judul}: {$dari} -> {$ke}");
            if ($dari === 'review' && $ke === 'draf') {                  // beri tahu penulis
                DB::table('notifikasi')->insert(['user_id' => $k->dibuat_oleh, 'jenis' => 'info', 'judul' => 'Kegiatan dikembalikan ke Draf',
                    'pesan' => Str::limit("{$k->judul} — Catatan: {$catatan}", 490), 'tautan' => "/admin/kegiatan?edit={$id}"]);
            }
        });

        $pesan = ['ajukan' => 'Kegiatan diajukan ke Review.', 'terbitkan' => 'Kegiatan diterbitkan dan tampil di halaman publik.',
            'kembalikan' => 'Kegiatan dikembalikan ke Draf dengan catatan.', 'arsipkan' => 'Kegiatan diarsipkan.', 'buka_draf' => 'Kegiatan dibuka kembali sebagai Draf.'][$aksi];
        return redirect()->route('admin.kegiatan', ['edit' => $id])->with('ok', $pesan);
    }

    public function hapus(Request $request, int $id)
    {
        $k = DB::table('kegiatan')->find($id) ?? abort(404);
        abort_unless(self::bisa($request, 'tulis'), 403);
        if (self::peran($request) === 'editor' && $k->status !== 'draf') {
            return back()->withErrors(['hapus' => 'Editor hanya dapat menghapus kegiatan berstatus Draf.']);
        }
        if (DB::table('peserta_kegiatan')->where('kegiatan_id', $id)->exists()) {
            return back()->withErrors(['hapus' => 'Kegiatan sudah memiliki pendaftar. Arsipkan saja agar data peserta tetap tersimpan.']);
        }
        DB::table('kegiatan')->where('id', $id)->delete();
        Berkas::hapus($k->poster_berkas_id);
        ActivityLog::record($request->user()->id, 'hapus', 'kegiatan', $id, 'Kegiatan: ' . $k->judul);

        return redirect()->route('admin.kegiatan')->with('ok', 'Kegiatan dihapus.');
    }

    /** PB-21 #5 · unduh daftar pendaftar (CSV, dibuka di Excel). */
    public function eksporPeserta(int $id)
    {
        $k = DB::table('kegiatan')->find($id) ?? abort(404);
        $baris = DB::table('peserta_kegiatan')->where('kegiatan_id', $id)->orderBy('waktu_daftar')->get();
        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, ['Kode', 'Nama', 'NIM/Instansi', 'Email', 'HP', 'Status', 'Hadir', 'Waktu daftar'], ';', '"', '');
        foreach ($baris as $p) {
            fputcsv($f, [$p->kode_pendaftaran, $p->nama, $p->nim_instansi, $p->email, $p->hp, $p->status, $p->hadir ? 'Ya' : 'Tidak', $p->waktu_daftar], ';', '"', '');
        }
        rewind($f);
        $isi = stream_get_contents($f);
        return response($isi, 200, ['Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="pendaftar-' . Str::limit($k->slug, 60, '') . '.csv"']);
    }

    /** Tandai hadir / tidak hadir / batal (trigger DB membuat nomor e-sertifikat saat hadir jika e_sertifikat aktif). */
    public function ubahPeserta(Request $request, int $id)
    {
        $p = DB::table('peserta_kegiatan')->find($id) ?? abort(404);
        $v = $request->validate(['aksi' => ['required', Rule::in(['hadir', 'batal_hadir', 'tidak_hadir', 'batal'])]]);
        $lamaBerkasId = null;

        if ($v['aksi'] === 'hadir') {
            DB::table('peserta_kegiatan')->where('id', $id)->update(['hadir' => true]);
            $peserta = DB::table('peserta_kegiatan')->find($id);
            $kegiatan = DB::table('kegiatan')->find($peserta->kegiatan_id);
            if ($kegiatan?->e_sertifikat && $peserta?->nomor_sertifikat && !$peserta->sertifikat_berkas_id) {
                $berkasId = SertifikatPdf::simpanUntukPeserta($peserta, $kegiatan, $request->user()->id);
                DB::table('peserta_kegiatan')->where('id', $id)->update(['sertifikat_berkas_id' => $berkasId]);
            }
        } elseif (in_array($v['aksi'], ['batal_hadir', 'tidak_hadir'], true)) {
            $lamaBerkasId = $p->sertifikat_berkas_id;
            DB::table('peserta_kegiatan')->where('id', $id)->update([
                'hadir' => false,
                'waktu_hadir' => null,
                'status' => $p->status === 'batal' ? 'batal' : 'terdaftar',
                'nomor_sertifikat' => null,
                'sertifikat_berkas_id' => null,
            ]);
            Berkas::hapus($lamaBerkasId);
        } else {
            $lamaBerkasId = $p->sertifikat_berkas_id;
            DB::table('peserta_kegiatan')->where('id', $id)->update([
                'hadir' => false,
                'waktu_hadir' => null,
                'status' => 'batal',
                'nomor_sertifikat' => null,
                'sertifikat_berkas_id' => null,
            ]);
            Berkas::hapus($lamaBerkasId);
        }

        return redirect()->route('admin.kegiatan', ['tab' => 'daftar', 'peserta_kegiatan' => $p->kegiatan_id])->with('ok', "Data peserta {$p->nama} diperbarui.");
    }
}
