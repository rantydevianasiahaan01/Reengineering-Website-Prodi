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
import { useI18n } from '../../lib/i18n';

function FotoAtauPlaceholder({ src, alt }) {
    const [gagal, setGagal] = useState(false);
    if (gagal) return <span className="ph glr-ph" aria-hidden="true" />;
    return <img src={src} alt={alt} loading="lazy" onError={() => setGagal(true)} />;
}

export default function Galeri({ foto = [], albumPilihan = [], filter = {}, paginasi, urlDasar = '/galeri' }) {
    const { t } = useI18n();
    const muat = (data) => router.get(urlDasar, data, { preserveState: true, preserveScroll: true });
    const chips = [{ nilai: null, label: t('Semua', 'All') }, ...albumPilihan];

    return (
        <LayoutPublik judul={t('Galeri', 'Gallery')} deskripsi={t('Dokumentasi foto kegiatan, kampus, dan kehidupan mahasiswa Program Studi S1 Informatika', 'Photo documentation of events, campus, and student life')}>
            {/* Foto latar: public/assets/img/hero/galeri.jpg (ekspor dari Figma). Tanpa file ini hero tampil gradasi biru. */}
            <PageHero
                judul={t('Galeri', 'Gallery')}
                lead={t('Dokumentasi foto kegiatan, kampus, dan kehidupan mahasiswa Program Studi S1 Informatika.', 'Photo documentation of events, campus, and student life at the Informatics Study Program.')}
                foto="/assets/img/hero/galeri.jpg"
            />

            <div className="container section stack brt-wadah">
                <div>
                    <h2 className="brt-h2">{t('Album Foto', 'Photo Albums')}</h2>
                    <span className="muted" style={{ fontSize: 14 }}>
                        {t('Hanya foto berstatus', 'Only')} <b>{t('Terbit', 'Published')}</b> {t('yang ditampilkan · klik album untuk menyaring', 'photos are displayed · click an album to filter')}
                    </span>
                </div>

                {albumPilihan.length > 0 && (
                    <div className="chips" role="group" aria-label={t('Saring album foto', 'Filter photo albums')}>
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
                                    {f.kredit && <span className="muted">{t('Foto', 'Photo')}: {f.kredit}</span>}
                                    <small className="muted">{gabung([`Album: ${f.album}`, f.tanggal ? tanggal(f.tanggal) : null])}</small>
                                </figcaption>
                            </figure>
                        ))}
                    </div>
                ) : (
                    <Kosong ikon="inbox" judul={t('Belum ada foto', 'No photos yet')} pesan={t('Foto dari album berstatus Terbit akan tampil di sini.', 'Photos from published albums will appear here.')} />
                )}

                <Pager paginasi={paginasi} satuan={t('foto', 'photos')} keHalaman={(n) => muat({ ...(filter.album ? { album: filter.album } : {}), ...(n > 1 ? { halaman: n } : {}) })} />
            </div>
        </LayoutPublik>
    );
}
