# OIDC · Langkah E — Middleware peran & halaman Pengguna & Hak Akses

## Yang dibuat / diubah
| File | Perubahan |
|---|---|
| `app/Http/Controllers/Admin/PenggunaController.php` | **baru** · daftar admin, tambah admin (akun lokal + kata sandi sementara), cabut/aktifkan |
| `resources/js/Pages/Admin/Pengguna/Index.jsx` | **baru** · tabel admin, dialog konfirmasi, formulir tambah |
| `routes/web.php` | `/admin/pengguna` (GET, POST), `/admin/pengguna/{id}/status` (POST) |
| `config/prodi.php` | akses 3 route di atas **hanya super_admin**; menu "Pengaturan › Pengguna & Hak Akses" menggantikan placeholder "segera" |
| `app/Http/Middleware/HandleInertiaRequests.php` | `auth.user` ditambah `auth_provider` saja (tetap tanpa email, id, sub, token) |
| `tests/Feature/AuthTest.php` | URL placeholder `/admin/segera/pengguna` → `/admin/pengguna` (aturan akses sama) |
| `tests/Feature/OidcKelolaAdminTest.php` | 15 test |

## Aturan
- **Hanya super_admin** yang bisa membuka halaman, menambah, dan mencabut admin (403 untuk admin, editor, reviewer, dosen lokal & SDI).
- Admin baru = **akun lokal** berperan `admin`; kata sandi sementara ditampilkan **sekali** di halaman. Admin tidak pernah dibuat lewat SDI.
- Email ditolak bila sudah dipakai **akun lokal** lain; email yang sama dengan akun SDI boleh (akun terpisah).
- Cabut = nonaktifkan (tidak dihapus) + hapus token "ingat saya"; sesi admin itu langsung berakhir di permintaan berikutnya. Bisa diaktifkan lagi.
- super_admin (termasuk diri sendiri) tidak bisa dicabut dari halaman ini; akun dosen/SDI tidak dikelola di sini.
- Semua aksi dicatat di `log_aktivitas`.

## Middleware peran
Tidak ada middleware baru: `EnforceAccess` membaca `users.role_id` dari guard `web` yang sama untuk kedua jalur login.
Test membuktikan dosen lokal dan dosen SDI mendapat hak akses **identik**, dan akun SDI yang dinonaktifkan langsung keluar.

## sinta_id / scopus_id
Form sudah ada sejak sebelumnya (tidak dibuat ulang): admin di **Data Dosen**, dosen sendiri di **Profil Saya**
(validasi angka, ≤ 20 digit). Dosen yang masuk lewat SDI dan sudah tertaut ke tabel dosen bisa mengisinya di Profil Saya.

## Cara menguji
```bash
php artisan test --filter="OidcKelolaAdminTest|AuthTest"
```
Manual: login super admin → menu **Pengaturan › Pengguna & Hak Akses**.

## Verifikasi di sandbox
`php -l` lolos; halaman dirender (SSR + Playwright) di 1280 px & 375 px tanpa scroll horizontal. Feature test dijalankan di PC.
