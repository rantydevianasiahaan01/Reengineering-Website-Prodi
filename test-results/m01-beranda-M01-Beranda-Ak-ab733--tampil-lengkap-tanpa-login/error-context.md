# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: m01-beranda.spec.mjs >> M01 Beranda & Akses Publik >> TC-M01-10 Beranda tampil lengkap tanpa login
- Location: tests-e2e\m01-beranda.spec.mjs:33:5

# Error details

```
Error: expect(locator).toBeVisible() failed

Locator: getByText(/Menjadi program studi informatika unggul di kawasan Danau Toba/i)
Expected: visible
Timeout: 15000ms
Error: element(s) not found

Call log:
  - Expect "toBeVisible" getByText(/Menjadi program studi informatika unggul di kawasan Danau Toba/i) with timeout 15000ms
  - waiting for getByText(/Menjadi program studi informatika unggul di kawasan Danau Toba/i)

```

```yaml
- link "Lewati ke konten":
  - /url: "#konten"
- text: Fakultas Informatika dan Teknik Elektro · Institut Teknologi Del
- navigation "Tautan sistem kampus":
  - link "CIS ↗ (membuka tab baru)":
    - /url: https://cis.del.ac.id/user/login
  - link "E-Learning":
    - /url: "#"
  - link "Repositori TA":
    - /url: "#"
  - link "HIMASTI ↗ (membuka tab baru)":
    - /url: https://www.instagram.com/himasti_itdel/
  - group "Pengaturan bahasa":
    - button "ID" [pressed]
    - button "EN"
  - button "Aktifkan mode gelap": Gelap
  - link "Login Admin":
    - /url: http://127.0.0.1:18000/login
- banner:
  - link "Logo Institut Teknologi Del S1 Informatika Institut Teknologi Del":
    - /url: http://127.0.0.1:18000/
    - img "Logo Institut Teknologi Del"
    - strong: S1 Informatika
    - text: Institut Teknologi Del
  - navigation "Menu utama":
    - link "Beranda":
      - /url: http://127.0.0.1:18000/
    - link "Profil":
      - /url: http://127.0.0.1:18000/profil
    - link "Dosen":
      - /url: http://127.0.0.1:18000/dosen
    - link "Mahasiswa":
      - /url: http://127.0.0.1:18000/mahasiswa
    - link "Kegiatan":
      - /url: http://127.0.0.1:18000/kegiatan
    - link "Berita":
      - /url: http://127.0.0.1:18000/berita
    - link "Riset":
      - /url: http://127.0.0.1:18000/riset
    - link "Alumni":
      - /url: http://127.0.0.1:18000/alumni
    - link "Kontak":
      - /url: http://127.0.0.1:18000/kontak
    - link "Daftar PMB (membuka tab baru)":
      - /url: https://spmbdel.del.ac.id/
- main:
  - region "Sorotan program studi":
    - group "3 dari 8":
      - text: Fasilitas Kampus
      - heading "Gedung Kuliah Berpanel Surya" [level=2]
      - paragraph: Ruang kuliah dan laboratorium dengan pemandangan Danau Toba, mendukung kampus yang ramah lingkungan.
      - link "Lihat Profil":
        - /url: /profil
      - img "Gedung kuliah beratap panel surya di depan lapangan rumput kampus"
      - button "Slide sebelumnya"
      - button "Slide berikutnya"
      - button "Ke slide 1"
      - button "Ke slide 2"
      - button "Ke slide 3"
      - button "Ke slide 4"
      - button "Ke slide 5"
      - button "Ke slide 6"
      - button "Ke slide 7"
      - button "Ke slide 8"
    - navigation "Akses cepat":
      - link "Kalender Akademik":
        - /url: /kalender
      - link "Info Penerimaan Mahasiswa Baru":
        - /url: /pmb
      - link "Kurikulum & RPS":
        - /url: /kurikulum
      - link "Profil & Visi Misi":
        - /url: /profil
  - region "Angka program studi": Baik Sekali Peringkat akreditasi BAN-PT / LAM INFOKOM 14 Dosen tetap, 5 bergelar doktor 224 Mahasiswa aktif 100% Lulusan bekerja ≤ 6 bulan (tracer study)
  - region "Statistik Kepakaran & Lulusan":
    - heading "Statistik Kepakaran & Lulusan" [level=2]
    - paragraph: Diperbarui otomatis dari data prodi.
    - heading "Dosen per Kelompok Keahlian" [level=3]
    - list:
      - listitem:
        - text: KCD Kecerdasan Buatan & Data Science
        - strong: 5 dosen
        - 'img "Kecerdasan Buatan & Data Science: 5 dari 13 dosen (38%)"'
      - listitem:
        - text: RPL Rekayasa Perangkat Lunak
        - strong: 5 dosen
        - 'img "Rekayasa Perangkat Lunak: 5 dari 13 dosen (38%)"'
      - listitem:
        - text: JKS Jaringan & Keamanan Siber
        - strong: 3 dosen
        - 'img "Jaringan & Keamanan Siber: 3 dari 13 dosen (23%)"'
      - listitem:
        - text: SIT Sistem Informasi & Tata Kelola TI
        - strong: 0 dosen
        - 'img "Sistem Informasi & Tata Kelola TI: 0 dari 13 dosen (0%)"'
    - text: Total 13 dosen yang ditampilkan di situs. 224 Mahasiswa aktif 474 Alumni (lulusan)
    - link "Statistik mahasiswa per angkatan →":
      - /url: /mahasiswa
    - link "Tracer study alumni →":
      - /url: /alumni
  - heading "Layanan Akademik Cepat" [level=2]
  - paragraph: Semua yang mahasiswa aktif butuhkan, satu klik.
  - link "Kalender Akademik Jadwal KRS, UTS, UAS, dan wisuda semester ini.":
    - /url: /kalender
    - strong: Kalender Akademik
    - text: Jadwal KRS, UTS, UAS, dan wisuda semester ini.
  - link "Jadwal Kuliah Jadwal per kelas, ruang, dan dosen pengampu.":
    - /url: /layanan#jadwal
    - strong: Jadwal Kuliah
    - text: Jadwal per kelas, ruang, dan dosen pengampu.
  - link "Tugas Akhir / Skripsi Alur, template, pendaftaran seminar & sidang.":
    - /url: /layanan#ta
    - strong: Tugas Akhir / Skripsi
    - text: Alur, template, pendaftaran seminar & sidang.
  - link "Kerja Praktik & MBKM Syarat, mitra, dan konversi SKS.":
    - /url: /layanan#kp
    - strong: Kerja Praktik & MBKM
    - text: Syarat, mitra, dan konversi SKS.
  - link "Layanan Surat Surat aktif kuliah, rekomendasi, izin riset.":
    - /url: /layanan#surat
    - strong: Layanan Surat
    - text: Surat aktif kuliah, rekomendasi, izin riset.
  - link "Unduhan Formulir Formulir dan panduan akademik terbaru.":
    - /url: /layanan#unduhan
    - strong: Unduhan Formulir
    - text: Formulir dan panduan akademik terbaru.
  - link "Dosen Wali Cari dosen pembimbing akademik Anda.":
    - /url: /layanan#wali
    - strong: Dosen Wali
    - text: Cari dosen pembimbing akademik Anda.
  - link "Beasiswa Info beasiswa internal dan eksternal.":
    - /url: /layanan#beasiswa
    - strong: Beasiswa
    - text: Info beasiswa internal dan eksternal.
  - heading "Bidang Peminatan" [level=2]
  - paragraph: Kelompok keahlian dan mata kuliah pilihan.
  - link "Struktur kurikulum & RPS →":
    - /url: /kurikulum
  - article:
    - text: JKS
    - heading "Jaringan & Keamanan Siber" [level=3]
    - paragraph: Infrastruktur jaringan, IoT, dan keamanan informasi
  - article:
    - text: KCD
    - heading "Kecerdasan Buatan & Data Science" [level=3]
    - paragraph: Pembelajaran mesin, pengolahan data, dan analitik
  - article:
    - text: RPL
    - heading "Rekayasa Perangkat Lunak" [level=3]
    - paragraph: Pengembangan, arsitektur, dan pengujian perangkat lunak
  - article:
    - text: SIT
    - heading "Sistem Informasi & Tata Kelola TI" [level=3]
    - paragraph: Sistem informasi, basis data, dan tata kelola TI
  - text: Visi · Misi · CPL
  - heading "Profil Lulusan & Capaian Pembelajaran" [level=2]
  - paragraph: "Visi: Menjadi Prodi Unggulan yang memanfaatkan Teknologi untuk mengembangkan Potensi Lokal demi Kemajuan Bangsa Profil lulusan dan CPL disusun mengacu pada KKNI level 6 dan rekomendasi APTIKOM."
  - link "Baca visi, misi & tujuan lengkap →":
    - /url: /profil
  - strong: Software Engineer
  - text: Merancang dan membangun aplikasi berkualitas dalam tim.
  - strong: Data Scientist / AI Engineer
  - text: Mengolah data dan membangun model cerdas.
  - strong: Network & Security Engineer
  - text: Mengamankan dan mengelola infrastruktur TI.
  - strong: Akademisi & Peneliti
  - text: Siap melanjutkan studi S2 dan riset informatika.
  - heading "Dosen Unggulan & Kepakaran" [level=2]
  - paragraph: Profil terhubung ke SINTA, Google Scholar, dan ORCID.
  - link "Semua dosen →":
    - /url: /dosen
  - link "BS Dr. Budi Santoso, M.Kom. Lektor Rekayasa perangkat lunak, arsitektur sistem":
    - /url: /dosen/1
    - text: BS
    - strong: Dr. Budi Santoso, M.Kom.
    - text: Lektor Rekayasa perangkat lunak, arsitektur sistem
  - link "SR Siti Rahma, M.T. Asisten Ahli Pembelajaran mesin, analitik data":
    - /url: /dosen/2
    - text: SR
    - strong: Siti Rahma, M.T.
    - text: Asisten Ahli Pembelajaran mesin, analitik data
  - link "RD Ranty Deviana Siahaan, S.Kom., M.Eng. Asisten Ahli Human-Centered AI, Adaptive Digital Learning Systems, Software Engineering, Human-Computer Interaction":
    - /url: /dosen/7
    - text: RD
    - strong: Ranty Deviana Siahaan, S.Kom., M.Eng.
    - text: Asisten Ahli Human-Centered AI, Adaptive Digital Learning Systems, Software Engineering, Human-Computer Interaction
  - link "AC Dr. Arlinta Christy Barus, ST., M.InfoTech. Lektor Kepala":
    - /url: /dosen/8
    - text: AC
    - strong: Dr. Arlinta Christy Barus, ST., M.InfoTech.
    - text: Lektor Kepala
  - heading "Agenda Kegiatan" [level=2]
  - paragraph: Seminar, workshop, dan kegiatan akademik pilihan program studi.
  - link "Semua kegiatan →":
    - /url: http://127.0.0.1:18000/kegiatan
  - link "seminar Webinar AI 7 Desember 2026 Lihat detail →":
    - /url: /kegiatan/1
    - text: seminar
    - strong: Webinar AI
    - text: 7 Desember 2026 Lihat detail →
  - link "workshop Workshop Pengujian Terbuka SQA 30 Desember 2026 · Auditorium IT Del Lihat detail →":
    - /url: /kegiatan/3
    - text: workshop
    - strong: Workshop Pengujian Terbuka SQA
    - text: 30 Desember 2026 · Auditorium IT Del Lihat detail →
  - heading "Penelitian & Pengabdian" [level=2]
  - list:
    - listitem:
      - text: Penelitian · 2026
      - strong: Riset Kecerdasan Buatan Terapan SQA
    - listitem:
      - text: jurnal · scopus
      - strong: Publikasi Terverifikasi SQA 2026
    - listitem:
      - text: Pengabdian · 2026
      - strong: PkM Literasi Digital SQA
  - link "Semua penelitian →":
    - /url: /riset
  - heading "Kerja Sama & Mitra Industri" [level=2]
  - paragraph: Mitra magang, MBKM, sertifikasi, dan riset bersama.
  - list "Sebagian mitra program studi":
    - listitem:
      - img "PT Telkomsel"
    - listitem:
      - img "STEI ITB (Institut Teknologi Bandung)"
    - listitem:
      - img "BRIN (Badan Riset dan Inovasi Nasional)"
    - listitem:
      - img "Capital A / Air Asia Academy"
    - listitem:
      - img "Universitas Gadjah Mada (UGM)"
    - listitem:
      - img "Poltek SSN (Politeknik Siber dan Sandi Negara)"
  - link "Semua mitra →":
    - /url: http://127.0.0.1:18000/profil#mitra
  - link "Ajukan kerja sama →":
    - /url: /formulir/kerja-sama
  - heading "Berita Prodi" [level=2]
  - link "Semua berita →":
    - /url: http://127.0.0.1:18000/berita
  - link "Prestasi 16 Desember 2026 Mahasiswa Informatika IT Del Raih Prestasi Nasional Baca selengkapnya →":
    - /url: http://127.0.0.1:18000/berita/berita-sqa-unggulan-2026
    - text: Prestasi 16 Desember 2026
    - strong: Mahasiswa Informatika IT Del Raih Prestasi Nasional
    - text: Baca selengkapnya →
  - link "Kerja Sama 15 Desember 2026 Pengabdian Kepada Masyarakat di SMK Negeri 1 Sigumpar Baca selengkapnya →":
    - /url: http://127.0.0.1:18000/berita/pengabdian-kepada-masyarakat-di-smk-negeri-1-sigumpar
    - text: Kerja Sama 15 Desember 2026
    - strong: Pengabdian Kepada Masyarakat di SMK Negeri 1 Sigumpar
    - text: Baca selengkapnya →
  - heading "Pengumuman" [level=2]
  - link "Semua pengumuman →":
    - /url: http://127.0.0.1:18000/pengumuman
  - list:
    - listitem:
      - link "PENTING Jadwal Pengisian KRS Semester Genap 2026 16 Desember 2026":
        - /url: http://127.0.0.1:18000/pengumuman/pengumuman-sqa-kalender-2026
        - text: PENTING
        - strong: Jadwal Pengisian KRS Semester Genap 2026
        - text: 16 Desember 2026
    - listitem:
      - link "PENTING LIBUR NATAL 2026, TAHUN BARU 2027, DAN LIBUR SEMESTER GASAL T.A. 2026/2027 15 Desember 2026":
        - /url: http://127.0.0.1:18000/pengumuman/libur-natal-2026-tahun-baru-2027-dan-libur-semester-gasal-ta-20262027
        - text: PENTING
        - strong: LIBUR NATAL 2026, TAHUN BARU 2027, DAN LIBUR SEMESTER GASAL T.A. 2026/2027
        - text: 15 Desember 2026
  - heading "Penjaminan Mutu & Transparansi" [level=2]
  - paragraph: Sertifikat akreditasi, dokumen SPMI, survei kepuasan, dan tracer study tersedia untuk publik.
  - link "Sertifikat Akreditasi":
    - /url: /profil#akreditasi
  - link "Tracer Study":
    - /url: /alumni
  - link "Dokumen SPMI":
    - /url: http://127.0.0.1:18000/dokumen-mutu
- contentinfo:
  - heading "S1 Informatika" [level=3]
  - text: "Jl. Sisingamangaraja, Sitoluama, Laguboti, Toba, Sumatera Utara Kabupaten Toba, 22381 [Telepon] · [Email prodi] Layanan: Senin–Jumat, 08.00–16.00"
  - heading "Akademik" [level=3]
  - link "Kurikulum & RPS":
    - /url: http://127.0.0.1:18000/kurikulum
  - link "Kalender Akademik":
    - /url: http://127.0.0.1:18000/kalender
  - link "Galeri":
    - /url: http://127.0.0.1:18000/galeri
  - link "Unduhan Formulir":
    - /url: http://127.0.0.1:18000/layanan#unduhan
  - heading "Tautan" [level=3]
  - link "Universitas":
    - /url: "#"
  - link "Fakultas":
    - /url: "#"
  - link "PDDikti":
    - /url: "#"
  - link "HIMASTI (Himpunan Mahasiswa Informatika) ↗ (membuka tab baru)":
    - /url: https://www.instagram.com/himasti_itdel/
  - heading "Layanan & Aduan" [level=3]
  - link "Kontak & Kirim Pesan":
    - /url: http://127.0.0.1:18000/kontak
  - link "Helpdesk akademik":
    - /url: http://127.0.0.1:18000/formulir/helpdesk
  - link "Kotak saran & pengaduan":
    - /url: http://127.0.0.1:18000/formulir/saran-pengaduan
  - link "FAQ":
    - /url: http://127.0.0.1:18000/layanan#faq
  - text: © 2014 Program Studi S1 Informatika, Institut Teknologi Del
```

