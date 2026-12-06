<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Oidc\GalatOidc;
use App\Models\User;
use App\Services\Oidc\OidcClient;
use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * OIDC · Login DOSEN lewat SDI IT Del (Authorization Code + PKCE S256).
 * Jalur login lokal admin/super_admin (LoginController) tidak diubah dan tidak melewati controller ini.
 *
 * Langkah B : mulai()   — siapkan state/nonce/verifier, simpan di session, lalu 302 ke SDI.
 * Langkah C : callback() — tolak error/state salah, tukar code + verifier, validasi id_token,
 *             hapus data OIDC sementara, regenerate session, baru login.
 *             Sementara (sebelum Langkah D) hanya akun SDI dosen yang SUDAH ADA (oidc_sub) yang diterima.
 *
 * Log hanya berisi JENIS galat (mis. token_tidak_valid). code, verifier, token, dan secret tidak pernah dicatat.
 */
class OidcController extends Controller
{
    /** Kunci session untuk data login OIDC sementara (sekali pakai, dihapus di callback). */
    public const SESSION = 'oidc.login';

    /** Batas umur data login sementara (detik) antara klik tombol dan callback. */
    public const UMUR_MAKS = 600;

    public const PESAN_TANPA_AKSES = 'Akun Anda tidak memiliki akses';

    public function mulai(Request $request)
    {
        $klien = OidcClient::dariConfig();
        if (!$klien->terkonfigurasi()) {
            return $this->gagal('Login dosen lewat SDI belum tersedia. Hubungi admin prodi.');
        }

        try {
            $p = $klien->buatPermintaanLogin();
        } catch (GalatOidc $e) {
            return $this->gagal($e->jenis === 'konfigurasi'
                ? 'Login dosen lewat SDI belum tersedia. Hubungi admin prodi.'
                : 'Server login SDI sedang tidak dapat dihubungi. Coba lagi beberapa saat lagi.');
        }

        // Simpan di session SEBELUM redirect (panduan SDI). Verifier hanya ada di server;
        // yang dikirim ke SDI hanya code_challenge. Login baru menimpa data login sebelumnya.
        $request->session()->put(self::SESSION, [
            'state' => $p['state'],
            'nonce' => $p['nonce'],
            'verifier' => $p['verifier'],
            'redirect_uri' => $p['redirect_uri'],
            'dibuat' => now()->getTimestamp(),
        ]);

        return redirect()->away($p['url']);
    }

    public function callback(Request $request)
    {
        // Data login sementara SELALU dihapus di sini (sekali pakai), apa pun hasilnya.
        $sementara = $request->session()->pull(self::SESSION);

        if ($request->query->has('error')) {
            return $this->gagal('Login lewat SDI dibatalkan atau ditolak oleh SDI. Silakan coba lagi.');
        }

        $state = $request->query('state');
        if (!is_array($sementara) || !is_string($state) || $state === ''
            || !is_string($sementara['state'] ?? null) || !hash_equals($sementara['state'], $state)) {
            return $this->gagal('Sesi login tidak valid atau sudah dipakai. Silakan klik "Masuk sebagai Dosen" lagi.');
        }
        if ((now()->getTimestamp() - (int) ($sementara['dibuat'] ?? 0)) > self::UMUR_MAKS) {
            return $this->gagal('Sesi login sudah kedaluwarsa. Silakan klik "Masuk sebagai Dosen" lagi.');
        }
        $code = $request->query('code');
        if (!is_string($code) || $code === '') {
            return $this->gagal('Respons SDI tidak lengkap. Silakan coba lagi.');
        }

        $klien = OidcClient::dariConfig();
        try {
            $token = $klien->tukarCode($code, (string) $sementara['verifier'], (string) $sementara['redirect_uri']);
            $klaim = $klien->validasiIdToken($token['id_token'], (string) $sementara['nonce']);
        } catch (GalatOidc $e) {
            Log::warning('Login SDI gagal', ['jenis' => $e->jenis]);   // jenis saja, tanpa code/token
            return $this->gagal($e->jenis === 'tukar_token' || $e->jenis === 'discovery'
                ? 'Login lewat SDI gagal diproses. Silakan coba lagi.'
                : 'Identitas dari SDI tidak dapat diverifikasi. Silakan coba lagi.');
        }

        // UserInfo opsional (klaim groups dsb. dipakai pada Langkah D). Klaim id_token tetap yang utama.
        $klaim += $klien->userInfo((string) ($token['access_token'] ?? ''), $klaim['sub']);

        $user = $this->cariAkun($klaim);
        if (!$user) {
            return $this->gagal(self::PESAN_TANPA_AKSES);
        }

        // Cegah session fixation: ID session baru + token CSRF baru, BARU login.
        $request->session()->regenerate();
        $request->session()->regenerateToken();
        Auth::login($user);   // tanpa "ingat saya"

        $user->forceFill(['terakhir_login' => now()])->save();
        ActivityLog::record($user->id, 'login', 'users', $user->id, 'Login berhasil (SDI)');

        return redirect()->route('admin.dashboard');
    }

    /**
     * SEMENTARA (Langkah C): hanya akun SDI yang sudah terdaftar — auth_provider 'oidc',
     * oidc_sub sama, aktif, berperan dosen. Pencocokan memakai sub, BUKAN email, sehingga akun
     * admin/super_admin lokal tidak pernah tersentuh. Langkah D menggantinya dengan PemeriksaPeran.
     */
    private function cariAkun(array $klaim): ?User
    {
        $user = User::where('auth_provider', 'oidc')->where('oidc_sub', $klaim['sub'])->first();

        return $user && $user->aktif && $user->peran === 'dosen' ? $user : null;
    }

    private function gagal(string $pesan)
    {
        return redirect()->route('login')->with('oidc_galat', $pesan);
    }
}
