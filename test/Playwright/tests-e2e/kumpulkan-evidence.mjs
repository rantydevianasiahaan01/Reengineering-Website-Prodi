/**
 * Menyalin tangkapan layar hasil eksekusi Playwright ke folder Test Evidence
 * dengan penamaan berbasis Test Case ID.
 *
 * Prasyarat: playwright.config.mjs memakai screenshot: 'on' (sudah disetel).
 * Jalankan dari akar proyek setelah suite selesai:
 *   node tests-e2e/kumpulkan-evidence.mjs
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const SRC = path.join(ROOT, 'test-results');
const DST = path.join(ROOT, 'Test Evidence');
const STAMP = new Date().toISOString().slice(0, 10).replace(/-/g, '');

if (!fs.existsSync(SRC)) {
    console.error(`Folder ${SRC} tidak ada. Jalankan suite Playwright lebih dulu.`);
    process.exit(1);
}
fs.mkdirSync(DST, { recursive: true });

let salin = 0;
let lewat = 0;
for (const dir of fs.readdirSync(SRC, { withFileTypes: true })) {
    if (!dir.isDirectory()) continue;
    const m = dir.name.match(/TC-M\d+-\d+/i);
    if (!m) { lewat += 1; continue; }
    const tc = m[0].toUpperCase();
    const isi = fs.readdirSync(path.join(SRC, dir.name)).filter((f) => f.toLowerCase().endsWith('.png'));
    isi.forEach((f, i) => {
        const suffix = isi.length > 1 ? `-${i + 1}` : '';
        const nama = `${tc}_Eksekusi${suffix}-${STAMP}-TestDB.png`;
        fs.copyFileSync(path.join(SRC, dir.name, f), path.join(DST, nama));
        salin += 1;
    });
}
console.log(`Selesai. ${salin} tangkapan layar disalin ke Test Evidence/.`);
if (lewat) console.log(`${lewat} folder dilewati karena namanya tidak memuat Test Case ID.`);
