<?php

namespace App\Services;

/** PB-31 · Galat sinkronisasi yang pesannya aman ditampilkan ke admin. */
class GalatSinkron extends \RuntimeException
{
    /** @param string $jenis id_tidak_valid | sumber_tidak_tersedia | lainnya */
    public function __construct(public readonly string $jenis, string $pesan)
    {
        parent::__construct($pesan);
    }
}
