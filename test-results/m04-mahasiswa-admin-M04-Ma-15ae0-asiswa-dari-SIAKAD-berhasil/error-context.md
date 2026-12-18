# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: m04-mahasiswa-admin.spec.mjs >> M04 Mahasiswa (Admin) >> TC-M04-07 Sinkronisasi data mahasiswa dari SIAKAD berhasil
- Location: tests-e2e\m04-mahasiswa-admin.spec.mjs:49:5

# Error details

```
Error: expect(locator).toContainText(expected) failed

Locator: locator('table#mhs-data tbody')
Expected substring: "Mahasiswa Baru Dari SIAKAD"
Received string:    "11S26013Aldo Ichlas Anton Simamora2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26013 Aldo Ichlas Anton Simamora?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26025Ananda Immanuel Siregar2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26025 Ananda Immanuel Siregar?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26057Annisa Margareth Manalu2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26057 Annisa Margareth Manalu?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26056Anugrah Aloysius Sinaga2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26056 Anugrah Aloysius Sinaga?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26035Arianto Pardede2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26035 Arianto Pardede?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26011Aurel S.N. Manalu2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26011 Aurel S.N. Manalu?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26031Brian Imanuel Ginting2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26031 Brian Imanuel Ginting?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26028Calvin. L. Joy Yosie Simatupang2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26028 Calvin. L. Joy Yosie Simatupang?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26010Chelsea Nainggolan2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26010 Chelsea Nainggolan?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26047Chintya Grasela Siagian2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26047 Chintya Grasela Siagian?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26007Christian Feliz Halasan Sihombing2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26007 Christian Feliz Halasan Sihombing?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26045Daniel Christian Purba2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26045 Daniel Christian Purba?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26037Deddy Daniel Situmeang2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26037 Deddy Daniel Situmeang?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26001Dian Lestari Sibuea2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26001 Dian Lestari Sibuea?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26051Diva Aurel Anastacia Sirait2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26051 Diva Aurel Anastacia Sirait?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26050Edra Rizky Ramadhan Effendy2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26050 Edra Rizky Ramadhan Effendy?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26004Elisabeth Devina Agustina Panjaitan2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26004 Elisabeth Devina Agustina Panjaitan?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26021Elizabeth Trinitati Sitorus2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26021 Elizabeth Trinitati Sitorus?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26027Ezra Amanda Hutahaean2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26027 Ezra Amanda Hutahaean?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26003Farel Christian Sidabutar2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26003 Farel Christian Sidabutar?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus"
Timeout: 15000ms

Call log:
  - Expect "toContainText" locator('table#mhs-data tbody') with timeout 15000ms
  - waiting for locator('table#mhs-data tbody')
    32 × locator resolved to <tbody>…</tbody>
       - unexpected value "11S26013Aldo Ichlas Anton Simamora2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26013 Aldo Ichlas Anton Simamora?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26025Ananda Immanuel Siregar2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26025 Ananda Immanuel Siregar?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26057Annisa Margareth Manalu2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26057 Annisa Margareth Manalu?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26056Anugrah Aloysius Sinaga2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26056 Anugrah Aloysius Sinaga?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26035Arianto Pardede2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26035 Arianto Pardede?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26011Aurel S.N. Manalu2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26011 Aurel S.N. Manalu?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26031Brian Imanuel Ginting2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26031 Brian Imanuel Ginting?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26028Calvin. L. Joy Yosie Simatupang2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26028 Calvin. L. Joy Yosie Simatupang?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26010Chelsea Nainggolan2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26010 Chelsea Nainggolan?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26047Chintya Grasela Siagian2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26047 Chintya Grasela Siagian?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26007Christian Feliz Halasan Sihombing2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26007 Christian Feliz Halasan Sihombing?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26045Daniel Christian Purba2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26045 Daniel Christian Purba?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26037Deddy Daniel Situmeang2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26037 Deddy Daniel Situmeang?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26001Dian Lestari Sibuea2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26001 Dian Lestari Sibuea?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26051Diva Aurel Anastacia Sirait2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26051 Diva Aurel Anastacia Sirait?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26050Edra Rizky Ramadhan Effendy2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26050 Edra Rizky Ramadhan Effendy?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26004Elisabeth Devina Agustina Panjaitan2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26004 Elisabeth Devina Agustina Panjaitan?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26021Elizabeth Trinitati Sitorus2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26021 Elizabeth Trinitati Sitorus?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26027Ezra Amanda Hutahaean2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26027 Ezra Amanda Hutahaean?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus11S26003Farel Christian Sidabutar2026–––––AktifEdit · Hapus!Hapus data mahasiswa 11S26003 Farel Christian Sidabutar?Tindakan ini tidak bisa dibatalkan.BatalYa, hapus"

```

