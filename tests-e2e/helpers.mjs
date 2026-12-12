import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { expect, test as base } from '@playwright/test';

export const test = base.extend({
    page: async ({ page }, use) => {
        await page.route(/^https:\/\/fonts\.(googleapis|gstatic)\.com\//, (route) => route.abort());
        await use(page);
    },
});

export const ROOT_DIR = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
export const MOCK_URL = 'http://127.0.0.1:18100';
export const IDLE_URL = 'http://127.0.0.1:18002';

const PG_ENV = {
    ...process.env,
    DB_CONNECTION: 'pgsql',
    DB_HOST: '127.0.0.1',
    DB_PORT: '5432',
    DB_DATABASE: 'prodi_informatika_test',
    DB_USERNAME: 'postgres',
    DB_PASSWORD: 'postgres',
    DB_SSLMODE: 'prefer',
};

const PHP_BIN = process.env.PHP_BIN || 'D:\\php-8.4.27-1-Win32-vs17-x64\\php.exe';

export function pgScalar(sql) {
    const code = `require 'vendor/autoload.php'; $app = require 'bootstrap/app.php'; $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); echo Illuminate\\Support\\Facades\\DB::scalar(${JSON.stringify(sql)});`;
    return execFileSync(PHP_BIN, ['-r', code], { cwd: ROOT_DIR, env: PG_ENV, encoding: 'utf8' }).trim();
}

export function pgExec(sql) {
    const code = `require 'vendor/autoload.php'; $app = require 'bootstrap/app.php'; $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); Illuminate\\Support\\Facades\\DB::statement(${JSON.stringify(sql)});`;
    execFileSync(PHP_BIN, ['-r', code], { cwd: ROOT_DIR, env: PG_ENV, encoding: 'utf8' });
}

export function laravelLogTail(bytes = 65536) {
    const logPath = path.join(ROOT_DIR, 'storage', 'logs', 'laravel.log');
    if (!fs.existsSync(logPath)) return '';
    const stat = fs.statSync(logPath);
    const start = Math.max(0, stat.size - bytes);
    const fd = fs.openSync(logPath, 'r');
    const buf = Buffer.alloc(stat.size - start);
    fs.readSync(fd, buf, 0, buf.length, start);
    fs.closeSync(fd);
    return buf.toString('utf8');
}

export function makePdfUpload(name = 'dokumen-uji.pdf') {
    const pdf = `%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n3 0 obj<</Type/Page/MediaBox[0 0 200 200]/Parent 2 0 R>>endobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000052 00000 n \n0000000101 00000 n \ntrailer<</Size 4/Root 1 0 R>>\nstartxref\n171\n%%EOF`;
    return { name, mimeType: 'application/pdf', buffer: Buffer.from(pdf, 'utf8') };
}

export function makeCsvUpload(name, content) {
    return { name, mimeType: 'text/csv', buffer: Buffer.from(`\uFEFF${content}`, 'utf8') };
}

export async function resetMock() {
    await fetch(`${MOCK_URL}/__mock/reset`);
}

export async function setMockMode(patch) {
    await fetch(`${MOCK_URL}/__mock/mode`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(patch),
    });
}

export async function logout(page) {
    await page.getByRole('button', { name: /^Keluar/ }).click();
    await expect(page).toHaveURL(/\/login$/, { timeout: 20_000 });
    await expect(page.getByLabel(/Email kampus|Campus email/i)).toBeVisible();
}

export async function loginAdmin(page, baseUrl = '', email = 'adminprodi@prodi.test', password = 'Prodi#2026') {
    const target = `${baseUrl}/login`;
    if (!page.url().endsWith('/login') || (baseUrl && !page.url().startsWith(baseUrl))) {
        await page.goto(target);
    }
    await page.getByLabel(/Email kampus|Campus email/i).fill(email);
    await page.getByLabel(/Kata sandi|Password/i).fill(password);
    await page.getByRole('button', { name: /^(Masuk|Sign In)$/, exact: true }).click();
    await expect(page).toHaveURL(/\/admin$/, { timeout: 20_000 });
}

export async function loginDosen(page, baseUrl = '') {
    return loginAdmin(page, baseUrl, 'dosen01@uji.test', 'Prodi#2026');
}
