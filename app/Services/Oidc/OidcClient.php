<?php

namespace App\Services\Oidc;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * OIDC · Klien login SDI IT Del (Authorization Code + PKCE S256), hanya untuk jalur login DOSEN.
 * Login lokal admin/super_admin (LoginController) tidak memakai kelas ini.
 *
 * Konfigurasi: config('services.sdi'), diisi dari .env (OIDC_*). client_secret hanya di server.
 * Semua panggilan ke IdP dilakukan dari backend. Kelas ini TIDAK menulis log apa pun,
 * dan pesan galatnya tidak memuat code, verifier, token, maupun secret.
 */
class OidcClient
{
    public function __construct(private readonly array $config)
    {
    }

    public static function dariConfig(): self
    {
        return new self((array) config('services.sdi', []));
    }

    public function issuer(): string
    {
        return rtrim((string) ($this->config['issuer'] ?? ''), '/');
    }

    /** Konfigurasi minimum untuk memulai login sudah diisi? */
    public function terkonfigurasi(): bool
    {
        return $this->issuer() !== ''
            && ($this->config['client_id'] ?? '') !== ''
            && ($this->config['redirect'] ?? '') !== '';
    }

    /**
     * Metadata IdP dari {issuer}/.well-known/openid-configuration (di-cache).
     *
     * @return array{authorization_endpoint:string, token_endpoint:string, jwks_uri:string, userinfo_endpoint:string}
     */
    public function discovery(): array
    {
        $this->pastikanTerkonfigurasi();
        $issuer = $this->issuer();

        return Cache::remember($this->kunciCache('discovery'), $this->detikCache(), function () use ($issuer) {
            $doc = $this->ambilJson($issuer . '/.well-known/openid-configuration', 'discovery');

            if (rtrim((string) ($doc['issuer'] ?? ''), '/') !== $issuer) {
                throw new GalatOidc('discovery', 'Issuer pada discovery IdP tidak sesuai konfigurasi.');
            }
            foreach (['authorization_endpoint', 'token_endpoint', 'jwks_uri'] as $wajib) {
                if (!is_string($doc[$wajib] ?? null) || !str_starts_with($doc[$wajib], 'http')) {
                    throw new GalatOidc('discovery', "Discovery IdP tidak memuat {$wajib}.");
                }
            }

            return [
                'authorization_endpoint' => $doc['authorization_endpoint'],
                'token_endpoint' => $doc['token_endpoint'],
                'jwks_uri' => $doc['jwks_uri'],
                // panduan IdP: fallback {issuer}/userinfo bila metadata tidak menyertakan
                'userinfo_endpoint' => is_string($doc['userinfo_endpoint'] ?? null) ? $doc['userinfo_endpoint'] : $issuer . '/userinfo',
            ];
        });
    }

    /**
     * Siapkan permintaan login. Pemanggil (route mulai login) WAJIB menyimpan
     * state, nonce, verifier, dan redirect_uri ke session SEBELUM redirect ke 'url'.
     *
     * @return array{url:string, state:string, nonce:string, verifier:string, redirect_uri:string}
     */
    public function buatPermintaanLogin(): array
    {
        $endpoint = $this->discovery()['authorization_endpoint'];
        $state = Pkce::acak();
        $nonce = Pkce::acak();
        $verifier = Pkce::acak(48);   // 64 karakter (RFC 7636: 43–128)
        $redirect = (string) $this->config['redirect'];

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $this->config['client_id'],
            'redirect_uri' => $redirect,
            'scope' => $this->config['scope'] ?? 'openid email profile groups',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => Pkce::challenge($verifier),
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);

