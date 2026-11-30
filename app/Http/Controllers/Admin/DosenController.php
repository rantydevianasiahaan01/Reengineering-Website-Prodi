<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Simpan data dosen (tambah & ubah) dari Formulir Dosen di /admin/dosen.
 * Menulis ke: dosen, riwayat_pendidikan_dosen, riwayat_jabatan_fungsional, berkas, users.
 * Semua dalam satu transaksi — gagal di tengah = tidak ada yang tersimpan.
 */
class DosenController extends Controller
{
    private const JENJANG = ['S1', 'S2', 'S3'];
    private const JAFUNG = ['Tenaga Pengajar', 'Asisten Ahli', 'Lektor', 'Lektor Kepala', 'Profesor'];

    public function simpan(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? DB::table('dosen')->find($id) : null;
        abort_if($id && !$lama, 404);

        $aturan = [
            'nama' => ['required', 'string', 'max:150'],
            'gelar_depan' => ['nullable', 'string', 'max:30'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'email' => ['required', 'email', 'max:255'],
            'no_telepon' => ['nullable', 'regex:/^[+]?[0-9 -]{8,19}$/'],
            'nidn' => ['required', 'digits:10', Rule::unique('dosen', 'nidn')->ignore($id)],
            'nip' => ['nullable', 'digits:18'],
            'status_kepegawaian' => ['required', Rule::in(['tetap', 'tidak_tetap', 'luar_biasa', 'tugas_belajar'])],
            'jabatan_fungsional' => ['nullable', Rule::in(self::JAFUNG)],
            'tmt_jabatan' => ['nullable', 'required_with:jabatan_fungsional', 'date'],
            'sertifikasi_dosen' => ['required', 'boolean'],
            'kelompok_keahlian_id' => ['nullable', 'integer', 'exists:kelompok_keahlian,id'],
            'bidang_keahlian' => ['nullable', 'string', 'max:255'],
            'sinta_id' => ['nullable', 'regex:/^[0-9]+$/', 'max:20'],
            'scopus_id' => ['nullable', 'regex:/^[0-9]+$/', 'max:20'],
            'google_scholar' => ['nullable', 'url:http,https', 'max:255'],
            'orcid' => ['nullable', 'regex:/^[0-9]{4}-[0-9]{4}-[0-9]{4}-[0-9]{3}[0-9X]$/'],
            'garuda_id' => ['nullable', 'string', 'max:20'],
            'biografi' => ['nullable', 'string', 'max:5000'],
            'foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
        foreach (self::JENJANG as $j) {
            $aturan["pendidikan.$j.perguruan_tinggi"] = ['nullable', 'string', 'max:150'];
            $aturan["pendidikan.$j.program_studi"] = ['nullable', "required_with:pendidikan.$j.perguruan_tinggi", 'string', 'max:150'];
            $aturan["pendidikan.$j.tahun_lulus"] = ['nullable', "required_with:pendidikan.$j.perguruan_tinggi", 'integer', 'between:1950,2100'];
            $aturan["ijazah.$j"] = ['nullable', 'file', 'mimes:pdf', 'max:5120'];
        }

        $data = $request->validate($aturan, [
            'required' => ':attribute wajib diisi.',
            'required_with' => ':attribute wajib diisi bila :values diisi.',
            'nidn.digits' => 'NIDN harus 10 digit angka.',
            'nidn.unique' => 'NIDN ini sudah terdaftar untuk dosen lain.',
            'nip.digits' => 'NIP harus 18 digit angka.',
            'email' => 'Format :attribute tidak valid.',
            'regex' => 'Format :attribute tidak valid.',
            'url' => ':attribute harus berupa tautan yang diawali http:// atau https://.',
            'foto.mimes' => 'Foto harus berformat JPG atau PNG.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'mimes' => 'Ijazah harus berformat PDF.',
            'max' => ':attribute terlalu panjang/besar.',
            'between' => ':attribute harus antara :min dan :max.',
            'tmt_jabatan.required_with' => 'TMT jabatan fungsional wajib diisi bila jabatan dipilih.',
        ], [
            'nama' => 'Nama lengkap', 'email' => 'Email kampus', 'no_telepon' => 'No. telepon', 'nidn' => 'NIDN',
            'status_kepegawaian' => 'Status kepegawaian', 'kelompok_keahlian_id' => 'Kelompok keahlian',
            'sinta_id' => 'ID SINTA', 'scopus_id' => 'Scopus Author ID', 'google_scholar' => 'Google Scholar URL',
            'orcid' => 'ORCID', 'foto' => 'Foto', 'biografi' => 'Biografi',
            'pendidikan.S1.program_studi' => 'Program studi S1', 'pendidikan.S2.program_studi' => 'Program studi S2',
            'pendidikan.S3.program_studi' => 'Program studi S3', 'pendidikan.S1.tahun_lulus' => 'Tahun lulus S1',
            'pendidikan.S2.tahun_lulus' => 'Tahun lulus S2', 'pendidikan.S3.tahun_lulus' => 'Tahun lulus S3',
            'pendidikan.S1.perguruan_tinggi' => 'perguruan tinggi S1', 'pendidikan.S2.perguruan_tinggi' => 'perguruan tinggi S2',
            'pendidikan.S3.perguruan_tinggi' => 'perguruan tinggi S3',
        ]);

        $adminId = $request->user()->id;
        $pesanTambahan = '';
        $fileBaru = [];   // file yang sudah ditulis ke disk; dihapus lagi bila transaksi gagal

        try {
            $dosenId = DB::transaction(function () use ($request, $data, $id, $lama, $adminId, &$pesanTambahan, &$fileBaru) {
                $baris = [
                    'nama' => trim($data['nama']),
                    'gelar_depan' => $data['gelar_depan'] ?? null,
                    'gelar_belakang' => $data['gelar_belakang'] ?? null,
                    'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
                    'email' => strtolower($data['email']),
                    'no_telepon' => $data['no_telepon'] ?? null,
                    'nidn' => $data['nidn'],
                    'nip' => $data['nip'] ?? null,
                    'status_kepegawaian' => $data['status_kepegawaian'],
                    'sertifikasi_dosen' => (bool) $data['sertifikasi_dosen'],
                    'kelompok_keahlian_id' => $data['kelompok_keahlian_id'] ?? null,
                    'bidang_keahlian' => $data['bidang_keahlian'] ?? null,
                    'sinta_id' => $data['sinta_id'] ?? null,
                    'scopus_id' => $data['scopus_id'] ?? null,
                    'url_sinta' => ($data['sinta_id'] ?? null) ? 'https://sinta.kemdiktisaintek.go.id/authors/profile/' . $data['sinta_id'] : null,
                    'url_scopus' => ($data['scopus_id'] ?? null) ? 'https://www.scopus.com/authid/detail.uri?authorId=' . $data['scopus_id'] : null,
                    'google_scholar' => $data['google_scholar'] ?? null,
                    'orcid' => $data['orcid'] ?? null,
                    'garuda_id' => $data['garuda_id'] ?? null,
                    'biografi' => $data['biografi'] ?? null,
                    'tampil_publik' => $request->boolean('tampil_publik'),
                    'tampil_email' => $request->boolean('tampil_email'),
                    'aktif' => $id ? $request->boolean('aktif') : true,
                ];

                if ($request->hasFile('foto')) {
                    $baris['foto_id'] = $this->simpanBerkas($request->file('foto'), 'foto', 'public', 'dosen', $adminId, $fileBaru);
                }

                if ($id) {
                    DB::table('dosen')->where('id', $id)->update($baris);
                } else {
                    $baris['dibuat_oleh'] = $adminId;
                    $id = DB::table('dosen')->insertGetId($baris);
                }

                // ---- Riwayat pendidikan S1–S3 (satu baris per jenjang dari form ini) ----
                foreach (self::JENJANG as $j) {
                    $p = $data['pendidikan'][$j] ?? [];
                    $lamaP = DB::table('riwayat_pendidikan_dosen')->where('dosen_id', $id)->where('jenjang', $j)->first();
                    $ijazahId = $request->hasFile("ijazah.$j")
                        ? $this->simpanBerkas($request->file("ijazah.$j"), 'dokumen', 'local', 'ijazah', $adminId, $fileBaru)
                        : ($lamaP->ijazah_berkas_id ?? null);
                    DB::table('riwayat_pendidikan_dosen')->where('dosen_id', $id)->where('jenjang', $j)->delete();
                    if (filled($p['perguruan_tinggi'] ?? null)) {
                        DB::table('riwayat_pendidikan_dosen')->insert([
                            'dosen_id' => $id, 'jenjang' => $j,
                            'institusi' => trim($p['perguruan_tinggi']),
                            'program_studi' => trim($p['program_studi']),
                            'tahun_lulus' => (int) $p['tahun_lulus'],
                            'ijazah_berkas_id' => $ijazahId,
                        ]);
                    }
                }

                // ---- Jabatan fungsional: tambah/perbarui riwayat bila dipilih ----
                if (filled($data['jabatan_fungsional'] ?? null)) {
                    DB::table('riwayat_jabatan_fungsional')->upsert(
                        [['dosen_id' => $id, 'jabatan' => $data['jabatan_fungsional'], 'tmt' => $data['tmt_jabatan']]],
                        ['dosen_id', 'jabatan'], ['tmt']
                    );
                }

                // ---- Akses login dosen (PB-08) ----
                $pesanTambahan = $this->aturAksesLogin($id, $request->boolean('akses_login'), $baris);

                ActivityLog::record($adminId, $lama ? 'ubah' : 'tambah', 'dosen', $id,
                    ($lama ? 'Mengubah' : 'Menambahkan') . ' data dosen ' . $baris['nama']);

                return $id;
            });
        } catch (\Throwable $e) {
            foreach ($fileBaru as [$disk, $path]) {
                Storage::disk($disk)->delete($path);
            }
            throw $e;
        }

        return redirect()->route('admin.dosen')
            ->with('ok', ($lama ? 'Data dosen diperbarui.' : 'Dosen berhasil ditambahkan.') . $pesanTambahan);
    }

    /**
     * Hapus dosen (PB-05 butir 3: konfirmasi dilakukan di browser sebelum form dikirim).
     * Pengaman: dosen yang masih punya rekam jejak (penelitian/publikasi/PkM/HKI/buku),
     * menjadi pembimbing utama TA, atau tercatat di struktur organisasi TIDAK dihapus —
     * karena data itu ikut terhapus (CASCADE) atau melanggar aturan tabel.
     * Untuk dosen seperti itu, gunakan "Masih aktif di prodi" = tidak (nonaktifkan).
     */
    public function hapus(Request $request, int $id)
    {
        $dosen = DB::table('dosen')->find($id);
        abort_if(!$dosen, 404);

        $hambatan = collect([
            'penelitian' => 'penelitian', 'publikasi' => 'publikasi', 'pkm' => 'pengabdian (PkM)',
            'hki' => 'HKI', 'buku' => 'buku',
        ])->map(fn ($label, $tabel) => [$label, DB::table($tabel)->where('dosen_id', $id)->count()])
          ->filter(fn ($x) => $x[1] > 0)
          ->map(fn ($x) => "{$x[1]} {$x[0]}")->values();

        $anggota = DB::table('anggota_riset')->where('dosen_id', $id)->count();
        if ($anggota) {
            $hambatan->push("anggota tim di {$anggota} penelitian/PkM dosen lain");
        }
        $ta = DB::table('tugas_akhir')->where('pembimbing1_id', $id)->count();
        if ($ta) {
            $hambatan->push("pembimbing utama {$ta} tugas akhir");
        }
        $jabatan = DB::table('struktur_organisasi')->where('dosen_id', $id)->pluck('jabatan');
        if ($jabatan->isNotEmpty()) {
            $hambatan->push('pejabat struktural (' . $jabatan->implode(', ') . ')');
        }

        if ($hambatan->isNotEmpty()) {
            return redirect()->route('admin.dosen')->withErrors([
                'hapus' => "Dosen {$dosen->nama} tidak dapat dihapus karena masih tercatat sebagai: "
                    . $hambatan->implode(', ') . '. Data tersebut akan ikut hilang bila dihapus. '
                    . 'Nonaktifkan saja lewat tombol Edit → hapus centang "Masih aktif di prodi".',
            ]);
        }

        // Kumpulkan berkas milik dosen (foto + ijazah) untuk dibersihkan setelah dosen terhapus
        $berkasIds = collect([$dosen->foto_id])
            ->merge(DB::table('riwayat_pendidikan_dosen')->where('dosen_id', $id)->pluck('ijazah_berkas_id'))
            ->filter()->unique()->values();
        $berkas = DB::table('berkas')->whereIn('id', $berkasIds)->get(['id', 'path_penyimpanan', 'jenis']);

        DB::transaction(function () use ($id, $dosen, $berkasIds, $request) {
            DB::table('dosen')->where('id', $id)->delete();        // pendidikan, jafung, pengampu ikut terhapus
            if ($dosen->user_id) {                                   // akun login: dinonaktifkan, tidak dihapus
                DB::table('users')->where('id', $dosen->user_id)->update(['aktif' => false]);
            }
            // berkas hanya dihapus bila tidak dipakai tabel lain (FK RESTRICT akan menolak)
            foreach ($berkasIds as $bid) {
                try {
                    DB::transaction(fn () => DB::table('berkas')->where('id', $bid)->delete());
                } catch (\Illuminate\Database\QueryException) {
                    // masih dirujuk tempat lain -> biarkan
                }
            }
            ActivityLog::record($request->user()->id, 'hapus', 'dosen', $id, 'Menghapus data dosen ' . $dosen->nama);
        });

        foreach ($berkas as $b) {
            if (!DB::table('berkas')->where('id', $b->id)->exists()) {
                Storage::disk($b->jenis === 'foto' ? 'public' : 'local')->delete($b->path_penyimpanan);
            }
        }

        return redirect()->route('admin.dosen')->with('ok', "Data dosen {$dosen->nama} telah dihapus.");
    }

    /** Simpan file ke disk + catat di tabel berkas. Mengembalikan berkas.id. */
    private function simpanBerkas(UploadedFile $f, string $jenis, string $disk, string $folder, int $adminId, array &$fileBaru): int
    {
        $ekstensi = strtolower($f->getClientOriginalExtension() === 'jpeg' ? 'jpg' : $f->getClientOriginalExtension());
        $nama = Str::uuid() . '.' . $ekstensi;
        $path = $f->storeAs($folder, $nama, $disk);
        $fileBaru[] = [$disk, $path];

        return DB::table('berkas')->insertGetId([
            'nama_asli' => Str::limit($f->getClientOriginalName(), 250, ''),
            'nama_tersimpan' => $nama,
            'path_penyimpanan' => $path,
            'jenis' => $jenis,
            'mime_type' => $f->getMimeType(),
            'ekstensi' => $ekstensi,
            'ukuran_byte' => $f->getSize(),
            'checksum_sha256' => hash_file('sha256', $f->getRealPath()),
            'diunggah_oleh' => $adminId,
        ]);
    }

    /**
     * Centang "Beri akses login": buat akun peran dosen (kata sandi sementara ditampilkan sekali)
     * atau aktifkan lagi akun lama. Tidak dicentang: akun yang ada dinonaktifkan (tidak dihapus).
     */
    private function aturAksesLogin(int $dosenId, bool $beriAkses, array $baris): string
    {
        $userId = DB::table('dosen')->where('id', $dosenId)->value('user_id');

        if (!$beriAkses) {
            if ($userId) {
                DB::table('users')->where('id', $userId)->update(['aktif' => false]);
                return ' Akses login dosen dinonaktifkan.';
            }
            return '';
        }

        if ($userId) {
            DB::table('users')->where('id', $userId)->update(['aktif' => true]);
            return '';
        }

        $email = $baris['email'];
        $ada = DB::table('users')->whereRaw('lower(email) = ?', [$email])->first();
        if ($ada) {
            if (DB::table('dosen')->where('user_id', $ada->id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'email' => "Email {$email} sudah dipakai akun dosen lain, jadi akses login tidak bisa dibuat.",
                ]);
            }
            DB::table('dosen')->where('id', $dosenId)->update(['user_id' => $ada->id]);
            return " Dosen ditautkan ke akun login yang sudah ada ({$email}).";
        }

        $sandi = Str::password(12, symbols: false);
        $userId = DB::table('users')->insertGetId([
            'nama' => trim(($baris['gelar_depan'] ? $baris['gelar_depan'] . ' ' : '') . $baris['nama']),
            'email' => $email,
            'password_hash' => Hash::make($sandi),
            'role_id' => DB::table('roles')->where('kode', 'dosen')->value('id'),
            'aktif' => true,
        ]);
        DB::table('dosen')->where('id', $dosenId)->update(['user_id' => $userId]);

        return " Akun login dibuat: {$email} · kata sandi sementara: {$sandi} (catat sekarang, tidak ditampilkan lagi).";
    }
}
