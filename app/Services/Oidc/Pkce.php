<?php

namespace App\Services\Oidc;

/**
 * OIDC · Nilai acak untuk state, nonce, dan PKCE (RFC 7636, metode S256).
 * verifier hanya disimpan di session server; yang dikirim ke IdP hanya challenge.
 */
final class Pkce
{
    /** String acak base64url (32 byte -> 43 karakter). */
    public static function acak(int $byte = 32): string
    {
        return self::base64url(random_bytes($byte));
    }

    /** code_challenge = base64url(sha256(code_verifier)). */
    public static function challenge(string $verifier): string
    {
        return self::base64url(hash('sha256', $verifier, true));
    }

    public static function base64url(string $biner): string
    {
        return rtrim(strtr(base64_encode($biner), '+/', '-_'), '=');
    }
}
