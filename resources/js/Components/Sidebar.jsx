// Sidebar panel admin — padanan partials/sidebar.blade.php. Menu sudah difilter per peran di server.
import { Link, router, usePage } from '@inertiajs/react';
import { Fragment } from 'react';
import { useI18n } from '../lib/i18n';
import { useTema } from '../lib/tema';

export default function Sidebar({ buka, tutup }) {
    const { site, auth, menu, url, appUrl } = usePage().props;
    const nav = appUrl ?? url;
    const { locale, t, gantiBahasa } = useI18n();
    const { gelap, toggleTema } = useTema();
    return (
        <>
            <aside className={`sidebar ${buka ? 'open' : ''}`} id="sidebar" aria-label={t('Navigasi admin', 'Admin navigation')}>
                <Link className="brand" href={nav.dashboard} onClick={tutup}><span className="brand-mark" aria-hidden="true">&lt;/&gt;</span><span className="brand-text"><strong>Admin Prodi</strong><span>{site.prodi}</span></span></Link>
                <nav aria-label={t('Menu admin', 'Admin menu')}>
                    {Object.entries(menu.admin).map(([bagian, item]) => (
                        <Fragment key={bagian}>
                            <div className="nav-label">{bagian}</div>
                            {item.map((i) => <Link key={i.href} href={i.href} aria-current={i.current ? 'page' : undefined} onClick={tutup}>{i.label}</Link>)}
                        </Fragment>
                    ))}
                </nav>
                <div className="side-link" style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                    <span>{t('Bahasa:', 'Language:')}</span>
                    <button type="button" className="lang-btn" style={{ color: 'inherit', fontWeight: locale === 'id' ? 800 : 400, textDecoration: locale === 'id' ? 'underline' : 'none' }} aria-pressed={locale === 'id'} onClick={() => gantiBahasa('id')}>ID</button>
                    <span aria-hidden="true">|</span>
                    <button type="button" className="lang-btn" style={{ color: 'inherit', fontWeight: locale === 'en' ? 800 : 400, textDecoration: locale === 'en' ? 'underline' : 'none' }} aria-pressed={locale === 'en'} onClick={() => gantiBahasa('en')}>EN</button>
                </div>
                <button
                    type="button"
                    className="side-link side-link-btn theme-btn-side"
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
                    <span>{gelap ? t('Mode Terang', 'Light Mode') : t('Mode Gelap', 'Dark Mode')}</span>
                </button>
                <Link className="side-link" href={nav.beranda} onClick={tutup}>{t('Lihat situs publik ↗', 'View public site ↗')}</Link>
                <button className="side-link side-link-btn" type="button" onClick={() => router.post(nav.logout)}>{t('Keluar', 'Sign out')} ({auth.user?.nama})</button>
            </aside>
            <div className={`scrim ${buka ? 'show' : ''}`} onClick={tutup} />
        </>
    );
}
