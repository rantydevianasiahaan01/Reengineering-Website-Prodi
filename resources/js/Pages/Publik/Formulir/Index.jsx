// Halaman daftar Formulir Layanan (padanan public/formulir.blade.php).
import { Link, usePage } from '@inertiajs/react';
import { gayaHeroFoto } from '../../../Components/PageHero';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { useI18n } from '../../../lib/i18n';

export default function FormulirIndex({ daftar = [] }) {
    const { url } = usePage().props;
    const { t } = useI18n();
    return (
        <LayoutPublik judul={t('Formulir Layanan', 'Service Forms')} deskripsi={t('Formulir layanan publik Program Studi S1 Informatika', 'Public service forms of the Informatics Study Program')}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('formulir')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / {t('Formulir Layanan', 'Service Forms')}</div>
                    <h1>{t('Formulir Layanan', 'Service Forms')}</h1>
                    <p className="lead">{t('Pilih layanan yang Anda butuhkan. Setiap formulir dibuka di halaman tersendiri.', 'Choose the service you need. Each form opens on its own page.')}</p>
                </div>
            </section>
            <div className="container stack" style={{ gap: 40, paddingTop: 40, paddingBottom: 56 }}>
                <section>
                    <div className="section-head"><h2 style={{ fontSize: 26 }}>{t('Pilih formulir', 'Choose a form')}</h2><p className="muted">{t('Klik salah satu kartu untuk membuka formulirnya.', 'Click a card to open the form.')}</p></div>
                    <div className="grid-4">
                        {daftar.map((f, i) => (
                            <Link key={f.slug} className="card card-link frm-card" href={f.url}>
                                <span className="num-badge">{String(i + 1).padStart(2, '0')}</span>
                                <h3>{f.judul}</h3>
                                <span className="muted">{f.ringkas}</span>
                                <span className="more">{t('Isi formulir →', 'Fill form →')}</span>
                            </Link>
                        ))}
                    </div>
                </section>
                <p className="note">{t('Butuh bantuan memilih? Hubungi', 'Need help choosing? Contact')} <Link href={url.helpdesk}>{t('helpdesk akademik', 'academic helpdesk')}</Link>.</p>
            </div>
        </LayoutPublik>
    );
}
