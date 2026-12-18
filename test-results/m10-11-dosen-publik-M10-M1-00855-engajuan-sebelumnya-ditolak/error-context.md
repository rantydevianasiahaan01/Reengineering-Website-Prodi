# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: m10-11-dosen-publik.spec.mjs >> M10 & M11 Direktori & Profil Dosen Publik >> TC-M11-04 Dosen mengajukan ulang setelah pengajuan sebelumnya ditolak
- Location: tests-e2e\m10-11-dosen-publik.spec.mjs:77:5

# Error details

```
Error: expect(locator).toContainText(expected) failed

Locator: locator('#status-pengajuan-profil')
Expected pattern: /Menunggu Verifikasi/i
Received string:  "Status pengajuan terakhir:DitolakCatatan revisi: Lengkapi sertifikat dan publikasi terbaru."
Timeout: 15000ms

Call log:
  - Expect "toContainText" locator('#status-pengajuan-profil') with timeout 15000ms
  - waiting for locator('#status-pengajuan-profil')
    31 × locator resolved to <section role="status" class="alert alert-error" id="status-pengajuan-profil">…</section>
       - unexpected value "Status pengajuan terakhir:DitolakCatatan revisi: Lengkapi sertifikat dan publikasi terbaru."

```

```yaml
- status:
  - strong: "Status pengajuan terakhir:"
  - text: "Ditolak Catatan revisi: Lengkapi sertifikat dan publikasi terbaru."
```

# Test source

