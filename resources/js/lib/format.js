// Fungsi format bersama (padanan App\Support\Fmt & Label di PHP) — dipakai semua halaman React.

/** "Dr. Budi Santoso, S.Kom., M.Kom." */
export function namaDosen(d) {
    if (!d) return '–';
    const nama = [d.gelar_depan, d.nama].filter(Boolean).join(' ');
    return d.gelar_belakang ? `${nama}, ${d.gelar_belakang}` : nama;
}

/** "Budi Santoso" -> "BS" */
export function inisial(nama) {
    const kata = String(nama ?? '').trim().split(/\s+/);
    return ((kata[0]?.[0] ?? '') + (kata[1]?.[0] ?? '')).toUpperCase() || '–';
}

const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

/** "2026-12-03" -> "3 Des 2026" */
export function tanggal(t) {
    if (!t) return '–';
    const d = new Date(String(t).replace(' ', 'T'));
    return Number.isNaN(d.getTime()) ? String(t) : `${d.getDate()} ${BULAN[d.getMonth()]} ${d.getFullYear()}`;
}

export function tahun(t) {
    return t ? String(t).slice(0, 4) : '';
}

/** 150000000 -> "Rp 150 jt" */
export function rupiah(n) {
    if (n === null || n === undefined || n === '') return '–';
    const x = Number(n);
    if (x >= 1e9) return `Rp ${(x / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 })} M`;
    if (x >= 1e6) return `Rp ${(x / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt`;
    return `Rp ${x.toLocaleString('id-ID')}`;
}

/** Gabung bagian teks yang terisi: gabung(['a', null, 'b']) -> "a · b" */
export function gabung(bagian, pemisah = ' · ') {
    return bagian.filter((x) => x !== null && x !== undefined && x !== '').join(pemisah);
}
