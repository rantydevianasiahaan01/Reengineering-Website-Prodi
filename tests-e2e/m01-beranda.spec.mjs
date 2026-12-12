import { expect } from '@playwright/test';
import { pgScalar, test } from './helpers.mjs';

test.describe('M01 Beranda & Akses Publik', () => {
    test('TC-M01-08 Dokumen mutu tanpa akses publik tersembunyi & unduhan ditolak', async ({ page }) => {
        await page.goto('/dokumen-mutu');
        await expect(page.getByText('SOP Mutu Akademik Publik SQA')).toBeVisible();
        await expect(page.getByText('Manual Audit Internal Rahasia SQA')).toHaveCount(0);

        const internalId = pgScalar("SELECT id FROM dokumen_mutu WHERE nomor_dokumen = 'SPMI-IF/MAN/SQA-INT'");
        const res = await page.request.get(`/dokumen-mutu/${internalId}/unduh`);
        expect([403, 404]).toContain(res.status());
    });

    test('TC-M01-09 Pengunjung membaca berita dan mengunduh dokumen mutu publik via layanan', async ({ page }) => {
        await page.goto('/');
        await page.getByRole('link', { name: /Mahasiswa Informatika IT Del Raih Prestasi Nasional/i }).first().click();
        await expect(page).toHaveURL(/\/berita\/berita-sqa-unggulan-2026/);
        await expect(page.getByText(/Prestasi membanggakan diraih/i)).toBeVisible();

        await page.goto('/layanan#unduhan');
        const linkMutu = page.locator('#unduhan a[href*="/dokumen-mutu"]').first();
        await expect(linkMutu).toBeVisible();
        await linkMutu.click();
        await expect(page).toHaveURL(/\/dokumen-mutu/);

        const pubId = pgScalar("SELECT id FROM dokumen_mutu WHERE nomor_dokumen = 'SPMI-IF/SOP/SQA-PUB'");
        const dlRes = await page.request.get(`/dokumen-mutu/${pubId}/unduh`);
        expect(dlRes.status()).toBe(200);
        expect(dlRes.headers()['content-type']).toContain('application/pdf');
    });

    test('TC-M01-10 Beranda tampil lengkap tanpa login', async ({ page }) => {
        await page.goto('/');
        await expect(page.getByText(/Menjadi program studi informatika unggul di kawasan Danau Toba/i)).toBeVisible();
        await expect(page.getByRole('heading', { name: /Dosen Unggulan & Kepakaran/i })).toBeVisible();
        await expect(page.locator('#agenda-beranda')).toBeVisible();
        await expect(page.locator('#agenda-beranda')).toContainText('Workshop Pengujian Terbuka SQA');
        await expect(page.getByText('Mahasiswa Informatika IT Del Raih Prestasi Nasional')).toBeVisible();
        await expect(page.getByText('Jadwal Pengisian KRS Semester Genap 2026')).toBeVisible();
        await expect(page.getByText('Riset Kecerdasan Buatan Terapan SQA')).toBeVisible();
    });

    test('TC-M01-12 Tombol Daftar PMB memakai tautan PMB yang dikonfigurasi', async ({ page }) => {
        await page.goto('/');
        const btnPmb = page.locator('#main-nav a.btn').first();
        await expect(btnPmb).toBeVisible();
        await expect(btnPmb).toContainText(/Daftar PMB/i);
        const href = await btnPmb.getAttribute('href');
        expect(href).toBeTruthy();

        await page.goto('/pmb');
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    });

    test('TC-M01-15 Mengganti bahasa ID dan EN pada Beranda', async ({ page }) => {
        await page.goto('/');
        await page.getByRole('button', { name: 'EN', exact: true }).click();
        await expect(page.getByRole('heading', { name: /Featured Lecturers & Expertise/i })).toBeVisible();

        await page.reload();
        await expect(page.getByRole('heading', { name: /Featured Lecturers & Expertise/i })).toBeVisible();

        await page.getByRole('button', { name: 'ID', exact: true }).click();
        await expect(page.getByRole('heading', { name: /Dosen Unggulan & Kepakaran/i })).toBeVisible();
    });
});
