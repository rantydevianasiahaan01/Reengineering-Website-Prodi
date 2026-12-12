import { expect } from '@playwright/test';
import { loginAdmin, loginDosen, logout, pgScalar, test } from './helpers.mjs';

test.describe('M10 & M11 Direktori & Profil Dosen Publik', () => {
    test('TC-M10-08 Statistik dosen di /dosen menghitung semua dosen aktif termasuk tampil_publik = false', async ({ page }) => {
        const totalAktifTetap = Number(pgScalar("SELECT count(*) FROM dosen WHERE aktif = true AND status_kepegawaian = 'tetap'"));
        const dosen02Id = pgScalar("SELECT id FROM dosen WHERE nidn = '0101000002'");
        await page.goto('/dosen');

        await expect(page.locator('#daftar-dosen')).toContainText('Dosen Uji 01');
        await expect(page.locator('#daftar-dosen')).not.toContainText('Dosen Uji 02');
        await expect(page.locator('.page-hero')).toContainText(String(totalAktifTetap));

        const hiddenRes = await page.request.get(`/dosen/${dosen02Id}`);
        expect(hiddenRes.status()).toBe(404);
    });

    test('TC-M11-01 Dosen memperbarui biodata menghasilkan status Menunggu Verifikasi tanpa mengubah publik', async ({ page }) => {
        const dosen01Id = pgScalar("SELECT id FROM dosen WHERE nidn = '0101000001'");
        const bioAwal = pgScalar("SELECT biografi FROM dosen WHERE nidn = '0101000001'");

        await loginDosen(page);
        await page.goto('/admin/profil-saya');

        await page.getByLabel('Biografi singkat').fill('Usulan Biografi Baru SQA Disetujui');
        await page.getByRole('button', { name: 'Simpan Perubahan' }).click();

        await expect(page.locator('#status-pengajuan-profil')).toContainText(/Menunggu Verifikasi/i);

        await page.goto(`/dosen/${dosen01Id}`);
        await expect(page.locator('body')).toContainText(bioAwal);
        await expect(page.locator('body')).not.toContainText('Usulan Biografi Baru SQA Disetujui');
    });

    test('TC-M11-02 Admin menyetujui pengajuan profil dosen lalu perubahan tampil di profil publik', async ({ page }) => {
        const dosen01Id = pgScalar("SELECT id FROM dosen WHERE nidn = '0101000001'");

        await loginAdmin(page);
        await page.goto('/admin/dosen');

        const antrean = page.locator('#antrean-perubahan-dosen');
        await expect(antrean).toContainText('Dosen Uji 01');
        await antrean.getByRole('button', { name: 'Setujui', exact: true }).first().click();

        await expect(page.locator('.ntf-judul, .alert-ok').first()).toContainText(/disetujui/i);

        await page.goto(`/dosen/${dosen01Id}`);
        await expect(page.locator('body')).toContainText('Usulan Biografi Baru SQA Disetujui');
    });

    test('TC-M11-03 Admin menolak pengajuan dengan catatan dan catatan terlihat oleh dosen', async ({ page }) => {
        test.setTimeout(90_000);
        await loginDosen(page);
        await page.goto('/admin/profil-saya');
        await page.getByLabel('Biografi singkat').fill('Usulan Biografi Ditolak Sementara');
        await page.getByRole('button', { name: 'Simpan Perubahan' }).click();
        await expect(page.locator('#status-pengajuan-profil')).toContainText(/Menunggu Verifikasi/i);

        // Admin menolak dengan catatan
        await logout(page);
        await loginAdmin(page);
        await page.goto('/admin/dosen');

        const antrean = page.locator('#antrean-perubahan-dosen');
        await antrean.locator('input[type="text"]').first().fill('Lengkapi sertifikat dan publikasi terbaru.');
        await antrean.getByRole('button', { name: 'Tolak', exact: true }).first().click();
        await expect(page.locator('.ntf-judul, .alert-ok').first()).toContainText(/ditolak/i);

        // Dosen login kembali melihat status ditolak + catatan
        await logout(page);
        await loginDosen(page);
        await page.goto('/admin/profil-saya');
        await expect(page.locator('#status-pengajuan-profil')).toContainText(/Ditolak/i);
        await expect(page.locator('#status-pengajuan-profil')).toContainText('Lengkapi sertifikat dan publikasi terbaru.');
    });

    test('TC-M11-04 Dosen mengajukan ulang setelah pengajuan sebelumnya ditolak', async ({ page }) => {
        await loginDosen(page);
        await page.goto('/admin/profil-saya');

        await page.getByLabel('Biografi singkat').fill('Usulan Perbaikan Setelah Penolakan');
        await page.getByRole('button', { name: 'Simpan Perubahan' }).click();

        await expect(page.locator('#status-pengajuan-profil')).toContainText(/Menunggu Verifikasi/i);

        // Bersihkan antrean dengan menyetujui agar seed state tetap rapi
        await logout(page);
        await loginAdmin(page);
        await page.goto('/admin/dosen');
        const antrean = page.locator('#antrean-perubahan-dosen');
        if (await antrean.count()) {
            await antrean.getByRole('button', { name: 'Setujui', exact: true }).first().click();
        }
    });

    test('TC-M11-06 Kolom wajib pada profil mandiri dosen dikosongkan menampilkan pesan validasi', async ({ page }) => {
        await loginDosen(page);
        await page.goto('/admin/profil-saya');

        await page.getByLabel(/Bidang keahlian \*/i).fill('');
        await page.getByRole('button', { name: 'Simpan Perubahan' }).click();

        await expect(page.getByText(/Bidang keahlian wajib diisi/i).first()).toBeVisible();
    });

    test('TC-M11-09 Kartu identitas, nilai default 0 metrik riset, dan Kontak Prodi pada profil publik dosen', async ({ page }) => {
        const dosen01Id = pgScalar("SELECT id FROM dosen WHERE nidn = '0101000001'");
        const dosenOidcId = pgScalar("SELECT id FROM dosen WHERE nidn = '0101000003'");

        await page.goto(`/dosen/${dosen01Id}`);
        await expect(page.locator('aside')).toContainText('Dosen Uji 01');
        await expect(page.locator('aside')).toContainText('NIDN');
        await expect(page.locator('aside')).toContainText('SINTA ID');
        await expect(page.locator('aside')).toContainText('ORCID');
        await expect(page.locator('aside')).toContainText('Google Scholar');

        // Dosen tanpa metrik & tampil_email = false -> metrik 0 & Kontak Prodi tampil
        await page.goto(`/dosen/${dosenOidcId}`);
        await expect(page.locator('aside')).toContainText('Dosen OIDC Uji');
        await expect(page.locator('aside')).toContainText('Kontak Prodi');
        await expect(page.locator('aside')).toContainText('Skor SINTA');
        await expect(page.locator('aside')).toContainText('0');
    });
});
