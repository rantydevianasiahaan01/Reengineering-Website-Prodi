// Detail berita (Figma: "Publik / Detail Berita" desktop 1440 & mobile 375).
// Data dari BeritaController::show(). Props: berita{}, lainnya[], urlDaftar, urlHalaman
import { Link } from '@inertiajs/react';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { gabung, potong, tanggal } from '../../../lib/format';

export default function BeritaDetail({ berita, lainnya = [], urlDaftar = '/berita', urlHalaman = '' }) {
    const tautan = encodeURIComponent(urlHalaman);
    const judulUrl = encodeURIComponent(berita.judul);
    const bagikan = [
        ['Facebook', `https://www.facebook.com/sharer/sharer.php?u=${tautan}`],
        ['X', `https://x.com/intent/post?url=${tautan}&text=${judulUrl}`],
        ['WhatsApp', `https://wa.me/?text=${judulUrl}%20${tautan}`],
    ];

    return (
        <LayoutPublik judul={berita.judul} deskripsi={potong(berita.ringkas, 155)}>
            <article className="container section stack brt-detail">
                <div className="breadcrumb">
                    <Link href="/">Beranda</Link> / <Link href={urlDaftar}>Berita &amp; Pengumuman</Link> / Detail
                </div>

                <div className="row brt-meta">
                    <span className="badge badge-info">{berita.kategori_label}</span>
                    <span className="muted">
                        {gabung([tanggal(berita.tanggal), berita.penulis ? `Oleh ${berita.penulis}` : null, berita.menit_baca ? `${berita.menit_baca} menit baca` : null])}
                    </span>
                </div>

                <h1 className="brt-detail-judul">{berita.judul}</h1>

                {berita.foto_url ? (
                    <img className="brt-detail-foto" src={berita.foto_url} alt="" />
                ) : (
                    <span className="ph brt-detail-foto" aria-hidden="true" />
                )}

                <div className="brt-isi">
                    {(berita.paragraf ?? []).map((p, i) => <p key={i}>{p}</p>)}
                </div>

                {berita.tag?.length > 0 && (
                    <div className="row brt-tag" aria-label="Tag">
                        {berita.tag.map((t) => <span key={t} className="badge badge-muted">{t}</span>)}
                    </div>
                )}

                <div className="row-between brt-aksi">
                    <Link className="btn btn-outline" href={urlDaftar}>← Kembali ke daftar berita</Link>
                    <span className="muted">
                        Bagikan:{' '}
                        {bagikan.map(([nama, href], i) => (
                            <span key={nama}>
                                {i > 0 && ' · '}
                                <a href={href} target="_blank" rel="noopener noreferrer">{nama}</a>
                            </span>
                        ))}
                    </span>
                </div>

                {lainnya.length > 0 && (
                    <section aria-labelledby="judul-lainnya">
                        <h2 id="judul-lainnya" className="brt-h2-kecil">Berita lainnya</h2>
                        <div className="grid-3 brt-lainnya">
                            {lainnya.map((x) => (
                                <Link key={x.url} className="card card-link" href={x.url}>
                                    <span className="muted" style={{ fontSize: 13 }}>{tanggal(x.tanggal)}</span>
                                    <strong style={{ color: 'var(--ink)', fontSize: 16 }}>{x.judul}</strong>
                                </Link>
                            ))}
                        </div>
                    </section>
                )}
            </article>
        </LayoutPublik>
    );
}
