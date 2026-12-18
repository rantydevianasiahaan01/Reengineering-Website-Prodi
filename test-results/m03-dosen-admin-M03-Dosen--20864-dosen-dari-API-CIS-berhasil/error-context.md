# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: m03-dosen-admin.spec.mjs >> M03 Dosen (Admin) >> TC-M03-15 Sinkronisasi data dosen dari API CIS berhasil
- Location: tests-e2e\m03-dosen-admin.spec.mjs:99:5

# Error details

```
Error: expect(locator).toContainText(expected) failed

Locator: locator('.panel-flush table.data tbody')
Expected substring: "Dr. Budi Santoso CIS"
Received string:    "ARAnthon Roberto Tampubolon, S.Kom., M.T.0119098101Asisten AhliS2Kecerdasan Buatan & Data ScienceBelumAktif50%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Anthon Roberto Tampubolon, S.Kom., M.T.?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusASArie Satia Dharma, S.T., M.Kom.0927028002LektorS2Kecerdasan Buatan & Data ScienceBelumAktif100%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Arie Satia Dharma, S.T., M.Kom.?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusACDr. Arlinta Christy Barus, ST., M.InfoTech.0117027901Lektor KepalaS3Rekayasa Perangkat LunakBelumAktif33%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dr. Arlinta Christy Barus, ST., M.InfoTech.?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusBSDr. Budi Santoso, M.Kom.0011028801LektorS3Rekayasa Perangkat LunakBelumAktif83%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dr. Budi Santoso, M.Kom.?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 10177000001Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 1?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 20177000002Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 2?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 30177000003Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 3?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 40177000004Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 4?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 50177000005Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 5?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 60177000006Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 6?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 70177000007Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 7?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 80177000008Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 8?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDIDosen Impor Valid Dua, M.Kom.0188000002Asisten Ahli––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Impor Valid Dua, M.Kom.?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDIDr. Dosen Impor Valid Satu, M.T.0188000001Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dr. Dosen Impor Valid Satu, M.T.?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDODosen OIDC Uji, M.Kom.0101000003––Jaringan & Keamanan SiberBelumAktif0%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen OIDC Uji, M.Kom.?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapus"
Timeout: 15000ms

Call log:
  - Expect "toContainText" locator('.panel-flush table.data tbody') with timeout 15000ms
  - waiting for locator('.panel-flush table.data tbody')
    32 × locator resolved to <tbody>…</tbody>
       - unexpected value "ARAnthon Roberto Tampubolon, S.Kom., M.T.0119098101Asisten AhliS2Kecerdasan Buatan & Data ScienceBelumAktif50%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Anthon Roberto Tampubolon, S.Kom., M.T.?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusASArie Satia Dharma, S.T., M.Kom.0927028002LektorS2Kecerdasan Buatan & Data ScienceBelumAktif100%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Arie Satia Dharma, S.T., M.Kom.?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusACDr. Arlinta Christy Barus, ST., M.InfoTech.0117027901Lektor KepalaS3Rekayasa Perangkat LunakBelumAktif33%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dr. Arlinta Christy Barus, ST., M.InfoTech.?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusBSDr. Budi Santoso, M.Kom.0011028801LektorS3Rekayasa Perangkat LunakBelumAktif83%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dr. Budi Santoso, M.Kom.?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 10177000001Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 1?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 20177000002Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 2?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 30177000003Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 3?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 40177000004Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 4?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 50177000005Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 5?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 60177000006Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 6?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 70177000007Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 7?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDBDosen Batch 80177000008Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Batch 8?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDIDosen Impor Valid Dua, M.Kom.0188000002Asisten Ahli––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen Impor Valid Dua, M.Kom.?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDIDr. Dosen Impor Valid Satu, M.T.0188000001Lektor––BelumAktif17%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dr. Dosen Impor Valid Satu, M.T.?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapusDODosen OIDC Uji, M.Kom.0101000003––Jaringan & Keamanan SiberBelumAktif0%Edit · Lihat (membuka tab baru) · Hapus!Hapus data dosen Dosen OIDC Uji, M.Kom.?Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.BatalYa, hapus"

```

