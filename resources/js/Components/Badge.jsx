// Label status berwarna — padanan Label::badge(). Daftar warna dikirim server (props "badge").
import { usePage } from '@inertiajs/react';

export function teks(nilai) {
    if (nilai === null || nilai === undefined || nilai === '') return '–';
    const t = String(nilai).replaceAll('_', ' ');
    return t.charAt(0).toUpperCase() + t.slice(1);
}

export default function Badge({ nilai }) {
    const peta = usePage().props.badge ?? {};
    const [label, kelas] = peta[nilai] ?? [teks(nilai), 'badge-outline'];
    return <span className={`badge ${kelas}`}>{label}</span>;
}
