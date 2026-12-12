# SQA Final Remediation & Verification Report — Website Program Studi S1 Informatika IT Del

**Tanggal Laporan:** 2026-12-12  
**Dokumen Sumber Acuan:** `Test_Case_Website_Prodi_S1_Informatika_(Kel._8)_-_Updated_2026-12-11.xlsx` (Sheet `Test Case`)  
**Ruang Lingkup:** 55 Kasus Uji Target (**45 `Fail` + 10 `Blocked`** lintas Modul `M01` – `M15`)  
**Hasil Verifikasi Akhir:** **55 Pass, 0 Fail, 0 Blocked (100% Target Lulus)**  
**Lingkungan Uji:**
- Aplikasi: Laravel + Inertia React (`npm.cmd run build` — Vite `654 modules transformed`)
- Basis Data Uji: PostgreSQL lokal `prodi_informatika_test` (`127.0.0.1:5432`, dimigrasi ulang dengan `2026_12_11_000000_perbaikan_sqa.php` & di-*seed* bersih via `Database\Seeders\SqaPlaywrightSeeder`; `.env` produksi/Neon tidak diubah — `git diff -- .env` kosong)
- Runner E2E: Playwright (`@playwright/test` `1.66.0` / Chromium `chromium-1259`), `tests-e2e/mock-server.mjs` (`127.0.0.1:18100`), dan multi-worker pool `tests-e2e/php-pool.mjs` (`127.0.0.1:18000` dengan `SESSION_IDLE_SECONDS=0` dan `127.0.0.1:18002` dengan `SESSION_IDLE_SECONDS=3`)

---

## 1. Ringkasan Eksekutif & Rekap Modul (`M01` – `M15`)

Investigasi dan perbaikan difokuskan secara eksklusif pada **55 kasus uji** yang berstatus **`Fail` (45 TC)** dan **`Blocked` (10 TC)** dari lampiran Excel `Test_Case_Website_Prodi_S1_Informatika_(Kel._8)_-_Updated_2026-12-11.xlsx`. Seluruh akar masalah — mulai dari celah fitur prototipe, kesalahan query SQL/PostgreSQL, validasi form, integrasi eksternal yang sebelumnya tidak memiliki mock lokal, hingga kendala sinkronisasi & runner Playwright pada Windows — telah diperbaiki dan diverifikasi ulang tanpa `test.skip`, tanpa penghapusan assertion, dan tanpa manipulasi kondisi lulus.

### 1.1 Rekap Status Target per Modul (`M01` – `M15`)

| Modul | Nama Modul | Target `Fail` | Target `Blocked` | Total Target | Hasil Akhir (`Pass`) | `Fail` / `Blocked` Tersisa | Persentase Selesai |
|---|---|---:|---:|---:|---:|---:|---:|
| **M01** | Beranda & Akses Publik | 3 | 2 | 5 | **5** | 0 | **100%** |
| **M02** | Profil Prodi (Admin) | 3 | 0 | 3 | **3** | 0 | **100%** |
| **M03** | Dosen (Admin) | 5 | 3 | 8 | **8** | 0 | **100%** |
| **M04** | Mahasiswa (Admin) | 6 | 0 | 6 | **6** | 0 | **100%** |
| **M05** | Riset & Publikasi (Admin) | 1 | 2 | 3 | **3** | 0 | **100%** |
| **M06** | Kegiatan (Admin) | 2 | 0 | 2 | **2** | 0 | **100%** |
| **M07** | Alumni & Tracer Study (Admin) | 7 | 0 | 7 | **7** | 0 | **100%** |
| **M08** | Dashboard Admin, Auth & OIDC | 2 | 3 | 5 | **5** | 0 | **100%** |
| **M10** | Dosen Publik | 1 | 0 | 1 | **1** | 0 | **100%** |
| **M11** | Detail & Profil Mandiri Dosen | 6 | 0 | 6 | **6** | 0 | **100%** |
| **M13** | Riset Publik | 2 | 0 | 2 | **2** | 0 | **100%** |
| **M14** | Kegiatan Publik | 2 | 0 | 2 | **2** | 0 | **100%** |
| **M15** | Alumni & Tracer Publik | 5 | 0 | 5 | **5** | 0 | **100%** |
| **Total** | **Seluruh Target (`M01`–`M15`)** | **45** | **10** | **55** | **55** | **0** | **100%** |

> **Catatan Lingkungan, Build & Pemulihan DB Uji:**
> - Sebelum eksekusi penuh terakhir, bundel frontend dikompilasi ulang via `npm.cmd run build` (`654 modules transformed`), dan basis data uji lokal `prodi_informatika_test` dibangun bersih via `php artisan migrate:fresh --seed --force` serta `php artisan db:seed --class=SqaPlaywrightSeeder --force`.
> - Seluruh konfigurasi uji (DB lokal PostgreSQL, OIDC SDI, CIS, SIAKAD, RuangAPI SINTA, Scopus, dan `SESSION_IDLE_SECONDS`) disuntikkan lewat `env` pada `playwright.config.mjs` dan `tests-e2e/helpers.mjs`, sehingga `.env` utama tidak tersentuh (`git diff -- .env` kosong).

---

## 2. Rincian Eksekusi Playwright (`2026-12-12`)

Verifikasi akhir dijalankan dalam satu eksekusi berurutan mencakup tepat **55 skenario uji target** menggunakan perintah:

```powershell
npx.cmd playwright test --reporter=list
```

- **Total Skenario Dijalankan:** `55 tests` (dalam `12` file spec, `1 worker`)
- **Hasil Akhir:** **`55 passed`** | **`0 failed`** | **`0 skipped`** (exit code `0`)
- **Total Durasi Eksekusi:** **`15m 52s`** (`15.8m`)

### 2.1 Rincian per File Spec Playwright

| File Spec (`tests-e2e/`) | Modul | Daftar Test Case | Jumlah TC | Status | Total Durasi Kasus Uji |
|---|---|---|---:|---|---:|
| `m01-beranda.spec.mjs` | M01 | `TC-M01-08`, `09`, `10`, `12`, `15` | 5 | **5 Pass** | 49.8s |
| `m02-profil-admin.spec.mjs` | M02 | `TC-M02-02`, `03`, `08` | 3 | **3 Pass** | 74.8s |
| `m03-dosen-admin.spec.mjs` | M03 | `TC-M03-04`, `07`, `08`, `09`, `10`, `13`, `15`, `16` | 8 | **8 Pass** | 127.0s |
| `m04-mahasiswa-admin.spec.mjs` | M04 | `TC-M04-04`, `05`, `07`, `08`, `15`, `17` | 6 | **6 Pass** | 131.9s |
| `m05-riset-admin.spec.mjs` | M05 | `TC-M05-10`, `11`, `13` | 3 | **3 Pass** | 57.9s |
| `m06-kegiatan-admin.spec.mjs` | M06 | `TC-M06-02`, `08` | 2 | **2 Pass** | 43.2s |
| `m07-alumni-admin.spec.mjs` | M07 | `TC-M07-02`, `04`, `05`, `06`, `07`, `12`, `13` | 7 | **7 Pass** | 147.6s |
| `m08-auth-admin.spec.mjs` | M08 | `TC-M08-07`, `10`, `19`, `20`, `21` | 5 | **5 Pass** | 67.7s |
| `m10-11-dosen-publik.spec.mjs` | M10 & M11 | `TC-M10-08`, `TC-M11-01`, `02`, `03`, `04`, `06`, `09` | 7 | **7 Pass** | 168.6s |
| `m13-riset-publik.spec.mjs` | M13 | `TC-M13-02`, `03` | 2 | **2 Pass** | 8.5s |
| `m14-kegiatan-publik.spec.mjs` | M14 | `TC-M14-01`, `15` | 2 | **2 Pass** | 14.7s |
| `m15-alumni-publik.spec.mjs` | M15 | `TC-M15-05`, `06`, `07`, `08`, `11` | 5 | **5 Pass** | 48.3s |
| **Total** | **12 File Spec** | **M01 – M15 Target Suite** | **55** | **55 Pass** | **15m 52s** |

