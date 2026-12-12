<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Inertia\Inertia;

class LoginController extends Controller
{
    public function show(Request $request)
    {
        return \Inertia\Inertia::render('Auth/Login', [
            'next' => (string) $request->query('next', ''),
            'urlLoginStore' => route('login.store'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $key = Str::lower($data['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, config('prodi.login_max_attempts'))) {
            $menit = (int) ceil(RateLimiter::availableIn($key) / 60);
            return $this->gagal($request, "Terlalu banyak percobaan gagal. Coba lagi dalam {$menit} menit.");
        }

        // 'aktif' => true : akun nonaktif tidak bisa masuk. Pesan error sengaja generik.
        // Kunci 'password' tetap 'password' (aturan Laravel); kolomnya diarahkan ke
        // password_hash oleh User::$authPasswordName.
        // OIDC · 'auth_provider' => 'local': akun login SDI (dosen) tidak bisa masuk lewat form ini.
        $kredensial = ['email' => Str::lower($data['email']), 'password' => $data['password'], 'aktif' => true, 'auth_provider' => 'local'];
        if (!Auth::attempt($kredensial, $request->boolean('ingat'))) {
            RateLimiter::hit($key, config('prodi.login_lock_minutes') * 60);
            $userNonaktif = User::whereRaw('lower(email) = ?', [Str::lower($data['email'])])
                ->where('auth_provider', 'local')
                ->where('aktif', false)
                ->first();
            if ($userNonaktif && Hash::check($data['password'], (string) $userNonaktif->password_hash)) {
                return $this->gagal($request, 'Akun Anda tidak aktif. Hubungi administrator program studi.');
            }
            return $this->gagal($request, 'Email atau kata sandi salah.');
        }

        RateLimiter::clear($key);
        $user = Auth::user();

        // Peran tanpa akses panel admin (mis. reviewer/mahasiswa sebelum modulnya ada) -> tolak dengan jelas
        if (!\App\Support\Access::allows((string) $user->peran, 'admin.dashboard')) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return $this->gagal($request, 'Akun ini belum memiliki akses ke panel admin. Hubungi admin prodi.');
        }

        $request->session()->regenerate();            // cegah session fixation
        $request->session()->put('last_activity', time());
        $user->forceFill(['terakhir_login' => now()])->save();
        ActivityLog::record($user->id, 'login', 'users', $user->id, 'Login berhasil');

        $next = $this->safeNext($request->input('next'));
        return redirect()->to($next ?? route('admin.dashboard'));
    }

    public function destroy(Request $request)
    {
        ActivityLog::record(Auth::id(), 'logout', 'users', Auth::id(), 'Logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->flash('ok', 'Anda telah keluar.');

        if ($request->header('X-Inertia')) {
            return Inertia::location(route('login'));
        }
        return redirect()->route('login');
    }

    private function gagal(Request $request, string $pesan)
    {
        return back()->withInput($request->only('email', 'next'))->withErrors(['email' => $pesan]);
    }

    /** Anti open-redirect: hanya path internal yang diterima. */
    private function safeNext(?string $next): ?string
    {
        if (!$next || !str_starts_with($next, '/') || str_starts_with($next, '//') || str_contains($next, '\\')) {
            return null;
        }
        return $next;
    }
}
