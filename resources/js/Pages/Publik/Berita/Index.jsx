// PB-30 · Berita (publik) — tampilan sesuai Figma "Publik / Berita & Pengumuman" (desktop 1440 & mobile 375).
// Data dari InformasiController::berita(): view v_berita_publik (hanya status 'terbit'), 9 per halaman.
// Props: berita (paginator Laravel: data, links, total, ...), kategori {kode: label}, kategoriAktif, urlDasar
// Chip "Pengumuman" menuju halaman /pengumuman (pengumuman punya tabel & halaman sendiri).
import { Link, router } from '@inertiajs/react';
import KartuBerita from '../../../Components/KartuBerita';
import Kosong from '../../../Components/Kosong';
import PageHero from '../../../Components/PageHero';
import Paginasi from '../../../Components/Paginasi';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { useI18n } from '../../../lib/i18n';

export default function BeritaIndex({ berita, kategori = {}, kategoriAktif = null, urlDasar = '/berita' }) {
    const { t } = useI18n();
    const daftar = berita?.data ?? [];
    const pilih = (k) => router.get(urlDasar, k ? { kategori: k } : {}, { preserveScroll: true });

    return (
        <LayoutPublik judul={t('Berita & Pengumuman', 'News & Announcements')} deskripsi={t('Kabar terbaru, prestasi, dan pengumuman resmi Program Studi S1 Informatika', 'Latest news, achievements, and official announcements of the Informatics Study Program')}>
            {/* Foto latar: public/assets/img/hero/berita.jpg (ekspor dari Figma). Tanpa file ini hero tampil gradasi biru. */}
            <PageHero
                judul={t('Berita & Pengumuman', 'News & Announcements')}
                lead={t('Kabar terbaru, prestasi, dan pengumuman resmi Program Studi S1 Informatika.', 'Latest news, achievements, and official announcements of the Informatics Study Program.')}
                foto="/assets/img/hero/berita.jpg"
            />

            <div className="container section stack brt-wadah">
                <div className="row-between brt-kepala">
                    <div>
                        <h2 className="brt-h2">{t('Terbaru', 'Latest')}</h2>
                        <span className="muted">{t('Diurutkan dari yang terbaru · hanya konten berstatus', 'Sorted by newest · only published content')} <b>{t('Terbit', 'Published')}</b> {t('yang ditampilkan', 'is displayed')}</span>
                    </div>
                </div>

                <div className="chips" role="group" aria-label={t('Filter kategori berita', 'Filter news category')}>
                    <button className="chip" type="button" aria-pressed={!kategoriAktif} onClick={() => pilih(null)}>{t('Semua', 'All')}</button>
                    <Link className="chip" href="/pengumuman">{t('Pengumuman', 'Announcements')}</Link>
                    {Object.entries(kategori).map(([kode, label]) => (
                        <button key={kode} className="chip" type="button" aria-pressed={kategoriAktif === kode} onClick={() => pilih(kode)}>{label}</button>
                    ))}
                </div>

                {daftar.length > 0 ? (
                    <div className="grid-3 brt-grid" id="daftar-berita">
                        {daftar.map((b) => <KartuBerita key={b.id} b={b} />)}
                    </div>
                ) : (
                    <Kosong
                        ikon={kategoriAktif ? 'cari' : 'dokumen'}
                        judul={kategoriAktif ? 'Belum ada berita di kategori ini' : 'Belum ada berita'}
                        pesan={kategoriAktif ? 'Pilih kategori lain atau lihat semua berita.' : 'Berita berstatus Terbit akan tampil di sini.'}
                    />
                )}

                <Paginasi halaman={berita} label="Halaman berita" />
            </div>
        </LayoutPublik>
    );
}
