<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\Berkas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * PB-09 · Editor profil & VMTS prodi  ·  PB-11 · Riwayat versi VMTS
 *
 * Setiap simpan membuat VERSI BARU di vmts_versi (+ misi & sasaran), lengkap dengan tanggal
 * dan pengubah. "Terbitkan" menjadikan versi itu aktif (tampil di /profil); "Simpan draf"
 * menyimpan tanpa mengubah versi aktif. Versi lama bisa dipulihkan (fn_aktifkan_vmts).
 * Struktur organisasi & akreditasi disimpan di tabelnya masing-masing (bukan per versi).
 */
class ProfilController extends Controller
{
    public const JABATAN = ['Ketua Program Studi', 'Sekretaris Program Studi', 'Koordinator Tugas Akhir',
        'Koordinator KP & MBKM', 'Gugus Kajian Mutu', 'Kepala Laboratorium'];

    public const JABATAN_MULTI = ['Koordinator Tugas Akhir', 'Koordinator KP & MBKM', 'Gugus Kajian Mutu', 'Kepala Laboratorium'];

    public function simpan(Request $request)
    {
        $terbit = $request->input('aksi') === 'terbit';

        $data = $request->validate([
            'visi' => ['required', 'string', 'max:2000'],
            'sk_visi_nomor' => ['nullable', 'string', 'max:100'],
            'sk_visi' => Berkas::aturan('dokumen'),
            'misi' => ['required', 'array', 'min:1', function (string $attr, mixed $val, \Closure $fail): void {
                if (collect(is_array($val) ? $val : [])->map(fn ($m) => trim((string) $m))->filter()->isEmpty()) {
                    $fail('Minimal satu butir misi wajib diisi.');
                }
            }],
            'misi.*' => ['nullable', 'string', 'max:1000'],
            'tujuan' => ['required', 'string', 'max:5000'],
            'sasaran.sasaran.*' => ['nullable', 'string', 'max:500'],
            'sasaran.indikator.*' => ['nullable', 'string', 'max:500'],
            'sasaran.target.*' => ['nullable', 'string', 'max:150'],
            'sejarah' => ['required', 'string', 'max:20000'],
            'sambutan_kaprodi' => ['nullable', 'string', 'max:3000'],
            'catatan_perubahan' => ['nullable', 'string', 'max:255'],
            'struktur' => ['nullable', 'array'],
            'struktur.*' => ['nullable', function (string $attr, mixed $val, \Closure $fail): void {
                $items = is_array($val) ? $val : [$val];
                foreach ($items as $item) {
                    if ($item !== null && $item !== '' && !preg_match('/^(dosen|tendik):[0-9]+$/', (string) $item)) {
                        $fail('Pilihan pejabat struktur organisasi tidak valid.');
                        return;
                    }
                }
            }],
            'akreditasi.peringkat' => ['nullable', Rule::in(['unggul', 'baik_sekali', 'baik', 'A', 'B', 'C'])],
            'akreditasi.lembaga' => ['nullable', 'required_with:akreditasi.peringkat', 'string', 'max:60'],
            'akreditasi.nomor_sk' => ['nullable', 'required_with:akreditasi.peringkat', 'string', 'max:100'],
            'akreditasi.berlaku_mulai' => ['nullable', 'required_with:akreditasi.peringkat', 'date'],
            'akreditasi.berlaku_sampai' => ['nullable', 'required_with:akreditasi.peringkat', 'date', 'after_or_equal:akreditasi.berlaku_mulai'],
            'sertifikat' => Berkas::aturan('dokumen'),
        ], [
            'required' => ':attribute wajib diisi.',
            'misi.required' => 'Minimal satu butir misi wajib diisi.',
            'required_with' => ':attribute wajib diisi bila peringkat akreditasi dipilih.',
            'after_or_equal' => 'Tanggal berlaku s.d. harus sesudah tanggal mulai.',
            'mimes' => Berkas::PESAN['dokumen'], 'sk_visi.max' => Berkas::PESAN['dokumen'], 'sertifikat.max' => Berkas::PESAN['dokumen'],
        ], [
            'visi' => 'Visi', 'tujuan' => 'Tujuan', 'sejarah' => 'Sejarah',
            'akreditasi.lembaga' => 'Lembaga akreditasi', 'akreditasi.nomor_sk' => 'Nomor SK akreditasi',
            'akreditasi.berlaku_mulai' => 'Tanggal mulai berlaku', 'akreditasi.berlaku_sampai' => 'Tanggal berlaku s.d.',
        ]);

        $misi = collect($data['misi'])->map(fn ($m) => trim((string) $m))->filter()->values();
        if ($misi->isEmpty()) {
            return back()->withInput()->withErrors(['misi' => 'Minimal satu butir misi wajib diisi.']);
        }
        $sasaran = collect($data['sasaran']['sasaran'] ?? [])->map(fn ($s, $i) => [
            'sasaran' => trim((string) $s),
            'indikator' => trim((string) ($data['sasaran']['indikator'][$i] ?? '')),
            'target' => trim((string) ($data['sasaran']['target'][$i] ?? '')) ?: null,
        ])->filter(fn ($r) => $r['sasaran'] !== '' || $r['indikator'] !== '')->values();
        if ($sasaran->contains(fn ($r) => $r['sasaran'] === '' || $r['indikator'] === '')) {
            return back()->withInput()->withErrors(['sasaran' => 'Setiap baris sasaran wajib berisi sasaran dan indikatornya.']);
        }

        $uid = $request->user()->id;
        $fileBaru = [];
        try {
            $nomor = DB::transaction(function () use ($request, $data, $misi, $sasaran, $terbit, $uid, &$fileBaru) {
                $sebelum = DB::table('vmts_versi')->orderByDesc('nomor_versi')->first();
                $nomor = ($sebelum->nomor_versi ?? 0) + 1;

                $skBerkas = $request->hasFile('sk_visi')
                    ? Berkas::simpan($request->file('sk_visi'), 'dokumen', 'sk', $uid, $fileBaru, publik: true)
                    : ($sebelum->sk_visi_berkas_id ?? null);

                $versiId = DB::table('vmts_versi')->insertGetId([
                    'nomor_versi' => $nomor,
                    'is_aktif' => false,
                    'visi' => trim($data['visi']),
                    'sk_visi_nomor' => $data['sk_visi_nomor'] ?? null,
                    'sk_visi_berkas_id' => $skBerkas,
                    'tujuan' => trim($data['tujuan']),
                    'sejarah' => trim($data['sejarah']),
                    'sambutan_kaprodi' => $data['sambutan_kaprodi'] ?? null,
                    'dibuat_oleh' => $uid,
                    'catatan_perubahan' => $data['catatan_perubahan'] ?? ($terbit ? 'Diterbitkan' : 'Draf'),
                ]);
                DB::table('vmts_misi')->insert($misi->map(fn ($t, $i) => ['versi_id' => $versiId, 'urutan' => $i + 1, 'teks' => $t])->all());
                if ($sasaran->isNotEmpty()) {
                    DB::table('vmts_sasaran')->insert($sasaran->map(fn ($r, $i) => $r + ['versi_id' => $versiId, 'urutan' => $i + 1])->all());
                }
                if ($terbit) {
                    DB::select('SELECT fn_aktifkan_vmts(?)', [$versiId]);
                }

                $this->simpanStruktur($data['struktur'] ?? []);
                $this->simpanAkreditasi($request, $data['akreditasi'] ?? [], $uid, $fileBaru);

                ActivityLog::record($uid, $terbit ? 'terbit' : 'ubah', 'vmts_versi', $versiId,
                    ($terbit ? 'Menerbitkan' : 'Menyimpan draf') . " profil prodi versi {$nomor}");
                return $nomor;
            });
        } catch (\Throwable $e) {
            Berkas::hapusFisik($fileBaru);
            throw $e;
        }

        return redirect()->route('admin.profil')->with('ok', $terbit
            ? "Profil prodi versi {$nomor} diterbitkan dan sudah tampil di halaman Profil."
            : "Draf versi {$nomor} tersimpan. Versi yang tampil di situs tidak berubah sampai diterbitkan.");
    }

