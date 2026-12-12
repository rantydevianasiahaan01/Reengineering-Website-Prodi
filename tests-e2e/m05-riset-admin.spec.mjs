import { expect } from '@playwright/test';
import { loginAdmin, resetMock, test } from './helpers.mjs';

test.describe('M05 Riset & Publikasi (Admin)', () => {
    test.afterEach(async () => {
        await resetMock();
    });

    test('TC-M05-10 Mengekspor rekap riset terverifikasi untuk akreditasi', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/riset');

        const link = page.getByRole('link', { name: /Ekspor rekap akreditasi/i });
        await expect(link).toBeVisible();
        const href = await link.getAttribute('href');

        const res = await page.request.get(href);
        expect(res.status()).toBe(200);
        expect(res.headers()['content-type']).toContain('text/csv');
        const body = await res.text();
        expect(body).toContain('Riset Kecerdasan Buatan Terapan SQA');
        expect(body).not.toContain('Riset Menunggu Verifikasi SQA');
    });

    test('TC-M05-11 Sinkronisasi publikasi dari SINTA dan Scopus berhasil', async ({ page }) => {
        await resetMock();
        await loginAdmin(page);
        await page.goto('/admin/riset?tab=publikasi');

        await page.getByRole('button', { name: 'Sinkronkan', exact: true }).click();
        await expect(page.locator('.ntf-judul, .alert-ok').first()).toBeVisible();
        await expect(page.locator('table#rst-publikasi tbody')).toContainText('Deteksi Banjir dengan Deep Learning');
    });

    test('TC-M05-13 Tombol Sinkronkan di tab Publikasi mengambil dan memperbarui data terbaru', async ({ page }) => {
        await resetMock();
        await loginAdmin(page);
        await page.goto('/admin/riset');

        await page.getByRole('tab', { name: /Publikasi/i }).click();
        const sinkronBtn = page.getByRole('button', { name: 'Sinkronkan', exact: true });
        await expect(sinkronBtn).toBeVisible();

        await sinkronBtn.click();
        await expect(page.locator('.ntf-judul, .alert-ok').first()).toBeVisible();
        await expect(page.locator('table#rst-publikasi tbody')).toContainText('Development and Validation of an Evaluation Framework');
    });
});
