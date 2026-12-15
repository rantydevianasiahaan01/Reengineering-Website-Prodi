# Tambahan · Kelola Karya & Proyek Mahasiswa

## Kondisi sebelumnya
- Tabel `karya_mahasiswa` dan `karya_mahasiswa_anggota` sudah ada, dan halaman publik /mahasiswa sudah membaca karya berstatus `terbit`.
- Belum ada halaman admin untuk mengisinya, sehingga bagian "Karya & Proyek Mahasiswa" selalu kosong.
- Database Neon (dan salinan lokal) berisi 0 karya, jadi belum ada contoh data asli.

## Yang dibuat
- Admin → **Data Mahasiswa** → tab baru **Karya Mahasiswa**: daftar, tambah, ubah, hapus. Hak akses: super admin dan admin (sama seperti prestasi/TA).
- Isian: judul, jenis (aplikasi/penelitian/desain/startup/lainnya), tahun, ringkasan, NIM anggota tim (dipisah koma, harus terdaftar), dosen pembimbing, tautan demo, tautan repositori, gambar (JPG/PNG ≤ 2 MB), status Terbit/Draf.
- Publik /mahasiswa: kartu karya kini menampilkan gambar, jenis · tahun, nama anggota tim, pembimbing, dan tautan Demo/Repositori. Bagian ini punya jangkar `#karya`.
- Tidak ada perubahan struktur database (tidak perlu migrate).

## Berkas berubah
- `app/Http/Controllers/Admin/KaryaController.php` (baru)
- `app/Http/Controllers/Admin/HalamanController.php`, `app/Http/Controllers/PublikController.php`
- `routes/web.php`, `config/prodi.php`
- `resources/js/Pages/Admin/Mahasiswa/Index.jsx`, `resources/js/Pages/Publik/Mahasiswa.jsx`
- `tests/Feature/KaryaMahasiswaTest.php` (baru, 4 tes)