    /** Ganti pejabat per jabatan (nilai string "dosen:ID"/"tendik:ID" atau array nilai untuk jabatan multi-anggota). */
    private function simpanStruktur(array $struktur): void
    {
        DB::table('struktur_organisasi')->where('jabatan', 'Gugus Penjaminan Mutu')->delete();

        foreach (self::JABATAN as $urutan => $jabatan) {
            if (!array_key_exists($jabatan, $struktur)) {
                continue;
            }
            DB::table('struktur_organisasi')->where('jabatan', $jabatan)->delete();
            $nilaiList = is_array($struktur[$jabatan]) ? $struktur[$jabatan] : [$struktur[$jabatan]];
            $nilaiList = collect($nilaiList)
                ->map(fn ($v) => trim((string) $v))
                ->filter(fn ($v) => preg_match('/^(dosen|tendik):([0-9]+)$/', $v) === 1)
                ->unique()
                ->values();

            if (!in_array($jabatan, self::JABATAN_MULTI, true)) {
                $nilaiList = $nilaiList->take(1);
            }

            foreach ($nilaiList as $nilai) {
                if (preg_match('/^(dosen|tendik):([0-9]+)$/', $nilai, $m)) {
                    DB::table('struktur_organisasi')->insert([
                        'jabatan' => $jabatan,
                        'urutan' => $urutan + 1,
                        $m[1] . '_id' => (int) $m[2],
                    ]);
                }
            }
        }
    }

