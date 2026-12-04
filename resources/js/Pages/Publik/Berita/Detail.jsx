// PB-30 · Isi satu berita (publik).
import { Link } from '@inertiajs/react';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { baris, tanggalPanjang } from '../../../lib/format';
import { KartuBerita } from './Index';

export default function BeritaDetail({ berita, lainnya = [], urlDaftar = '/berita' }) {
    return (
        <LayoutPublik judul={berita.judul} deskripsi={berita.ringkasan}>
            <article className="container section">
                <div className="breadcrumb muted" style={{ marginBottom: 16 }}><Link href="/">Beranda</Link> / <Link href={urlDaftar}>Berita</Link> / {berita.kategori}</div>
                <div className="artikel">
                    <span className="eyebrow">{berita.kategori}</span>
                    <h1 style={{ fontSize: 'clamp(28px, 4vw, 40px)', lineHeight: 1.2, margin: '8px 0 12px' }}>{berita.judul}</h1>
                    <p className="muted" style={{ fontSize: 15 }}>Diterbitkan {tanggalPanjang(berita.terbit_pada)}{berita.penulis ? ` · oleh ${berita.penulis}` : ''}</p>
                    {berita.gambar_url && <img className="artikel-gambar" src={berita.gambar_url} alt={`Gambar berita: ${berita.judul}`} />}
                    {/* isi ditampilkan sebagai teks biasa per paragraf (aman dari HTML/skrip) */}
                    {baris(berita.isi).map((p, i) => <p key={i}>{p}</p>)}
                    <Link className="btn btn-outline" href={urlDaftar}>← Semua berita</Link>
                </div>
            </article>
            {lainnya.length > 0 && (
                <section className="container" style={{ paddingBottom: 56 }}>
                    <h2 style={{ fontSize: 24, marginBottom: 16 }}>Berita lainnya</h2>
                    <div className="grid-3">{lainnya.map((b) => <KartuBerita key={b.id} b={b} />)}</div>
                </section>
            )}
        </LayoutPublik>
    );
}