```yaml
- rowgroup:
  - row "11S26013 Aldo Ichlas Anton Simamora 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26013"
    - cell "Aldo Ichlas Anton Simamora"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=489#form-data
      - text: ·
      - button "Hapus"
  - row "11S26025 Ananda Immanuel Siregar 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26025"
    - cell "Ananda Immanuel Siregar"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=501#form-data
      - text: ·
      - button "Hapus"
  - row "11S26057 Annisa Margareth Manalu 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26057"
    - cell "Annisa Margareth Manalu"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=533#form-data
      - text: ·
      - button "Hapus"
  - row "11S26056 Anugrah Aloysius Sinaga 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26056"
    - cell "Anugrah Aloysius Sinaga"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=532#form-data
      - text: ·
      - button "Hapus"
  - row "11S26035 Arianto Pardede 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26035"
    - cell "Arianto Pardede"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=511#form-data
      - text: ·
      - button "Hapus"
  - row "11S26011 Aurel S.N. Manalu 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26011"
    - cell "Aurel S.N. Manalu"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=487#form-data
      - text: ·
      - button "Hapus"
  - row "11S26031 Brian Imanuel Ginting 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26031"
    - cell "Brian Imanuel Ginting"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=507#form-data
      - text: ·
      - button "Hapus"
  - row "11S26028 Calvin. L. Joy Yosie Simatupang 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26028"
    - cell "Calvin. L. Joy Yosie Simatupang"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=504#form-data
      - text: ·
      - button "Hapus"
  - row "11S26010 Chelsea Nainggolan 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26010"
    - cell "Chelsea Nainggolan"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=486#form-data
      - text: ·
      - button "Hapus"
  - row "11S26047 Chintya Grasela Siagian 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26047"
    - cell "Chintya Grasela Siagian"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=523#form-data
      - text: ·
      - button "Hapus"
  - row "11S26007 Christian Feliz Halasan Sihombing 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26007"
    - cell "Christian Feliz Halasan Sihombing"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=483#form-data
      - text: ·
      - button "Hapus"
  - row "11S26045 Daniel Christian Purba 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26045"
    - cell "Daniel Christian Purba"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=521#form-data
      - text: ·
      - button "Hapus"
  - row "11S26037 Deddy Daniel Situmeang 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26037"
    - cell "Deddy Daniel Situmeang"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=513#form-data
      - text: ·
      - button "Hapus"
  - row "11S26001 Dian Lestari Sibuea 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26001"
    - cell "Dian Lestari Sibuea"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=477#form-data
      - text: ·
      - button "Hapus"
  - row "11S26051 Diva Aurel Anastacia Sirait 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26051"
    - cell "Diva Aurel Anastacia Sirait"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=527#form-data
      - text: ·
      - button "Hapus"
  - row "11S26050 Edra Rizky Ramadhan Effendy 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26050"
    - cell "Edra Rizky Ramadhan Effendy"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=526#form-data
      - text: ·
      - button "Hapus"
  - row "11S26004 Elisabeth Devina Agustina Panjaitan 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26004"
    - cell "Elisabeth Devina Agustina Panjaitan"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=480#form-data
      - text: ·
      - button "Hapus"
  - row "11S26021 Elizabeth Trinitati Sitorus 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26021"
    - cell "Elizabeth Trinitati Sitorus"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=497#form-data
      - text: ·
      - button "Hapus"
  - row "11S26027 Ezra Amanda Hutahaean 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26027"
    - cell "Ezra Amanda Hutahaean"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=503#form-data
      - text: ·
      - button "Hapus"
  - row "11S26003 Farel Christian Sidabutar 2026 – – – – – Aktif Edit · Hapus":
    - cell "11S26003"
    - cell "Farel Christian Sidabutar"
    - cell "2026"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "–"
    - cell "Aktif"
    - cell "Edit · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/mahasiswa?edit=479#form-data
      - text: ·
      - button "Hapus"
```

# Test source

