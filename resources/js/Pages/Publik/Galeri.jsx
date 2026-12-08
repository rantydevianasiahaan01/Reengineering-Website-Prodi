// Galeri foto publik (Figma: "Publik / Galeri" desktop 1440 & mobile 375, + state filter per album).
// Data dari PublikInformasiController::galeri() — tabel album (status 'terbit') + foto + berkas.
// Chip = daftar album terbit yang punya foto; saring diproses server: ?album=<id>&halaman=
import { router } from '@inertiajs/react';
import { useState } from 'react';
import Kosong from '../../Components/Kosong';
import PageHero from '../../Components/PageHero';
import Pager from '../../Components/Pager';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { gabung, tanggal } from '../../lib/format';

function FotoAtauPlaceholder({ src, alt }) {
    const [gagal, setGagal] = useState(false);
    if (gagal) return <span className="ph glr-ph" aria-hidden="true" />;
    return <img src={src} alt={alt} loading="lazy" onError={() => setGagal(true)} />;
}

export default function Galeri({ foto = [], albumPilihan = [], filter = {}, paginasi, urlDasar = '/galeri' }) {
    const muat = (data) => router.get(urlDasar, data, { preserveState: true, preserveScroll: true });
    const chips = [{ nilai: null, label: 'Semua' }, ...albumPilihan];

    return (
        <LayoutPublik judul="Galeri" deskripsi="Dokumentasi foto kegiatan, kampus, dan kehidupan mahasiswa Program Studi S1 Informatika">
            {/* Foto latar: public/assets/img/hero/galeri.jpg (ekspor dari Figma). Tanpa file ini hero tampil gradasi biru. */}
            <PageHero
                judul="Galeri"
                lead="Dokumentasi foto kegiatan, kampus, dan kehidupan mahasiswa Program Studi S1 Informatika."
                foto="/assets/img/hero/galeri.jpg"
            />

            <div className="container section stack brt-wadah">
                <div>
                    <h2 className="brt-h2">Album Foto</h2>
                    <span className="muted" style={{ fontSize: 14 }}>
                        Hanya foto berstatus <b>Terbit</b> yang ditampilkan · klik album untuk menyaring
                    </span>
                </div>

                {albumPilihan.length > 0 && (
                    <div className="chips" role="group" aria-label="Saring album foto">
                        {chips.map((a) => (
                            <button key={a.nilai ?? 'semua'} className="chip" type="button"
                                aria-pressed={(filter.album ?? null) === a.nilai}
                                onClick={() => muat(a.nilai ? { album: a.nilai } : {})}>
                                {a.label}
                            </button>
                        ))}
                    </div>
                )}

                {foto.length > 0 ? (
                    <div className="glr-grid">
                        {foto.map((f) => (
                            <figure key={f.id} className="glr-kartu">
                                <FotoAtauPlaceholder src={`/storage/${f.file}`} alt={f.alt_text} />
                                <figcaption>
                                    <strong>{f.keterangan || f.alt_text}</strong>
                                    {f.kredit && <span className="muted">Foto: {f.kredit}</span>}
                                    <small className="muted">{gabung([`Album: ${f.album}`, f.tanggal ? tanggal(f.tanggal) : null])}</small>
                                </figcaption>
                            </figure>
                        ))}
                    </div>
                ) : (
                    <Kosong ikon="inbox" judul="Belum ada foto" pesan="Foto dari album berstatus Terbit akan tampil di sini." />
                )}

                <Pager paginasi={paginasi} satuan="foto" keHalaman={(n) => muat({ ...(filter.album ? { album: filter.album } : {}), ...(n > 1 ? { halaman: n } : {}) })} />
            </div>
        </LayoutPublik>
    );
}