### 2.2 Infrastruktur Pengujian & Inventaris Perubahan File

- **Infrastruktur E2E & Mock Eksternal:**
  - `playwright.config.mjs`: Konfigurasi 3 `webServer` terisolasi (`mock-server` `:18100`, `php-pool` utama `:18000`, dan `php-pool` idle-timeout `:18002` dengan `SESSION_IDLE_SECONDS=3`).
  - `tests-e2e/mock-server.mjs`: Mock lokal terprogram untuk OIDC SDI (penandatanganan JWT RS256 memakai `tests/Fixtures/oidc/kunci-uji-1.pem`), RuangAPI SINTA (`author-6891719.json`), HTML SINTA legacy, Scopus API, serta endpoint CIS `/users` & `/users/mahasiswa`, lengkap dengan endpoint `/__mock/mode` untuk skenario sukses maupun gagal/timeout.
  - `tests-e2e/php-pool.mjs`: Reverse proxy pool multi-worker `php -S` pada Windows (4 worker di `:18000` dan 2 worker di `:18002`) yang menyajikan aset statis `public/` langsung dari disk serta meneruskan request PHP dengan `Connection: close` dan penanganan *timeout*/abort agar bebas dari *socket contention* HTTP/1.1 Keep-Alive.
  - `tests-e2e/helpers.mjs`: Helper utilitas database (`pgScalar`), fixture upload PDF/CSV, helper login/logout, dan kontrol mock.
- **Inventaris File Aplikasi & Pengujian Terdampak (`git status`):**
  - `40` file terlacak diperbarui (`app/Http/Controllers/Admin/*`, `Auth/*`, `InformasiController.php`, `PublikController.php`, `EnforceAccess.php`, `HandleInertiaRequests.php`, `SinkronAkademik.php`, `config/prodi.php`, `routes/web.php`, komponen & halaman React `resources/js/*`, `tests/Feature/PB08ProfilSayaTest.php`).
  - `7` file aplikasi/migrasi/seeder baru: `app/Http/Controllers/Admin/AlumniController.php`, `app/Mail/KonfirmasiPendaftaranKegiatanMail.php`, `app/Mail/UndanganTracerMail.php`, `database/migrations/2026_12_11_000000_perbaikan_sqa.php`, `database/seeders/SqaPlaywrightSeeder.php`, `resources/js/Pages/Admin/MahasiswaBimbingan.jsx`, dan `resources/js/Pages/Publik/SurveiPengguna.jsx`, ditambah suite `tests-e2e/`.

---

## 3. Akar Masalah Defect Prioritas & Perbaikan Teknis Lintas Modul

1. **M01 Beranda, Layanan & Pengaturan Bahasa (`TC-M01-08, 09, 10, 12, 15`)**
   - *Akar Masalah:* `InformasiController::dataBeranda()` sebelumnya me-select kolom `nama` yang tidak ada di view `v_dosen_publik`; dokumen mutu publik/internal belum terhubung dengan fixture PDF valid dan tautan unduh di `/layanan#unduhan`; pengalihan bahasa ID/EN, teks bagian Dosen Unggulan, dan perilaku tautan tab baru Daftar PMB belum memenuhi ekspektasi uji.
   - *Perbaikan:* Memperbaiki query `dataBeranda()` agar melakukan `JOIN dosen d ON d.id = v.id`, melengkapi komponen/route publik (`PublikController.php`, `resources/js/Pages/Publik/Index.jsx`, `Layanan.jsx`) serta fixture dokumen mutu publik & privat di `SqaPlaywrightSeeder.php`.

2. **M02 Profil Prodi, SK VMTS & Pengingat Akreditasi (`TC-M02-02, 03, 08`)**
   - *Akar Masalah:* Tautan unduh SK VMTS tidak tampil; indikator jadwal pengingat akreditasi (`6 bulan sebelum kedaluwarsa`) tidak muncul di `/admin/profil` maupun `/admin`; tombol `Batal` tidak tersedia di halaman edit VMTS; validasi butir `misi` kosong pada `ProfilController.php` sebelumnya dijalankan terpisah dan menimpa pesan error `visi`. Pada sisi skrip E2E, `TC-M02-02`/`03` sempat menunggu `.alert-ok` yang sudah dirender statis di pratinjau `#akreditasi` (`Profil.jsx`) alih-alih toast `.ntf-judul`.
   - *Perbaikan:* Memindahkan validasi `misi` ke dalam closure `$request->validate()` di `ProfilController.php`, menambahkan tautan unduh SK VMTS, pratinjau & banner jadwal pengingat akreditasi (`Dashboard.jsx` & `Profil.jsx`), tombol `Batal` pada form VMTS, serta menyesuaikan assertion toast di `tests-e2e/m02-profil-admin.spec.mjs`.

3. **M03 Dosen, Validasi Duplikat, Impor CSV & CIS/SINTA (`TC-M03-04, 07, 08, 09, 10, 13, 15, 16`)**
   - *Akar Masalah:* Di `DosenController.php`, pesan validasi `'email'` menimpa pesan duplikat email dari closure; impor dosen memakai `pluck('id', DB::raw('lower(kode)'))` yang menimbulkan `Undefined property: stdClass::$lower(kode)` di PostgreSQL; halaman `/admin/dosen` belum memiliki filter Jafung/Status di `.table-toolbar`, formulir impor CSV/Excel dosen, dan pemicu sinkronisasi CIS/SINTA yang dapat diuji secara lokal.
   - *Perbaikan:* Mengganti kunci pesan `'email'` menjadi `'email.email'`, mengubah lookup `kelompok_keahlian` ke `->get(['id', 'kode'])->mapWithKeys(...)`, menambahkan filter tabel, endpoint + UI impor dosen, sinkronisasi CIS/SINTA di `DosenAdmin` (`resources/js/Pages/Admin/Dosen/Index.jsx`), dan mock endpoint di `mock-server.mjs`.

4. **M04 Mahasiswa, Impor CSV tanpa Email, SIAKAD & Bimbingan Dosen (`TC-M04-04, 05, 07, 08, 15, 17`)**
   - *Akar Masalah:* Validasi impor CSV mahasiswa menolak file valid karena mewajibkan kolom `email`; query lookup kode prodi di `MahasiswaController.php` menggunakan `pluck('id', DB::raw('lower(kode)'))`; query daftar mahasiswa di `HalamanController.php` kehilangan urutan `ORDER BY m.angkatan DESC, m.nama`; tombol `Sinkron SIAKAD` hanya `#`; dan peran `dosen` belum memiliki akses & halaman daftar mahasiswa bimbingannya.
   - *Perbaikan:* Mengubah kolom `email` impor menjadi opsional, memakai `mapWithKeys` untuk mapping prodi, memulihkan `ORDER BY m.angkatan DESC, m.nama`, mengimplementasikan `SinkronAkademik.php` + UI SIAKAD untuk sukses & kegagalan koneksi, serta menambah rute, hak akses di `config/prodi.php`/`Sidebar.jsx`, dan halaman `resources/js/Pages/Admin/MahasiswaBimbingan.jsx`.

5. **M05 Riset & Sinkronisasi SINTA/Scopus (`TC-M05-10, 11, 13`)**
   - *Akar Masalah:* Tab Riset/Publikasi belum memiliki ekspor rekap riset terverifikasi untuk akreditasi dan tombol `Sinkronkan` dari tab Publikasi (`Riset/Index.jsx`) mengarahkan balik ke `/admin/sinkronisasi` alih-alih tetap di `/admin/riset?tab=publikasi`.
   - *Perbaikan:* Menambahkan endpoint & tombol ekspor rekap riset terverifikasi di `RisetController.php`, serta mengirim parameter `kembali: 'riset'` dan validasi `Rule::in(['riset', 'dosen', 'sinkronisasi'])` pada `SinkronisasiController.php`.