# Test source

```ts
  1  | import { expect } from '@playwright/test';
  2  | import { pgScalar, test } from './helpers.mjs';
  3  | 
  4  | test.describe('M01 Beranda & Akses Publik', () => {
  5  |     test('TC-M01-08 Dokumen mutu tanpa akses publik tersembunyi & unduhan ditolak', async ({ page }) => {
  6  |         await page.goto('/dokumen-mutu');
  7  |         await expect(page.getByText('SOP Mutu Akademik Publik SQA')).toBeVisible();
  8  |         await expect(page.getByText('Manual Audit Internal Rahasia SQA')).toHaveCount(0);
  9  | 
  10 |         const internalId = pgScalar("SELECT id FROM dokumen_mutu WHERE nomor_dokumen = 'SPMI-IF/MAN/SQA-INT'");
  11 |         const res = await page.request.get(`/dokumen-mutu/${internalId}/unduh`);
  12 |         expect([403, 404]).toContain(res.status());
  13 |     });
  14 | 
  15 |     test('TC-M01-09 Pengunjung membaca berita dan mengunduh dokumen mutu publik via layanan', async ({ page }) => {
  16 |         await page.goto('/');
  17 |         await page.getByRole('link', { name: /Mahasiswa Informatika IT Del Raih Prestasi Nasional/i }).first().click();
  18 |         await expect(page).toHaveURL(/\/berita\/berita-sqa-unggulan-2026/);
  19 |         await expect(page.getByText(/Prestasi membanggakan diraih/i)).toBeVisible();
  20 | 
  21 |         await page.goto('/layanan#unduhan');
  22 |         const linkMutu = page.locator('#unduhan a[href*="/dokumen-mutu"]').first();
  23 |         await expect(linkMutu).toBeVisible();
  24 |         await linkMutu.click();
  25 |         await expect(page).toHaveURL(/\/dokumen-mutu/);
  26 | 
  27 |         const pubId = pgScalar("SELECT id FROM dokumen_mutu WHERE nomor_dokumen = 'SPMI-IF/SOP/SQA-PUB'");
  28 |         const dlRes = await page.request.get(`/dokumen-mutu/${pubId}/unduh`);
  29 |         expect(dlRes.status()).toBe(200);
  30 |         expect(dlRes.headers()['content-type']).toContain('application/pdf');
  31 |     });
  32 | 
  33 |     test('TC-M01-10 Beranda tampil lengkap tanpa login', async ({ page }) => {
  34 |         await page.goto('/');
> 35 |         await expect(page.getByText(/Menjadi program studi informatika unggul di kawasan Danau Toba/i)).toBeVisible();
     |                                                                                                         ^ Error: expect(locator).toBeVisible() failed
  36 |         await expect(page.getByRole('heading', { name: /Dosen Unggulan & Kepakaran/i })).toBeVisible();
  37 |         await expect(page.locator('#agenda-beranda')).toBeVisible();
  38 |         await expect(page.locator('#agenda-beranda')).toContainText('Workshop Pengujian Terbuka SQA');
  39 |         await expect(page.getByText('Mahasiswa Informatika IT Del Raih Prestasi Nasional')).toBeVisible();
  40 |         await expect(page.getByText('Jadwal Pengisian KRS Semester Genap 2026')).toBeVisible();
  41 |         await expect(page.getByText('Riset Kecerdasan Buatan Terapan SQA')).toBeVisible();
  42 |     });
  43 | 
  44 |     test('TC-M01-12 Tombol Daftar PMB memakai tautan PMB yang dikonfigurasi', async ({ page }) => {
  45 |         await page.goto('/');
  46 |         const btnPmb = page.locator('#main-nav a.btn').first();
  47 |         await expect(btnPmb).toBeVisible();
  48 |         await expect(btnPmb).toContainText(/Daftar PMB/i);
  49 |         const href = await btnPmb.getAttribute('href');
  50 |         expect(href).toBeTruthy();
  51 | 
  52 |         await page.goto('/pmb');
  53 |         await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
  54 |     });
  55 | 
  56 |     test('TC-M01-15 Mengganti bahasa ID dan EN pada Beranda', async ({ page }) => {
  57 |         await page.goto('/');
  58 |         await page.getByRole('button', { name: 'EN', exact: true }).click();
  59 |         await expect(page.getByRole('heading', { name: /Featured Lecturers & Expertise/i })).toBeVisible();
  60 | 
  61 |         await page.reload();
  62 |         await expect(page.getByRole('heading', { name: /Featured Lecturers & Expertise/i })).toBeVisible();
  63 | 
  64 |         await page.getByRole('button', { name: 'ID', exact: true }).click();
  65 |         await expect(page.getByRole('heading', { name: /Dosen Unggulan & Kepakaran/i })).toBeVisible();
  66 |     });
  67 | });
  68 | 
```