        return [
            'url' => $endpoint . (str_contains($endpoint, '?') ? '&' : '?') . $query,
            'state' => $state,
            'nonce' => $nonce,
            'verifier' => $verifier,
            'redirect_uri' => $redirect,
        ];
    }

    /**
     * Tukar authorization code + code_verifier menjadi token. Tidak di-retry:
     * code hanya sekali pakai.
     *
     * @return array respons token (minimal berisi id_token)
     */
    public function tukarCode(string $code, string $verifier, string $redirectUri): array
    {
        $endpoint = $this->discovery()['token_endpoint'];
        $data = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'code_verifier' => $verifier,
            'client_id' => $this->config['client_id'],
        ];

        $permintaan = Http::asForm()->acceptJson()->timeout($this->timeout());
        $secret = (string) ($this->config['client_secret'] ?? '');
        if ($secret !== '') {
            if (($this->config['client_auth'] ?? 'post') === 'basic') {
                $permintaan = $permintaan->withBasicAuth(rawurlencode($this->config['client_id']), rawurlencode($secret));
            } else {
                $data['client_secret'] = $secret;
            }
        }

        try {
            $res = $permintaan->post($endpoint, $data);
        } catch (ConnectionException) {
            throw new GalatOidc('tukar_token', 'Server login SDI tidak dapat dihubungi.');
        }

        $json = $res->json();
        if (!$res->successful() || !is_array($json)) {
            // hanya kode galat standar OAuth (mis. invalid_grant) yang ikut ke pesan, bukan isi respons
            $kode = is_array($json) && is_string($json['error'] ?? null) && preg_match('/^[a-z_]{3,40}$/', $json['error'])
                ? $json['error'] : 'http_' . $res->status();
            throw new GalatOidc('tukar_token', "Penukaran kode login gagal ({$kode}).");
        }
        if (!is_string($json['id_token'] ?? null) || $json['id_token'] === '') {
            throw new GalatOidc('tukar_token', 'Respons token IdP tidak memuat id_token.');
        }

        return $json;
    }

    /**
     * Validasi id_token (signature JWKS, iss, aud, exp, nonce). Bila kid tidak dikenal,
     * JWKS diambil ulang sekali (kunci IdP mungkin baru dirotasi).
     */
    public function validasiIdToken(string $idToken, string $nonce): array
    {
        $validator = new ValidatorIdToken($this->issuer(), (string) $this->config['client_id'], (int) ($this->config['leeway_detik'] ?? 60));
        $jwks = $this->jwks();
        if (ValidatorIdToken::kidTidakDikenal($idToken, $jwks)) {
            $jwks = $this->jwks(segarkan: true);
        }

        return $validator->validasi($idToken, $jwks, $nonce);
    }

    /**
     * Klaim tambahan dari UserInfo (opsional). Gagal -> [] (login tetap memakai klaim id_token).
     * Klaim hanya dipakai bila sub-nya sama dengan sub id_token.
     */
    public function userInfo(string $accessToken, string $subIdToken): array
    {
        if ($accessToken === '') {
            return [];
        }
        try {
            $res = Http::withToken($accessToken)->acceptJson()->timeout($this->timeout())
                ->get($this->discovery()['userinfo_endpoint']);
        } catch (ConnectionException) {
            return [];
        }
        if (!$res->successful() || !is_array($json = $res->json())) {
            return [];
        }

        // panduan IdP: klaim bisa dibungkus envelope -> cari objek yang memuat "sub"
        foreach ([$json, $json['data'] ?? null, $json['data']['user'] ?? null, $json['user'] ?? null] as $kandidat) {
            if (is_array($kandidat) && is_string($kandidat['sub'] ?? null)) {
                return hash_equals($subIdToken, $kandidat['sub']) ? $kandidat : [];
            }
        }

        return [];
    }

    /** JWKS IdP (di-cache). */
    public function jwks(bool $segarkan = false): array
    {
        $kunci = $this->kunciCache('jwks');
        if ($segarkan) {
            Cache::forget($kunci);
        }

        return Cache::remember($kunci, $this->detikCache(), function () {
            $jwks = $this->ambilJson($this->discovery()['jwks_uri'], 'jwks');
            if (!is_array($jwks['keys'] ?? null) || $jwks['keys'] === []) {
                throw new GalatOidc('jwks', 'JWKS IdP kosong.');
            }

            return $jwks;
        });
    }

    private function ambilJson(string $url, string $jenis): array
    {
        try {
            $res = Http::acceptJson()->timeout($this->timeout())->retry(2, 300, throw: false)->get($url);
        } catch (ConnectionException) {
            throw new GalatOidc($jenis, 'Server login SDI tidak dapat dihubungi.');
        }
        $json = $res->json();
        if (!$res->successful() || !is_array($json)) {
            throw new GalatOidc($jenis, "Server login SDI membalas galat (HTTP {$res->status()}).");
        }

        return $json;
    }

    private function pastikanTerkonfigurasi(): void
    {
        if (!$this->terkonfigurasi()) {
            throw new GalatOidc('konfigurasi', 'Login SDI belum dikonfigurasi (OIDC_ISSUER, OIDC_CLIENT_ID, OIDC_REDIRECT_URI).');
        }
    }

    private function kunciCache(string $jenis): string
    {
        return 'oidc:sdi:' . $jenis . ':' . md5($this->issuer());
    }

    private function detikCache(): int
    {
        return max(60, (int) ($this->config['cache_detik'] ?? 3600));
    }

    private function timeout(): int
    {
        return max(1, (int) ($this->config['timeout'] ?? 10));
    }
}
