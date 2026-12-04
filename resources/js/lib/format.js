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
const BULAN_PANJANG = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function parseTanggal(t) {
    if (!t) return null;
    const s = String(t).trim();
    const d = new Date(/^\d{4}-\d{2}-\d{2}$/.test(s) ? `${s}T00:00:00` : s.replace(' ', 'T'));
    return Number.isNaN(d.getTime()) ? null : d;
}

/** "2026-12-03" -> "3 Des 2026" */
export function tanggal(t) {
    if (!t) return '–';
    const d = parseTanggal(t);
    return d ? `${d.getDate()} ${BULAN[d.getMonth()]} ${d.getFullYear()}` : String(t);
}

/** "2026-12-03" -> "3 Desember 2026" */
export function tanggalPanjang(t) {
    if (!t) return '–';
    const d = parseTanggal(t);
    return d ? `${d.getDate()} ${BULAN_PANJANG[d.getMonth()]} ${d.getFullYear()}` : String(t);
}

/** "2026-12-03 14:30:00" -> "3 Des 2026, 14.30" */
export function tanggalJam(t) {
    if (!t) return '–';
    const d = parseTanggal(t);
    if (!d) return String(t);
    const hh = String(d.getHours()).padStart(2, '0');
    const mm = String(d.getMinutes()).padStart(2, '0');
    return `${d.getDate()} ${BULAN[d.getMonth()]} ${d.getFullYear()}, ${hh}.${mm}`;
}

/** "2026-12-03 14:30:00" -> "14.30" */
export function jam(t) {
    const d = parseTanggal(t);
    if (!d) return '–';
    return `${String(d.getHours()).padStart(2, '0')}.${String(d.getMinutes()).padStart(2, '0')}`;
}

/** "2026-12-03 14:30:00" -> { hari: "03", bulan: "Des" } */
export function hariTanggal(t) {
    const d = parseTanggal(t);
    if (!d) return { hari: '–', bulan: '' };
    return { hari: String(d.getDate()).padStart(2, '0'), bulan: BULAN[d.getMonth()] };
}

/** "2026-12-03 14:30:00" -> "2026-12-03T14:30" (untuk input datetime-local) */
export function inputDatetime(t) {
    const d = parseTanggal(t);
    if (!d) return '';
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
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

/** 150000000 -> "150.000.000" (padanan Label::rupiah) */
export function rupiahAngka(n) {
    if (n === null || n === undefined || n === '') return '–';
    return Number(n).toLocaleString('id-ID', { maximumFractionDigits: 0 });
}

/** 3.5 -> "3,50" (padanan Label::angka) */
export function angka(n, desimal = 0) {
    return Number(n ?? 0).toLocaleString('id-ID', {
        minimumFractionDigits: desimal,
        maximumFractionDigits: desimal,
    });
}

/** snake_case -> "Kalimat biasa" */
export function teksStatus(nilai) {
    if (nilai === null || nilai === undefined || nilai === '') return '–';
    const t = String(nilai).replaceAll('_', ' ');
    return t.charAt(0).toUpperCase() + t.slice(1);
}

/** Potong teks (padanan Str::limit) */
export function potong(teks, batas = 100) {
    const s = String(teks ?? '');
    return s.length > batas ? `${s.slice(0, batas)}...` : s;
}

/** Slug sederhana (padanan Str::slug) */
export function slugify(teks) {
    return String(teks ?? '')
        .toLowerCase()
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

/** Teks multi-baris menjadi daftar baris tidak kosong */
export function baris(teks) {
    return String(teks ?? '').split(/\r?\n/).map((s) => s.trim()).filter(Boolean);
}

/** Gabung bagian teks yang terisi: gabung(['a', null, 'b']) -> "a · b" */
export function gabung(bagian, pemisah = ' · ') {
    return bagian.filter((x) => x !== null && x !== undefined && x !== '').join(pemisah);
}