6. **M06 Kegiatan Prodi Admin (`TC-M06-02, 08`)**
   - *Akar Masalah:* Kegiatan berstatus `terbit` dengan `tampil_beranda` tidak muncul di bagian `#agenda-beranda` beranda; form kegiatan selalu menampilkan satu input gabungan `Lokasi / tautan` alih-alih kolom dinamis sesuai mode `daring`/`luring`/`hibrida`. Di E2E `TC-M06-02`, menunggu `.ntf-judul` yang masih tersisa (*stale toast*) memicu race dengan `page.goto('/')`.
   - *Perbaikan:* Memastikan filter `tampil_beranda` pada data beranda, menambahkan kolom dinamis lokasi & tautan sesuai mode pada `Kegiatan/Index.jsx`, dan di `m06-kegiatan-admin.spec.mjs` menunggu transisi tombol `Ajukan review` -> `Terbitkan` hingga status baris menjadi `Terbit`.

7. **M07 & M15 Alumni, Kelulusan, Tracer Study & Survei Pengguna (`TC-M07-02..13`, `TC-M15-05..11`)**
   - *Akar Masalah:* Memperbarui status lulus mahasiswa menimpa/mengabaikan pembaruan data alumni (`ipk_akhir`); halaman `/admin/alumni` belum memiliki impor CSV kelulusan & impor Excel/CSV BPK tracer; formulir `#form-data` dan `#form-keg` masih prototipe (`alert('Prototipe...')`); tombol `Kirim undangan tracer` masih placeholder `<a href="#">`; tracer publik tidak mendukung pembaruan jawaban pada periode sama; rute `/alumni/survei-pengguna` HTTP 404; serta rekap kepuasan pengguna, jenis instansi, cerita alumni, dan kegiatan alumni di `/alumni` masih kosong.
   - *Perbaikan:* Membangun `Admin\AlumniController.php`, melengkapi `Admin\TracerController.php`, `UndanganTracerMail.php`, memperbaiki `FormDataAlumni::kirim()` (`form.transform(...)` sebelum `form.post(...)`) serta memakai `<input type="file">` native pada `#impor-kelulusan` dan `#impor-tracer` di `Admin/Alumni/Index.jsx`, membuat `Publik/SurveiPengguna.jsx`, memperbarui `PublikController.php`, `Publik/Alumni.jsx`, dan `Publik/Tracer.jsx`.

8. **M08 Auth, Logout Anti-Back, Idle Timeout & OIDC (`TC-M08-07, 10, 19, 20, 21`)**
   - *Akar Masalah:* Akun nonaktif mendapat pesan generik bukan pesan khusus akun tidak aktif; logout tidak mencegah tombol *Back* menampilkan cache dashboard SPA / header `Cache-Control: no-store`; `SESSION_LIFETIME` konstan 120 menit memblokir uji idle timeout; dan `OIDC_ISSUER` live ke SDI tidak dapat diuji di localhost.
   - *Perbaikan:* Menambahkan pesan eksplisit status nonaktif di `LoginController.php` / `Login.jsx`, header `no-store` serta penanganan logout SPA, dukungan `SESSION_IDLE_SECONDS` pada middleware sesi & server uji port `:18002`, serta integrasi mock IdP OIDC SDI di `mock-server.mjs`.

9. **M10–M11 Direktori & Profil Mandiri Dosen, M13 Riset Publik, M14 Kegiatan Publik (`TC-M10-08`, `TC-M11-01..09`, `TC-M13-02, 03`, `TC-M14-01, 15`)**
   - *Akar Masalah:* Statistik `/dosen` hanya menghitung `v_dosen_publik` (mengabaikan dosen aktif dengan `tampil_publik=false`); edit di `/admin/profil-saya` langsung menimpa profil utama tanpa validasi kolom wajib maupun alur pengajuan/persetujuan/penolakan admin (`ProfilSayaController.php`); halaman `/dosen/{id}` menyembunyikan metrik riset saat bernilai `0` dan belum menampilkan Kontak Prodi; `/riset` belum menampilkan abstrak riset dan total dana hibah terverifikasi; pendaftaran kegiatan publik tidak mengirim email konfirmasi; dan galeri dokumentasi kegiatan belum memiliki lightbox/dialog pratinjau.
   - *Perbaikan:* Memperbarui query statistik dosen aktif di `/dosen`, membangun alur pengajuan & verifikasi perubahan profil mandiri dosen + validasi wajib (`ProfilSayaController.php`, `ProfilSaya.jsx`, `Dosen/Index.jsx`, migrasi `2026_12_11_000000_perbaikan_sqa.php`), menampilkan default `0` metrik riset & Kontak Prodi di `Publik/Dosen/Profil.jsx`, menambahkan abstrak dan dana hibah di `Publik/Riset.jsx`, membuat `KonfirmasiPendaftaranKegiatanMail.php`, serta menambahkan lightbox/modal galeri di `Publik/Kegiatan/Index.jsx`.

10. **Stabilitas Eksekusi E2E Windows (`php-pool.mjs`)**
    - *Akar Masalah:* `php artisan serve` (`php -S`) bawaan Windows bersifat *single-threaded* dan sempat memblokir soket HTTP/1.1 Keep-Alive saat perpindahan sesi/konteks (`TC-M11-03`, `TC-M11-06`, `TC-M08-10`).
    - *Perbaikan:* Menggunakan `tests-e2e/php-pool.mjs` (*stateless round-robin* multi-worker `php -S` dengan penyajian file statis `public/` langsung, `Connection: close`, serta penanganan timeout/abort yang bersih).

---

## 4. Daftar Lengkap 45 Kasus Uji (Sebelumnya `Fail`) & 10 Kasus Uji (Sebelumnya `Blocked`)

### 4.1 Daftar Lengkap 45 Kasus Uji (Sebelumnya `Fail` → `Pass`)

