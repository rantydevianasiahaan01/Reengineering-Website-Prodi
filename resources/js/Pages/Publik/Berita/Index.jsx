// PB-30 · Daftar berita prodi (publik). Terbaru lebih dulu, 9 per halaman, filter kategori.
import { Link } from '@inertiajs/react';
import HeroArt from '../../../Components/HeroArt';
import Kosong from '../../../Components/Kosong';
import Paginasi from '../../../Components/Paginasi';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { tanggalPanjang } from '../../../lib/format';

export function KartuBerita({ b }) {
    return (
        <Link className="card card-media card-link" href={b.url}>
            {b.gambar_url
                ? <img className="berita-img" src={b.gambar_url} alt="" loading="lazy" />
                : <span className="ph" style={{ minHeight: 170 }} aria-hidden="true" />}
            <span className="body">
                <span className="eyebrow" style={{ fontSize: 12 }}>{b.kategori} · {tanggalPanjang(b.terbit_pada)}</span>
                <strong style={{ color: 'var(--ink)', fontSize: 17 }}>{b.judul}</strong>
                {b.ringkasan && <span className="muted" style={{ fontSize: 14 }}>{b.ringkasan}</span>}
            </span>
        </Link>
    );
}

export default function BeritaIndex({ berita, kategori = {}, kategoriAktif = null, urlDasar = '/berita' }) {
    const daftar = berita?.data ?? [];
    return (
        <LayoutPublik judul="Berita Prodi" deskripsi="Berita terbaru Program Studi S1 Informatika">
            <section className="page-hero">
                <HeroArt art="dokumen" />
                <div className="container">
                    <div className="breadcrumb"><Link href="/">Beranda</Link> / Berita</div>
                    <h1>Berita Prodi</h1>
                    <p className="lead">Kabar terbaru seputar akademik, prestasi, riset, dan kerja sama Program Studi S1 Informatika.</p>
                    <div className="row" style={{ marginTop: 20 }}><Link className="btn btn-gold" href="/pengumuman">Lihat pengumuman</Link></div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 24, paddingTop: 40, paddingBottom: 56 }}>
                <nav className="chips" aria-label="Filter kategori berita">
                    <Link className="chip" href={urlDasar} aria-current={!kategoriAktif ? 'true' : undefined}>Semua</Link>
                    {Object.entries(kategori).map(([k, l]) => (
                        <Link key={k} className="chip" href={`${urlDasar}?kategori=${k}`} aria-current={kategoriAktif === k ? 'true' : undefined}>{l}</Link>
                    ))}
                </nav>
                <div className="grid-3">
                    {daftar.length > 0
                        ? daftar.map((b) => <KartuBerita key={b.id} b={b} />)
                        : <Kosong judul="Belum ada berita" pesan="Berita yang diterbitkan admin atau editor akan tampil di sini." ikon="dokumen" />}
                </div>
                <Paginasi halaman={berita} label="Halaman berita" />
            </div>
        </LayoutPublik>
    );
}
