# Tambahan · Optimasi foto saat diunggah (pendukung PB-14, PB-22, PB-28, PB-29)

**Sprint:** 6 · **Alasan:** foto langsung dari kamera HP (1,5–2 MB) membuat halaman publik berat.

## Yang dikerjakan
- `App\Support\Gambar::optimasi()` dipanggil otomatis oleh `Berkas::simpan()` untuk **semua foto**:
  foto dosen, foto prestasi, galeri, poster kegiatan, logo lowongan.
- Foto diperkecil agar muat di **1200 × 1600 piksel** (foto kecil tidak diperbesar).
- JPG dikompres **kualitas 80**, progresif (tampil bertahap di koneksi lambat). PNG tetap PNG supaya logo transparan aman.
- Rotasi foto HP (EXIF) diluruskan, dan **metadata EXIF ikut terbuang** (termasuk lokasi GPS) — lebih aman untuk privasi.
- Ukuran & checksum di tabel `berkas` mencatat file hasil optimasi.
- Aman bila server tidak punya ekstensi GD / gambar tidak terbaca: file asli tetap disimpan seperti sebelumnya.
- Batas unggah tetap 2 MB per foto.

## Hasil uji
Foto 4000 × 3000 px (9 MB, kualitas 95) → 1200 × 900 px, ±400 KB. Foto/ikon kecil tidak diubah.

## File
- `app/Support/Gambar.php` (baru), `app/Support/Berkas.php`
- `tests/Unit/GambarTest.php`

## Cara uji
Unggah foto prestasi / galeri dari HP → cek ukuran file di `storage/app/public/...` (jauh lebih kecil, lebar 1200 px).
`php artisan test --filter=Gambar` (butuh `extension=gd` aktif di php.ini — biasanya sudah aktif).