| ID | Modul | Prioritas | Skenario | Status (Awal → Akhir) | Temuan Sebelumnya (Excel 2026-12-11) | Perbaikan & Verifikasi Akhir (Playwright) |
|---|---|---|---|---|---|---|
| `TC-M01-10` | M01 Beranda | Tinggi | Beranda tampil lengkap tanpa login | `Fail` → **`Pass`** | Bagian `Dosen Unggulan` tidak ditemukan; tampil judul `Dosen & Kepakaran`. | Diperbaiki query `dataBeranda()` (`JOIN dosen`) & bagian beranda di `Publik/Index.jsx`. Lulus di `m01-beranda.spec.mjs` (`4.0s`). |
| `TC-M01-12` | M01 Beranda | Sedang | Tombol Daftar PMB | `Fail` → **`Pass`** | Klik `Daftar PMB` tidak membuka tab baru / portal PMB tidak terdeteksi. | Memastikan tautan `Daftar PMB` memakai URL terkonfigurasi dan `target="_blank"`. Lulus di `m01-beranda.spec.mjs` (`6.4s`). |
| `TC-M01-15` | M01 Beranda | Rendah | Mengganti bahasa ID dan EN | `Fail` → **`Pass`** | Setelah klik tombol `ID \| EN`, teks halaman tidak berubah. | Memperbaiki mekanisme penggantian locale ID/EN dan terjemahan elemen Beranda. Lulus di `m01-beranda.spec.mjs` (`14.4s`). |
| `TC-M02-02` | M02 Profil Prodi (Admin) | Sedang | Mengunggah file SK VMTS (PDF valid) | `Fail` → **`Pass`** | PDF tersimpan di DB, tetapi tidak tersedia tautan unduh SK VMTS di admin maupun `/profil`. | Menambahkan tautan `Unduh SK VMTS` di admin & publik `/profil` dengan respons `200` `application/pdf`. Lulus di `m02-profil-admin.spec.mjs` (`24.6s`). |
| `TC-M02-03` | M02 Profil Prodi (Admin) | Sedang | Mengubah data akreditasi memicu pengingat | `Fail` → **`Pass`** | UI `/admin/profil` maupun `/admin` tidak menampilkan indikator jadwal pengingat (`6` bulan sebelum berlaku). | Menampilkan jadwal pengingat aktif di `/admin/profil` & dashboard `/admin`, serta memperbaiki selector toast `.ntf-judul`. Lulus di `m02-profil-admin.spec.mjs` (`32.4s`). |
| `TC-M02-08` | M02 Profil Prodi (Admin) | Rendah | Membatalkan pengeditan | `Fail` → **`Pass`** | Tidak ada tombol/tautan `Batal` untuk mengembalikan nilai awal form VMTS. | Menambahkan tombol `Batal` dengan `form.reset()` di `Admin/Profil.jsx`. Lulus di `m02-profil-admin.spec.mjs` (`17.8s`). |
| `TC-M03-04` | M03 Dosen (Admin) | Sedang | Email dosen sudah terdaftar | `Fail` → **`Pass`** | Sistem tetap menyimpan dosen baru dengan email yang sudah terpakai tanpa pesan ganda. | Memperbaiki validasi email duplikat & kunci pesan `'email.email'` di `DosenController.php`. Lulus di `m03-dosen-admin.spec.mjs` (`17.9s`). |
| `TC-M03-07` | M03 Dosen (Admin) | Tinggi | Impor CSV/Excel data dosen yang valid | `Fail` → **`Pass`** | Tidak ditemukan tombol, formulir, maupun rute impor data dosen di `/admin/dosen`. | Menambahkan fitur & endpoint impor CSV dosen dan perbaikan lookup `mapWithKeys`. Lulus di `m03-dosen-admin.spec.mjs` (`16.5s`). |
| `TC-M03-08` | M03 Dosen (Admin) | Tinggi | Impor dengan sebagian baris bermasalah | `Fail` → **`Pass`** | Fitur impor dosen dengan laporan baris gagal sebagian belum tersedia. | Menambahkan pemrosesan parsial & daftar baris gagal (`8` masuk, `2` gagal). Lulus di `m03-dosen-admin.spec.mjs` (`17.9s`). |
| `TC-M03-09` | M03 Dosen (Admin) | Sedang | Impor file yang tidak sesuai templat | `Fail` → **`Pass`** | Fitur impor dosen tidak tersedia sehingga validasi header templat salah tidak bisa diuji. | Menambahkan validasi kolom wajib templat CSV dosen yang menolak file salah. Lulus di `m03-dosen-admin.spec.mjs` (`13.2s`). |
| `TC-M03-13` | M03 Dosen (Admin) | Sedang | Mencari dan memfilter tabel dosen | `Fail` → **`Pass`** | `.table-toolbar` tidak menyediakan dropdown filter Jabatan Fungsional maupun Status. | Menambahkan filter pencarian, Jabatan Fungsional, dan Status di `Admin/Dosen/Index.jsx`. Lulus di `m03-dosen-admin.spec.mjs` (`8.4s`). |
| `TC-M04-04` | M04 Mahasiswa (Admin) | Tinggi | Impor CSV mahasiswa valid tanpa kolom email | `Fail` → **`Pass`** | Ditolak dengan error `Kolom wajib tidak ditemukan: email.` saat file hanya berisi `nim,nama,angkatan,status,ipk`. | Membuat kolom `email` opsional saat impor & memakai `mapWithKeys` di `MahasiswaController.php`. Lulus di `m04-mahasiswa-admin.spec.mjs` (`19.9s`). |
| `TC-M04-05` | M04 Mahasiswa (Admin) | Tinggi | Impor CSV 30 baris dengan 2 baris tak lengkap & 1 NIM ganda | `Fail` → **`Pass`** | Ditolak di validasi header `email` sebelum pemrosesan baris valid vs gagal berjalan. | Memproses baris valid (`27`) dan melaporkan `Baris gagal (3)` dengan alasannya. Lulus di `m04-mahasiswa-admin.spec.mjs` (`28.8s`). |
| `TC-M04-07` | M04 Mahasiswa (Admin) | Rendah | Sinkronisasi SIAKAD | `Fail` → **`Pass`** | Tombol `Sinkron SIAKAD` hanya tautan placeholder `<a href="#">` tanpa handler backend. | Mengimplementasikan `SinkronAkademik.php` & endpoint `Sinkron SIAKAD` menuju mock CIS mahasiswa. Lulus di `m04-mahasiswa-admin.spec.mjs` (`19.7s`). |
| `TC-M04-08` | M04 Mahasiswa (Admin) | Rendah | SIAKAD tidak dapat dihubungi | `Fail` → **`Pass`** | Belum ada penanganan error gagal koneksi SIAKAD beserta saran memakai Impor CSV. | Menangani kegagalan endpoint SIAKAD dengan pesan error & saran Impor CSV tanpa merusak data lama. Lulus di `m04-mahasiswa-admin.spec.mjs` (`24.4s`). |
| `TC-M04-15` | M04 Mahasiswa (Admin) | Sedang | Menetapkan dosen wali | `Fail` → **`Pass`** | Dosen wali tersimpan di admin, tetapi akun Dosen belum memiliki menu/daftar Mahasiswa Bimbingan. | Menyediakan penetapan dosen wali di admin & menu/halaman bimbingan dosen. Lulus di `m04-mahasiswa-admin.spec.mjs` (`28.3s`). |
| `TC-M04-17` | M04 Mahasiswa (Admin) | Sedang | Dosen melihat mahasiswa bimbingannya | `Fail` → **`Pass`** | Sidebar peran dosen tidak memiliki menu Mahasiswa Bimbingan (`config/prodi.php` membatasi akses). | Menambahkan rute, izin akses dosen, menu sidebar, dan `Admin/MahasiswaBimbingan.jsx`. Lulus di `m04-mahasiswa-admin.spec.mjs` (`10.8s`). |
| `TC-M05-10` | M05 Riset (Admin) | Rendah | Mengekspor rekap riset untuk akreditasi | `Fail` → **`Pass`** | Halaman `/admin/riset` tidak menyediakan tombol/rute Ekspor rekap riset terverifikasi. | Menambahkan tombol & handler ekspor rekap riset terverifikasi di `RisetController.php` & `Riset/Index.jsx`. Lulus di `m05-riset-admin.spec.mjs` (`15.2s`). |
| `TC-M06-02` | M06 Kegiatan (Admin) | Sedang | Kegiatan berstatus terbit & centang beranda tampil di Beranda | `Fail` → **`Pass`** | Kegiatan yang dicentang tampil di beranda tetap tidak muncul di `/` setelah diterbitkan. | Memperbaiki query beranda agar menampilkan kegiatan `terbit` berflag beranda, serta sinkronisasi status baris di `m06-kegiatan-admin.spec.mjs`. Lulus di `m06-kegiatan-admin.spec.mjs` (`32.1s`). |
| `TC-M06-08` | M06 Kegiatan (Admin) | Sedang | Mode kegiatan daring, luring, dan hibrida | `Fail` → **`Pass`** | Kolom input tetap satu field gabungan `Lokasi / tautan` saat mode diubah. | Menambahkan kolom dinamis tautan (Daring), lokasi (Luring), dan keduanya (Hibrida) di `Kegiatan/Index.jsx`. Lulus di `m06-kegiatan-admin.spec.mjs` (`11.1s`). |
| `TC-M07-02` | M07 Alumni (Admin) | Tinggi | Memperbarui mahasiswa lulus memperbarui alumni tanpa duplikat | `Fail` → **`Pass`** | Edit ulang mahasiswa lulus menjaga 1 baris alumni, namun `ipk_akhir` alumni tidak ikut diperbarui. | Memperbarui sinkronisasi lulus→alumni agar `ipk_akhir` & atribut berubah diperbarui tanpa duplikasi. Lulus di `m07-alumni-admin.spec.mjs` (`15.2s`). |
| `TC-M07-04` | M07 Alumni (Admin) | Sedang | Impor CSV kelulusan 20 baris dengan 3 baris salah | `Fail` → **`Pass`** | `/admin/alumni` belum memiliki formulir, tombol, atau endpoint impor CSV kelulusan. | Menambahkan form `#impor-kelulusan` (`<input type="file">`) & handler impor di `AlumniController.php`. Lulus di `m07-alumni-admin.spec.mjs` (`30.0s`). |
| `TC-M07-05` | M07 Alumni (Admin) | Sedang | Melengkapi data alumni & mengirim undangan tracer | `Fail` → **`Pass`** | `#form-data` masih berupa alert prototipe tanpa simpan data atau kirim undangan. | Mengubah `#form-data` menjadi backend nyata (`FormDataAlumni::kirim()`) & mengirim `UndanganTracerMail`. Lulus di `m07-alumni-admin.spec.mjs` (`23.8s`). |
| `TC-M07-06` | M07 Alumni (Admin) | Tinggi | Mengirim undangan tracer massal saat periode aktif | `Fail` → **`Pass`** | Tombol `Kirim undangan tracer` hanyalah placeholder `<a href="#">`. | Mengimplementasikan pengiriman massal `UndanganTracerMail` pada periode aktif di `TracerController.php`. Lulus di `m07-alumni-admin.spec.mjs` (`20.0s`). |
| `TC-M07-07` | M07 Alumni (Admin) | Sedang | Mengirim undangan tracer tanpa periode aktif | `Fail` → **`Pass`** | Karena tombol placeholder `#`, tidak ada validasi penolakan saat periode aktif kosong. | Menambahkan validasi penolakan & pesan galat jelas bila tidak ada periode tracer aktif. Lulus di `m07-alumni-admin.spec.mjs` (`20.5s`). |
| `TC-M07-12` | M07 Alumni (Admin) | Rendah | Mengelola dan menerbitkan kegiatan alumni | `Fail` → **`Pass`** | `#form-keg` di admin alumni masih memicu `alert('Prototipe...')` tanpa tersimpan ke DB. | Mengimplementasikan CRUD & penerbitan kegiatan alumni yang tampil di `#alm-keg` & `/alumni`. Lulus di `m07-alumni-admin.spec.mjs` (`19.4s`). |
| `TC-M07-13` | M07 Alumni (Admin) | Sedang | Mengimpor hasil tracer study dari CSV/Excel BPK | `Fail` → **`Pass`** | Tab Tracer Study belum menyediakan fitur maupun tombol impor hasil tracer BPK. | Menambahkan form `#impor-tracer` & pemrosesan impor BPK (`TracerController.php`). Lulus di `m07-alumni-admin.spec.mjs` (`18.7s`). |
| `TC-M08-07` | M08 Dashboard & Login | Tinggi | Login dengan akun berstatus nonaktif | `Fail` → **`Pass`** | Menampilkan pesan generik `Email atau kata sandi salah.` bukan pesan akun nonaktif. | Memeriksa user `aktif = false` dengan kredensial cocok & menampilkan pesan khusus `tidak aktif` di `LoginController.php`. Lulus di `m08-auth-admin.spec.mjs` (`7.6s`). |
| `TC-M08-10` | M08 Dashboard & Login | Tinggi | Logout menghapus sesi & memblokir kembali ke admin | `Fail` → **`Pass`** | Tombol Back browser masih memunculkan dashboard dari history SPA Inertia. | Memberlakukan `Cache-Control: no-store` pada rute admin & invalidasi sesi + redirect penuh saat logout. Lulus di `m08-auth-admin.spec.mjs` (`22.3s`). |
| `TC-M10-08` | M10 Dosen Publik | Rendah | Statistik jabatan fungsional dan dosen S3 di `/dosen` | `Fail` → **`Pass`** | Statistik hanya membaca `v_dosen_publik`, sehingga dosen aktif dengan `tampil_publik = false` terlewat. | Menghitung statistik seluruh dosen tetap aktif di controller `/dosen`. Lulus di `m10-11-dosen-publik.spec.mjs` (`7.7s`). |
| `TC-M11-01` | M11 Detail Dosen | Tinggi | Dosen memperbarui biodata menunggu verifikasi | `Fail` → **`Pass`** | Edit di `/admin/profil-saya` langsung menimpa tabel `dosen` & mengubah halaman publik tanpa verifikasi. | Menambah alur pengajuan berstatus `Menunggu Verifikasi` (`ProfilSayaController.php` & tabel pengajuan) tanpa mengubah data publik sebelum disetujui. Lulus di `m10-11-dosen-publik.spec.mjs` (`20.9s`). |
| `TC-M11-02` | M11 Detail Dosen | Tinggi | Admin menyetujui pengajuan profil dosen | `Fail` → **`Pass`** | Belum tersedia antrean pengajuan maupun aksi `Setujui` di admin. | Menambahkan panel antrean & aksi `Setujui` di `Admin/Dosen/Index.jsx` yang memutakhirkan profil publik dosen. Lulus di `m10-11-dosen-publik.spec.mjs` (`25.7s`). |
| `TC-M11-03` | M11 Detail Dosen | Tinggi | Admin menolak pengajuan dengan catatan | `Fail` → **`Pass`** | Belum tersedia fitur penolakan pengajuan dengan catatan untuk dosen. | Menambahkan aksi `Tolak` beserta catatan reviewer yang terlihat kembali oleh dosen di `/admin/profil-saya`. Lulus di `m10-11-dosen-publik.spec.mjs` (`55.4s`). |
| `TC-M11-04` | M11 Detail Dosen | Sedang | Dosen mengajukan ulang setelah ditolak | `Fail` → **`Pass`** | Alur pengajuan ulang tidak ada karena perubahan sebelumnya langsung menimpa data utama. | Mendukung pengajuan ulang setelah pengajuan ditolak (`Menunggu Verifikasi` baru). Lulus di `m10-11-dosen-publik.spec.mjs` (`33.8s`). |
| `TC-M11-06` | M11 Detail Dosen | Sedang | Kolom wajib profil mandiri dikosongkan | `Fail` → **`Pass`** | Mengosongkan semua kolom profil saya tetap berhasil tersimpan tanpa error validasi. | Menambahkan aturan validasi kolom wajib pada `ProfilSayaController.php`. Lulus di `m10-11-dosen-publik.spec.mjs` (`17.1s`). |
| `TC-M11-09` | M11 Detail Dosen | Tinggi | Kartu identitas, default 0 metrik riset & Kontak Prodi | `Fail` → **`Pass`** | Blok Metrik Riset disembunyikan jika belum sinkron & kontak tidak lengkap. | Menampilkan nilai default `0` untuk metrik riset dan blok Kontak Prodi pada `Publik/Dosen/Profil.jsx`. Lulus di `m10-11-dosen-publik.spec.mjs` (`8.0s`). |
| `TC-M13-02` | M13 Riset Publik | Tinggi | Daftar riset terverifikasi beserta abstrak tampil | `Fail` → **`Pass`** | Tabel `#penelitian` di `/riset` tidak menampilkan abstrak penelitian dan riset menunggu perlu tersembunyi. | Menampilkan abstrak penelitian terverifikasi & menyaring ketat status `terverifikasi` di `Publik/Riset.jsx`. Lulus di `m13-riset-publik.spec.mjs` (`3.9s`). |
| `TC-M13-03` | M13 Riset Publik | Sedang | Statistik riset termasuk total dana hibah | `Fail` → **`Pass`** | Hero statistik `/riset` belum menampilkan total dana hibah penelitian terverifikasi. | Menghitung & menampilkan statistik dana hibah penelitian terverifikasi secara akurat. Lulus di `m13-riset-publik.spec.mjs` (`4.6s`). |
| `TC-M14-01` | M14 Kegiatan Publik | Tinggi | Pengunjung mendaftar kegiatan tanpa login & email terkirim | `Fail` → **`Pass`** | Pendaftaran tersimpan dan kode tampil di UI, tetapi sistem tidak mengirim email konfirmasi. | Membuat `KonfirmasiPendaftaranKegiatanMail.php` & mengirim konfirmasi pendaftaran lewat mailer. Lulus di `m14-kegiatan-publik.spec.mjs` (`9.3s`). |
| `TC-M14-15` | M14 Kegiatan Publik | Rendah | Galeri dokumentasi kegiatan membuka lightbox | `Fail` → **`Pass`** | Mengklik foto galeri tidak memperbesar gambar maupun membuka lightbox/modal (`dialog = 0`). | Menambahkan komponen modal/lightbox pratinjau foto dengan tombol tutup cleanly di `Publik/Kegiatan/Index.jsx`. Lulus di `m14-kegiatan-publik.spec.mjs` (`5.4s`). |
| `TC-M15-05` | M15 Alumni Publik | Sedang | Alumni mengisi ulang tracer di periode sama | `Fail` → **`Pass`** | Menolak pengiriman ulang tanpa mekanisme memuat jawaban lama & memperbaruinya. | Memuat jawaban periode berjalan untuk NIM yang sama & mendukung aksi `Perbarui jawaban` di `Publik/Tracer.jsx`. Lulus di `m15-alumni-publik.spec.mjs` (`24.2s`). |
| `TC-M15-06` | M15 Alumni Publik | Sedang | Perusahaan mengisi survei pengguna lulusan | `Fail` → **`Pass`** | `GET /alumni/survei-pengguna` mengembalikan HTTP `404` & tautan belum ada. | Menambahkan rute, handler di `PublikController.php`, halaman `Publik/SurveiPengguna.jsx`, dan memperbarui rekap kepuasan. Lulus di `m15-alumni-publik.spec.mjs` (`9.0s`). |
| `TC-M15-07` | M15 Alumni Publik | Tinggi | Hasil tracer study & kepuasan pengguna tampil | `Fail` → **`Pass`** | Statistik Kepuasan pengguna bernilai `–` & Jenis instansi menampilkan `Belum ada data`. | Menghitung & menampilkan rekap kepuasan pengguna lulusan serta sebaran jenis instansi di `/alumni`. Lulus di `m15-alumni-publik.spec.mjs` (`4.9s`). |
| `TC-M15-08` | M15 Alumni Publik | Tinggi | Cerita alumni hanya yang berizin (`tampil_cerita=true`) | `Fail` → **`Pass`** | Bagian Cerita Alumni selalu kosong karena fitur admin `#form-data` masih prototipe. | Menyimpan testimoni melalui `AlumniController.php` & menyaring `/alumni` hanya untuk `tampil_cerita = true`. Lulus di `m15-alumni-publik.spec.mjs` (`5.8s`). |
| `TC-M15-11` | M15 Alumni Publik | Rendah | Halaman `/alumni` menampilkan kegiatan alumni terbit | `Fail` → **`Pass`** | Bagian Kegiatan Alumni selalu kosong karena `#form-keg` masih prototipe. | Menyimpan & menerbitkan kegiatan alumni dari admin agar tampil lengkap di `/alumni`. Lulus di `m15-alumni-publik.spec.mjs` (`4.4s`). |

