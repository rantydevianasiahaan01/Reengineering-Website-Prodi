import { expect } from '@playwright/test';
import { loginAdmin, makeCsvUpload, resetMock, setMockMode, test } from './helpers.mjs';

test.describe('M03 Dosen (Admin)', () => {
    test.afterEach(async () => {
        await resetMock();
    });

    test('TC-M03-04 Email dosen sudah terdaftar ditolak', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/dosen');
        await page.getByRole('link', { name: '+ Tambah Dosen' }).click();

        await page.getByLabel('Nama lengkap *').fill('Dosen Email Duplikat');
        await page.getByLabel('Email kampus *').fill('dosen01@uji.test');
        await page.getByLabel('NIDN / NIDK *').fill('0987654321');
        await page.getByRole('button', { name: 'Simpan Dosen' }).click();

        await expect(page.getByText(/Email dosen sudah digunakan|sudah terdaftar/i).first()).toBeVisible();
    });

    test('TC-M03-07 Impor CSV data dosen yang valid berhasil', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/dosen');

        await page.getByRole('button', { name: 'Impor Excel / PDDikti' }).click();
        const csv = [
            'nidn;nama;email;status_kepegawaian;jabatan_fungsional;gelar_depan;gelar_belakang;bidang_keahlian',
            '0188000001;Dosen Impor Valid Satu;dosen.imp01@uji.test;tetap;Lektor;Dr.;M.T.;Sistem Terdistribusi',
            '0188000002;Dosen Impor Valid Dua;dosen.imp02@uji.test;tetap;Asisten Ahli;;M.Kom.;Jaringan Komputer',
        ].join('\n');
        await page.locator('#impor-dosen input[type="file"]').setInputFiles(makeCsvUpload('dosen-valid.csv', csv));
        await page.locator('#impor-dosen').getByRole('button', { name: 'Impor', exact: true }).click();

        await expect(page.locator('#impor-dosen')).toContainText('2 berhasil');
        await expect(page.locator('#impor-dosen')).toContainText('0 galat');
        await expect(page.locator('.panel-flush table.data')).toContainText('Dosen Impor Valid Satu');
    });

    test('TC-M03-08 Impor data dosen 10 baris dengan 2 NIDN ganda melaporkan sebagian gagal', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/dosen');

        await page.getByRole('button', { name: 'Impor Excel / PDDikti' }).click();
        const rows = ['nidn;nama;email;status_kepegawaian;jabatan_fungsional'];
        for (let i = 1; i <= 8; i++) {
            rows.push(`017700000${i};Dosen Batch ${i};dosen.batch${i}@uji.test;tetap;Lektor`);
        }
        // 2 baris NIDN ganda (memakai NIDN dosen01 yang sudah ada: 0101000001, dan duplikat baris ke-1)
        rows.push('0101000001;Dosen Ganda DB;ganda.db@uji.test;tetap;Lektor');
        rows.push('0177000001;Dosen Ganda File;ganda.file@uji.test;tetap;Lektor');

        await page.locator('#impor-dosen input[type="file"]').setInputFiles(makeCsvUpload('dosen-partial.csv', rows.join('\n')));
        await page.locator('#impor-dosen').getByRole('button', { name: 'Impor', exact: true }).click();

        await expect(page.locator('#impor-dosen')).toContainText('8 berhasil');
        await expect(page.locator('#impor-dosen')).toContainText('2 galat');
        await expect(page.locator('#impor-dosen table')).toContainText('0101000001');
    });

    test('TC-M03-09 Impor file dosen dengan kolom tidak sesuai templat ditolak', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/dosen');

        await page.getByRole('button', { name: 'Impor Excel / PDDikti' }).click();
        const csv = 'kolom_salah;judul_ngawur\nnilai1;nilai2\n';
        await page.locator('#impor-dosen input[type="file"]').setInputFiles(makeCsvUpload('dosen-salah.csv', csv));
        await page.locator('#impor-dosen').getByRole('button', { name: 'Impor', exact: true }).click();

        await expect(page.locator('#impor-dosen .alert-error')).toBeVisible();
    });

    test('TC-M03-10 Sinkronisasi SINTA dari form edit dosen berhasil menyimpan metrik', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/dosen');

        const row = page.locator('.panel-flush table.data tbody tr', { hasText: 'Dosen Uji 01' }).first();
        await row.getByRole('link', { name: 'Edit', exact: true }).click();
        await expect(page.getByRole('button', { name: 'Sinkronkan SINTA' })).toBeVisible();

        await page.getByRole('button', { name: 'Sinkronkan SINTA' }).click();
        await expect(page.locator('.alert-ok')).toBeVisible();
    });

    test('TC-M03-13 Mencari dan memfilter tabel dosen berdasarkan nama, jafung, dan status', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/dosen');

        await page.getByPlaceholder('Cari nama atau NIDN').fill('Dosen Uji');
        await page.getByLabel('Filter jabatan fungsional').selectOption('Lektor');
        await expect(page.locator('.panel-flush table.data tbody')).toContainText('Dosen Uji 01');
        await expect(page.locator('.panel-flush table.data tbody')).not.toContainText('Dosen Uji 02');

        await page.getByLabel('Filter jabatan fungsional').selectOption('');
        await page.getByLabel('Filter status').selectOption('aktif');
        await expect(page.locator('.panel-flush table.data tbody')).toContainText('Dosen Uji 02');
    });

    test('TC-M03-15 Sinkronisasi data dosen dari API CIS berhasil', async ({ page }) => {
        await resetMock();
        await loginAdmin(page);
        await page.goto('/admin/dosen');

        await page.getByRole('button', { name: 'Sinkronkan CIS' }).click();
        await expect(page.locator('.ntf-judul, .alert-ok').first()).toBeVisible();
        await expect(page.locator('.panel-flush table.data tbody')).toContainText('Dr. Budi Santoso CIS');
    });

    test('TC-M03-16 Sinkronisasi data dosen gagal saat API CIS tidak dapat diakses', async ({ page }) => {
        await setMockMode({ cis: '500' });
        await loginAdmin(page);
        await page.goto('/admin/dosen');

        await page.getByRole('button', { name: 'Sinkronkan CIS' }).click();
        await expect(page.locator('.alert-error').first()).toBeVisible();
        await expect(page.locator('.panel-flush table.data tbody')).toContainText('Dosen Uji 01');
    });
});
