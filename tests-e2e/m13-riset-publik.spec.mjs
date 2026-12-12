import { expect } from '@playwright/test';
import { pgScalar, test } from './helpers.mjs';

test.describe('M13 Riset Publik', () => {
    test('TC-M13-02 Daftar riset terverifikasi beserta abstrak tampil dan riset menunggu tersembunyi', async ({ page }) => {
        await page.goto('/riset');

        await expect(page.locator('#penelitian')).toContainText('Riset Kecerdasan Buatan Terapan SQA');
        await expect(page.locator('#penelitian')).toContainText('Abstrak penelitian SQA tentang otomasi pengujian perangkat lunak berbasis AI.');
        await expect(page.locator('#penelitian')).not.toContainText('Riset Menunggu Verifikasi SQA');
    });

    test('TC-M13-03 Statistik riset termasuk total dana hibah tampil akurat', async ({ page }) => {
        await page.goto('/riset');

        const totalDana = Number(pgScalar("SELECT COALESCE((SELECT SUM(jumlah_dana) FROM penelitian WHERE status = 'disetujui'), 0) + COALESCE((SELECT SUM(jumlah_dana) FROM pkm WHERE status = 'disetujui'), 0)"));
        expect(totalDana).toBeGreaterThanOrEqual(150000000);
        const juta = Math.round(totalDana / 1_000_000);
        await expect(page.getByText(/Dana Hibah|Research Grants/i)).toBeVisible();
        await expect(page.locator('.hero, .page-hero')).toContainText(new RegExp(`Rp\\s*${juta}`));
    });
});