    /** Akreditasi: SK sama -> perbarui baris aktif; SK baru -> baris baru jadi aktif (riwayat tetap ada). */
    private function simpanAkreditasi(Request $request, array $a, int $uid, array &$fileBaru): void
    {
        if (blank($a['peringkat'] ?? null)) {
            return;
        }
        $baris = [
            'peringkat' => $a['peringkat'], 'lembaga' => $a['lembaga'], 'nomor_sk' => trim($a['nomor_sk']),
            'berlaku_mulai' => $a['berlaku_mulai'], 'berlaku_sampai' => $a['berlaku_sampai'],
            'pengingat_aktif' => $request->boolean('akreditasi.pengingat_aktif'),
        ];
        if ($request->hasFile('sertifikat')) {
            $baris['sertifikat_berkas_id'] = Berkas::simpan($request->file('sertifikat'), 'dokumen', 'akreditasi', $uid, $fileBaru, publik: true);
        }
        $aktif = DB::table('akreditasi')->where('aktif', true)->first();
        if ($aktif && $aktif->nomor_sk === $baris['nomor_sk']) {
            DB::table('akreditasi')->where('id', $aktif->id)->update($baris);
        } else {
            DB::table('akreditasi')->where('aktif', true)->update(['aktif' => false]);
            DB::table('akreditasi')->insert($baris + ['aktif' => true]);
        }
    }

    /** PB-11 · Pulihkan versi lama: versi tersebut menjadi versi aktif. */
    public function pulihkan(Request $request, int $id)
    {
        $versi = DB::table('vmts_versi')->find($id);
        abort_if(!$versi, 404);
        DB::transaction(function () use ($versi, $request) {
            DB::select('SELECT fn_aktifkan_vmts(?)', [$versi->id]);
            ActivityLog::record($request->user()->id, 'pulihkan', 'vmts_versi', $versi->id,
                "Memulihkan profil prodi versi {$versi->nomor_versi} menjadi versi aktif");
        });
        return redirect()->route('admin.profil')->with('ok', "Versi {$versi->nomor_versi} sekarang menjadi versi aktif di situs.");
    }
}
