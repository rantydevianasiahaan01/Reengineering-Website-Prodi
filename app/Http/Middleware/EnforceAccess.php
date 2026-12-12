<?php

namespace App\Http\Middleware;

use App\Support\Access;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gerbang tunggal PB-04. Dipasang SETELAH middleware 'auth' pada seluruh grup /admin.
 * - akun nonaktif -> sesi dicabut
 * - sesi idle melewati batas -> sesi dicabut & arahkan ke /login
 * - peran tanpa hak (atau route tak terdaftar) -> 403
 */
class EnforceAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || !$user->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login');
        }

        // Pengakhiran sesi otomatis saat tidak aktif (REQ-FU-8)
        $batasDetik = (int) env('SESSION_IDLE_SECONDS', (int) config('session.lifetime', 120) * 60);
        if ($batasDetik > 0 && $request->session()->has('last_activity')) {
            $terakhir = (int) $request->session()->get('last_activity');
            if ((time() - $terakhir) > $batasDetik) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $request->session()->flash('oidc_galat', 'Sesi Anda telah berakhir karena tidak aktif. Silakan masuk kembali.');
                if ($request->header('X-Inertia')) {
                    return Inertia::location(route('login'));
                }
                return redirect()->route('login');
            }
        }
        $request->session()->put('last_activity', time());

        $route = $request->route()?->getName();
        $slug = $request->route('slug');
        if ($route === 'admin.segera' && !isset(config('prodi.segera')[$slug])) {
            abort(404);
        }
        if (!Access::allows($user->peran, $route, $slug)) {
            abort(403);
        }

        $response = $next($request);
        // Tombol Back setelah logout tidak boleh menampilkan halaman admin dari cache
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');
        return $response;
    }
}
