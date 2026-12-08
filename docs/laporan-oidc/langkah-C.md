# OIDC · Langkah C — Callback + migrasi jalur login

## Yang dibuat / diubah
| File | Perubahan |
|---|---|
| `database/migrations/2026_12_06_000000_jalur_login_users.php` | **baru** · `users.auth_provider` (`local`/`oidc`, default `local`), `users.oidc_sub` (unik bila diisi), CHECK `oidc ⇔ oidc_sub terisi`, indeks email → unik per `(lower(email), auth_provider)` |
| `app/Http/Controllers/Auth/OidcController.php` | `callback()` |
| `routes/web.php` | `GET /auth/openid/callback` (`login.oidc.callback`), grup `guest`, `throttle:20,1` |
| `app/Http/Controllers/Auth/LoginController.php` | **satu syarat** `'auth_provider' => 'local'` di `Auth::attempt` (disetujui, jawaban no. 2) |
| `app/Http/Controllers/Admin/DosenController.php` | `aturAksesLogin`: cari akun berdasarkan email **lokal saja** (fitur ini membuat akun kata sandi lokal) |
| `tests/Feature/OidcCallbackTest.php` | 16 test |

## Alur callback
1. Data login sementara di session **selalu dihapus** (sekali pakai).
2. `?error=` dari SDI → tolak.
3. `state` dibandingkan dengan session (`hash_equals`); tidak ada/berbeda → tolak. Umur > 10 menit → tolak.
4. Tukar `code` + `code_verifier` (redirect_uri dari session) → validasi id_token (signature, iss, aud, exp, **nonce**).
5. UserInfo (opsional) ditambahkan ke klaim tanpa menimpa klaim id_token.
6. Cari akun: `auth_provider='oidc'` + `oidc_sub` = `sub` + aktif + peran dosen. Dicocokkan lewat **sub, bukan email** → akun admin lokal tidak pernah tersentuh.
7. `session()->regenerate()` + `regenerateToken()` → `Auth::login()` (guard `web` yang sama dengan login lokal) → dashboard.

Gagal → kembali ke /login dengan pesan; akun tidak ada → **"Akun Anda tidak memiliki akses"**.
Log hanya `Login SDI gagal {jenis}`; code/verifier/token/secret tidak pernah dicatat.

## Batasan sementara (diselesaikan di Langkah D)
Callback **belum membuat/menautkan akun dosen baru** — hanya akun SDI yang sudah ada di `users` yang bisa masuk.
Untuk mencoba manual sebelum Langkah D: nilai `sub` akun dosen belum diketahui, jadi uji manual paling mudah
menunggu Langkah D. (Bila nilai `sub` sudah diketahui, akun bisa dibuat lewat `php artisan tinker`:
`App\Models\User::forceCreate(['nama'=>'...','email'=>'...@del.ac.id','password_hash'=>Str::random(40),'role_id'=>App\Models\Role::where('kode','dosen')->value('id'),'aktif'=>true,'auth_provider'=>'oidc','oidc_sub'=>'<sub>']);`)

## Cara menguji
```bash
php artisan migrate            # menjalankan migrasi baru
php artisan test --filter="OidcCallbackTest|OidcLoginMulaiTest|OidcClientTest|AuthTest|PB08"
php artisan migrate:rollback --step=1   # (opsional) uji rollback, lalu migrate lagi
```
Rollback **sengaja berhenti dengan pesan** bila sudah ada email yang dipakai akun lokal dan akun SDI sekaligus.

## Verifikasi di sandbox
- `php -l` lolos untuk semua file.
- SQL migrasi diuji di PostgreSQL 16 dengan skema V0 asli: data lama → `local`; akun SDI dengan email admin lokal **boleh**;
  lokal kembar, sub kembar, `oidc` tanpa sub, `local` dengan sub, provider asing **ditolak**; `down` mendeteksi email kembar
  lalu mengembalikan `ux_users_email` seperti semula.
- Feature test dijalankan di PC.
