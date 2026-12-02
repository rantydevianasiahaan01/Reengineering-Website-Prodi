# Website Prodi S1 Informatika — IT Del (Kelompok 8)

Website profil Program Studi S1 Informatika beserta panel admin untuk mengelola data dosen,
mahasiswa, riset, kegiatan, alumni, dan tracer study.

**Stack:** Laravel 13 (Blade) · PHP 8.4 · PostgreSQL 16/17 · CSS/JS biasa di `public/assets`

---

## 1. Prasyarat

| Perangkat | Versi | Cek |
|---|---|---|
| PHP | 8.2+ (dengan ekstensi `pdo_pgsql`) | `php -v` |
| Composer | 2.x | `composer -V` |
| PostgreSQL + pgAdmin | 16 atau 17 | buka pgAdmin |
| Git | — | `git --version` |

Di `php.ini`, pastikan baris `extension=pdo_pgsql` dan `extension=pgsql` **tidak** diawali `;`.

## 2. Menjalankan di komputer sendiri

```bash
# 1) Ambil kode
git clone <url-repo> website-prodi
cd website-prodi
composer install

# 2) Konfigurasi
cp .env.example .env          # Windows (cmd): copy .env.example .env
php artisan key:generate
```

Buka `.env`, isi **`DB_PASSWORD`** dengan kata sandi PostgreSQL kamu (bagian lain sudah benar).

```bash
# 3) Buat database kosong di pgAdmin: klik kanan Databases → Create → Database
#    Nama: prodi_informatika   (dan prodi_informatika_test untuk tes otomatis)

# 4) Pasang skema (67 tabel, view, trigger, data referensi) + akun demo
php artisan migrate --seed

# 5) (opsional) Data contoh: 3 dosen, riset, mahasiswa, kegiatan, alumni
php artisan db:seed --class=ContohDataSeeder

# 6) Supaya foto yang diunggah bisa tampil
php artisan storage:link

# 7) Jalankan
php artisan serve             # buka http://127.0.0.1:8000
```

### Akun untuk login (`/login`)

| Peran | Email | Kata sandi |
|---|---|---|
| Super Admin (akun awal dari skema) | `admin@prodi.example.ac.id` | `Admin#Prodi2026` |
| Super Admin (demo) | `superadmin@prodi.test` | `Prodi#2026` |
| Admin Prodi (demo) | `adminprodi@prodi.test` | `Prodi#2026` |
| Editor (demo) | `editor@prodi.test` | `Prodi#2026` |
| Dosen (demo) | `dosen@prodi.test` | `Prodi#2026` |

Akun demo hanya dibuat bila `APP_ENV` bukan `production`. Di production, buat akun dengan
`php artisan prodi:buat-user` dan **ganti kata sandi akun awal**.

### Memulai ulang database dari nol (development)

```bash
php artisan migrate:fresh --seed     # SEMUA DATA DIHAPUS lalu skema dipasang ulang
```

## 3. Database

- **Sumber kebenaran skema:** file SQL di `database/sql/` (sejalan dengan ERD & SRS):
  `V0__inti_akun_dosen_riset.sql` → `V1__tabel_modul.sql` → `V2__trigger_view_seed.sql`.
  Penjelasan lengkap & pemetaan ERD ada di `database/sql/BACA_DULU.md`.
- Migrasi Laravel hanya satu: `database/migrations/2026_12_01_000000_pasang_skema_prodi.php`,
  yang menjalankan ketiga file SQL itu. **Jangan** menambah `Schema::create()` untuk tabel yang sudah ada di SQL.
- Mengubah skema: ubah file SQL lalu `php artisan migrate:fresh --seed` (development).
  Bila data production sudah dipakai, buat `V3__*.sql` + migrasi baru yang menjalankannya.
- Hanya PostgreSQL (skema memakai trigger plpgsql, JSONB, partial index).

## 4. Tes otomatis

```bash
php artisan test
```

Tes memakai database `prodi_informatika_test` (dibuat kosong di pgAdmin, lihat langkah 3)
dan **mengosongkannya setiap kali dijalankan**, jadi jangan arahkan ke database utama.

## 5. Struktur penting

| Berkas | Fungsi |
|---|---|
| `config/prodi.php` | ★ Peran, hak akses per route, menu admin — satu-satunya sumber |
| `app/Http/Middleware/EnforceAccess.php` | Proteksi admin: belum login → `/login`, tidak berhak → 403, route tak terdaftar → 403 |
| `app/Http/Controllers/Auth/LoginController.php` | Login, logout, kunci 15 menit setelah 5 gagal, anti open-redirect |
| `app/Http/Controllers/Admin/HalamanController.php` | Semua halaman admin membaca database |
| `app/Http/Controllers/Admin/DosenController.php` | Tambah, ubah, hapus dosen |
| `app/Http/Controllers/PublikController.php` | Halaman publik dari database (dosen, profil dosen) |
| `resources/views/layouts/*`, `partials/*` | Komponen tunggal: header, footer, sidebar, tampilan kosong |
| `database/sql/*` | Skema, seed contoh, query acuan per PB |

## 6. Peran & hak akses

| Peran | Akses |
|---|---|
| Super Admin | Semua modul + Pengguna & Hak Akses + Pengaturan Situs |
| Admin Prodi | Semua modul data prodi (profil, dosen, mahasiswa, riset, kegiatan, alumni) |
| Editor | Dashboard, Kegiatan, Berita & Pengumuman |
| Dosen | Dashboard, Data Dosen (lihat), Riset |
| Reviewer, Mahasiswa | Belum punya panel admin (login ditolak dengan pesan) |

Menambah halaman admin: tambah route bernama `admin.xxx` di `routes/web.php`, lalu daftarkan
perannya di `config/prodi.php` → `access` (dan `admin_menu` bila perlu muncul di menu).
Route admin yang tidak terdaftar otomatis ditolak (403).
