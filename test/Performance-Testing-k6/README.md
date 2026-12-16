# Performance Testing — Website Prodi S1 Informatika IT Del

Kelompok 8 · SQA · Alat: Grafana k6 · Disusun 14 Desember 2026

## Isi folder

```
skrip/01-smoke.js      Smoke Testing   1 VU, seluruh 17 endpoint
skrip/02-load.js       Load Testing    20 VU, 5 menit
skrip/03-stress.js     Stress Testing  20 -> 50 -> 100 VU, 6 menit
skrip/04-spike.js      Spike Testing   5 -> 100 -> 5 VU, 3.5 menit
skrip/endpoints.js     Daftar endpoint dan pembagi port
skrip/ringkasan.js     Penulis ringkasan hasil
JALANKAN-SERVER.ps1    Menjalankan 4 instance aplikasi (port 8000-8003)
JALANKAN-K6.ps1        Menjalankan keempat skenario berurutan
hasil/                 Hasil asli k6 (JSON + teks + log konsol)
evidence/              Tangkapan layar pengujian
```

## Cara menjalankan

1. Pasang k6: `winget install k6 --source winget`, lalu buka PowerShell baru.
2. Dari folder akar proyek: `.\Performance-Testing-k6\JALANKAN-SERVER.ps1`
   Pastikan keempat port menjawab HTTP 200.
3. `.\Performance-Testing-k6\JALANKAN-K6.ps1`
   Total sekitar 16 menit. Biarkan berjalan sampai selesai.
4. Kirimkan seluruh isi folder `hasil/` untuk disusun jadi laporan.

## Endpoint yang diuji

Tujuh belas halaman GET publik, dipilih setelah menelaah `routes/web.php`,
`PublikController.php`, dan `InformasiController.php`. Kriteria pemilihan:

- Tidak melakukan penulisan ke basis data. Satu-satunya penulisan di controller
  publik ada pada `kirimTracer` dan `kirimSurveiPengguna`, keduanya POST, dan
  keduanya tidak diuji.
- Tidak memiliki middleware `throttle`, sehingga hasil tidak tercemar HTTP 429.
- Bukan endpoint unduhan berkas (`/kegiatan/ekspor`, `/dokumen-mutu/{id}/unduh`,
  `/kegiatan/sertifikat/unduh`), yang membebani I/O dan bukan sasaran pengujian ini.

ID dan slug pada endpoint berparameter diambil dari basis data Neon, bukan dikarang:
dosen `id=1`, kegiatan `id=1`, berita `slug=mahasiswa-mengikuti-nwf-2026`.

## Kriteria PASS/FAIL

| Skenario | Ambang | Alasan |
|---|---|---|
| Smoke   | P95 < 1000 ms, error < 1% | Beban minimum; kegagalan di sini berarti cacat fungsional, bukan kinerja |
| Load    | P95 < 2000 ms, error < 1% | Batas wajar halaman web informasi pada beban normal |
| Stress  | error < 5%                | Tujuannya mencari titik jenuh, bukan mempertahankan kecepatan |
| Spike   | P95 < 3000 ms, error < 5% | Yang dinilai adalah kemampuan pulih setelah lonjakan |

Ambang ditetapkan oleh tim penguji dan ditulis langsung di dalam skrip sebagai
`thresholds`, sehingga status PASS/FAIL diputuskan oleh k6, bukan oleh penilaian
manual setelah hasil terlihat.

## Catatan metodologi yang harus dibaca bersama hasil

**Server pengembangan.** `php artisan serve` memakai server bawaan PHP yang pada
Windows melayani satu permintaan pada satu waktu. Menguji satu instance hanya akan
mengukur panjang antrean. Karena itu pengujian dijalankan terhadap empat instance
sekaligus dan k6 membagi permintaan secara acak ke port 8000-8003. Angka yang
diperoleh tetap bukan angka produksi; server produksi dengan Nginx dan PHP-FPM akan
berperilaku berbeda.

**Konfigurasi pengembangan.** Pengujian dijalankan pada konfigurasi apa adanya,
tanpa `config:cache`, `route:cache`, maupun `view:cache`, dan dengan `APP_DEBUG`
sesuai isi `.env` saat ini. Konfigurasi ini memperlambat respons dibanding mode
produksi. Keputusan ini diambil agar tidak ada berkas proyek yang diubah.

**Basis data di Neon.** Aplikasi terhubung ke PostgreSQL yang dihosting Neon, bukan
basis data lokal. Setiap angka response time memuat waktu tempuh jaringan ke Neon.
Compute Neon juga menidurkan diri saat menganggur, sehingga permintaan pertama
setelah jeda akan jauh lebih lambat. Smoke Testing dijalankan lebih dulu agar
compute sudah bangun sebelum skenario lain dimulai.

**Tanpa caching aplikasi.** Telaah kode menemukan `PublikController` dan
`InformasiController` tidak memakai `Cache::` sama sekali. Setiap permintaan ke
halaman publik menjalankan query ke Neon. Ini perkiraan bottleneck utama, dan
pengujian ini dirancang untuk membuktikan atau membantahnya.
