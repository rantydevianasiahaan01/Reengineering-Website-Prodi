// Kartu berita bergambar (Figma: a.card.card-media.card-link). Dipakai di halaman Berita.
import { Link } from '@inertiajs/react';
import { tanggal } from '../lib/format';

export default function KartuBerita({ b }) {
    return (
        <Link className="card card-media card-link brt-kartu" href={b.url}>
            {b.foto_url ? (
                <img className="brt-foto" src={b.foto_url} alt="" loading="lazy" />
            ) : (
                <span className="ph brt-foto" aria-hidden="true" />
            )}
            <span className="body">
                <span className="row brt-meta">
                    <span className="badge badge-info">{b.kategori_label}</span>
                    <span className="muted">{tanggal(b.tanggal)}</span>
                </span>
                <strong className="brt-judul">{b.judul}</strong>
                <span className="muted brt-ringkas">{b.ringkas}</span>
                <span className="brt-lanjut">Baca selengkapnya →</span>
            </span>
        </Link>
    );
}