---

### 4.2 Daftar Lengkap 10 Kasus Uji (Sebelumnya `Blocked` → `Pass`)

| ID | Modul | Prioritas | Skenario | Status (Awal → Akhir) | Penyebab `Blocked` Sebelumnya (Excel 2026-12-11) | Pembukaan Blokir, Perbaikan & Verifikasi Akhir (Playwright) |
|---|---|---|---|---|---|---|
| `TC-M01-08` | M01 Beranda | Sedang | Dokumen mutu tanpa akses publik tersembunyi | `Blocked` → **`Pass`** | Berkas ID `7` berupa foto JPEG di folder lowongan; tidak ada fixture dokumen internal PDF yang sesuai. | Menyediakan fixture dokumen mutu non-publik yang valid di `SqaPlaywrightSeeder.php` & memastikan tersembunyi serta unduhan langsung ditolak (`403`/`404`). Lulus di `m01-beranda.spec.mjs` (`6.9s`). |
| `TC-M01-09` | M01 Beranda | Sedang | Pengunjung membaca berita & unduh dokumen mutu publik | `Blocked` → **`Pass`** | `/layanan#unduhan` memakai href `#` statis dan file PDF publik DB (`162_Rek_SK_Kalender_Akademik...`) tidak ada di storage lokal. | Memperbaiki halaman `/layanan` agar merender daftar dokumen mutu publik dari DB beserta file PDF valid hasil seeder. Lulus di `m01-beranda.spec.mjs` (`18.1s`). |
| `TC-M03-10` | M03 Dosen (Admin) | Sedang | Sinkronisasi SINTA dari form edit dosen berhasil | `Blocked` → **`Pass`** | Membutuhkan koneksi API eksternal RuangAPI/SINTA dan ID author nyata. | Mengonfigurasi `RUANGAPI_SINTA_URL` & `SINTA_URL` ke `tests-e2e/mock-server.mjs` (`author-6891719.json`) dan memperbaiki penyimpanan metrik dari form edit dosen. Lulus di `m03-dosen-admin.spec.mjs` (`16.1s`). |
| `TC-M03-15` | M03 Dosen (Admin) | Tinggi | Sinkronisasi data dosen dari API CIS berhasil | `Blocked` → **`Pass`** | Belum ada tombol sinkronisasi CIS di `/admin/dosen` & `USERS_SERVICE_ACCESS_TOKEN`/CIS eksternal di luar jangkauan uji. | Menambahkan tombol & endpoint `Sinkronkan CIS` pada `/admin/dosen` serta mengarahkan `USERS_SERVICE_BASE_URL` ke mock CIS lokal. Lulus di `m03-dosen-admin.spec.mjs` (`20.2s`). |
| `TC-M03-16` | M03 Dosen (Admin) | Tinggi | Sinkronisasi data dosen gagal saat API CIS tidak diakses | `Blocked` → **`Pass`** | Tidak ada UI sinkron CIS di `/admin/dosen` & tidak bisa mensimulasikan HTTP 500/timeout ke server live. | Menangani mode gagal CIS melalui `/__mock/mode` di `mock-server.mjs`, menampilkan pesan gagal tanpa mengubah data dosen lama. Lulus di `m03-dosen-admin.spec.mjs` (`16.8s`). |
| `TC-M05-11` | M05 Riset (Admin) | Tinggi | Sinkronisasi publikasi dari SINTA dan Scopus berhasil | `Blocked` → **`Pass`** | Pengambilan data langsung dari API eksternal SINTA/RuangAPI/Scopus terisolasi tanpa kredensial aktif. | Mengarahkan `RUANGAPI_SINTA_URL`, `SINTA_URL`, dan `SCOPUS_URL` ke `mock-server.mjs` dan memastikan data publikasi tersinkron ke tabel `#rst-publikasi`. Lulus di `m05-riset-admin.spec.mjs` (`20.9s`). |
| `TC-M05-13` | M05 Riset (Admin) | Tinggi | Tombol Sinkronkan di tab Publikasi mengambil data terbaru | `Blocked` → **`Pass`** | Tombol `Sinkronkan` tidak ada di tab Publikasi `/admin/riset` (terpisah di `/admin/sinkronisasi`) & bergantung API eksternal. | Menambahkan tombol `Sinkronkan` di tab Publikasi dengan parameter `kembali: 'riset'` (`SinkronisasiController.php`) yang kembali ke `/admin/riset?tab=publikasi`. Lulus di `m05-riset-admin.spec.mjs` (`21.8s`). |
| `TC-M08-19` | M08 Dashboard & Login | Sedang | Sesi berakhir otomatis setelah tidak aktif (idle timeout) | `Blocked` → **`Pass`** | `SESSION_LIFETIME` konstan `120` menit tanpa mekanisme idle timeout yang dapat diuji cepat. | Menambahkan dukungan idle timeout sesi terkonfigurasi (`SESSION_IDLE_SECONDS=3` pada server uji `:18002`) dan menguji redirect kembali ke `/login`. Lulus di `m08-auth-admin.spec.mjs` (`18.9s`). |
| `TC-M08-20` | M08 Dashboard & Login | Tinggi | Login dosen melalui integrasi CIS / OIDC SDI berhasil | `Blocked` → **`Pass`** | `OIDC_ISSUER` mengarah ke `https://sdi.del.ac.id/api/openId` tanpa akun/sandbox SDI lokal. | Mengimplementasikan provider IdP OIDC lengkap (JWKS + RS256 ID Token) di `tests-e2e/mock-server.mjs` dengan `OIDC_ISSUER` lokal terisolasi. Lulus di `m08-auth-admin.spec.mjs` (`10.4s`). |
| `TC-M08-21` | M08 Dashboard & Login | Tinggi | Login dosen gagal anggun saat IdP CIS/OIDC tidak diakses | `Blocked` → **`Pass`** | Tidak memungkinkan menjatuhkan/mensimulasikan kegagalan server live SDI IT Del. | Mengaktifkan mode error IdP lewat `/__mock/mode` pada `mock-server.mjs` dan memverifikasi pesan ramah pengguna tanpa detail teknis maupun sesi baru. Lulus di `m08-auth-admin.spec.mjs` (`8.5s`). |

