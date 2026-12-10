// PB-30 · Detail berita (publik) — tampilan sesuai Figma "Publik / Detail Berita".
// Data dari InformasiController::beritaLihat():
//   berita { id, judul, kategori (label), ringkasan, terbit_pada, gambar_url, url, isi, penulis }, lainnya[], urlDaftar
import { Link } from '@inertiajs/react';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { gabung, potong, tanggal } from '../../../lib/format';
import { useI18n } from '../../../lib/i18n';

// Isi disimpan sebagai teks (formulir admin). Dipecah per paragraf pada baris kosong; dirender aman oleh React.
function paragraf(isi) {
    return String(isi ?? '').replace(/<\s*(br\s*\/?|\/p|\/div|\/li)\s*>/gi, '\n\n').replace(/<[^>]+>/g, '')
        .split(/\r?\n\s*\r?\n/).map((p) => p.trim()).filter(Boolean);
}

export default function BeritaDetail({ berita, lainnya = [], urlDaftar = '/berita' }) {
    const { t } = useI18n();
    const isi = paragraf(berita.isi);
    const kata = isi.join(' ').split(/\s+/).filter(Boolean).length;
    const tautan = encodeURIComponent(typeof window !== 'undefined' ? window.location.href : berita.url ?? '');
    const judulUrl = encodeURIComponent(berita.judul);
    const bagikan = [
        ['Facebook', `https://www.facebook.com/sharer/sharer.php?u=${tautan}`],
        ['X', `https://x.com/intent/post?url=${tautan}&text=${judulUrl}`],
        ['WhatsApp', `https://wa.me/?text=${judulUrl}%20${tautan}`],
    ];

    return (
        <LayoutPublik judul={berita.judul} deskripsi={potong(berita.ringkasan ?? '', 155)}>
            <article className="container section stack brt-detail">
                <div className="breadcrumb">
                    <Link href="/">{t('Beranda', 'Home')}</Link> / <Link href={urlDaftar}>{t('Berita & Pengumuman', 'News & Announcements')}</Link> / {t('Detail', 'Detail')}
                </div>

                <div className="row brt-meta">
                    <span className="badge badge-info">{berita.kategori}</span>
                    <span className="muted">
                        {gabung([berita.terbit_pada ? tanggal(berita.terbit_pada) : null, berita.penulis ? `${t('Oleh', 'By')} ${berita.penulis}` : null, kata ? `${Math.max(1, Math.ceil(kata / 200))} ${t('menit baca', 'min read')}` : null])}
                    </span>
                </div>

                <h1 className="brt-detail-judul">{berita.judul}</h1>

                {berita.gambar_url ? (
                    <img className="brt-detail-foto" src={berita.gambar_url} alt="" />
                ) : (
                    <span className="ph brt-detail-foto" aria-hidden="true" />
                )}

                <div className="brt-isi">
                    {isi.map((p, i) => <p key={i}>{p}</p>)}
                </div>

                <div className="row-between brt-aksi">
                    <Link className="btn btn-outline" href={urlDaftar}>{t('← Kembali ke daftar berita', '← Back to news list')}</Link>
                    <span className="muted">
                        {t('Bagikan', 'Share')}:{' '}
                        {bagikan.map(([nama, href], i) => (
                            <span key={nama}>{i > 0 && ' · '}<a href={href} target="_blank" rel="noopener noreferrer">{nama}</a></span>
                        ))}
                    </span>
                </div>

                {lainnya.length > 0 && (
                    <section aria-labelledby="judul-lainnya">
                        <h2 id="judul-lainnya" className="brt-h2-kecil">{t('Berita lainnya', 'More news')}</h2>
                        <div className="grid-3 brt-lainnya">
                            {lainnya.map((x) => (
                                <Link key={x.id} className="card card-link" href={x.url}>
                                    {x.terbit_pada && <span className="muted" style={{ fontSize: 13 }}>{tanggal(x.terbit_pada)}</span>}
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
