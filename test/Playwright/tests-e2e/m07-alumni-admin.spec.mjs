import { expect } from '@playwright/test';
import { loginAdmin, makeCsvUpload, pgExec, pgScalar, test } from './helpers.mjs';

test.describe('M07 Alumni & Tracer Study (Admin)', () => {
    test('TC-M07-02 Memperbarui mahasiswa berstatus lulus memperbarui alumni tanpa duplikat', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/mahasiswa?q=11S21001');

        const row = page.locator('table#mhs-data tbody tr', { hasText: '11S21001' }).first();
        await row.getByRole('link', { name: 'Edit', exact: true }).click();
        await expect(page.locator('#form-data')).toContainText('Ubah Data Mahasiswa — 11S21001');
        await page.getByLabel('IPK').fill('3.85');
        await page.getByRole('button', { name: 'Simpan Perubahan' }).click();

        await expect(page.locator('.ntf-judul, .alert-ok').first()).toBeVisible();
        const cnt = pgScalar("SELECT count(*) FROM alumni WHERE nim = '11S21001'");
        const ipk = pgScalar("SELECT ipk_akhir FROM alumni WHERE nim = '11S21001'");
        expect(Number(cnt)).toBe(1);
        expect(Number(ipk)).toBeCloseTo(3.85, 2);
    });

    test('TC-M07-04 Impor CSV kelulusan 20 baris dengan 3 baris salah memproses sisanya', async ({ page }) => {
        for (let i = 1; i <= 17; i++) {
            const nim = `11S20${String(i).padStart(3, '0')}`;
            pgExec(`INSERT INTO mahasiswa (nim, nama, email, angkatan, status, sumber_data) VALUES ('${nim}', 'Calon Alumni ${i}', 'calon${i}@students.del.ac.id', 2020, 'aktif', 'manual') ON CONFLICT (nim) DO NOTHING`);
        }

        await loginAdmin(page);
        await page.goto('/admin/alumni');

        const rows = ['nim;tahun_lulus;tanggal_yudisium;ipk_akhir'];
        for (let i = 1; i <= 17; i++) {
            rows.push(`11S20${String(i).padStart(3, '0')};2026;2026-09-01;3.60`);
        }
        // 3 baris invalid: NIM tidak ada, IPK > 4, NIM duplikat di file
        rows.push('11S99999;2026;2026-09-01;3.50');
        rows.push('11S20001;2026;2026-09-01;4.90');
        rows.push('11S20001;2026;2026-09-01;3.50');

        await page.locator('#impor-kelulusan input[type="file"]').setInputFiles(makeCsvUpload('kelulusan-20.csv', rows.join('\n')));
        await page.locator('#impor-kelulusan').getByRole('button', { name: 'Impor Kelulusan' }).click();

        await expect(page.locator('#impor-kelulusan')).toContainText('17 baris berhasil diproses');
        await expect(page.locator('#impor-kelulusan')).toContainText('3 baris gagal');
    });

    test('TC-M07-05 Melengkapi data alumni dan mengirim undangan tracer sekaligus', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/alumni');

        const row = page.locator('table#alm-data tbody tr', { hasText: '11S21001' }).first();
        await row.getByRole('link', { name: 'Edit', exact: true }).click();

        await page.locator('#form-data').getByLabel('Email pribadi').fill('alumni01@uji.test');
        await page.locator('#form-data').getByLabel('Jabatan').fill('Lead Software Engineer');
        await page.locator('#form-data').getByRole('button', { name: /Simpan & Kirim Undangan Tracer/i }).click();

        await expect(page.locator('.ntf-judul, .alert-ok').first()).toContainText('Undangan tracer terkirim');
    });

    test('TC-M07-06 Mengirim undangan tracer massal saat periode aktif berhasil', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/alumni');

        await page.getByRole('button', { name: 'Kirim undangan tracer', exact: true }).click();
        await expect(page.locator('.ntf-judul, .alert-ok').first()).toContainText(/Undangan tracer terkirim ke/i);
    });

    test('TC-M07-07 Mengirim undangan tracer tanpa periode aktif menampilkan galat', async ({ page }) => {
        pgExec("UPDATE tracer_periode SET status = 'selesai' WHERE status = 'aktif'");
        try {
            await loginAdmin(page);
            await page.goto('/admin/alumni');
            await page.getByRole('button', { name: 'Kirim undangan tracer', exact: true }).click();
            await expect(page.locator('.alert-error').first()).toContainText(/Tidak ada periode tracer study yang aktif/i);
        } finally {
            pgExec("UPDATE tracer_periode SET status = 'aktif' WHERE nama = 'Tracer Study SQA 2026'");
        }
    });

    test('TC-M07-12 Mengelola dan menerbitkan kegiatan alumni', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/alumni?tab=keg');
        await page.getByRole('link', { name: '+ Tambah Kegiatan Alumni' }).click();

        const form = page.locator('#form-keg');
        await form.getByLabel('Judul *').fill('Alumni Tech Talk Microservices 2026');
        await form.getByLabel('Jenis *').selectOption('webinar');
        await form.getByLabel('Tanggal *').fill('2026-12-28');
        await form.getByLabel('Lokasi / tautan').fill('Zoom Meeting');
        await form.getByLabel('Jumlah peserta').fill('120');
        await form.getByLabel('Status *').selectOption('terbit');
        await form.getByLabel('Deskripsi kegiatan').fill('Sesi berbagi pengalaman alumni di industri teknologi.');
        await form.getByRole('button', { name: 'Simpan', exact: true }).click();

        await expect(page.locator('.ntf-judul, .alert-ok').first()).toBeVisible();
        await expect(page.locator('table#alm-keg tbody')).toContainText('Alumni Tech Talk Microservices 2026');
    });

    test('TC-M07-13 Mengimpor hasil tracer study dari CSV/Excel BPK', async ({ page }) => {
        await loginAdmin(page);
        await page.goto('/admin/alumni?tab=tracer');

        const csv = [
            'nim;status_kerja;masa_tunggu_bulan;kesesuaian_bidang;rentang_gaji;instansi;jabatan',
            '11S20001;bekerja;2;sangat_sesuai;gt_10jt;PT Nusantara Digital;Backend Engineer',
            '11S20002;wirausaha;1;sesuai;5_10jt;Studio Karya Mandiri;Founder',
        ].join('\n');
        await page.locator('#impor-tracer input[type="file"]').setInputFiles(makeCsvUpload('hasil-tracer-bpk.csv', csv));
        await page.locator('#impor-tracer').getByRole('button', { name: 'Impor Hasil Tracer' }).click();

        await expect(page.locator('.ntf-judul, .alert-ok').first()).toContainText(/2 data masuk/i);
    });
});
