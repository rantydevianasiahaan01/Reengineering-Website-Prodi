import { expect } from '@playwright/test';
import { loginAdmin, makePdfUpload, pgScalar, test } from './helpers.mjs';

test.describe('M02 Profil Prodi (Admin)', () => {
    test('TC-M02-02 Mengunggah file SK VMTS (PDF valid) dan tautan unduh tampil', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/profil');

        await page.getByLabel('Nomor SK penetapan').fill('SK-VMTS-E2E-02/2026');
        const fileInputs = page.locator('#form-profil input[type="file"]');
        await fileInputs.first().setInputFiles(makePdfUpload('sk-vmts-uji.pdf'));
        await page.getByLabel('Catatan perubahan (untuk riwayat versi)').fill('Upload SK VMTS E2E TC-M02-02');

        await page.getByRole('button', { name: 'Terbitkan', exact: true }).click();
        await expect(page.locator('.ntf-judul').first()).toBeVisible();

        const adminLink = page.getByRole('link', { name: /Unduh SK VMTS/i });
        await expect(adminLink).toBeVisible();

        await page.goto('/profil');
        const pubLink = page.getByRole('link', { name: /Unduh SK VMTS/i });
        await expect(pubLink).toBeVisible();
        const href = await pubLink.getAttribute('href');
        const res = await page.request.get(href);
        expect(res.status()).toBe(200);
        expect(res.headers()['content-type']).toContain('application/pdf');
    });

    test('TC-M02-03 Mengubah data akreditasi memicu jadwal pengingat di dashboard', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/profil');

        await page.locator('#akreditasi').getByLabel('Nomor SK').fill('SK-AKRED-E2E-2028');
        await page.locator('#akreditasi').getByLabel('Berlaku s.d.').fill('2028-06-30');
        await page.getByLabel('Catatan perubahan (untuk riwayat versi)').fill('Update akreditasi TC-M02-03');
        await page.getByRole('button', { name: 'Terbitkan', exact: true }).click();
        await expect(page.locator('.ntf-judul').first()).toBeVisible();

        await page.goto('/admin');
        await expect(page.getByText(/Jadwal pengingat akreditasi/i)).toBeVisible();
        await expect(page.getByText(/SK-AKRED-E2E-2028/)).toBeVisible();

        // Kembalikan ke batas 30 hari ahead / test pengingat aktif agar tetap bersih
        await page.goto('/admin/profil');
        await page.locator('#akreditasi').getByLabel('Nomor SK').fill('SK-AKRED-SQA-2026');
        await page.locator('#akreditasi').getByLabel('Berlaku s.d.').fill('2027-12-31');
        await page.getByRole('button', { name: 'Terbitkan', exact: true }).click();
        await expect(page.locator('.ntf-judul').first()).toBeVisible();
    });

    test('TC-M02-08 Membatalkan pengeditan profil mengembalikan nilai awal tanpa menyimpan ke DB', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/profil');

        const visiSebelum = pgScalar('SELECT visi FROM vmts_versi WHERE is_aktif = true ORDER BY id DESC LIMIT 1');
        const visiField = page.getByLabel('Rumusan visi *');
        await expect(visiField).toHaveValue(visiSebelum);

        await visiField.fill('PERUBAHAN SEMENTARA YANG HARUS DIBATALKAN');
        await page.getByRole('button', { name: 'Batal', exact: true }).click();
        await expect(visiField).toHaveValue(visiSebelum);

        await page.reload();
        await expect(page.getByLabel('Rumusan visi *')).toHaveValue(visiSebelum);
        const visiSesudah = pgScalar('SELECT visi FROM vmts_versi WHERE is_aktif = true ORDER BY id DESC LIMIT 1');
        expect(visiSesudah).toBe(visiSebelum);
    });
});