```ts
  1  | import { expect } from '@playwright/test';
  2  | import { loginAdmin, loginDosen, makeCsvUpload, resetMock, setMockMode, test } from './helpers.mjs';
  3  | 
  4  | test.describe('M04 Mahasiswa (Admin)', () => {
  5  |     test.afterEach(async () => {
  6  |         await resetMock();
  7  |     });
  8  | 
  9  |     test('TC-M04-04 Impor CSV data mahasiswa yang valid tanpa kolom email berhasil', async ({ page }) => {
  10 |         await loginAdmin(page);
  11 |         await page.goto('/admin/mahasiswa');
  12 | 
  13 |         await page.locator('#impor summary').click();
  14 |         const csv = [
  15 |             'nim;nama;angkatan',
  16 |             '11S24010;Mahasiswa Impor Valid 01;2024',
  17 |             '11S24011;Mahasiswa Impor Valid 02;2024',
  18 |         ].join('\n');
  19 |         await page.locator('#impor input[type="file"]').setInputFiles(makeCsvUpload('mhs-valid.csv', csv));
  20 |         await page.locator('#impor').getByRole('button', { name: 'Impor', exact: true }).click();
  21 | 
  22 |         await expect(page.locator('.ntf-judul, .alert-ok').first()).toBeVisible();
  23 |         await expect(page.locator('table#mhs-data tbody')).toContainText('11S24010');
  24 |         await expect(page.locator('table#mhs-data tbody')).toContainText('Mahasiswa Impor Valid 02');
  25 |     });
  26 | 
  27 |     test('TC-M04-05 Impor CSV 30 baris dengan 2 baris tidak lengkap dan 1 NIM ganda melaporkan galat', async ({ page }) => {
  28 |         await loginAdmin(page);
  29 |         await page.goto('/admin/mahasiswa');
  30 | 
  31 |         await page.locator('#impor summary').click();
  32 |         const rows = ['nim;nama;angkatan'];
  33 |         for (let i = 1; i <= 27; i++) {
  34 |             const num = String(i).padStart(2, '0');
  35 |             rows.push(`11S245${num};Mahasiswa Batch ${num};2024`);
  36 |         }
  37 |         // 2 tidak lengkap (tanpa nama / angkatan kosong), 1 NIM ganda di file
  38 |         rows.push('11S24991;;2024');
  39 |         rows.push('11S24992;Nama Tanpa Angkatan;');
  40 |         rows.push('11S24501;Duplikat Baris File;2024');
  41 | 
  42 |         await page.locator('#impor input[type="file"]').setInputFiles(makeCsvUpload('mhs-30.csv', rows.join('\n')));
  43 |         await page.locator('#impor').getByRole('button', { name: 'Impor', exact: true }).click();
  44 | 
  45 |         await expect(page.locator('.ntf-judul, .alert-ok').first()).toContainText(/27/);
  46 |         await expect(page.locator('#impor')).toContainText(/Baris gagal \(3\)/i);
  47 |     });
  48 | 
  49 |     test('TC-M04-07 Sinkronisasi data mahasiswa dari SIAKAD berhasil', async ({ page }) => {
  50 |         await resetMock();
  51 |         await loginAdmin(page);
  52 |         await page.goto('/admin/mahasiswa');
  53 | 
  54 |         await page.getByRole('button', { name: 'Sinkron SIAKAD' }).click();
  55 |         await expect(page.locator('.ntf-judul, .alert-ok').first()).toBeVisible();
> 56 |         await expect(page.locator('table#mhs-data tbody')).toContainText('Mahasiswa Baru Dari SIAKAD');
     |                                                            ^ Error: expect(locator).toContainText(expected) failed
  57 |     });
  58 | 
  59 |     test('TC-M04-08 Sinkronisasi SIAKAD gagal ditangani dengan pesan error dan data lama aman', async ({ page }) => {
  60 |         await setMockMode({ cis: '500' });
  61 |         await loginAdmin(page);
  62 |         await page.goto('/admin/mahasiswa?q=11S23001');
  63 | 
  64 |         await page.getByRole('button', { name: 'Sinkron SIAKAD' }).click();
  65 |         await expect(page.locator('.alert-error').first()).toBeVisible();
  66 |         await page.goto('/admin/mahasiswa?q=11S23001');
  67 |         await expect(page.locator('table#mhs-data tbody')).toContainText('Budi Santoso');
  68 |     });
  69 | 
  70 |     test('TC-M04-15 Menetapkan dosen wali untuk mahasiswa', async ({ page }) => {
  71 |         await loginAdmin(page);
  72 |         await page.goto('/admin/mahasiswa?q=11S24001');
  73 | 
  74 |         const row = page.locator('table#mhs-data tbody tr', { hasText: '11S24001' }).first();
  75 |         await row.getByRole('link', { name: 'Edit', exact: true }).click();
  76 |         await expect(page.locator('#form-data')).toContainText('11S24001');
  77 |         await page.getByLabel('Dosen wali *').selectOption({ label: 'Dr. Dosen Uji 01, S.Kom., M.T.' });
  78 |         await page.getByRole('button', { name: 'Simpan Perubahan' }).click();
  79 | 
  80 |         await expect(page.locator('.ntf-judul, .alert-ok').first()).toBeVisible();
  81 |         await page.goto('/admin/mahasiswa?q=11S24001');
  82 |         const updatedRow = page.locator('table#mhs-data tbody tr', { hasText: '11S24001' }).first();
  83 |         await expect(updatedRow).toContainText('Dosen Uji 01');
  84 |     });
  85 | 
  86 |     test('TC-M04-17 Dosen melihat daftar mahasiswa bimbingannya', async ({ page }) => {
  87 |         await loginDosen(page);
  88 |         await page.goto('/admin/mahasiswa-bimbingan');
  89 | 
  90 |         await expect(page.getByRole('heading', { name: /Mahasiswa Bimbingan/i })).toBeVisible();
  91 |         await expect(page.locator('table#mhs-bimbingan tbody')).toContainText('11S23001');
  92 |         await expect(page.locator('table#mhs-bimbingan tbody')).toContainText('Budi Santoso');
  93 |     });
  94 | });
  95 | 
```