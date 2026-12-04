// PB-30 · Isi satu pengumuman (publik) + lampiran PDF bila ada.
import { Link } from '@inertiajs/react';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { baris, tanggalPanjang } from '../../../lib/format';

export default function PengumumanDetail({ pengumuman: p, urlDaftar = '/pengumuman' }) {
    return (
        <LayoutPublik judul={p.judul} deskripsi="Pengumuman Program Studi S1 Informatika">
            <article className="container section">
                <div className="breadcrumb muted" style={{ marginBottom: 16 }}><Link href="/">Beranda</Link> / <Link href={urlDaftar}>Pengumuman</Link></div>
                <div className="artikel">
                    {p.penting ? <span className="badge badge-warn">PENTING</span> : <span className="badge badge-info">INFO</span>}
                    <h1 style={{ fontSize: 'clamp(26px, 4vw, 36px)', lineHeight: 1.2, margin: '10px 0 12px' }}>{p.judul}</h1>
                    <p className="muted" style={{ fontSize: 15 }}>
                        Diterbitkan {tanggalPanjang(p.terbit_pada)}{p.berlaku_sampai ? ` · berlaku sampai ${tanggalPanjang(p.berlaku_sampai)}` : ''}
                    </p>
                    {baris(p.isi).map((x, i) => <p key={i}>{x}</p>)}
                    <div className="row">
                        {p.lampiran_url && <a className="btn btn-solid" href={p.lampiran_url} download>Unduh lampiran (PDF)</a>}
                        <Link className="btn btn-outline" href={urlDaftar}>← Semua pengumuman</Link>
                    </div>
                </div>
            </article>
        </LayoutPublik>
    );
}
