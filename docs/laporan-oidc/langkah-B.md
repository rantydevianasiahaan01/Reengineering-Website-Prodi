# OIDC · Langkah B — Route mulai login dosen

## Yang dibuat / diubah
| File | Perubahan |
|---|---|
| `app/Http/Controllers/Auth/OidcController.php` | **baru** · `mulai()`: buat state, nonce, verifier (PKCE S256) → simpan di session `oidc.login` → 302 ke `/authorize` SDI |
| `routes/web.php` | `GET /auth/openid/redirect` (`login.oidc`) di grup `guest` (otomatis grup `web`), `throttle:20,1` |
| `app/Http/Middleware/HandleInertiaRequests.php` | `url.login_oidc` (null bila `.env` belum diisi) dan `flash.oidc_galat` |
| `resources/js/Pages/Auth/Login.jsx` | tombol **"Masuk sebagai Dosen (Akun SDI)"** di bawah form + kotak pesan galat SDI |
| `tests/Feature/OidcLoginMulaiTest.php` | 8 test |

`LoginController` (login lokal admin) **tidak disentuh**. Form email + kata sandi tetap sama.

## Perilaku
- Session `oidc.login` = `state, nonce, verifier, redirect_uri, dibuat` — ditulis **sebelum** redirect. Verifier tidak pernah ke browser.
- Klik tombol lagi = data login lama ditimpa (state lama otomatis tidak berlaku).
- `.env` belum diisi → tombol disembunyikan; bila URL dibuka langsung → kembali ke /login dengan pesan.
- SDI tidak bisa dihubungi → kembali ke /login: "Server login SDI sedang tidak dapat dihubungi…".
- Pengguna yang sudah login → diarahkan ke dashboard (middleware `guest`).
- Tidak ada log yang ditulis.

## Catatan
Callback `/auth/openid/callback` **belum ada** (Langkah C). Jika tombol dicoba sekarang dengan `.env` asli,
setelah login di SDI browser akan kembali ke alamat itu dan mendapat 404 — ini wajar sampai Langkah C.

## Cara menguji
```bash
php artisan test --filter="OidcLoginMulaiTest|OidcClientTest|AuthTest"
```
Manual: isi `OIDC_*` di `.env` → `php artisan config:clear` → buka `/login` → tombol tampil → klik → halaman login SDI terbuka.

## Verifikasi di sandbox
`php -l` lolos; `Login.jsx` dirender (SSR + Playwright) di 1280 px & 375 px tanpa scroll horizontal;
tanpa konfigurasi, tombol & pesan tidak dirender. Feature test dijalankan di PC (sandbox tanpa Laravel).