```yaml
- rowgroup:
  - row "AR Anthon Roberto Tampubolon, S.Kom., M.T. 0119098101 Asisten Ahli S2 Kecerdasan Buatan & Data Science Belum Aktif 50% Edit · Lihat (membuka tab baru) · Hapus":
    - cell "AR Anthon Roberto Tampubolon, S.Kom., M.T.":
      - text: AR
      - strong: Anthon Roberto Tampubolon, S.Kom., M.T.
    - cell "0119098101"
    - cell "Asisten Ahli"
    - cell "S2"
    - cell "Kecerdasan Buatan & Data Science"
    - cell "Belum"
    - cell "Aktif"
    - cell "50%"
    - cell "Edit · Lihat (membuka tab baru) · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/dosen?edit=10#form
      - text: ·
      - link "Lihat (membuka tab baru)":
        - /url: http://127.0.0.1:18000/dosen/10
      - text: ·
      - button "Hapus"
  - row "AS Arie Satia Dharma, S.T., M.Kom. 0927028002 Lektor S2 Kecerdasan Buatan & Data Science Belum Aktif 100% Edit · Lihat (membuka tab baru) · Hapus":
    - cell "AS Arie Satia Dharma, S.T., M.Kom.":
      - text: AS
      - strong: Arie Satia Dharma, S.T., M.Kom.
    - cell "0927028002"
    - cell "Lektor"
    - cell "S2"
    - cell "Kecerdasan Buatan & Data Science"
    - cell "Belum"
    - cell "Aktif"
    - cell "100%"
    - cell "Edit · Lihat (membuka tab baru) · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/dosen?edit=9#form
      - text: ·
      - link "Lihat (membuka tab baru)":
        - /url: http://127.0.0.1:18000/dosen/9
      - text: ·
      - button "Hapus"
  - row "AC Dr. Arlinta Christy Barus, ST., M.InfoTech. 0117027901 Lektor Kepala S3 Rekayasa Perangkat Lunak Belum Aktif 33% Edit · Lihat (membuka tab baru) · Hapus":
    - cell "AC Dr. Arlinta Christy Barus, ST., M.InfoTech.":
      - text: AC
      - strong: Dr. Arlinta Christy Barus, ST., M.InfoTech.
    - cell "0117027901"
    - cell "Lektor Kepala"
    - cell "S3"
    - cell "Rekayasa Perangkat Lunak"
    - cell "Belum"
    - cell "Aktif"
    - cell "33%"
    - cell "Edit · Lihat (membuka tab baru) · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/dosen?edit=8#form
      - text: ·
      - link "Lihat (membuka tab baru)":
        - /url: http://127.0.0.1:18000/dosen/8
      - text: ·
      - button "Hapus"
  - row "BS Dr. Budi Santoso, M.Kom. 0011028801 Lektor S3 Rekayasa Perangkat Lunak Belum Aktif 83% Edit · Lihat (membuka tab baru) · Hapus":
    - cell "BS Dr. Budi Santoso, M.Kom.":
      - text: BS
      - strong: Dr. Budi Santoso, M.Kom.
    - cell "0011028801"
    - cell "Lektor"
    - cell "S3"
    - cell "Rekayasa Perangkat Lunak"
    - cell "Belum"
    - cell "Aktif"
    - cell "83%"
    - cell "Edit · Lihat (membuka tab baru) · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/dosen?edit=1#form
      - text: ·
      - link "Lihat (membuka tab baru)":
        - /url: http://127.0.0.1:18000/dosen/1
      - text: ·
      - button "Hapus"
  - row "DB Dosen Batch 1 0177000001 Lektor – – Belum Aktif 17% Edit · Lihat (membuka tab baru) · Hapus":
    - cell "DB Dosen Batch 1":
      - text: DB
      - strong: Dosen Batch 1
    - cell "0177000001"
    - cell "Lektor"
    - cell "–"
    - cell "–"
    - cell "Belum"
    - cell "Aktif"
    - cell "17%"
    - cell "Edit · Lihat (membuka tab baru) · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/dosen?edit=21#form
      - text: ·
      - link "Lihat (membuka tab baru)":
        - /url: http://127.0.0.1:18000/dosen/21
      - text: ·
      - button "Hapus"
  - row "DB Dosen Batch 2 0177000002 Lektor – – Belum Aktif 17% Edit · Lihat (membuka tab baru) · Hapus":
    - cell "DB Dosen Batch 2":
      - text: DB
      - strong: Dosen Batch 2
    - cell "0177000002"
    - cell "Lektor"
    - cell "–"
    - cell "–"
    - cell "Belum"
    - cell "Aktif"
    - cell "17%"
    - cell "Edit · Lihat (membuka tab baru) · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/dosen?edit=22#form
      - text: ·
      - link "Lihat (membuka tab baru)":
        - /url: http://127.0.0.1:18000/dosen/22
      - text: ·
      - button "Hapus"
  - row "DB Dosen Batch 3 0177000003 Lektor – – Belum Aktif 17% Edit · Lihat (membuka tab baru) · Hapus":
    - cell "DB Dosen Batch 3":
      - text: DB
      - strong: Dosen Batch 3
    - cell "0177000003"
    - cell "Lektor"
    - cell "–"
    - cell "–"
    - cell "Belum"
    - cell "Aktif"
    - cell "17%"
    - cell "Edit · Lihat (membuka tab baru) · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/dosen?edit=23#form
      - text: ·
      - link "Lihat (membuka tab baru)":
        - /url: http://127.0.0.1:18000/dosen/23
      - text: ·
      - button "Hapus"
  - row "DB Dosen Batch 4 0177000004 Lektor – – Belum Aktif 17% Edit · Lihat (membuka tab baru) · Hapus":
    - cell "DB Dosen Batch 4":
      - text: DB
      - strong: Dosen Batch 4
    - cell "0177000004"
    - cell "Lektor"
    - cell "–"
    - cell "–"
    - cell "Belum"
    - cell "Aktif"
    - cell "17%"
    - cell "Edit · Lihat (membuka tab baru) · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/dosen?edit=24#form
      - text: ·
      - link "Lihat (membuka tab baru)":
        - /url: http://127.0.0.1:18000/dosen/24
      - text: ·
      - button "Hapus"
  - row "DB Dosen Batch 5 0177000005 Lektor – – Belum Aktif 17% Edit · Lihat (membuka tab baru) · Hapus":
    - cell "DB Dosen Batch 5":
      - text: DB
      - strong: Dosen Batch 5
    - cell "0177000005"
    - cell "Lektor"
    - cell "–"
    - cell "–"
    - cell "Belum"
    - cell "Aktif"
    - cell "17%"
    - cell "Edit · Lihat (membuka tab baru) · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/dosen?edit=25#form
      - text: ·
      - link "Lihat (membuka tab baru)":
        - /url: http://127.0.0.1:18000/dosen/25
      - text: ·
      - button "Hapus"
  - row "DB Dosen Batch 6 0177000006 Lektor – – Belum Aktif 17% Edit · Lihat (membuka tab baru) · Hapus":
    - cell "DB Dosen Batch 6":
      - text: DB
      - strong: Dosen Batch 6
    - cell "0177000006"
    - cell "Lektor"
    - cell "–"
    - cell "–"
    - cell "Belum"
    - cell "Aktif"
    - cell "17%"
    - cell "Edit · Lihat (membuka tab baru) · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/dosen?edit=26#form
      - text: ·
      - link "Lihat (membuka tab baru)":
        - /url: http://127.0.0.1:18000/dosen/26
      - text: ·
      - button "Hapus"
  - row "DB Dosen Batch 7 0177000007 Lektor – – Belum Aktif 17% Edit · Lihat (membuka tab baru) · Hapus":
    - cell "DB Dosen Batch 7":
      - text: DB
      - strong: Dosen Batch 7
    - cell "0177000007"
    - cell "Lektor"
    - cell "–"
    - cell "–"
    - cell "Belum"
    - cell "Aktif"
    - cell "17%"
    - cell "Edit · Lihat (membuka tab baru) · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/dosen?edit=27#form
      - text: ·
      - link "Lihat (membuka tab baru)":
        - /url: http://127.0.0.1:18000/dosen/27
      - text: ·
      - button "Hapus"
  - row "DB Dosen Batch 8 0177000008 Lektor – – Belum Aktif 17% Edit · Lihat (membuka tab baru) · Hapus":
    - cell "DB Dosen Batch 8":
      - text: DB
      - strong: Dosen Batch 8
    - cell "0177000008"
    - cell "Lektor"
    - cell "–"
    - cell "–"
    - cell "Belum"
    - cell "Aktif"
    - cell "17%"
    - cell "Edit · Lihat (membuka tab baru) · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/dosen?edit=28#form
      - text: ·
      - link "Lihat (membuka tab baru)":
        - /url: http://127.0.0.1:18000/dosen/28
      - text: ·
      - button "Hapus"
  - row "DI Dosen Impor Valid Dua, M.Kom. 0188000002 Asisten Ahli – – Belum Aktif 17% Edit · Lihat (membuka tab baru) · Hapus":
    - cell "DI Dosen Impor Valid Dua, M.Kom.":
      - text: DI
      - strong: Dosen Impor Valid Dua, M.Kom.
    - cell "0188000002"
    - cell "Asisten Ahli"
    - cell "–"
    - cell "–"
    - cell "Belum"
    - cell "Aktif"
    - cell "17%"
    - cell "Edit · Lihat (membuka tab baru) · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/dosen?edit=20#form
      - text: ·
      - link "Lihat (membuka tab baru)":
        - /url: http://127.0.0.1:18000/dosen/20
      - text: ·
      - button "Hapus"
  - row "DI Dr. Dosen Impor Valid Satu, M.T. 0188000001 Lektor – – Belum Aktif 17% Edit · Lihat (membuka tab baru) · Hapus":
    - cell "DI Dr. Dosen Impor Valid Satu, M.T.":
      - text: DI
      - strong: Dr. Dosen Impor Valid Satu, M.T.
    - cell "0188000001"
    - cell "Lektor"
    - cell "–"
    - cell "–"
    - cell "Belum"
    - cell "Aktif"
    - cell "17%"
    - cell "Edit · Lihat (membuka tab baru) · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/dosen?edit=19#form
      - text: ·
      - link "Lihat (membuka tab baru)":
        - /url: http://127.0.0.1:18000/dosen/19
      - text: ·
      - button "Hapus"
  - row "DO Dosen OIDC Uji, M.Kom. 0101000003 – – Jaringan & Keamanan Siber Belum Aktif 0% Edit · Lihat (membuka tab baru) · Hapus":
    - cell "DO Dosen OIDC Uji, M.Kom.":
      - text: DO
      - strong: Dosen OIDC Uji, M.Kom.
    - cell "0101000003"
    - cell "–"
    - cell "–"
    - cell "Jaringan & Keamanan Siber"
    - cell "Belum"
    - cell "Aktif"
    - cell "0%"
    - cell "Edit · Lihat (membuka tab baru) · Hapus":
      - link "Edit":
        - /url: http://127.0.0.1:18000/admin/dosen?edit=18#form
      - text: ·
      - link "Lihat (membuka tab baru)":
        - /url: http://127.0.0.1:18000/dosen/18
      - text: ·
      - button "Hapus"
```

