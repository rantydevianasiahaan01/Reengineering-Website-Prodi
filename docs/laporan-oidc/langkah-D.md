# OIDC · Langkah D — Pemeriksaan peran (siapa boleh masuk lewat SDI)

## Yang dibuat / diubah
| File | Perubahan |
|---|---|
| `app/Services/Oidc/PemeriksaPeran.php` | **baru** · aturan akses jalur SDI |
| `app/Http/Controllers/Auth/OidcController.php` | callback memakai `PemeriksaPeran` (menggantikan pencarian sementara Langkah C) |
| `config/services.php`, `.env.example` | `OIDC_DOSEN_GROUPS`, `OIDC_LOG_KLAIM` |
| `tests/Feature/OidcPemeriksaPeranTest.php` | 15 test |

## Aturan (deny by default, dicek ulang SETIAP login)
1. **Dosen** = grup SDI cocok dengan `OIDC_DOSEN_GROUPS` (tidak peka huruf besar/kecil), **atau**
   email (bila tidak `email_verified=false`) ada di tabel `dosen` yang **aktif**.
2. Selain itu (mahasiswa, staf, alumni, tanpa grup) → **"Akun Anda tidak memiliki akses"**, tidak ada akun yang dibuat.
3. Jalur SDI **hanya** memberi peran `dosen`. admin/super_admin hanya dari akun lokal.
4. Akun dicari lewat `oidc_sub`. Akun lokal (admin maupun dosen testing) dengan email sama **tidak dibaca/diubah/digabung**;
   akun SDI dibuat terpisah (jawaban no. 7).
5. Akun SDI lama ditolak bila: dinonaktifkan, perannya bukan dosen lagi, atau tidak lagi memenuhi aturan 1.
6. Akun baru ditautkan ke baris `dosen` dengan email sama yang **belum** punya akun (jawaban no. 6).
   Baris dosen yang sudah tertaut ke akun lokal (testing) **tidak diambil alih**.
7. Akun SDI lain (sub berbeda) dengan email sama → ditolak (konflik), dicatat `konflik_akun` saja.
8. Baris `dosen` **tidak pernah dibuat** dari SDI (NIDN wajib, tidak ada di klaim).

## Grup dosen — PERLU KONFIRMASI
Nama grup asli SDI belum diketahui. Selama `OIDC_DOSEN_GROUPS` kosong, dosen hanya dikenali dari **email di tabel dosen**
(pastikan kolom email dosen di panel admin terisi dengan email SDI mereka).

Untuk mengetahui isi klaim `groups`:
1. `.env`: `OIDC_LOG_KLAIM=true` → `php artisan config:clear`
2. Login lewat tombol SDI (akun dosen dan, bila ada, akun mahasiswa).
3. Lihat `storage/logs/laravel.log` baris `Klaim SDI (OIDC_LOG_KLAIM)` — hanya nama klaim dan nama grup
   (tanpa token, code, sub, atau email).
4. Isi `OIDC_DOSEN_GROUPS=<nama grup dosen>`, kembalikan `OIDC_LOG_KLAIM=false`.

## Cara menguji
```bash
php artisan test --filter="Oidc|AuthTest|PB08"
```

## Verifikasi di sandbox
`php -l` lolos. Feature test dijalankan di PC.
