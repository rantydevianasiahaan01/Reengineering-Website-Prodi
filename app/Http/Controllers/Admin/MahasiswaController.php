<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * PB-12 · CRUD data mahasiswa (+ PB-23: status "lulus" -> data alumni dibuat otomatis oleh trigger DB).
 */
class MahasiswaController extends Controller
{
    public const STATUS = ['aktif', 'cuti', 'nonaktif', 'lulus', 'mengundurkan_diri', 'do'];
    public const JALUR = ['SNBP', 'SNBT', 'mandiri', 'pindahan', 'RPL'];
    public const BEASISWA = ['tidak', 'KIP_kuliah', 'prestasi', 'lainnya'];

    /** Aturan validasi satu baris mahasiswa — dipakai juga oleh impor CSV/Excel (PB-13). */
    public static function aturan(?int $abaikanId = null): array
    {
        return [
            'nim' => ['required', 'regex:/^[A-Za-z0-9]{5,20}$/', Rule::unique('mahasiswa', 'nim')->ignore($abaikanId)],
            'nama' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'email' => ['required', 'email', 'max:190'],
            'hp' => ['nullable', 'regex:/^[+]?[0-9 -]{8,24}$/'],
            'asal_sekolah' => ['nullable', 'string', 'max:150'],
            'angkatan' => ['required', 'integer', 'between:2000,2100'],
            'jalur_masuk' => ['nullable', Rule::in(self::JALUR)],
            'status' => ['required', Rule::in(self::STATUS)],
            'semester' => ['nullable', 'integer', 'between:1,20'],
            'ipk' => ['nullable', 'numeric', 'between:0,4'],
            'sks_lulus' => ['nullable', 'integer', 'min:0', 'max:400'],
            'dosen_wali_id' => ['nullable', 'integer', 'exists:dosen,id'],
            'peminatan_id' => ['nullable', 'integer', 'exists:peminatan,id'],
            'beasiswa' => ['nullable', Rule::in(self::BEASISWA)],
        ];
    }

    public const PESAN = [
        'required' => ':attribute wajib diisi.',
        'nim.regex' => 'NIM hanya huruf/angka, 5–20 karakter.',
        'nim.unique' => 'NIM ini sudah terdaftar.',
        'email' => 'Format email tidak valid.',
        'hp.regex' => 'Format No. HP tidak valid.',
        'between' => ':attribute harus antara :min dan :max.',
        'in' => ':attribute tidak valid.',
        'exists' => ':attribute tidak ditemukan.',
        'before' => 'Tanggal lahir harus sebelum hari ini.',
    ];

    public const NAMA_KOLOM = [
        'nim' => 'NIM', 'nama' => 'Nama', 'email' => 'Email', 'angkatan' => 'Angkatan', 'status' => 'Status',
        'ipk' => 'IPK', 'semester' => 'Semester', 'dosen_wali_id' => 'Dosen wali', 'peminatan_id' => 'Peminatan',
        'jalur_masuk' => 'Jalur masuk', 'beasiswa' => 'Beasiswa', 'hp' => 'No. HP',
    ];

    public function simpan(Request $request)
    {
        $id = $request->integer('id') ?: null;
        $lama = $id ? DB::table('mahasiswa')->find($id) : null;
        abort_if($id && !$lama, 404);

        $aturan = self::aturan($id);
        $aturan['dosen_wali_id'][0] = 'required';   // di formulir dosen wali wajib (impor boleh kosong)
        $data = $request->validate($aturan, self::PESAN, self::NAMA_KOLOM);
        $data['nim'] = strtoupper($data['nim']);
        $data['email'] = strtolower($data['email']);
        $data['beasiswa'] ??= 'tidak';

        $jadiAlumni = DB::transaction(function () use ($data, $id, $lama, $request) {
            if ($id) {
                DB::table('mahasiswa')->where('id', $id)->update($data);
            } else {
                $id = DB::table('mahasiswa')->insertGetId($data + ['sumber_data' => 'manual']);
            }
            ActivityLog::record($request->user()->id, $lama ? 'ubah' : 'tambah', 'mahasiswa', $id,
                ($lama ? 'Mengubah' : 'Menambahkan') . " mahasiswa {$data['nim']} {$data['nama']}");
            // PB-23: trigger trg_mahasiswa_au_alumni / trg_mahasiswa_ai_alumni membuat data alumni
            return $data['status'] === 'lulus' && ($lama->status ?? null) !== 'lulus'
                && DB::table('alumni')->where('mahasiswa_id', $id)->exists();
        });

        return redirect()->route('admin.mahasiswa')->with('ok',
            ($lama ? 'Data mahasiswa diperbarui.' : 'Mahasiswa ditambahkan.')
            . ($jadiAlumni ? ' Status Lulus: data alumni dibuat otomatis (lihat menu Alumni & Tracer).' : ''));
    }

    /**
     * Hapus mahasiswa (dengan konfirmasi di browser). Ditolak bila masih punya tugas akhir,
     * sudah tercatat sebagai alumni, atau tercatat di prestasi/riset/karya — agar data itu tidak hilang.
     */
    public function hapus(Request $request, int $id)
    {
        $m = DB::table('mahasiswa')->find($id);
        abort_if(!$m, 404);

        $hambatan = collect([
            'tugas_akhir' => 'tugas akhir', 'alumni' => 'data alumni', 'prestasi_mahasiswa' => 'prestasi',
            'anggota_riset' => 'anggota riset', 'karya_mahasiswa_anggota' => 'karya mahasiswa',
        ])->filter(fn ($label, $tabel) => DB::table($tabel)->where('mahasiswa_id', $id)->exists())->values();

        if ($hambatan->isNotEmpty()) {
            return redirect()->route('admin.mahasiswa')->withErrors(['hapus' =>
                "Mahasiswa {$m->nim} tidak dapat dihapus karena masih memiliki: " . $hambatan->implode(', ')
                . '. Ubah statusnya (mis. Non-aktif / Mengundurkan diri) bila tidak aktif lagi.']);
        }

        DB::transaction(function () use ($m, $request) {
            DB::table('mahasiswa')->where('id', $m->id)->delete();
            ActivityLog::record($request->user()->id, 'hapus', 'mahasiswa', $m->id, "Menghapus mahasiswa {$m->nim} {$m->nama}");
        });
        return redirect()->route('admin.mahasiswa')->with('ok', "Data mahasiswa {$m->nim} telah dihapus.");
    }
}
