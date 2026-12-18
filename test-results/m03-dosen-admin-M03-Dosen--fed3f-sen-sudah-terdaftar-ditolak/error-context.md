# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: m03-dosen-admin.spec.mjs >> M03 Dosen (Admin) >> TC-M03-04 Email dosen sudah terdaftar ditolak
- Location: tests-e2e\m03-dosen-admin.spec.mjs:9:5

# Error details

```
Test timeout of 60000ms exceeded.
```

```
Error: locator.fill: Test timeout of 60000ms exceeded.
Call log:
  - waiting for getByLabel('Email kampus *')

```

# Page snapshot

```yaml
- generic [ref=f1e2]:
  - link "Lewati ke konten" [ref=f1e3] [cursor=pointer]:
    - /url: "#konten"
  - generic [ref=f1e4]:
    - complementary "Navigasi admin" [ref=f1e5]:
      - link "Admin Prodi S1 Informatika" [ref=f1e6] [cursor=pointer]:
        - /url: /admin
        - generic [aria-hidden] [ref=f1e7]: </>
        - generic [ref=f1e8]:
          - strong [ref=f1e9]: Admin Prodi
          - generic [ref=f1e10]: S1 Informatika
      - navigation "Menu admin" [ref=f1e11]:
        - generic [ref=f1e12]: Utama
        - link "Dashboard" [ref=f1e13] [cursor=pointer]:
          - /url: /admin
        - generic [ref=f1e14]: Konten prodi
        - link "Profil & Visi Misi" [ref=f1e15] [cursor=pointer]:
          - /url: /admin/profil
        - link "Data Dosen" [ref=f1e16] [cursor=pointer]:
          - /url: /admin/dosen
        - link "Data Mahasiswa" [ref=f1e17] [cursor=pointer]:
          - /url: /admin/mahasiswa
        - link "Riset & Publikasi" [ref=f1e18] [cursor=pointer]:
          - /url: /admin/riset
        - link "Kegiatan" [ref=f1e19] [cursor=pointer]:
          - /url: /admin/kegiatan
        - link "Alumni & Tracer" [ref=f1e20] [cursor=pointer]:
          - /url: /admin/alumni
        - link "Berita, Pengumuman & Mitra" [ref=f1e21] [cursor=pointer]:
          - /url: /admin/berita
        - link "Kurikulum & RPS" [ref=f1e22] [cursor=pointer]:
          - /url: /admin/kurikulum
        - link "Kalender Akademik" [ref=f1e23] [cursor=pointer]:
          - /url: /admin/kalender
        - link "Dokumen Mutu" [ref=f1e24] [cursor=pointer]:
          - /url: /admin/dokumen-mutu
        - link "Pesan Masuk" [ref=f1e25] [cursor=pointer]:
          - /url: /admin/pesan
        - link "Layanan Masuk" [ref=f1e26] [cursor=pointer]:
          - /url: /admin/layanan
        - link "SINTA & Scopus" [ref=f1e27] [cursor=pointer]:
          - /url: /admin/sinkronisasi
        - link "Unggah Banyak File" [ref=f1e28] [cursor=pointer]:
          - /url: /admin/unggah
      - generic [ref=f1e29]:
        - generic [ref=f1e30]: "Bahasa:"
        - button "ID" [pressed] [ref=f1e31] [cursor=pointer]
        - generic [aria-hidden] [ref=f1e32]: "|"
        - button "EN" [ref=f1e33] [cursor=pointer]
      - button "Aktifkan mode gelap" [ref=f1e34] [cursor=pointer]: Mode Gelap
      - link "Lihat situs publik ↗" [ref=f1e37] [cursor=pointer]:
        - /url: /
      - button "Keluar (Admin Prodi Uji)" [ref=f1e38] [cursor=pointer]
    - main [ref=f1e39]:
      - generic [ref=f1e40]:
        - generic [ref=f1e42]:
          - heading "Data Dosen" [level=1] [ref=f1e43]
          - text: Tambah data dosen baru
        - link "← Kembali ke Daftar Dosen" [ref=f1e45] [cursor=pointer]:
          - /url: /admin/dosen
      - generic [ref=f1e46]:
        - generic [ref=f1e47]:
          - heading "Formulir Dosen" [level=2] [ref=f1e48]
          - generic [ref=f1e49]: Kolom bertanda * wajib diisi
        - group "Identitas Pribadi" [ref=f1e50]:
          - generic [ref=f1e52]:
            - generic [ref=f1e53]:
              - text: Nama lengkap *
              - textbox "Nama lengkap *" [active] [required] [ref=f1e54]:
                - /placeholder: Nama tanpa gelar
                - text: Dosen Email Duplikat
            - generic [ref=f1e55]:
              - text: Gelar depan
              - textbox "Gelar depan" [ref=f1e56]:
                - /placeholder: Dr.
            - generic [ref=f1e57]:
              - text: Gelar belakang
              - textbox "Gelar belakang" [ref=f1e58]:
                - /placeholder: S.Kom., M.Kom.
            - generic [ref=f1e59]:
              - text: Jenis kelamin
              - combobox "Jenis kelamin" [ref=f1e60]:
                - option "Pilih" [selected]
                - option "Laki-laki"
                - option "Perempuan"
            - generic [ref=f1e61]:
              - text: Email kampus
              - textbox "Email kampus" [ref=f1e62]:
                - /placeholder: nama@del.ac.id (opsional)
            - generic [ref=f1e63]:
              - text: No. telepon
              - textbox "No. telepon" [ref=f1e64]:
                - /placeholder: 08xx
        - group "Kepegawaian" [ref=f1e65]:
          - generic [ref=f1e67]:
            - generic [ref=f1e68]:
              - text: NIDN / NIDK *
              - textbox "NIDN / NIDK *" [required] [ref=f1e69]:
                - /placeholder: 10 digit
            - generic [ref=f1e70]:
              - text: NIP
              - textbox "NIP" [ref=f1e71]:
                - /placeholder: 18 digit (opsional)
            - generic [ref=f1e72]:
              - text: Status kepegawaian *
              - combobox "Status kepegawaian *" [ref=f1e73]:
                - option "Dosen tetap" [selected]
                - option "Dosen tidak tetap"
                - option "Dosen luar biasa"
                - option "Tugas belajar"
            - generic [ref=f1e74]:
              - text: Jabatan fungsional
              - combobox "Jabatan fungsional" [ref=f1e75]:
                - option "Belum ada / pilih" [selected]
                - option "Tenaga Pengajar"
                - option "Asisten Ahli"
                - option "Lektor"
                - option "Lektor Kepala"
                - option "Profesor"
            - generic [ref=f1e76]:
              - text: TMT jabatan fungsional
              - textbox "TMT jabatan fungsional" [ref=f1e77]
            - generic [ref=f1e78]:
              - text: Sertifikasi dosen
              - combobox "Sertifikasi dosen" [ref=f1e79]:
                - option "Sudah"
                - option "Belum" [selected]
        - group "Kepakaran" [ref=f1e80]:
          - generic [ref=f1e82]:
            - generic [ref=f1e83]:
              - text: Kelompok keahlian
              - combobox "Kelompok keahlian" [ref=f1e84]:
                - option "Pilih kelompok keahlian" [selected]
                - option "Jaringan & Keamanan Siber"
                - option "Kecerdasan Buatan & Data Science"
                - option "Rekayasa Perangkat Lunak"
                - option "Sistem Informasi & Tata Kelola TI"
            - generic [ref=f1e85]:
              - text: Bidang keahlian (pisahkan koma)
              - textbox "Bidang keahlian (pisahkan koma)" [ref=f1e86]:
                - /placeholder: Machine learning, NLP
        - group "Identitas Akademik Daring" [ref=f1e87]:
          - generic [ref=f1e89]:
            - generic [ref=f1e90]:
              - text: ID SINTA
              - textbox "ID SINTA" [ref=f1e91]:
                - /placeholder: Angka ID SINTA
            - generic [ref=f1e92]:
              - text: Scopus Author ID
              - textbox "Scopus Author ID" [ref=f1e93]:
                - /placeholder: Angka Author ID
            - generic [ref=f1e94]:
              - text: Google Scholar URL
              - textbox "Google Scholar URL" [ref=f1e95]:
                - /placeholder: https://scholar.google.com/…
            - generic [ref=f1e96]:
              - text: ORCID
              - textbox "ORCID" [ref=f1e97]:
                - /placeholder: 0000-0000-0000-0000
            - generic [ref=f1e98]:
              - text: ID GARUDA
              - textbox "ID GARUDA" [ref=f1e99]:
                - /placeholder: Nomor
        - group "Riwayat Pendidikan" [ref=f1e100]:
          - paragraph [ref=f1e102]: Kosongkan baris jenjang yang tidak ada. Ijazah tersimpan privat (tidak tampil di situs publik).
          - table [ref=f1e104]:
            - rowgroup [ref=f1e105]:
              - row [ref=f1e106]:
                - columnheader "Jenjang" [ref=f1e107]
                - columnheader "Perguruan tinggi" [ref=f1e108]
                - columnheader "Program studi" [ref=f1e109]
                - columnheader "Tahun lulus" [ref=f1e110]
                - columnheader "Ijazah (PDF)" [ref=f1e111]
            - rowgroup [ref=f1e112]:
              - row [ref=f1e113]:
                - rowheader "S1" [ref=f1e114]
                - cell [ref=f1e115]:
                  - textbox "Perguruan tinggi S1" [ref=f1e116]:
                    - /placeholder: Nama perguruan tinggi
                - cell [ref=f1e117]:
                  - textbox "Program studi S1" [ref=f1e118]:
                    - /placeholder: Program studi
                - cell [ref=f1e119]:
                  - spinbutton "Tahun lulus S1" [ref=f1e120]
                - cell "Ijazah S1 Format PDF, maks. 5 MB." [ref=f1e121]:
                  - button "Ijazah S1" [ref=f1e122]
                  - generic [ref=f1e123]: Format PDF, maks. 5 MB.
              - row [ref=f1e124]:
                - rowheader "S2" [ref=f1e125]
                - cell [ref=f1e126]:
                  - textbox "Perguruan tinggi S2" [ref=f1e127]:
                    - /placeholder: Nama perguruan tinggi
                - cell [ref=f1e128]:
                  - textbox "Program studi S2" [ref=f1e129]:
                    - /placeholder: Program studi
                - cell [ref=f1e130]:
                  - spinbutton "Tahun lulus S2" [ref=f1e131]
                - cell "Ijazah S2 Format PDF, maks. 5 MB." [ref=f1e132]:
                  - button "Ijazah S2" [ref=f1e133]
                  - generic [ref=f1e134]: Format PDF, maks. 5 MB.
              - row [ref=f1e135]:
                - rowheader "S3" [ref=f1e136]
                - cell [ref=f1e137]:
                  - textbox "Perguruan tinggi S3" [ref=f1e138]:
                    - /placeholder: Nama perguruan tinggi
                - cell [ref=f1e139]:
                  - textbox "Program studi S3" [ref=f1e140]:
                    - /placeholder: Program studi
                - cell [ref=f1e141]:
                  - spinbutton "Tahun lulus S3" [ref=f1e142]
                - cell "Ijazah S3 Format PDF, maks. 5 MB." [ref=f1e143]:
                  - button "Ijazah S3" [ref=f1e144]
                  - generic [ref=f1e145]: Format PDF, maks. 5 MB.
        - group "Foto, Biografi & Visibilitas" [ref=f1e146]:
          - generic [ref=f1e148]:
            - generic [ref=f1e149]:
              - text: Foto resmi (JPG/PNG, maks. 2 MB, rasio 3:4)
              - generic [ref=f1e150]: Belum ada foto
              - button "Foto resmi (JPG/PNG, maks. 2 MB, rasio 3:4) Belum ada foto Format JPG/PNG, maks. 2 MB." [ref=f1e151]
              - generic [ref=f1e152]: Format JPG/PNG, maks. 2 MB.
            - generic [ref=f1e153]:
              - text: Biografi singkat
              - textbox "Biografi singkat" [ref=f1e154]:
                - /placeholder: Fokus riset, pengalaman, minat pengajaran
          - generic [ref=f1e155]:
            - generic [ref=f1e156]:
              - checkbox "Tampilkan di situs publik" [checked] [ref=f1e157]
              - text: Tampilkan di situs publik
            - generic [ref=f1e158]:
              - checkbox "Tampilkan email" [ref=f1e159]
              - text: Tampilkan email
            - generic [ref=f1e160]:
              - checkbox "Beri akses login dosen (edit profil sendiri)" [ref=f1e161]
              - text: Beri akses login dosen (edit profil sendiri)
        - generic [ref=f1e162]:
          - link "Batal" [ref=f1e163] [cursor=pointer]:
            - /url: /admin/dosen
          - button "Simpan Dosen" [ref=f1e164] [cursor=pointer]
```

