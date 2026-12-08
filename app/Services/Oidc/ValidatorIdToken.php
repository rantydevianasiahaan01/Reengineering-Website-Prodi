<?php

namespace App\Services\Oidc;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;

/**
 * OIDC · Validasi id_token (OpenID Connect Core §3.1.3.7) tanpa HTTP, supaya mudah diuji.
 *
 *  - tanda tangan: kunci publik RSA dari JWKS IdP (RS256/RS384/RS512 saja; "none" & HS* ditolak)
 *  - iss  = issuer yang dikonfigurasi (sama persis)
 *  - aud  memuat client_id; bila aud berisi >1 nilai, azp wajib = client_id
 *  - exp  wajib ada & belum lewat (toleransi jam = leeway)
 *  - nonce sama dengan yang disimpan di session (hash_equals)
 *  - sub  wajib ada
 *
 * Isi token tidak pernah dimasukkan ke pesan galat.
 */
final class ValidatorIdToken
{
    public const ALG_DIIZINKAN = ['RS256', 'RS384', 'RS512'];

    public function __construct(
        private readonly string $issuer,
        private readonly string $clientId,
        private readonly int $leewayDetik = 60,
    ) {
    }

    /** Ambil header JWT (alg, kid) tanpa memverifikasi apa pun. */
    public static function header(string $jwt): array
    {
        $bagian = explode('.', $jwt);
        if (count($bagian) !== 3) {
            throw new GalatOidc('token_tidak_valid', 'Format ID token tidak valid.');
        }
        $header = json_decode(JWT::urlsafeB64Decode($bagian[0]), true);
        if (!is_array($header)) {
            throw new GalatOidc('token_tidak_valid', 'Header ID token tidak valid.');
        }

        return $header;
    }

    /**
     * @param array $jwks  dokumen JWKS ({"keys":[...]})
     * @return array       klaim id_token yang sudah tervalidasi
     */
    public function validasi(string $jwt, array $jwks, string $nonceSession): array
    {
        $header = self::header($jwt);
        $alg = (string) ($header['alg'] ?? '');
        if (!in_array($alg, self::ALG_DIIZINKAN, true)) {
            throw new GalatOidc('token_tidak_valid', 'Algoritma tanda tangan ID token tidak diizinkan.');
        }

        $kunci = $this->pilihKunci($jwks, $alg, isset($header['kid']) ? (string) $header['kid'] : null);

        $leewayLama = JWT::$leeway;
        JWT::$leeway = max(0, $this->leewayDetik);
        try {
            $klaim = json_decode(json_encode(JWT::decode($jwt, $kunci)), true);
        } catch (\Throwable) {
            // tanda tangan salah, kedaluwarsa, nbf/iat di masa depan, atau format rusak
            throw new GalatOidc('token_tidak_valid', 'ID token tidak valid atau sudah kedaluwarsa.');
        } finally {
            JWT::$leeway = $leewayLama;
        }

        if (!is_array($klaim)) {
            throw new GalatOidc('token_tidak_valid', 'Klaim ID token tidak valid.');
        }
        if (($klaim['iss'] ?? null) !== $this->issuer) {
            throw new GalatOidc('token_tidak_valid', 'Penerbit (iss) ID token tidak sesuai.');
        }
        $aud = (array) ($klaim['aud'] ?? []);
        if (!in_array($this->clientId, $aud, true)) {
            throw new GalatOidc('token_tidak_valid', 'Audiens (aud) ID token tidak sesuai.');
        }
        if ((count($aud) > 1 || isset($klaim['azp'])) && ($klaim['azp'] ?? null) !== $this->clientId) {
            throw new GalatOidc('token_tidak_valid', 'azp ID token tidak sesuai.');
        }
        if (!isset($klaim['exp']) || !is_numeric($klaim['exp'])) {
            throw new GalatOidc('token_tidak_valid', 'ID token tidak memiliki waktu kedaluwarsa.');
        }
        if ($nonceSession === '' || !is_string($klaim['nonce'] ?? null) || !hash_equals($nonceSession, $klaim['nonce'])) {
            throw new GalatOidc('token_tidak_valid', 'Nonce ID token tidak cocok.');
        }
        if (!is_string($klaim['sub'] ?? null) || $klaim['sub'] === '') {
            throw new GalatOidc('token_tidak_valid', 'ID token tidak memiliki sub.');
        }

        return $klaim;
    }

    /** true bila kid token tidak ada di JWKS (tanda kunci IdP mungkin sudah dirotasi). */
    public static function kidTidakDikenal(string $jwt, array $jwks): bool
    {
        try {
            $kid = self::header($jwt)['kid'] ?? null;
        } catch (GalatOidc) {
            return false;
        }
        if ($kid === null) {
            return false;
        }
        foreach ($jwks['keys'] ?? [] as $jwk) {
            if (($jwk['kid'] ?? null) === $kid) {
                return false;
            }
        }

        return true;
    }

    /** @return \Firebase\JWT\Key|array<string,\Firebase\JWT\Key> */
    private function pilihKunci(array $jwks, string $alg, ?string $kid): mixed
    {
        $rsa = array_values(array_filter($jwks['keys'] ?? [], fn ($k) => is_array($k)
            && ($k['kty'] ?? null) === 'RSA'
            && ($k['use'] ?? 'sig') === 'sig'
            && (!isset($k['alg']) || $k['alg'] === $alg)));

        if ($rsa === []) {
            throw new GalatOidc('jwks', 'Kunci publik IdP yang cocok tidak ditemukan.');
        }

        try {
            if ($kid === null) {
                // token tanpa kid hanya diterima bila IdP punya tepat satu kunci RSA
                if (count($rsa) !== 1) {
                    throw new GalatOidc('token_tidak_valid', 'ID token tidak menyebutkan kunci (kid).');
                }

                return JWK::parseKey($rsa[0], $alg);
            }

            $set = JWK::parseKeySet(['keys' => array_values(array_filter($rsa, fn ($k) => isset($k['kid'])))], $alg);
        } catch (GalatOidc $e) {
            throw $e;
        } catch (\Throwable) {
            throw new GalatOidc('jwks', 'Kunci publik IdP tidak dapat dibaca.');
        }
        if (!isset($set[$kid])) {
            throw new GalatOidc('jwks', 'Kunci (kid) ID token tidak dikenal.');
        }

        return [$kid => $set[$kid]];
    }
}
