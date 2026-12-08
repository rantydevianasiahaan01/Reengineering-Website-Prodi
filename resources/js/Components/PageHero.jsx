// Hero halaman publik versi Figma Sprint 3: foto latar + gradasi biru, breadcrumb, judul, lead.
// Memakai class lama .page-hero (style.css) + tambahan .ph-foto (resources/css/publik-tambahan.css).
// <PageHero judul="Berita & Pengumuman" lead="..." jejak={[['Beranda', '/']]} foto="/assets/img/hero/berita.jpg" />
import { Link } from '@inertiajs/react';

export default function PageHero({ judul, lead, jejak = [['Beranda', '/']], foto = null, children }) {
    return (
        <section className="page-hero ph-foto" style={foto ? { '--ph-foto': `url("${foto}")` } : undefined}>
            <div className="container">
                <div className="breadcrumb">
                    {jejak.map(([teks, href]) => (
                        <span key={href}><Link href={href}>{teks}</Link> / </span>
                    ))}
                    {judul}
                </div>
                <h1>{judul}</h1>
                {lead && <p className="lead">{lead}</p>}
                {children}
            </div>
        </section>
    );
}

// Untuk halaman lama yang menulis <section className="page-hero"> sendiri:
// <section className="page-hero ph-foto" style={gayaHeroFoto('kegiatan')}> -> /assets/img/hero/kegiatan.jpg
export function gayaHeroFoto(nama) {
    return { '--ph-foto': `url("/assets/img/hero/${nama}.jpg")` };
}
