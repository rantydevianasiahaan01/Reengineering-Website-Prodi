// Header situs publik — padanan partials/header.blade.php. Menu & tautan dari props bersama (server).
import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useI18n } from '../lib/i18n';
import { useTema } from '../lib/tema';

export default function Header() {
    const { site, auth, menu, url } = usePage().props;
    const { locale, t, gantiBahasa } = useI18n();
    const { gelap, toggleTema } = useTema();
    const [buka, setBuka] = useState(false);
    // PB-29 · tombol Escape menutup menu ponsel
    useEffect(() => {
        const esc = (e) => e.key === 'Escape' && setBuka(false);
        document.addEventListener('keydown', esc);
        return () => document.removeEventListener('keydown', esc);
    }, []);
    return (
        <>
            <div className="topbar"><div className="container">
                <span>{t(`Fakultas ${site.fakultas}`, 'Faculty of Informatics and Electrical Engineering')} · {site.universitas}</span>
                <nav aria-label={t('Tautan sistem kampus', 'Campus system links')}>
                    <a href={site.cis_url ?? 'https://cis.del.ac.id/user/login'} target="_blank" rel="noopener noreferrer">CIS ↗<span className="sr-only"> {t('(membuka tab baru)', '(opens in new tab)')}</span></a><a href="#">E-Learning</a><a href="#">{t('Repositori TA', 'Thesis Repository')}</a>{site.himasti_url && <a href={site.himasti_url} target="_blank" rel="noopener noreferrer">HIMASTI ↗<span className="sr-only"> {t('(membuka tab baru)', '(opens in new tab)')}</span></a>}
                    <span className="lang-switch" role="group" aria-label={t('Pengaturan bahasa', 'Language settings')}>
                        <button type="button" className="lang-btn" aria-pressed={locale === 'id'} onClick={() => gantiBahasa('id')}>ID</button>
                        <span aria-hidden="true"> | </span>
                        <button type="button" className="lang-btn" aria-pressed={locale === 'en'} onClick={() => gantiBahasa('en')}>EN</button>
                    </span>
                    <button
                        type="button"
                        className="theme-btn"
                        aria-pressed={gelap}
                        aria-label={gelap ? t('Aktifkan mode terang', 'Switch to light mode') : t('Aktifkan mode gelap', 'Switch to dark mode')}
                        onClick={toggleTema}
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                            {gelap ? (
                                <><circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" /></>
                            ) : (
                                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
                            )}
                        </svg>
                        <span>{gelap ? t('Terang', 'Light') : t('Gelap', 'Dark')}</span>
                    </button>
                    {auth.user ? <Link href={url.dashboard}>{t('Dashboard Admin', 'Admin Dashboard')}</Link> : <Link href={url.login}>{t('Login Admin', 'Admin Login')}</Link>}
                </nav>
            </div></div>
            <header className="site-header"><div className="container">
                <Link className="brand" href={url.beranda} onClick={() => setBuka(false)}>
                    <img className="brand-logo" src={url.logo} width="45" height="46" alt={`Logo ${site.universitas}`} />
                    <span className="brand-text"><strong>{t(site.prodi, 'Informatics (B.Sc.)')}</strong><span>{site.universitas}</span></span>
                </Link>
                <button className="nav-toggle" type="button" aria-controls="main-nav" aria-expanded={buka} aria-label={buka ? t('Tutup menu', 'Close menu') : t('Buka menu', 'Open menu')} onClick={() => setBuka(!buka)}>
                    <svg viewBox="0 0 24 24" fill="none" strokeWidth="2" strokeLinecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
                </button>
                <nav className={`main-nav ${buka ? 'open' : ''}`} id="main-nav" aria-label={t('Menu utama', 'Main menu')}>
                    {menu.publik.map((m) => <Link key={m.href} href={m.href} aria-current={m.current ? 'page' : undefined} onClick={() => setBuka(false)}>{m.label}</Link>)}
                    {site.spmb_url ? (
                        <a className="btn" href={site.spmb_url} target="_blank" rel="noopener noreferrer" onClick={() => setBuka(false)}>
                            {t('Daftar PMB', 'Admissions')}<span className="sr-only"> {t('(membuka tab baru)', '(opens in new tab)')}</span>
                        </a>
                    ) : (
                        <Link className="btn" href={url.pmb} aria-current={url.pmb_aktif ? 'page' : undefined} onClick={() => setBuka(false)}>{t('Daftar PMB', 'Admissions')}</Link>
                    )}
                </nav>
            </div></header>
        </>
    );
}
