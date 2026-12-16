import { expect } from '@playwright/test';
import { IDLE_URL, loginAdmin, resetMock, setMockMode, test } from './helpers.mjs';

test.describe('M08 Autentikasi, Sesi & OIDC', () => {
    test.afterEach(async () => {
        await resetMock();
    });

    test('TC-M08-07 Login dengan akun berstatus nonaktif ditolak dengan pesan khusus', async ({ page }) => {
        await page.goto('/login');
        await page.getByLabel(/Email kampus|Campus email/i).fill('nonaktif@uji.test');
        await page.getByLabel(/Kata sandi|Password/i).fill('Prodi#2026');
        await page.getByRole('button', { name: 'Masuk', exact: true }).click();

        await expect(page.locator('#login-err')).toBeVisible();
        await expect(page.locator('#login-err')).toContainText(/tidak aktif/i);
        await expect(page).toHaveURL(/\/login$/);
    });

    test('TC-M08-10 Logout menghapus sesi dan memblokir akses kembali ke halaman admin', async ({ page }) => {
        await loginAdmin(page);

        const adminRes = await page.request.get('/admin');
        expect(adminRes.headers()['cache-control'] || '').toContain('no-store');

        await page.getByRole('button', { name: /^Keluar/ }).click();
        await expect(page).toHaveURL(/\/login$/);

        await page.goto('/admin');
        await expect(page).toHaveURL(/\/login/);
    });

    test('TC-M08-19 Sesi berakhir otomatis setelah periode tidak aktif (idle timeout)', async ({ page }) => {
        await loginAdmin(page, IDLE_URL);

        // Tunggu melebihi SESSION_IDLE_SECONDS=3 pada server port 18002
        await page.waitForTimeout(4200);
        await page.goto(`${IDLE_URL}/admin/profil`);

        await expect(page).toHaveURL(/\/login/);
    });

    test('TC-M08-20 Login dosen melalui integrasi CIS / OIDC SDI berhasil', async ({ page }) => {
        await resetMock();
        await page.goto('/login');
        await page.getByRole('link', { name: /Masuk sebagai Dosen \(Akun SDI\)/i }).click();

        await expect(page).toHaveURL(/\/admin$/);
        await expect(page.getByText(/Dosen OIDC Uji/i).first()).toBeVisible();
    });

    test('TC-M08-21 Login dosen gagal anggun saat layanan IdP CIS / OIDC tidak dapat diakses', async ({ page }) => {
        await setMockMode({ oidc: '500' });
        await page.goto('/login');
        await page.getByRole('link', { name: /Masuk sebagai Dosen \(Akun SDI\)/i }).click();

        await expect(page).toHaveURL(/\/login$/);
        await expect(page.locator('.alert-error')).toBeVisible();
    });
});
