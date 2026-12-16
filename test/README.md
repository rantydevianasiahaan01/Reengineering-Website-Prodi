# Artefak Testing — Website Prodi S1 Informatika IT Del

Folder ini berisi artefak automated testing yang diambil dari source ZIP proyek dan dipisahkan untuk disimpan di GitHub. Folder ini berdiri sendiri sebagai arsip kode pengujian; tidak mengganti source code aplikasi.

## Isi

- `Playwright/` — suite end-to-end M01–M15, helper, mock server, PHP worker pool, dan konfigurasi Playwright.
- `Laravel/` — Feature Test, Unit Test, serta fixtures untuk pengujian Laravel.
- `Performance-Testing-k6/` — skrip Smoke, Load, Stress, Spike, hasil JSON/log, dan PowerShell runner k6.

## Menjalankan Playwright

Jalankan dari root repository aplikasi:

```powershell
cd test/Playwright
npm install
npx playwright install chromium
$env:PHP_BIN = (Get-Command php).Source
npx playwright test -c playwright.config.mjs
```

Suite ini memerlukan aplikasi Laravel pada root repository, `vendor/`, aset frontend yang telah dibangun, PostgreSQL lokal untuk database uji `prodi_informatika_test`, dan konfigurasi lingkungan uji. Skrip memakai port lokal 18000, 18002, 18010–18013, 18020–18021, dan 18100. Gunakan hanya database uji, bukan database produksi.

## Menjalankan Performance Testing k6

Dari root repository aplikasi:

```powershell
.\test\Performance-Testing-k6\JALANKAN-SERVER.ps1
```

Setelah empat server siap, jalankan di PowerShell lain:

```powershell
.\test\Performance-Testing-k6\JALANKAN-K6.ps1
```

Skrip k6 menjalankan empat skenario berurutan dan menyimpan hasil baru ke folder `hasil/`. Jalankan hanya pada lingkungan pengujian yang diizinkan.

## Laravel tests

Folder `Laravel/tests/` menyimpan salinan test dan fixtures. Untuk menjalankannya melalui PHPUnit Laravel, salin isi `Laravel/tests/` ke folder `tests/` pada root aplikasi dan sesuaikan konfigurasi database uji. Jangan arahkan pengujian ke database produksi.

## Batasan dan keamanan

- File ini tidak mengubah source code aplikasi ketika diekstrak atau diunggah ke GitHub.
- Jangan commit `.env`, kredensial asli, token, atau data pengguna. Nilai akun, token, dan kunci OIDC yang ada di suite merupakan data khusus pengujian/mock; jangan gunakan di produksi.
- Kunci PEM dalam `Laravel/tests/Fixtures/oidc/` dinyatakan sebagai kunci uji, bukan kunci produksi.
- Hasil k6 yang disertakan adalah artefak hasil pengujian sebelumnya; hasil baru dapat berbeda menurut mesin, jaringan, dan database.
- File ini berisi automated test, bukan spreadsheet manual test case, dan keberadaan script tidak dengan sendirinya membuktikan seluruh test berhasil dijalankan.
