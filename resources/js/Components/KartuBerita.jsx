// Kartu berita bergambar (Figma: a.card.card-media.card-link). Dipakai di halaman Berita.
// b = kartu dari InformasiController::kartuBerita(): { id, judul, kategori (label), ringkasan, terbit_pada, gambar_url, url }
import { Link } from '@inertiajs/react';
import { tanggal } from '../lib/format';
import { useI18n } from '../lib/i18n';

export default function KartuBerita({ b }) {
    const { t } = useI18n();
    return (
        <Link className="card card-media card-link brt-kartu" href={b.url}>
            {b.gambar_url ? (
                <img className="brt-foto" src={b.gambar_url} alt="" loading="lazy" />
            ) : (
                <span className="ph brt-foto" aria-hidden="true" />
            )}
            <span className="body">
                <span className="row brt-meta">
                    <span className="badge badge-info">{b.kategori}</span>
                    {b.terbit_pada && <span className="muted">{tanggal(b.terbit_pada)}</span>}
                </span>
                <strong className="brt-judul">{b.judul}</strong>
                {b.ringkasan && <span className="muted brt-ringkas">{b.ringkasan}</span>}
                <span className="brt-lanjut">{t('Baca selengkapnya →', 'Read more →')}</span>
            </span>
        </Link>
    );
}
