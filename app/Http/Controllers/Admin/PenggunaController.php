<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * OIDC Langkah E + REQ-FU-9..13 · Pengguna & Hak Akses — KHUSUS super_admin (config/prodi.php 'access').
 *
 *  - Mengelola akun LOKAL berperan 'admin' (Admin Prodi) dan 'editor' (Editor): tambah, ubah nama/peran,
 *    cabut/aktifkan akses, dan reset kata sandi sementara.
 *  - super_admin tidak bisa diubah atau dicabut dari sini (mencegah terkunci).
 *  - Akun dosen (lokal maupun SDI) dikelola di modul Data Dosen, bukan di halaman ini.
 */
class PenggunaController extends Controller
{
    private const PERAN_KELOLA = [
        'admin' => 'Admin Prodi',
        'editor' => 'Editor',
    ];

    public function index()
    {
        $daftar = DB::select(
            "SELECT u.id, u.nama, u.email, r.kode AS peran, r.nama AS peran_label, u.aktif, u.terakhir_login
               FROM users u JOIN roles r ON r.id = u.role_id
              WHERE u.auth_provider = 'local' AND r.kode IN ('super_admin', 'admin', 'editor')
              ORDER BY (r.kode = 'super_admin') DESC, u.aktif DESC, lower(u.nama)");

        return Inertia::render('Admin/Pengguna/Index', [
            'daftar' => array_map(fn ($u) => [
                'id' => $u->id,
                'nama' => $u->nama,
                'email' => $u->email,
                'peran' => $u->peran,
                'peran_label' => $u->peran_label,
                'aktif' => (bool) $u->aktif,
                'terakhir_login' => $u->terakhir_login,
                'saya' => $u->id === auth()->id(),
            ], $daftar),
            'peranPilihan' => self::PERAN_KELOLA,
            'akunBaru' => session('akun_baru'),
            'url' => ['simpan' => route('admin.pengguna.simpan')],
        ]);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
            'peran' => ['nullable', Rule::in(array_keys(self::PERAN_KELOLA))],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'peran.in' => 'Peran yang dipilih tidak valid.',
        ]);
        $email = Str::lower(trim($data['email']));
        $peran = ($data['peran'] ?? null) ?: 'admin';

        // email unik di antara akun LOKAL (akun SDI dengan email sama adalah akun lain)
        if (User::where('auth_provider', 'local')->whereRaw('lower(email) = ?', [$email])->exists()) {
            return back()->withErrors(['email' => 'Email ini sudah dipakai akun lokal lain.'])->withInput();
        }

        $sandi = Str::password(12, symbols: false);
        $user = User::forceCreate([
            'nama' => trim($data['nama']),
            'email' => $email,
            'password_hash' => Hash::make($sandi),
            'role_id' => DB::table('roles')->where('kode', $peran)->value('id'),
            'aktif' => true,
            'auth_provider' => 'local',
        ]);
        ActivityLog::record(
            auth()->id(),
            $peran === 'admin' ? 'tambah_admin' : 'tambah_pengguna',
            'users',
            $user->id,
            self::PERAN_KELOLA[$peran] . " baru: {$email}"
        );

        return redirect()->route('admin.pengguna')
            ->with('ok', self::PERAN_KELOLA[$peran] . " {$user->nama} ditambahkan.")
            ->with('akun_baru', ['judul' => 'Akun dibuat', 'email' => $email, 'sandi' => $sandi]);
    }

    public function ubah(Request $request, int $id)
    {
        $user = User::where('auth_provider', 'local')->findOrFail($id);
        if (!in_array($user->peran, array_keys(self::PERAN_KELOLA), true) || $user->id === auth()->id()) {
            return back()->withErrors(['status' => $user->peran === 'super_admin'
                ? 'Akun super admin tidak dapat diubah dari halaman ini.'
                : 'Akun ini tidak dapat dikelola dari halaman ini.']);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'peran' => ['required', Rule::in(array_keys(self::PERAN_KELOLA))],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'peran.required' => 'Peran wajib dipilih.',
            'peran.in' => 'Peran yang dipilih tidak valid.',
        ]);

        $user->forceFill([
            'nama' => trim($data['nama']),
            'role_id' => DB::table('roles')->where('kode', $data['peran'])->value('id'),
        ])->save();

        ActivityLog::record(
            auth()->id(),
            'ubah_pengguna',
            'users',
            $user->id,
            "Memperbarui akun {$user->email} menjadi {$user->nama} (" . self::PERAN_KELOLA[$data['peran']] . ')'
        );

        return redirect()->route('admin.pengguna')->with('ok', "Data akun {$user->nama} diperbarui.");
    }

    public function resetSandi(int $id)
    {
        $user = User::where('auth_provider', 'local')->findOrFail($id);
        if (!in_array($user->peran, array_keys(self::PERAN_KELOLA), true) || $user->id === auth()->id()) {
            return back()->withErrors(['status' => $user->peran === 'super_admin'
                ? 'Kata sandi super admin tidak dapat direset dari halaman ini.'
                : 'Akun ini tidak dapat direset dari halaman ini.']);
        }

        $sandi = Str::password(12, symbols: false);
        $user->forceFill([
            'password_hash' => Hash::make($sandi),
            'remember_token' => null,
        ])->save();

        ActivityLog::record(auth()->id(), 'reset_sandi', 'users', $user->id, "Reset kata sandi akun {$user->email}");

        return redirect()->route('admin.pengguna')
            ->with('ok', "Kata sandi akun {$user->nama} berhasil direset.")
            ->with('akun_baru', ['judul' => 'Kata sandi direset', 'email' => $user->email, 'sandi' => $sandi]);
    }

    public function ubahStatus(Request $request, int $id)
    {
        $aktif = $request->boolean('aktif');
        $user = User::where('auth_provider', 'local')->findOrFail($id);

        if (!in_array($user->peran, array_keys(self::PERAN_KELOLA), true)) {
            return back()->withErrors(['status' => $user->peran === 'super_admin'
                ? 'Akun super admin tidak bisa dicabut dari halaman ini.'
                : 'Halaman ini hanya mengelola akun admin dan editor.']);
        }
        if ($user->id === auth()->id()) {
            return back()->withErrors(['status' => 'Anda tidak bisa mengubah akses akun sendiri.']);
        }

        $user->forceFill(['aktif' => $aktif, 'remember_token' => $aktif ? $user->remember_token : null])->save();
        ActivityLog::record(auth()->id(), $aktif ? 'aktifkan_admin' : 'cabut_admin', 'users', $user->id,
            ($aktif ? 'Akses akun diaktifkan: ' : 'Akses akun dicabut: ') . $user->email);

        return back()->with('ok', $aktif ? "Akses {$user->nama} diaktifkan lagi." : "Akses {$user->nama} dicabut.");
    }
}