# Test source

```ts
  1   | import { expect } from '@playwright/test';
  2   | import { loginAdmin, makeCsvUpload, resetMock, setMockMode, test } from './helpers.mjs';
  3   | 
  4   | test.describe('M03 Dosen (Admin)', () => {
  5   |     test.afterEach(async () => {
  6   |         await resetMock();
  7   |     });
  8   | 
  9   |     test('TC-M03-04 Email dosen sudah terdaftar ditolak', async ({ page }) => {
  10  |         await loginAdmin(page);
  11  |         await page.goto('/admin/dosen');
  12  |         await page.getByRole('link', { name: '+ Tambah Dosen' }).click();
  13  | 
  14  |         await page.getByLabel('Nama lengkap *').fill('Dosen Email Duplikat');
> 15  |         await page.getByLabel('Email kampus *').fill('dosen01@uji.test');
      |                                                 ^ Error: locator.fill: Test timeout of 60000ms exceeded.
  16  |         await page.getByLabel('NIDN / NIDK *').fill('0987654321');
  17  |         await page.getByRole('button', { name: 'Simpan Dosen' }).click();
  18  | 
  19  |         await expect(page.getByText(/Email dosen sudah digunakan|sudah terdaftar/i).first()).toBeVisible();
  20  |     });
  21  | 
  22  |     test('TC-M03-07 Impor CSV data dosen yang valid berhasil', async ({ page }) => {
  23  |         await loginAdmin(page);
  24  |         await page.goto('/admin/dosen');
  25  | 
  26  |         await page.getByRole('button', { name: 'Impor Excel / PDDikti' }).click();
  27  |         const csv = [
  28  |             'nidn;nama;email;status_kepegawaian;jabatan_fungsional;gelar_depan;gelar_belakang;bidang_keahlian',
  29  |             '0188000001;Dosen Impor Valid Satu;dosen.imp01@uji.test;tetap;Lektor;Dr.;M.T.;Sistem Terdistribusi',
  30  |             '0188000002;Dosen Impor Valid Dua;dosen.imp02@uji.test;tetap;Asisten Ahli;;M.Kom.;Jaringan Komputer',
  31  |         ].join('\n');
  32  |         await page.locator('#impor-dosen input[type="file"]').setInputFiles(makeCsvUpload('dosen-valid.csv', csv));
  33  |         await page.locator('#impor-dosen').getByRole('button', { name: 'Impor', exact: true }).click();
  34  | 
  35  |         await expect(page.locator('#impor-dosen')).toContainText('2 berhasil');
  36  |         await expect(page.locator('#impor-dosen')).toContainText('0 galat');
  37  |         await expect(page.locator('.panel-flush table.data')).toContainText('Dosen Impor Valid Satu');
  38  |     });
  39  | 
  40  |     test('TC-M03-08 Impor data dosen 10 baris dengan 2 NIDN ganda melaporkan sebagian gagal', async ({ page }) => {
  41  |         await loginAdmin(page);
  42  |         await page.goto('/admin/dosen');
  43  | 
  44  |         await page.getByRole('button', { name: 'Impor Excel / PDDikti' }).click();
  45  |         const rows = ['nidn;nama;email;status_kepegawaian;jabatan_fungsional'];
  46  |         for (let i = 1; i <= 8; i++) {
  47  |             rows.push(`017700000${i};Dosen Batch ${i};dosen.batch${i}@uji.test;tetap;Lektor`);
  48  |         }
  49  |         // 2 baris NIDN ganda (memakai NIDN dosen01 yang sudah ada: 0101000001, dan duplikat baris ke-1)
  50  |         rows.push('0101000001;Dosen Ganda DB;ganda.db@uji.test;tetap;Lektor');
  51  |         rows.push('0177000001;Dosen Ganda File;ganda.file@uji.test;tetap;Lektor');
  52  | 
  53  |         await page.locator('#impor-dosen input[type="file"]').setInputFiles(makeCsvUpload('dosen-partial.csv', rows.join('\n')));
  54  |         await page.locator('#impor-dosen').getByRole('button', { name: 'Impor', exact: true }).click();
  55  | 
  56  |         await expect(page.locator('#impor-dosen')).toContainText('8 berhasil');
  57  |         await expect(page.locator('#impor-dosen')).toContainText('2 galat');
  58  |         await expect(page.locator('#impor-dosen table')).toContainText('0101000001');
  59  |     });
  60  | 
  61  |     test('TC-M03-09 Impor file dosen dengan kolom tidak sesuai templat ditolak', async ({ page }) => {
  62  |         await loginAdmin(page);
  63  |         await page.goto('/admin/dosen');
  64  | 
  65  |         await page.getByRole('button', { name: 'Impor Excel / PDDikti' }).click();
  66  |         const csv = 'kolom_salah;judul_ngawur\nnilai1;nilai2\n';
  67  |         await page.locator('#impor-dosen input[type="file"]').setInputFiles(makeCsvUpload('dosen-salah.csv', csv));
  68  |         await page.locator('#impor-dosen').getByRole('button', { name: 'Impor', exact: true }).click();
  69  | 
  70  |         await expect(page.locator('#impor-dosen .alert-error')).toBeVisible();
  71  |     });
  72  | 
  73  |     test('TC-M03-10 Sinkronisasi SINTA dari form edit dosen berhasil menyimpan metrik', async ({ page }) => {
  74  |         await loginAdmin(page);
  75  |         await page.goto('/admin/dosen');
  76  | 
  77  |         const row = page.locator('.panel-flush table.data tbody tr', { hasText: 'Dosen Uji 01' }).first();
  78  |         await row.getByRole('link', { name: 'Edit', exact: true }).click();
  79  |         await expect(page.getByRole('button', { name: 'Sinkronkan SINTA' })).toBeVisible();
  80  | 
  81  |         await page.getByRole('button', { name: 'Sinkronkan SINTA' }).click();
  82  |         await expect(page.locator('.alert-ok')).toBeVisible();
  83  |     });
  84  | 
  85  |     test('TC-M03-13 Mencari dan memfilter tabel dosen berdasarkan nama, jafung, dan status', async ({ page }) => {
  86  |         await loginAdmin(page);
  87  |         await page.goto('/admin/dosen');
  88  | 
  89  |         await page.getByPlaceholder('Cari nama atau NIDN').fill('Dosen Uji');
  90  |         await page.getByLabel('Filter jabatan fungsional').selectOption('Lektor');
  91  |         await expect(page.locator('.panel-flush table.data tbody')).toContainText('Dosen Uji 01');
  92  |         await expect(page.locator('.panel-flush table.data tbody')).not.toContainText('Dosen Uji 02');
  93  | 
  94  |         await page.getByLabel('Filter jabatan fungsional').selectOption('');
  95  |         await page.getByLabel('Filter status').selectOption('aktif');
  96  |         await expect(page.locator('.panel-flush table.data tbody')).toContainText('Dosen Uji 02');
  97  |     });
  98  | 
  99  |     test('TC-M03-15 Sinkronisasi data dosen dari API CIS berhasil', async ({ page }) => {
  100 |         await resetMock();
  101 |         await loginAdmin(page);
  102 |         await page.goto('/admin/dosen');
  103 | 
  104 |         await page.getByRole('button', { name: 'Sinkronkan CIS' }).click();
  105 |         await expect(page.locator('.ntf-judul, .alert-ok').first()).toBeVisible();
  106 |         await expect(page.locator('.panel-flush table.data tbody')).toContainText('Dr. Budi Santoso CIS');
  107 |     });
  108 | 
  109 |     test('TC-M03-16 Sinkronisasi data dosen gagal saat API CIS tidak dapat diakses', async ({ page }) => {
  110 |         await setMockMode({ cis: '500' });
  111 |         await loginAdmin(page);
  112 |         await page.goto('/admin/dosen');
  113 | 
  114 |         await page.getByRole('button', { name: 'Sinkronkan CIS' }).click();
  115 |         await expect(page.locator('.alert-error').first()).toBeVisible();
```