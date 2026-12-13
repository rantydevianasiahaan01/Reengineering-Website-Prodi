import { expect } from '@playwright/test';
import { loginAdmin, test } from './helpers.mjs';

test.describe('M06 Kegiatan (Admin)', () => {
    test('TC-M06-02 Kegiatan berstatus terbit dan centang beranda tampil di halaman Beranda', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/kegiatan');
        await page.getByRole('link', { name: '+ Tambah Kegiatan' }).click();

        await page.getByLabel('Judul *').fill('Seminar Nasional Teknologi Web SQA');
        await page.getByLabel('Mulai *').fill('2026-12-20T09:00');
        await page.locator('#form-keg').getByLabel('Tampilkan di beranda').check();
        await page.locator('#form-keg').getByRole('button', { name: 'Simpan sebagai Draf', exact: true }).click();

        const ajukanBtn = page.getByRole('button', { name: 'Ajukan review', exact: true });
        await expect(ajukanBtn).toBeVisible();
        await ajukanBtn.click();

        const terbitkanBtn = page.getByRole('button', { name: 'Terbitkan', exact: true });
        await expect(terbitkanBtn).toBeVisible();
        page.once('dialog', (dialog) => dialog.accept());
        await terbitkanBtn.click();
        await expect(terbitkanBtn).toBeHidden();

        await page.goto('/admin/kegiatan');
        const row = page.locator('table#keg-tabel tbody tr', { hasText: 'Seminar Nasional Teknologi Web SQA' }).first();
        await expect(row).toContainText(/Terbit/i);

        await page.goto('/');
        await expect(page.locator('#agenda-beranda')).toContainText('Seminar Nasional Teknologi Web SQA');
    });

    test('TC-M06-08 Mode kegiatan daring, luring, dan hibrida menampilkan kolom dinamis', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/kegiatan');
        await page.getByRole('link', { name: '+ Tambah Kegiatan' }).click();

        const form = page.locator('#form-keg');
        await form.getByLabel('Judul *').fill('Kuliah Tamu Arsitektur Cloud');
        await form.getByLabel('Mulai *').fill('2026-12-22T10:00');

        const modeSelect = form.locator('select[name="mode"]');
        await modeSelect.selectOption('daring');
        await expect(form.getByLabel('Tautan daring')).toBeVisible();
        await form.getByLabel('Tautan daring').fill('https://zoom.us/j/123456789');

        await modeSelect.selectOption('luring');
        await expect(form.getByLabel('Lokasi luring')).toBeVisible();
        await expect(form.getByLabel('Tautan daring')).toHaveCount(0);

        await modeSelect.selectOption('hibrida');
        await expect(form.locator('input[name="lokasi_luring"]')).toBeVisible();
        await expect(form.locator('input[name="tautan_daring"]')).toBeVisible();
        await form.locator('input[name="lokasi_luring"]').fill('Auditorium IT Del');
        await form.locator('input[name="tautan_daring"]').fill('https://zoom.us/j/987654321');

        await form.getByRole('button', { name: 'Simpan sebagai Draf', exact: true }).click();
        await expect(page.locator('.ntf-judul, .alert-ok').first()).toBeVisible();
        await page.goto('/admin/kegiatan');
        const kegRow = page.locator('table#keg-tabel tbody tr', { hasText: 'Kuliah Tamu Arsitektur Cloud' }).first();
        await expect(kegRow).toBeVisible();
        await kegRow.getByRole('link', { name: /Buka/i }).click();
        await expect(page.locator('#form-keg input[name="lokasi_luring"]')).toHaveValue('Auditorium IT Del');
        await expect(page.locator('#form-keg input[name="tautan_daring"]')).toHaveValue('https://zoom.us/j/987654321');
    });
});
