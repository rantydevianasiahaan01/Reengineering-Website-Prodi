// Footer situs publik — padanan partials/footer.blade.php.
// PB-34 · tautan HIMASTI (alamat dari config prodi.site.himasti_url) dibuka di tab baru.
import { Link, usePage } from '@inertiajs/react';
import { useI18n } from '../lib/i18n';

export default function Footer() {
    const { site, url } = usePage().props;
    const { t } = useI18n();
    return (
        <footer className="site-footer"><div className="container">
            <div className="grid-4">
                <div>
                    <span className="footer-logo"><img src={url.logo} width="45" height="46" alt="" loading="lazy" /></span>
                    <h3>{t(site.prodi, 'Informatics (B.Sc.)')}</h3>
                    <span>{site.alamat}<br />{site.kota}</span>
                    <span>{site.kontak}</span>
                    <span>{t(`Layanan: Senin–Jumat, ${site.jam_layanan}`, `Service hours: Mon–Fri, ${site.jam_layanan}`)}</span>
                </div>
                <div><h3>{t('Akademik', 'Academics')}</h3><Link href={url.kurikulum}>{t('Kurikulum & RPS', 'Curriculum & Syllabus')}</Link><Link href={url.kalender}>{t('Kalender Akademik', 'Academic Calendar')}</Link><Link href={`${url.layanan}#ta`}>{t('Panduan Skripsi', 'Thesis Guide')}</Link><Link href={`${url.layanan}#unduhan`}>{t('Unduhan Formulir', 'Form Downloads')}</Link></div>
                <div><h3>{t('Tautan', 'Links')}</h3><a href="#">{t('Universitas', 'University')}</a><a href="#">{t('Fakultas', 'Faculty')}</a><a href="#">PDDikti</a>{site.himasti_url && <a href={site.himasti_url} target="_blank" rel="noopener noreferrer">HIMASTI ({t('Himpunan Mahasiswa Informatika', 'Informatics Student Association')}) ↗<span className="sr-only"> {t('(membuka tab baru)', '(opens in new tab)')}</span></a>}</div>
                <div><h3>{t('Layanan & Aduan', 'Services & Support')}</h3><Link href={url.kontak}>{t('Kontak & Kirim Pesan', 'Contact Us')}</Link><Link href={url.helpdesk}>{t('Helpdesk akademik', 'Academic helpdesk')}</Link><Link href={url.saran}>{t('Kotak saran & pengaduan', 'Suggestions & complaints')}</Link><Link href={`${url.layanan}#faq`}>FAQ</Link></div>
            </div>
            <div className="copy">© {site.tahun} {t(`Program Studi ${site.prodi}`, 'Informatics Study Program')}, {site.universitas}</div>
        </div></footer>
    );
}
