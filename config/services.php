<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // PB-31 · Pembaruan data SINTA & Scopus
    'sinta' => [
        'url' => env('SINTA_URL', 'https://sinta.kemdiktisaintek.go.id'),
    ],
    'scopus' => [
        'url' => env('SCOPUS_URL', 'https://api.elsevier.com'),
        'key' => env('SCOPUS_API_KEY'),   // daftar gratis di https://dev.elsevier.com
    ],

    // OIDC · Login dosen lewat SDI IT Del (Authorization Code + PKCE S256).
    // Login lokal admin/super_admin TIDAK memakai konfigurasi ini. Secret hanya di .env server.
    'sdi' => [
        'nama' => env('OIDC_NAMA', 'SDI IT Del'),
        'issuer' => env('OIDC_ISSUER', 'https://sdi.del.ac.id/api/openId'),
        'client_id' => env('OIDC_CLIENT_ID'),
        'client_secret' => env('OIDC_CLIENT_SECRET'),
        'redirect' => env('OIDC_REDIRECT_URI'),
        'scope' => env('OIDC_SCOPE', 'openid email profile groups'),
        'client_auth' => env('OIDC_CLIENT_AUTH', 'post'),   // post (client_secret di body) | basic
        'cache_detik' => (int) env('OIDC_CACHE_DETIK', 3600),  // discovery & JWKS
        'leeway_detik' => (int) env('OIDC_LEEWAY_DETIK', 60),  // toleransi selisih jam server
        'timeout' => (int) env('OIDC_TIMEOUT', 10),
        // Langkah D · nama grup SDI yang dianggap dosen, dipisah koma (PERLU KONFIRMASI nama aslinya).
        // Kosong = dosen hanya dikenali dari email yang ada di tabel dosen.
        'dosen_groups' => array_values(array_filter(array_map('trim', explode(',', (string) env('OIDC_DOSEN_GROUPS', ''))))),
        // SEMENTARA: catat nama grup dari klaim ke log (tanpa token/email/sub) untuk mengetahui isi "groups".
        'log_klaim' => (bool) env('OIDC_LOG_KLAIM', false),
        // SEMENTARA (khusus non-production): daftar username uji coba (dipisah koma, tidak peka huruf)
        // yang dianggap dosen saat login SDI untuk pengujian. Diabaikan otomatis saat APP_ENV=production.
        'test_dosen_usernames' => array_values(array_filter(array_map('trim', explode(',', (string) env('OIDC_TEST_DOSEN_USERNAMES', ''))))),
    ],

    // OIDC Langkah F · Users Service IT Del (baca data pengguna). Token service-to-service hanya di .env.
    'users_service' => [
        'base_url' => env('USERS_SERVICE_BASE_URL', 'https://service-users.del.ac.id/api/v1'),
        'access_token' => env('USERS_SERVICE_ACCESS_TOKEN'),
        'prodi_if_id' => env('USERS_SERVICE_PRODI_IF_ID'),          // TODO/PERLU KONFIRMASI: ID prodi Informatika di CIS
        'nim_prefix_if' => env('USERS_SERVICE_NIM_PREFIX_IF', ''),  // PERLU KONFIRMASI, mis. "11S"
        'per_page' => (int) env('USERS_SERVICE_PER_PAGE', 100),
        'maks_halaman' => (int) env('USERS_SERVICE_MAKS_HALAMAN', 200),
        'limit_dosen' => (int) env('USERS_SERVICE_LIMIT_DOSEN', 1000),
        'timeout' => (int) env('USERS_SERVICE_TIMEOUT', 15),
    ],

    // RuangAPI SINTA (https://ruangapi.id/api/research/sinta). Key hanya di .env server; dipanggil dari
    // tombol admin saja. Kosong = SINTA memakai pembacaan halaman profil (PB-31).
    'ruangapi' => [
        'key' => env('RUANGAPI_KEY'),
        'base_url' => env('RUANGAPI_SINTA_URL', 'https://api.ruangapi.id/v1/research:sinta'),
        'view' => env('RUANGAPI_SINTA_VIEW'),                         // kosong = bawaan RuangAPI
        'affiliation_id' => env('RUANGAPI_SINTA_AFFILIATION_ID', '614'),   // Institut Teknologi Del di SINTA
        'prodi' => env('RUANGAPI_SINTA_PRODI', 'Informatika'),        // departmentName harus memuat kata ini
        'timeout' => (int) env('RUANGAPI_TIMEOUT', 20),
        'jeda_massal_menit' => (int) env('RUANGAPI_JEDA_MASSAL_MENIT', 0),   // 0 = tanpa batas waktu jeda
    ],

];
