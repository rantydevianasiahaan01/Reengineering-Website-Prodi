import { expect } from '@playwright/test';
import { pgScalar, pgExec, test } from './helpers.mjs';

const ADMIN = { email: 'adminprodi@prodi.test', sandi: 'Prodi#2026' };
const KODE = 'IF2299';

async function masuk(page) {
    await page.goto('/login');
    await page.getByRole('textbox', { name: /Email/i }).fill(ADMIN.email);
    await page.getByRole('textbox', { name: /sandi/i }).fill(ADMIN.sandi);
    await page.getByRole('button', { name: /Masuk/i }).click();
    await page.waitForURL(/\/admin/);
}

const JEJAK = ['Kurikulum OBE 2026', 'Kurikulum OBE 2026 revisi'];

/** Hapus data yang dibuat pengujian agar basis data tetap bersih. */
function bersihkan() {
    for (const nama of JEJAK) {
        try { pgExec(`DELETE FROM kurikulum WHERE nama = '${nama.replace(/'/g, "''")}'`); } catch { /* abaikan */ }
    }
    try { pgExec("DELETE FROM mata_kuliah WHERE kode IN ('IF 22/99', 'IF2299')"); } catch { /* abaikan */ }
}

test.describe('M02 Kurikulum & Mata Kuliah (Admin)', () => {
    test.beforeAll(() => bersihkan());
    test.afterAll(() => bersihkan());

    test('TC-M02-11 Membuka menu Kurikulum & Mata Kuliah', async ({ page }) => {
        await masuk(page);
        const res = await page.goto('/admin/kurikulum');
        expect(res.status()).toBe(200);
        await expect(page.getByText(/Kurikulum/i).first()).toBeVisible();
    });

    test('TC-M02-13 Menambah kurikulum baru', async ({ page }) => {
        await masuk(page);
        await page.goto('/admin/kurikulum');
        await page.getByPlaceholder('Kurikulum OBE 2024').fill('Kurikulum OBE 2026');
        await page.getByLabel(/Tahun berlaku/i).fill('2026');
        await page.getByRole('button', { name: /^Simpan/i }).first().click();
        await page.waitForLoadState('networkidle');
        // Neon berada di awan, jadi penyimpanan bisa selesai beberapa saat setelah
        // halaman selesai dimuat. Tunggu sampai barisnya benar-benar ada.
        await expect.poll(
            () => Number(pgScalar("SELECT count(*) FROM kurikulum WHERE nama = 'Kurikulum OBE 2026'")),
            { timeout: 20_000, intervals: [500, 1000, 2000, 3000] },
        ).toBe(1);
    });

    test('TC-M02-15 Validasi isian wajib dan rentang SKS', async ({ page }) => {
        await masuk(page);
        await page.goto('/admin/kurikulum');
        await page.getByPlaceholder('IF2201').fill('IF 22/99');
        await page.getByLabel(/^SKS/i).fill('99');
        await page.getByRole('button', { name: /^Simpan/i }).last().click();
        await page.waitForLoadState('networkidle');
        await expect(page.getByText(/wajib diisi|tidak sah|antara 1 dan 12/i).first()).toBeVisible();
        expect(Number(pgScalar(`SELECT count(*) FROM mata_kuliah WHERE kode = 'IF 22/99'`))).toBe(0);
    });

    test('TC-M02-18 Perubahan kurikulum tercatat di log aktivitas', async ({ page }) => {
        const sebelum = Number(pgScalar('SELECT count(*) FROM log_aktivitas'));
        await masuk(page);
        await page.goto('/admin/kurikulum');
        await page.getByPlaceholder('Kurikulum OBE 2024').fill('Kurikulum OBE 2026 revisi');
        await page.getByLabel(/Tahun berlaku/i).fill('2026');
        await page.getByRole('button', { name: /^Simpan/i }).first().click();
        await page.waitForLoadState('networkidle');
        expect(Number(pgScalar('SELECT count(*) FROM log_aktivitas'))).toBeGreaterThan(sebelum);
    });

    test('TC-M02-14 Menambah mata kuliah lengkap pada kurikulum', async ({ page }) => {
        await masuk(page);
        await page.goto('/admin/kurikulum');
        await page.locator('a, button').filter({ hasText: /Kurikulum Merdeka/i }).first().click().catch(() => {});
        await page.waitForLoadState('networkidle');
        await page.getByPlaceholder('IF2201').fill(KODE);
        await page.getByLabel(/Nama mata kuliah/i).fill('Pengujian Perangkat Lunak Lanjut');
        await page.getByLabel(/^SKS/i).fill('3');
        // Semester dan Sifat dirender sebagai <select>, jadi dipilih, bukan diketik.
        await page.getByLabel(/Semester/i).selectOption('5');
        await page.getByLabel(/Sifat/i).selectOption('wajib').catch(() => {});
        await page.getByRole('button', { name: /^Simpan/i }).last().click();
        await page.waitForLoadState('networkidle');
        await expect.poll(
            () => Number(pgScalar(`SELECT count(*) FROM mata_kuliah WHERE kode = '${KODE}' AND sks = 3 AND semester = 5`)),
            { timeout: 20_000, intervals: [500, 1000, 2000, 3000] },
        ).toBe(1);
    });

    test('TC-M02-16 Mengubah data mata kuliah tersimpan', async ({ page }) => {
        // Prasyarat: mata kuliah dari TC-M02-14 harus ada.
        expect(Number(pgScalar(`SELECT count(*) FROM mata_kuliah WHERE kode = '${KODE}'`))).toBe(1);
        await masuk(page);
        await page.goto('/admin/kurikulum');
        await page.locator('a, button').filter({ hasText: /Kurikulum Merdeka/i }).first().click().catch(() => {});
        await page.waitForLoadState('networkidle');
        const baris = page.locator('tr').filter({ hasText: KODE }).first();
        await baris.getByRole('button', { name: /Ubah|Edit/i }).first().click();
        await page.waitForTimeout(600);
        const sks = page.getByLabel(/^SKS/i);
        if (await sks.evaluate((e) => e.tagName) === 'SELECT') await sks.selectOption('4');
        else await sks.fill('4');
        await page.getByRole('button', { name: /^Simpan/i }).last().click();
        await page.waitForLoadState('networkidle');
        await expect.poll(
            () => Number(pgScalar(`SELECT sks FROM mata_kuliah WHERE kode = '${KODE}'`)),
            { timeout: 20_000, intervals: [500, 1000, 2000, 3000] },
        ).toBe(4);
    });

    test('TC-M02-17 Menghapus mata kuliah setelah konfirmasi', async ({ page }) => {
        expect(Number(pgScalar(`SELECT count(*) FROM mata_kuliah WHERE kode = '${KODE}'`))).toBe(1);
        page.on('dialog', (d) => d.accept());
        await masuk(page);
        await page.goto('/admin/kurikulum');
        await page.locator('a, button').filter({ hasText: /Kurikulum Merdeka/i }).first().click().catch(() => {});
        await page.waitForLoadState('networkidle');
        const baris = page.locator('tr').filter({ hasText: KODE }).first();
        await baris.getByRole('button', { name: /Hapus|Delete/i }).first().click();
        await page.waitForLoadState('networkidle');
        await expect.poll(
            () => Number(pgScalar(`SELECT count(*) FROM mata_kuliah WHERE kode = '${KODE}'`)),
            { timeout: 20_000, intervals: [500, 1000, 2000, 3000] },
        ).toBe(0);
    });
});


