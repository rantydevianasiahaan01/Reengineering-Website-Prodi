# OIDC · Langkah A — OidcClient (login dosen via SDI)

## Yang dibuat
| File | Isi |
|---|---|
| `app/Services/Oidc/OidcClient.php` | Discovery (`Cache::remember`, issuer dicek sama persis), URL authorize + PKCE S256, tukar code (tanpa retry, code sekali pakai), UserInfo opsional (envelope fleksibel, `sub` harus sama), JWKS ter-cache + ambil ulang sekali bila `kid` baru |
| `app/Services/Oidc/ValidatorIdToken.php` | Validasi id_token tanpa HTTP: signature JWKS (RS256/384/512 saja; `none` & HS* ditolak), `iss`, `aud` (+`azp`), `exp` wajib, `nonce` (hash_equals), `sub` wajib |
| `app/Services/Oidc/Pkce.php` | state/nonce/verifier acak (base64url) & `code_challenge` S256 |
| `app/Services/Oidc/GalatOidc.php` | Galat dengan pesan aman (tanpa code, verifier, token, secret) |
| `config/services.php` | kunci `sdi` (semua dari `.env`) |
| `.env.example` | placeholder `OIDC_*` (tanpa nilai rahasia) + catatan `SESSION_SECURE_COOKIE` |
| `tests/Feature/OidcClientTest.php` | 18 test, semua HTTP dipalsukan dengan `Http::fake` |

Belum ada route, migrasi, atau perubahan login lokal (itu Langkah B–D).

## Library
`firebase/php-jwt` **^7.2** (diuji dengan v7.2.2). Jalankan di PC:

```bash
composer require firebase/php-jwt:^7.2
```

Commit `composer.json` dan `composer.lock` hasil perintah itu.

## Konfigurasi `.env` (nilai asli hanya di `.env`, jangan di-commit)
```
OIDC_ISSUER=https://sdi.del.ac.id/api/openId
OIDC_CLIENT_ID=<client id S1IF>
OIDC_CLIENT_SECRET=<secret BARU setelah di-regenerate>
OIDC_REDIRECT_URI=http://localhost:8000/auth/openid/callback   # harus sama persis dengan yang terdaftar di SDI
OIDC_SCOPE="openid email profile groups"
OIDC_CLIENT_AUTH=post
```

## Cara menguji
```bash
composer require firebase/php-jwt:^7.2
php artisan config:clear
php artisan test --filter=OidcClientTest
```

## Hasil verifikasi di sandbox
- `php -l` lolos untuk semua file.
- `Pkce` + `ValidatorIdToken` diuji mandiri dengan source asli php-jwt v7.2.2: **28/28 lolos**
  (token valid, nonce/iss/aud/exp salah, tanda tangan kunci lain, HS256, `alg: none`, payload diubah, kid baru, leeway).
- JWKS asli SDI: 1 kunci RSA, `kid=login-openid`, `alg=RS256`, `use=sig` → cocok dengan validator.
- Test Laravel (`OidcClientTest`) belum bisa dijalankan di sandbox (tidak ada akses Packagist) → jalankan di PC.

## Perlu konfirmasi
- Belum ada contoh klaim asli (`groups` dsb.). Langkah A tidak bergantung pada isi klaim; pemetaan peran ada di Langkah D.