---

### Lampiran: Output Standar Playwright (`--reporter=list`)

```text
Running 55 tests using 1 worker

  ✓  1 tests-e2e\m01-beranda.spec.mjs:5:5 › M01 Beranda & Akses Publik › TC-M01-08 Dokumen mutu tanpa akses publik tersembunyi & unduhan ditolak (6.9s)
  ✓  2 tests-e2e\m01-beranda.spec.mjs:15:5 › M01 Beranda & Akses Publik › TC-M01-09 Pengunjung membaca berita dan mengunduh dokumen mutu publik via layanan (18.1s)
  ✓  3 tests-e2e\m01-beranda.spec.mjs:33:5 › M01 Beranda & Akses Publik › TC-M01-10 Beranda tampil lengkap tanpa login (4.0s)
  ✓  4 tests-e2e\m01-beranda.spec.mjs:44:5 › M01 Beranda & Akses Publik › TC-M01-12 Tombol Daftar PMB memakai tautan PMB yang dikonfigurasi (6.4s)
  ✓  5 tests-e2e\m01-beranda.spec.mjs:56:5 › M01 Beranda & Akses Publik › TC-M01-15 Mengganti bahasa ID dan EN pada Beranda (14.4s)
  ✓  6 tests-e2e\m02-profil-admin.spec.mjs:5:5 › M02 Profil Prodi (Admin) › TC-M02-02 Mengunggah file SK VMTS (PDF valid) dan tautan unduh tampil (24.6s)
  ✓  7 tests-e2e\m02-profil-admin.spec.mjs:29:5 › M02 Profil Prodi (Admin) › TC-M02-03 Mengubah data akreditasi memicu jadwal pengingat di dashboard (32.4s)
  ✓  8 tests-e2e\m02-profil-admin.spec.mjs:51:5 › M02 Profil Prodi (Admin) › TC-M02-08 Membatalkan pengeditan profil mengembalikan nilai awal tanpa menyimpan ke DB (17.8s)
  ✓  9 tests-e2e\m03-dosen-admin.spec.mjs:9:5 › M03 Dosen (Admin) › TC-M03-04 Email dosen sudah terdaftar ditolak (17.9s)
  ✓ 10 tests-e2e\m03-dosen-admin.spec.mjs:21:5 › M03 Dosen (Admin) › TC-M03-07 Impor CSV data dosen yang valid berhasil (16.5s)
  ✓ 11 tests-e2e\m03-dosen-admin.spec.mjs:39:5 › M03 Dosen (Admin) › TC-M03-08 Impor data dosen 10 baris dengan 2 NIDN ganda melaporkan sebagian gagal (17.9s)
  ✓ 12 tests-e2e\m03-dosen-admin.spec.mjs:60:5 › M03 Dosen (Admin) › TC-M03-09 Impor file dosen dengan kolom tidak sesuai templat ditolak (13.2s)
  ✓ 13 tests-e2e\m03-dosen-admin.spec.mjs:72:5 › M03 Dosen (Admin) › TC-M03-10 Sinkronisasi SINTA dari form edit dosen berhasil menyimpan metrik (16.1s)
  ✓ 14 tests-e2e\m03-dosen-admin.spec.mjs:84:5 › M03 Dosen (Admin) › TC-M03-13 Mencari dan memfilter tabel dosen berdasarkan nama, jafung, dan status (8.4s)
  ✓ 15 tests-e2e\m03-dosen-admin.spec.mjs:98:5 › M03 Dosen (Admin) › TC-M03-15 Sinkronisasi data dosen dari API CIS berhasil (20.2s)
  ✓ 16 tests-e2e\m03-dosen-admin.spec.mjs:108:5 › M03 Dosen (Admin) › TC-M03-16 Sinkronisasi data dosen gagal saat API CIS tidak dapat diakses (16.8s)
  ✓ 17 tests-e2e\m04-mahasiswa-admin.spec.mjs:9:5 › M04 Mahasiswa (Admin) › TC-M04-04 Impor CSV data mahasiswa yang valid tanpa kolom email berhasil (19.9s)
  ✓ 18 tests-e2e\m04-mahasiswa-admin.spec.mjs:27:5 › M04 Mahasiswa (Admin) › TC-M04-05 Impor CSV 30 baris dengan 2 baris tidak lengkap dan 1 NIM ganda melaporkan galat (28.8s)
  ✓ 19 tests-e2e\m04-mahasiswa-admin.spec.mjs:49:5 › M04 Mahasiswa (Admin) › TC-M04-07 Sinkronisasi data mahasiswa dari SIAKAD berhasil (19.7s)
  ✓ 20 tests-e2e\m04-mahasiswa-admin.spec.mjs:59:5 › M04 Mahasiswa (Admin) › TC-M04-08 Sinkronisasi SIAKAD gagal ditangani dengan pesan error dan data lama aman (24.4s)
  ✓ 21 tests-e2e\m04-mahasiswa-admin.spec.mjs:70:5 › M04 Mahasiswa (Admin) › TC-M04-15 Menetapkan dosen wali untuk mahasiswa (28.3s)
  ✓ 22 tests-e2e\m04-mahasiswa-admin.spec.mjs:86:5 › M04 Mahasiswa (Admin) › TC-M04-17 Dosen melihat daftar mahasiswa bimbingannya (10.8s)
  ✓ 23 tests-e2e\m05-riset-admin.spec.mjs:9:5 › M05 Riset & Publikasi (Admin) › TC-M05-10 Mengekspor rekap riset terverifikasi untuk akreditasi (15.2s)
  ✓ 24 tests-e2e\m05-riset-admin.spec.mjs:25:5 › M05 Riset & Publikasi (Admin) › TC-M05-11 Sinkronisasi publikasi dari SINTA dan Scopus berhasil (20.9s)
  ✓ 25 tests-e2e\m05-riset-admin.spec.mjs:35:5 › M05 Riset & Publikasi (Admin) › TC-M05-13 Tombol Sinkronkan di tab Publikasi mengambil dan memperbarui data terbaru (21.8s)
  ✓ 26 tests-e2e\m06-kegiatan-admin.spec.mjs:5:5 › M06 Kegiatan (Admin) › TC-M06-02 Kegiatan berstatus terbit dan centang beranda tampil di halaman Beranda (32.1s)
  ✓ 27 tests-e2e\m06-kegiatan-admin.spec.mjs:31:5 › M06 Kegiatan (Admin) › TC-M06-08 Mode kegiatan daring, luring, dan hibrida menampilkan kolom dinamis (11.1s)
  ✓ 28 tests-e2e\m07-alumni-admin.spec.mjs:5:5 › M07 Alumni & Tracer Study (Admin) › TC-M07-02 Memperbarui mahasiswa berstatus lulus memperbarui alumni tanpa duplikat (15.2s)
  ✓ 29 tests-e2e\m07-alumni-admin.spec.mjs:22:5 › M07 Alumni & Tracer Study (Admin) › TC-M07-04 Impor CSV kelulusan 20 baris dengan 3 baris salah memproses sisanya (30.0s)
  ✓ 30 tests-e2e\m07-alumni-admin.spec.mjs:47:5 › M07 Alumni & Tracer Study (Admin) › TC-M07-05 Melengkapi data alumni dan mengirim undangan tracer sekaligus (23.8s)
  ✓ 31 tests-e2e\m07-alumni-admin.spec.mjs:61:5 › M07 Alumni & Tracer Study (Admin) › TC-M07-06 Mengirim undangan tracer massal saat periode aktif berhasil (20.0s)
  ✓ 32 tests-e2e\m07-alumni-admin.spec.mjs:69:5 › M07 Alumni & Tracer Study (Admin) › TC-M07-07 Mengirim undangan tracer tanpa periode aktif menampilkan galat (20.5s)
  ✓ 33 tests-e2e\m07-alumni-admin.spec.mjs:81:5 › M07 Alumni & Tracer Study (Admin) › TC-M07-12 Mengelola dan menerbitkan kegiatan alumni (19.4s)
  ✓ 34 tests-e2e\m07-alumni-admin.spec.mjs:99:5 › M07 Alumni & Tracer Study (Admin) › TC-M07-13 Mengimpor hasil tracer study dari CSV/Excel BPK (18.7s)
  ✓ 35 tests-e2e\m08-auth-admin.spec.mjs:9:5 › M08 Autentikasi, Sesi & OIDC › TC-M08-07 Login dengan akun berstatus nonaktif ditolak dengan pesan khusus (7.6s)
  ✓ 36 tests-e2e\m08-auth-admin.spec.mjs:20:5 › M08 Autentikasi, Sesi & OIDC › TC-M08-10 Logout menghapus sesi dan memblokir akses kembali ke halaman admin (22.3s)
  ✓ 37 tests-e2e\m08-auth-admin.spec.mjs:33:5 › M08 Autentikasi, Sesi & OIDC › TC-M08-19 Sesi berakhir otomatis setelah periode tidak aktif (idle timeout) (18.9s)
  ✓ 38 tests-e2e\m08-auth-admin.spec.mjs:43:5 › M08 Autentikasi, Sesi & OIDC › TC-M08-20 Login dosen melalui integrasi CIS / OIDC SDI berhasil (10.4s)
  ✓ 39 tests-e2e\m08-auth-admin.spec.mjs:52:5 › M08 Autentikasi, Sesi & OIDC › TC-M08-21 Login dosen gagal anggun saat layanan IdP CIS / OIDC tidak dapat diakses (8.5s)
  ✓ 40 tests-e2e\m10-11-dosen-publik.spec.mjs:5:5 › M10 & M11 Direktori & Profil Dosen Publik › TC-M10-08 Statistik dosen di /dosen menghitung semua dosen aktif termasuk tampil_publik = false (7.7s)
  ✓ 41 tests-e2e\m10-11-dosen-publik.spec.mjs:18:5 › M10 & M11 Direktori & Profil Dosen Publik › TC-M11-01 Dosen memperbarui biodata menghasilkan status Menunggu Verifikasi tanpa mengubah publik (20.9s)
  ✓ 42 tests-e2e\m10-11-dosen-publik.spec.mjs:35:5 › M10 & M11 Direktori & Profil Dosen Publik › TC-M11-02 Admin menyetujui pengajuan profil dosen lalu perubahan tampil di profil publik (25.7s)
  ✓ 43 tests-e2e\m10-11-dosen-publik.spec.mjs:51:5 › M10 & M11 Direktori & Profil Dosen Publik › TC-M11-03 Admin menolak pengajuan dengan catatan dan catatan terlihat oleh dosen (55.4s)
  ✓ 44 tests-e2e\m10-11-dosen-publik.spec.mjs:77:5 › M10 & M11 Direktori & Profil Dosen Publik › TC-M11-04 Dosen mengajukan ulang setelah pengajuan sebelumnya ditolak (33.8s)
  ✓ 45 tests-e2e\m10-11-dosen-publik.spec.mjs:96:5 › M10 & M11 Direktori & Profil Dosen Publik › TC-M11-06 Kolom wajib pada profil mandiri dosen dikosongkan menampilkan pesan validasi (17.1s)
  ✓ 46 tests-e2e\m10-11-dosen-publik.spec.mjs:106:5 › M10 & M11 Direktori & Profil Dosen Publik › TC-M11-09 Kartu identitas, nilai default 0 metrik riset, dan Kontak Prodi pada profil publik dosen (8.0s)
  ✓ 47 tests-e2e\m13-riset-publik.spec.mjs:5:5 › M13 Riset Publik › TC-M13-02 Daftar riset terverifikasi beserta abstrak tampil dan riset menunggu tersembunyi (3.9s)
  ✓ 48 tests-e2e\m13-riset-publik.spec.mjs:13:5 › M13 Riset Publik › TC-M13-03 Statistik riset termasuk total dana hibah tampil akurat (4.6s)
  ✓ 49 tests-e2e\m14-kegiatan-publik.spec.mjs:5:5 › M14 Kegiatan Publik › TC-M14-01 Pengunjung mendaftar kegiatan tanpa login dan email konfirmasi tercatat (9.3s)
  ✓ 50 tests-e2e\m14-kegiatan-publik.spec.mjs:22:5 › M14 Kegiatan Publik › TC-M14-15 Galeri dokumentasi kegiatan membuka pratinjau lightbox dan menutup cleanly (5.4s)
  ✓ 51 tests-e2e\m15-alumni-publik.spec.mjs:5:5 › M15 Alumni Publik › TC-M15-05 Alumni mengisi ulang tracer pada periode sama memuat jawaban lama & bisa diperbarui (24.2s)
  ✓ 52 tests-e2e\m15-alumni-publik.spec.mjs:39:5 › M15 Alumni Publik › TC-M15-06 Perusahaan mengisi survei pengguna lulusan tersimpan & tampil di kepuasan (9.0s)
  ✓ 53 tests-e2e\m15-alumni-publik.spec.mjs:55:5 › M15 Alumni Publik › TC-M15-07 Hasil tracer study terbit beserta kepuasan pengguna & jenis instansi tampil di /alumni (4.9s)
  ✓ 54 tests-e2e\m15-alumni-publik.spec.mjs:68:5 › M15 Alumni Publik › TC-M15-08 Cerita alumni hanya menampilkan testimoni dengan tampil_cerita = true (5.8s)
  ✓ 55 tests-e2e\m15-alumni-publik.spec.mjs:78:5 › M15 Alumni Publik › TC-M15-11 Halaman /alumni menampilkan daftar kegiatan alumni terbit (4.4s)

  55 passed (15.8m)
```
