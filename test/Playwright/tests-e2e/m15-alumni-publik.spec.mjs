import { expect } from '@playwright/test';
import { pgExec, pgScalar, test } from './helpers.mjs';

test.describe('M15 Alumni Publik', () => {
    test('TC-M15-05 Alumni mengisi ulang tracer pada periode sama memuat jawaban lama & bisa diperbarui', async ({ page }) => {
        await page.goto('/alumni/tracer');

        const form = page.locator('form');
        await form.locator('input[name="nim"]').fill('11S21001');
        await form.locator('input[name="tahun_lulus"]').fill('2026');
        await form.locator('select[name="status_kerja"]').selectOption('bekerja');
        await form.locator('input[name="masa_tunggu_bulan"]').fill('2');
        await form.locator('select[name="kesesuaian_bidang"]').selectOption('sangat_sesuai');

        // Pertanyaan lanjutan wajib (skala & pilihan)
        const selects = form.locator('fieldset').nth(2).locator('select');
        await selects.nth(0).selectOption('5');
        await selects.nth(1).selectOption('Sangat sesuai');
        await form.locator('input[name="setuju"]').check();
        await form.getByRole('button', { name: /Kirim jawaban/i }).click();

        await expect(page.locator('.alert-ok')).toContainText('Terima kasih!');

        // Kunjungi ulang /alumni/tracer, cek identitas & perbarui jawaban
        await page.goto('/alumni/tracer');
        await form.locator('input[name="nim"]').fill('11S21001');
        await form.locator('input[name="tahun_lulus"]').fill('2026');
        await page.getByRole('button', { name: /Cek Identitas \/ Muat Jawaban/i }).click();

        await expect(page.locator('.alert-info')).toContainText(/sudah mengisi tracer study/i);
        await form.locator('input[name="masa_tunggu_bulan"]').fill('1');
        await form.getByRole('button', { name: /Perbarui jawaban/i }).click();
        await expect(page.locator('.alert-ok')).toContainText('Terima kasih!');

        const masaTunggu = pgScalar("SELECT r.masa_tunggu_bulan FROM tracer_respons r JOIN alumni a ON a.id = r.alumni_id WHERE a.nim = '11S21001' ORDER BY r.id DESC LIMIT 1");
        expect(Number(masaTunggu)).toBe(1);
    });

    test('TC-M15-06 Perusahaan mengisi survei pengguna lulusan tersimpan & tampil di kepuasan', async ({ page }) => {
        await page.goto('/alumni/survei-pengguna');

        await page.locator('input[name="nama_instansi"]').fill('PT Inovasi Nusantara');
        await page.locator('select[name="jenis_instansi"]').selectOption('swasta_nasional');
        await page.locator('input[name="nama_penilai"]').fill('Manajer Rekrutmen');
        await page.locator('input[name="jabatan_penilai"]').fill('Engineering Manager');
        await page.locator('input[name="email_penilai"]').fill('hr@inovasi.test');
        await page.locator('input[name="nama_alumni"]').fill('Alumni Uji 01');
        await page.getByRole('button', { name: 'Kirim Penilaian' }).click();

        await expect(page.locator('.alert-ok')).toContainText(/Terima kasih/i);
        const cnt = pgScalar("SELECT count(*) FROM survei_pengguna WHERE email_penilai = 'hr@inovasi.test'");
        expect(Number(cnt)).toBe(1);
    });

    test('TC-M15-07 Hasil tracer study terbit beserta kepuasan pengguna & jenis instansi tampil di /alumni', async ({ page }) => {
        pgExec("UPDATE tracer_periode SET status = 'diterbitkan' WHERE nama = 'Tracer Study SQA 2026'");
        try {
            await page.goto('/alumni');
            await expect(page.getByRole('heading', { name: /Hasil Tracer Study/i })).toBeVisible();
            await expect(page.getByText(/Kepuasan pengguna lulusan|Employer satisfaction/i)).toBeVisible();
            await expect(page.getByText(/Jenis instansi tempat bekerja|Employer organization types/i)).toBeVisible();
            await expect(page.getByText(/\/4/)).toBeVisible();
        } finally {
            pgExec("UPDATE tracer_periode SET status = 'aktif' WHERE nama = 'Tracer Study SQA 2026'");
        }
    });

    test('TC-M15-08 Cerita alumni hanya menampilkan testimoni dengan tampil_cerita = true', async ({ page }) => {
        pgExec("INSERT INTO mahasiswa (nim, nama, email, angkatan, status, sumber_data) VALUES ('11S20001', 'Alumni Rahasia SQA', 'rahasia@students.del.ac.id', 2020, 'lulus', 'manual') ON CONFLICT (nim) DO UPDATE SET status = 'lulus'");
        pgExec("UPDATE alumni SET testimoni = 'Testimoni Boleh Tampil SQA', tampil_cerita = true WHERE nim = '11S21001'");
        pgExec("UPDATE alumni SET testimoni = 'Testimoni Rahasia Tidak Tampil SQA', tampil_cerita = false WHERE nim = '11S20001'");

        await page.goto('/alumni');
        await expect(page.getByText('Testimoni Boleh Tampil SQA')).toBeVisible();
        await expect(page.getByText('Testimoni Rahasia Tidak Tampil SQA')).toHaveCount(0);
    });

    test('TC-M15-11 Halaman /alumni menampilkan daftar kegiatan alumni terbit', async ({ page }) => {
        pgExec(`INSERT INTO kegiatan_alumni (judul, jenis, tanggal, lokasi_tautan, status, deskripsi, dibuat_oleh)
                SELECT 'Temu Kangen Alumni 2026 SQA', 'reuni', '2026-11-15', 'Kampus IT Del', 'terbit', 'Reuni akbar.',
                       (SELECT id FROM users WHERE email = 'adminprodi@prodi.test' LIMIT 1)
                WHERE NOT EXISTS (SELECT 1 FROM kegiatan_alumni WHERE judul = 'Temu Kangen Alumni 2026 SQA')`);

        await page.goto('/alumni');
        await expect(page.getByText('Temu Kangen Alumni 2026 SQA')).toBeVisible();
    });
});
