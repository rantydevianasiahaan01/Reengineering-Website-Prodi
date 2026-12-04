// Tampilan "belum ada data" — padanan partials/kosong.blade.php (desain Sprint 3).
// <Kosong judul="Belum ada data dosen" ikon="orang" kecil kolom={10} aksi={{ teks, href }} />
import { Link } from '@inertiajs/react';

const IKON = {
    inbox: <><path d="M4 13h4l2 3h4l2-3h4" /><path d="M5.5 6h13L21 13v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5z" /></>,
    orang: <><circle cx="12" cy="8" r="4" /><path d="M4 21a8 8 0 0 1 16 0" /></>,
    dokumen: <><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" /><path d="M14 3v6h6M8 13h8M8 17h5" /></>,
    kalender: <><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M3 10h18M8 3v4M16 3v4" /></>,
    cari: <><circle cx="11" cy="11" r="7" /><path d="M20 20l-4-4" /></>,
};

export default function Kosong({
    judul = 'Belum ada data',
    pesan = 'Data akan tampil di sini setelah diisi melalui panel admin.',
    ikon = 'inbox',
    kecil = false,
    aksi = null,
    kolom = null,
}) {
    const isi = (
        <div className={`kosong ${kecil ? 'kosong-kecil' : ''}`} role="status">
            <span className="kosong-ikon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
                    {IKON[ikon] ?? IKON.inbox}
                </svg>
            </span>
            <strong>{judul}</strong>
            <span className="muted">{pesan}</span>
            {aksi && <Link className="btn btn-outline btn-sm" href={aksi.href}>{aksi.teks}</Link>}
        </div>
    );
    // Di dalam tabel dirender sebagai satu baris penuh
    return kolom ? <tr className="kosong-baris"><td colSpan={kolom}>{isi}</td></tr> : isi;
}
