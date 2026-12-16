import { expect } from '@playwright/test';
import { pgScalar, test } from './helpers.mjs';

test.describe('M12 Mahasiswa Publik', () => {
    test('TC-M12-06 Membuka demo dan repositori karya mahasiswa', async ({ page, context }) => {
        const judul = 'SIMONTA — Sistem Monitoring Tugas Akhir SQA';
        const repo = pgScalar(`SELECT tautan_repo FROM karya_mahasiswa WHERE judul = '${judul.replace(/'/g, "''")}'`);
        const demo = pgScalar(`SELECT tautan FROM karya_mahasiswa WHERE judul = '${judul.replace(/'/g, "''")}'`);
        expect(String(repo)).toMatch(/^https?:\/\//);
        expect(String(demo)).toMatch(/^https?:\/\//);

        await page.goto('/mahasiswa');
        const kartu = page.locator('article, .kartu, li').filter({ hasText: 'SIMONTA' }).first();
        await expect(kartu).toBeVisible();

        const tautanDemo = kartu.getByRole('link', { name: /^Demo/ });
        const tautanRepo = kartu.getByRole('link', { name: /^Repositori/ });
        await expect(tautanDemo).toHaveAttribute('href', String(demo));
        await expect(tautanRepo).toHaveAttribute('href', String(repo));
        await expect(tautanDemo).toHaveAttribute('target', '_blank');
        await expect(tautanRepo).toHaveAttribute('target', '_blank');
        await expect(tautanDemo).toHaveAttribute('rel', /noopener/);
        await expect(tautanRepo).toHaveAttribute('rel', /noopener/);

        // Membuka benar-benar pada tab baru, bukan menggantikan halaman asal.
        const [tab] = await Promise.all([
            context.waitForEvent('page'),
            tautanRepo.click({ modifiers: [] }),
        ]);
        expect(tab.url()).toBe(String(repo));
        await tab.close();
        await expect(page).toHaveURL(/\/mahasiswa$/);
    });
});