# Test source

```ts
  6   |         await resetMock();
  7   |     });
  8   | 
  9   |     test('TC-M03-04 Email dosen sudah terdaftar ditolak', async ({ page }) => {
  10  |         await loginAdmin(page);
  11  |         await page.goto('/admin/dosen');
  12  |         await page.getByRole('link', { name: '+ Tambah Dosen' }).click();
  13  | 
  14  |         await page.getByLabel('Nama lengkap *').fill('Dosen Email Duplikat');
  15  |         await page.getByLabel('Email kampus *').fill('dosen01@uji.test');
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
> 106 |         await expect(page.locator('.panel-flush table.data tbody')).toContainText('Dr. Budi Santoso CIS');
      |                                                                     ^ Error: expect(locator).toContainText(expected) failed
  107 |     });
  108 | 
  109 |     test('TC-M03-16 Sinkronisasi data dosen gagal saat API CIS tidak dapat diakses', async ({ page }) => {
  110 |         await setMockMode({ cis: '500' });
  111 |         await loginAdmin(page);
  112 |         await page.goto('/admin/dosen');
  113 | 
  114 |         await page.getByRole('button', { name: 'Sinkronkan CIS' }).click();
  115 |         await expect(page.locator('.alert-error').first()).toBeVisible();
  116 |         await expect(page.locator('.panel-flush table.data tbody')).toContainText('Dosen Uji 01');
  117 |     });
  118 | });
  119 | 
```