test.describe('M09 Kurikulum Publik', () => {
    test('TC-M09-07 Membuka halaman kurikulum tanpa login', async ({ page }) => {
        const res = await page.goto('/kurikulum');
        expect(res.status()).toBe(200);
        expect(page.url()).not.toMatch(/\/login/);
        await expect(page.getByRole('heading', { name: /Kurikulum/i }).first()).toBeVisible();
    });

    test('TC-M09-08 Mata kuliah tampil per semester beserta SKS', async ({ page }) => {
        await page.goto('/kurikulum');
        await expect(page.locator('#struktur')).toBeVisible();
        const isi = await page.locator('#struktur').innerText();
        expect(isi).toMatch(/Semester\s*\d+/);
        expect(isi).toMatch(/SKS/);
    });

    test('TC-M09-09 Hanya kurikulum aktif yang tampil publik', async ({ page }) => {
        const nonaktif = pgScalar("SELECT COALESCE((SELECT nama FROM kurikulum WHERE aktif = false LIMIT 1), '')");
        await page.goto('/kurikulum');
        const isi = await page.locator('body').innerText();
        if (nonaktif) expect(isi).not.toContain(String(nonaktif));
        else test.info().annotations.push({ type: 'catatan', description: 'tidak ada kurikulum nonaktif di DB uji' });
    });

    test('TC-M09-10 Menelusuri mata kuliah berdasarkan semester', async ({ page }) => {
        await page.goto('/kurikulum');
        const jml = await page.locator('[id^="smt-"]').count();
        expect(jml).toBeGreaterThan(0);
        await page.goto('/kurikulum#smt-3');
        await page.waitForTimeout(800);
        expect(await page.evaluate(() => Math.round(window.scrollY))).toBeGreaterThan(0);
    });

    test('TC-M09-12 Halaman kurikulum pada layar 360 px', async ({ page }) => {
        await page.setViewportSize({ width: 360, height: 800 });
        await page.goto('/kurikulum');
        const d = await page.evaluate(() => ({ w: innerWidth, s: document.documentElement.scrollWidth }));
        expect(d.w).toBe(360);
        expect(d.s).toBeLessThanOrEqual(366);
    });
});
