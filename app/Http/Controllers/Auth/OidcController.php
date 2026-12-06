<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Oidc\GalatOidc;
use App\Services\Oidc\OidcClient;
use Illuminate\Http\Request;

/**
 * OIDC · Login DOSEN lewat SDI IT Del (Authorization Code + PKCE S256).
 * Jalur login lokal admin/super_admin (LoginController) tidak diubah dan tidak melewati controller ini.
 *
 * Langkah B : mulai()   — siapkan state/nonce/verifier, simpan di session, lalu 302 ke SDI.
 * Langkah C : callback() — (belum dibuat)
 *
 * Controller ini tidak menulis log; code, verifier, dan token tidak pernah dicatat.
 */
class OidcController extends Controller
{
    /** Kunci session untuk data login OIDC sementara (sekali pakai, dihapus di callback). */
    public const SESSION = 'oidc.login';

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

    private function gagal(string $pesan)
    {
        return redirect()->route('login')->with('oidc_galat', $pesan);
    }
}