```ts
  1   | import { expect } from '@playwright/test';
  2   | import { loginAdmin, loginDosen, logout, pgScalar, test } from './helpers.mjs';
  3   | 
  4   | test.describe('M10 & M11 Direktori & Profil Dosen Publik', () => {
  5   |     test('TC-M10-08 Statistik dosen di /dosen menghitung semua dosen aktif termasuk tampil_publik = false', async ({ page }) => {
  6   |         const totalAktifTetap = Number(pgScalar("SELECT count(*) FROM dosen WHERE aktif = true AND status_kepegawaian = 'tetap'"));
  7   |         const dosen02Id = pgScalar("SELECT id FROM dosen WHERE nidn = '0101000002'");
  8   |         await page.goto('/dosen');
  9   | 
  10  |         await expect(page.locator('#daftar-dosen')).toContainText('Dosen Uji 01');
  11  |         await expect(page.locator('#daftar-dosen')).not.toContainText('Dosen Uji 02');
  12  |         await expect(page.locator('.page-hero')).toContainText(String(totalAktifTetap));
  13  | 
  14  |         const hiddenRes = await page.request.get(`/dosen/${dosen02Id}`);
  15  |         expect(hiddenRes.status()).toBe(404);
  16  |     });
  17  | 
  18  |     test('TC-M11-01 Dosen memperbarui biodata menghasilkan status Menunggu Verifikasi tanpa mengubah publik', async ({ page }) => {
  19  |         const dosen01Id = pgScalar("SELECT id FROM dosen WHERE nidn = '0101000001'");
  20  |         const bioAwal = pgScalar("SELECT biografi FROM dosen WHERE nidn = '0101000001'");
  21  | 
  22  |         await loginDosen(page);
  23  |         await page.goto('/admin/profil-saya');
  24  | 
  25  |         await page.getByLabel('Biografi singkat').fill('Usulan Biografi Baru SQA Disetujui');
  26  |         await page.getByRole('button', { name: 'Simpan Perubahan' }).click();
  27  | 
  28  |         await expect(page.locator('#status-pengajuan-profil')).toContainText(/Menunggu Verifikasi/i);
  29  | 
  30  |         await page.goto(`/dosen/${dosen01Id}`);
  31  |         await expect(page.locator('body')).toContainText(bioAwal);
  32  |         await expect(page.locator('body')).not.toContainText('Usulan Biografi Baru SQA Disetujui');
  33  |     });
  34  | 
  35  |     test('TC-M11-02 Admin menyetujui pengajuan profil dosen lalu perubahan tampil di profil publik', async ({ page }) => {
  36  |         const dosen01Id = pgScalar("SELECT id FROM dosen WHERE nidn = '0101000001'");
  37  | 
  38  |         await loginAdmin(page);
  39  |         await page.goto('/admin/dosen');
  40  | 
  41  |         const antrean = page.locator('#antrean-perubahan-dosen');
  42  |         await expect(antrean).toContainText('Dosen Uji 01');
  43  |         await antrean.getByRole('button', { name: 'Setujui', exact: true }).first().click();
  44  | 
  45  |         await expect(page.locator('.ntf-judul, .alert-ok').first()).toContainText(/disetujui/i);
  46  | 
  47  |         await page.goto(`/dosen/${dosen01Id}`);
  48  |         await expect(page.locator('body')).toContainText('Usulan Biografi Baru SQA Disetujui');
  49  |     });
  50  | 
  51  |     test('TC-M11-03 Admin menolak pengajuan dengan catatan dan catatan terlihat oleh dosen', async ({ page }) => {
  52  |         test.setTimeout(90_000);
  53  |         await loginDosen(page);
  54  |         await page.goto('/admin/profil-saya');
  55  |         await page.getByLabel('Biografi singkat').fill('Usulan Biografi Ditolak Sementara');
  56  |         await page.getByRole('button', { name: 'Simpan Perubahan' }).click();
  57  |         await expect(page.locator('#status-pengajuan-profil')).toContainText(/Menunggu Verifikasi/i);
  58  | 
  59  |         // Admin menolak dengan catatan
  60  |         await logout(page);
  61  |         await loginAdmin(page);
  62  |         await page.goto('/admin/dosen');
  63  | 
  64  |         const antrean = page.locator('#antrean-perubahan-dosen');
  65  |         await antrean.locator('input[type="text"]').first().fill('Lengkapi sertifikat dan publikasi terbaru.');
  66  |         await antrean.getByRole('button', { name: 'Tolak', exact: true }).first().click();
  67  |         await expect(page.locator('.ntf-judul, .alert-ok').first()).toContainText(/ditolak/i);
  68  | 
  69  |         // Dosen login kembali melihat status ditolak + catatan
  70  |         await logout(page);
  71  |         await loginDosen(page);
  72  |         await page.goto('/admin/profil-saya');
  73  |         await expect(page.locator('#status-pengajuan-profil')).toContainText(/Ditolak/i);
  74  |         await expect(page.locator('#status-pengajuan-profil')).toContainText('Lengkapi sertifikat dan publikasi terbaru.');
  75  |     });
  76  | 
  77  |     test('TC-M11-04 Dosen mengajukan ulang setelah pengajuan sebelumnya ditolak', async ({ page }) => {
  78  |         await loginDosen(page);
  79  |         await page.goto('/admin/profil-saya');
  80  | 
  81  |         await page.getByLabel('Biografi singkat').fill('Usulan Perbaikan Setelah Penolakan');
  82  |         await page.getByRole('button', { name: 'Simpan Perubahan' }).click();
  83  | 
> 84  |         await expect(page.locator('#status-pengajuan-profil')).toContainText(/Menunggu Verifikasi/i);
      |                                                                ^ Error: expect(locator).toContainText(expected) failed
  85  | 
  86  |         // Bersihkan antrean dengan menyetujui agar seed state tetap rapi
  87  |         await logout(page);
  88  |         await loginAdmin(page);
  89  |         await page.goto('/admin/dosen');
  90  |         const antrean = page.locator('#antrean-perubahan-dosen');
  91  |         if (await antrean.count()) {
  92  |             await antrean.getByRole('button', { name: 'Setujui', exact: true }).first().click();
  93  |         }
  94  |     });
  95  | 
  96  |     test('TC-M11-06 Kolom wajib pada profil mandiri dosen dikosongkan menampilkan pesan validasi', async ({ page }) => {
  97  |         await loginDosen(page);
  98  |         await page.goto('/admin/profil-saya');
  99  | 
  100 |         await page.getByLabel(/Bidang keahlian \*/i).fill('');
  101 |         await page.getByRole('button', { name: 'Simpan Perubahan' }).click();
  102 | 
  103 |         await expect(page.getByText(/Bidang keahlian wajib diisi/i).first()).toBeVisible();
  104 |     });
  105 | 
  106 |     test('TC-M11-09 Kartu identitas, nilai default 0 metrik riset, dan Kontak Prodi pada profil publik dosen', async ({ page }) => {
  107 |         const dosen01Id = pgScalar("SELECT id FROM dosen WHERE nidn = '0101000001'");
  108 |         const dosenOidcId = pgScalar("SELECT id FROM dosen WHERE nidn = '0101000003'");
  109 | 
  110 |         await page.goto(`/dosen/${dosen01Id}`);
  111 |         await expect(page.locator('aside')).toContainText('Dosen Uji 01');
  112 |         await expect(page.locator('aside')).toContainText('NIDN');
  113 |         await expect(page.locator('aside')).toContainText('SINTA ID');
  114 |         await expect(page.locator('aside')).toContainText('ORCID');
  115 |         await expect(page.locator('aside')).toContainText('Google Scholar');
  116 | 
  117 |         // Dosen tanpa metrik & tampil_email = false -> metrik 0 & Kontak Prodi tampil
  118 |         await page.goto(`/dosen/${dosenOidcId}`);
  119 |         await expect(page.locator('aside')).toContainText('Dosen OIDC Uji');
  120 |         await expect(page.locator('aside')).toContainText('Kontak Prodi');
  121 |         await expect(page.locator('aside')).toContainText('Skor SINTA');
  122 |         await expect(page.locator('aside')).toContainText('0');
  123 |     });
  124 | });
  125 | 
```