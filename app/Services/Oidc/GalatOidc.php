<?php

namespace App\Services\Oidc;

/**
 * OIDC · Galat login SDI yang pesannya AMAN ditampilkan/dicatat.
 * Pesan TIDAK PERNAH berisi code, code_verifier, token, atau client_secret.
 */
class GalatOidc extends \RuntimeException
{
    /**
     * @param string $jenis konfigurasi | discovery | jwks | tukar_token | token_tidak_valid | userinfo
     */
    public function __construct(public readonly string $jenis, string $pesan)
    {
        parent::__construct($pesan);
    }
}
