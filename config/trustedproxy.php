<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Daftar IP/CIDR reverse proxy (Caddy/Nginx) yang dipercaya untuk membaca
    | header X-Forwarded-* (Proto, Host, Port, For). Di production Docker,
    | isi "*" bila container aplikasi hanya dapat diakses melalui jaringan
    | internal Docker di belakang Caddy.
    |
    */
    'proxies' => env('TRUSTED_PROXIES'),
];
