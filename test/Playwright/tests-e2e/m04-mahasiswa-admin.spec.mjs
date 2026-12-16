import { expect } from '@playwright/test';
import { loginAdmin, loginDosen, makeCsvUpload, resetMock, setMockMode, test } from './helpers.mjs';

test.describe('M04 Mahasiswa (Admin)', () => {
    test.afterEach(async () => {
        await resetMock();
    });

    test('TC-M04-04 Impor CSV data mahasiswa yang valid tanpa kolom email berhasil', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/mahasiswa');

        await page.locator('#impor summary').click();
        const csv = [
            'nim;nama;angkatan',
            '11S24010;Mahasiswa Impor Valid 01;2024',
            '11S24011;Mahasiswa Impor Valid 02;2024',
        ].join('\n');
        await page.locator('#impor input[type="file"]').setInputFiles(makeCsvUpload('mhs-valid.csv', csv));
        await page.locator('#impor').getByRole('button', { name: 'Impor', exact: true }).click();

        await expect(page.locator('.ntf-judul, .alert-ok').first()).toBeVisible();
        await expect(page.locator('table#mhs-data tbody')).toContainText('11S24010');
        await expect(page.locator('table#mhs-data tbody')).toContainText('Mahasiswa Impor Valid 02');
    });

    test('TC-M04-05 Impor CSV 30 baris dengan 2 baris tidak lengkap dan 1 NIM ganda melaporkan galat', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/mahasiswa');

        await page.locator('#impor summary').click();
        const rows = ['nim;nama;angkatan'];
        for (let i = 1; i <= 27; i++) {
            const num = String(i).padStart(2, '0');
            rows.push(`11S245${num};Mahasiswa Batch ${num};2024`);
        }
        // 2 tidak lengkap (tanpa nama / angkatan kosong), 1 NIM ganda di file
        rows.push('11S24991;;2024');
        rows.push('11S24992;Nama Tanpa Angkatan;');
        rows.push('11S24501;Duplikat Baris File;2024');

        await page.locator('#impor input[type="file"]').setInputFiles(makeCsvUpload('mhs-30.csv', rows.join('\n')));
        await page.locator('#impor').getByRole('button', { name: 'Impor', exact: true }).click();

        await expect(page.locator('.ntf-judul, .alert-ok').first()).toContainText(/27/);
        await expect(page.locator('#impor')).toContainText(/Baris gagal \(3\)/i);
    });

    test('TC-M04-07 Sinkronisasi data mahasiswa dari SIAKAD berhasil', async ({ page }) => {
        await resetMock();
        await loginAdmin(page);
        await page.goto('/admin/mahasiswa');

        await page.getByRole('button', { name: 'Sinkron SIAKAD' }).click();
        await expect(page.locator('.ntf-judul, .alert-ok').first()).toBeVisible();
        await expect(page.locator('table#mhs-data tbody')).toContainText('Mahasiswa Baru Dari SIAKAD');
    });

    test('TC-M04-08 Sinkronisasi SIAKAD gagal ditangani dengan pesan error dan data lama aman', async ({ page }) => {
        await setMockMode({ cis: '500' });
        await loginAdmin(page);
        await page.goto('/admin/mahasiswa?q=11S23001');

        await page.getByRole('button', { name: 'Sinkron SIAKAD' }).click();
        await expect(page.locator('.alert-error').first()).toBeVisible();
        await page.goto('/admin/mahasiswa?q=11S23001');
        await expect(page.locator('table#mhs-data tbody')).toContainText('Budi Santoso');
    });

    test('TC-M04-15 Menetapkan dosen wali untuk mahasiswa', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/mahasiswa?q=11S24001');

        const row = page.locator('table#mhs-data tbody tr', { hasText: '11S24001' }).first();
        await row.getByRole('link', { name: 'Edit', exact: true }).click();
        await expect(page.locator('#form-data')).toContainText('11S24001');
        await page.getByLabel('Dosen wali *').selectOption({ label: 'Dr. Dosen Uji 01, S.Kom., M.T.' });
        await page.getByRole('button', { name: 'Simpan Perubahan' }).click();

        await expect(page.locator('.ntf-judul, .alert-ok').first()).toBeVisible();
        await page.goto('/admin/mahasiswa?q=11S24001');
        const updatedRow = page.locator('table#mhs-data tbody tr', { hasText: '11S24001' }).first();
        await expect(updatedRow).toContainText('Dosen Uji 01');
    });

    test('TC-M04-17 Dosen melihat daftar mahasiswa bimbingannya', async ({ page }) => {
        await loginDosen(page);
        await page.goto('/admin/mahasiswa-bimbingan');

        await expect(page.getByRole('heading', { name: /Mahasiswa Bimbingan/i })).toBeVisible();
        await expect(page.locator('table#mhs-bimbingan tbody')).toContainText('11S23001');
        await expect(page.locator('table#mhs-bimbingan tbody')).toContainText('Budi Santoso');
    });
});
