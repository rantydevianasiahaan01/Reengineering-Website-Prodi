<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * OIDC Langkah E · Pengguna & Hak Akses — KHUSUS super_admin (config/prodi.php 'access').
 *
 *  - Menambah admin = membuat akun LOKAL (email + kata sandi sementara) berperan 'admin'.
 *    Akun admin tidak pernah dibuat lewat SDI/OIDC.
 *  - Mencabut admin = menonaktifkan akun (tidak dihapus; jejak log tetap ada). EnforceAccess
 *    mencabut sesinya pada permintaan berikutnya. Bisa diaktifkan lagi.
 *  - super_admin tidak bisa dicabut dari sini, termasuk diri sendiri (mencegah terkunci).
 *  - Akun dosen (lokal maupun SDI) tidak dikelola di halaman ini.
 */
class PenggunaController extends Controller
{
    public function index()
    {
        $daftar = DB::select(
            "SELECT u.id, u.nama, u.email, r.kode AS peran, r.nama AS peran_label, u.aktif, u.terakhir_login
               FROM users u JOIN roles r ON r.id = u.role_id
              WHERE u.auth_provider = 'local' AND r.kode IN ('super_admin', 'admin')
              ORDER BY (r.kode = 'super_admin') DESC, u.aktif DESC, lower(u.nama)");

        return Inertia::render('Admin/Pengguna/Index', [
            'daftar' => array_map(fn ($u) => [
                'id' => $u->id, 'nama' => $u->nama, 'email' => $u->email,
                'peran' => $u->peran, 'peran_label' => $u->peran_label, 'aktif' => (bool) $u->aktif,
                'terakhir_login' => $u->terakhir_login, 'saya' => $u->id === auth()->id(),
            ], $daftar),
            'akunBaru' => session('akun_baru'),   // kata sandi sementara, hanya sekali setelah dibuat
            'url' => ['simpan' => route('admin.pengguna.simpan')],
        ]);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);
        $email = Str::lower(trim($data['email']));

        // email unik di antara akun LOKAL (akun SDI dengan email sama adalah akun lain)
        if (User::where('auth_provider', 'local')->whereRaw('lower(email) = ?', [$email])->exists()) {
            return back()->withErrors(['email' => 'Email ini sudah dipakai akun lokal lain.'])->withInput();
        }

        $sandi = Str::password(12, symbols: false);
        $user = User::forceCreate([
            'nama' => trim($data['nama']),
            'email' => $email,
            'password_hash' => Hash::make($sandi),
            'role_id' => DB::table('roles')->where('kode', 'admin')->value('id'),
            'aktif' => true,
            'auth_provider' => 'local',
        ]);
        ActivityLog::record(auth()->id(), 'tambah_admin', 'users', $user->id, "Admin baru: {$email}");

        return redirect()->route('admin.pengguna')
            ->with('ok', "Admin {$user->nama} ditambahkan.")
            ->with('akun_baru', ['email' => $email, 'sandi' => $sandi]);
    }

    public function ubahStatus(Request $request, int $id)
    {
        $aktif = $request->boolean('aktif');
        $user = User::where('auth_provider', 'local')->findOrFail($id);

        if ($user->peran !== 'admin') {
            // super_admin & akun non-admin tidak dikelola dari sini
            return back()->withErrors(['status' => $user->peran === 'super_admin'
                ? 'Akun super admin tidak bisa dicabut dari halaman ini.'
                : 'Halaman ini hanya mengelola akun admin.']);
        }
        if ($user->id === auth()->id()) {
            return back()->withErrors(['status' => 'Anda tidak bisa mengubah akses akun sendiri.']);
        }

        $user->forceFill(['aktif' => $aktif, 'remember_token' => $aktif ? $user->remember_token : null])->save();
        ActivityLog::record(auth()->id(), $aktif ? 'aktifkan_admin' : 'cabut_admin', 'users', $user->id,
            ($aktif ? 'Akses admin diaktifkan: ' : 'Akses admin dicabut: ') . $user->email);

        return back()->with('ok', $aktif ? "Akses admin {$user->nama} diaktifkan lagi." : "Akses admin {$user->nama} dicabut.");
    }
}
