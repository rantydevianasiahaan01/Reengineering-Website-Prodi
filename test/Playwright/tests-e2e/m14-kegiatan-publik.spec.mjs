import { expect } from '@playwright/test';
import { laravelLogTail, pgScalar, test } from './helpers.mjs';

test.describe('M14 Kegiatan Publik', () => {
    test('TC-M14-01 Pengunjung mendaftar kegiatan tanpa login dan email konfirmasi tercatat', async ({ page }) => {
        const kegId = pgScalar("SELECT id FROM kegiatan WHERE slug = 'workshop-pengujian-terbuka-sqa'");
        await page.goto(`/kegiatan/${kegId}`);

        const form = page.locator('#daftar form');
        await form.getByLabel('Nama lengkap *').fill('Peserta Publik SQA');
        await form.getByLabel('Email *').fill('peserta.sqa@contoh.test');
        await form.getByLabel('NIM / instansi').fill('11S23099 / IT Del');
        await form.getByLabel('No. HP').fill('081234560000');
        await form.getByRole('checkbox').check();
        await form.getByRole('button', { name: 'Kirim pendaftaran' }).click();

        await expect(page.locator('#daftar .alert-ok')).toContainText('Pendaftaran berhasil!');
        await expect(page.locator('#daftar .alert-ok')).toContainText('Peserta Publik SQA');
        expect(laravelLogTail()).toContain('peserta.sqa@contoh.test');
    });

    test('TC-M14-15 Galeri dokumentasi kegiatan membuka pratinjau lightbox dan menutup cleanly', async ({ page }) => {
        await page.goto('/kegiatan');

        const fotoBtn = page.getByRole('button', { name: /Perbesar foto: Foto suasana Workshop/i });
        await expect(fotoBtn).toBeVisible();
        await fotoBtn.click();

        const dialog = page.getByRole('dialog');
        await expect(dialog).toBeVisible();
        await expect(dialog).toHaveAttribute('aria-modal', 'true');
        await expect(dialog.locator('img')).toBeVisible();

        await dialog.getByRole('button', { name: 'Tutup', exact: true }).click();
        await expect(page.getByRole('dialog')).toHaveCount(0);
    });
});
