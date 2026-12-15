# Tambahan · Daftar Mitra Kerja Sama

## Kondisi sebelumnya
- Belum ada tabel, halaman admin, maupun halaman publik untuk Mitra.
- Satu-satunya tampilan adalah panel "Kerja Sama & Mitra Industri" di Beranda, yang hanya berisi 6 kotak kosong bertuliskan "[Logo mitra]" (statis di `Publik/Index.jsx`).

## Yang dibuat
| Bagian | Isi |
|---|---|
| Database | Tabel `mitra` (migrasi `2026_12_15_000001_tabel_mitra.php`): kategori (`industri`, `perguruan_tinggi`, `riset`), nama, bentuk kerja sama, tautan (opsional, wajib http/https), logo (opsional), urutan, tampil. Nama tidak boleh ganda dalam satu kategori (tidak peka huruf besar/kecil). |
| Data awal | 10 mitra dari prodi langsung diisi oleh migrasi (4 industri, 4 perguruan tinggi, 2 lembaga riset). Aman dijalankan ulang, tidak menggandakan data. |
| Admin | Menu **Berita, Pengumuman & Mitra** → tab **Mitra**: daftar, tambah, ubah, sembunyikan, hapus, unggah/hapus logo. Hak akses sama dengan berita: super admin, admin, editor. Dosen dan mahasiswa ditolak (403). |
| Publik – Profil | Bagian baru `#mitra` (ada di navigasi jangkar halaman Profil): kartu dikelompokkan per 3 kategori, grid responsif (3 kolom desktop, 1 kolom HP). Mitra tanpa logo memakai inisial. |
| Publik – Beranda | Kotak "[Logo mitra]" diganti 6 mitra nyata (bergiliran antar kategori) + tautan "Semua mitra →" ke Profil #mitra. |

## Logo mitra (tambahan)
- 6 logo dari prodi disimpan di `public/assets/img/mitra/` (dirapikan: dipotong tepinya, maks. 480×200 px).
- Migrasi `2026_12_15_000002_mitra_logo_bawaan.php` menambah kolom `logo_statis` dan mengisinya untuk Telkomsel (memakai logo Telkom Indonesia), Air Asia Academy, STEI ITB, UGM, BRIN, dan Poltek SSN.
- Logo yang diunggah admin tetap didahulukan. Centang "Hapus logo saat ini" juga melepas logo bawaan.
- Bank Mandiri, IAKN Tarutung, dan dua entri "lainnya/konsorsium" belum punya logo, jadi masih memakai inisial.

## Berkas berubah
- `database/migrations/2026_12_15_000001_tabel_mitra.php` (baru)
- `database/migrations/2026_12_15_000002_mitra_logo_bawaan.php` (baru)
- `public/assets/img/mitra/*.png` (6 logo, baru)
- `app/Support/Mitra.php` (baru)
- `app/Http/Controllers/Admin/KontenController.php`
- `app/Http/Controllers/InformasiController.php`, `app/Http/Controllers/PublikController.php`
- `routes/web.php`, `config/prodi.php`
- `resources/js/Pages/Admin/Konten/Index.jsx`, `resources/js/Pages/Publik/Profil.jsx`, `resources/js/Pages/Publik/Index.jsx`
- `resources/css/publik-tambahan.css`, `resources/css/tema-gelap.css`
- `tests/Feature/MitraTest.php` (baru, 6 tes)

## Cara memasang
```
tar -xf mitra.zip -C .
php artisan migrate
php artisan optimize:clear
npm run build
php artisan test --filter=MitraTest
```

## Verifikasi
- Migrasi: up, up ulang (tanpa duplikat), trigger `updated_at`, down — lulus di PostgreSQL.
- Kueri admin & publik dijalankan di PostgreSQL — urutan per kategori benar.
- Render halaman Profil (1280 px & 375 px), panel Beranda, dan tab admin Mitra — tanpa scroll horizontal.
- `MitraTest` belum dijalankan di Laravel (perlu dijalankan di laptop).
