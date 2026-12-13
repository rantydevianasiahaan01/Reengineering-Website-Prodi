// Sidebar panel admin — padanan partials/sidebar.blade.php. Menu sudah difilter per peran di server.
import { Link, router, usePage } from '@inertiajs/react';
import { Fragment } from 'react';
import { useI18n } from '../lib/i18n';

export default function Sidebar({ buka, tutup }) {
    const { site, auth, menu, url, appUrl } = usePage().props;
    const nav = appUrl ?? url;
    const { locale, t, gantiBahasa } = useI18n();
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
                <Link className="side-link" href={nav.beranda} onClick={tutup}>{t('Lihat situs publik ↗', 'View public site ↗')}</Link>
                <button className="side-link side-link-btn" type="button" onClick={() => router.post(nav.logout)}>{t('Keluar', 'Sign out')} ({auth.user?.nama})</button>
            </aside>
            <div className={`scrim ${buka ? 'show' : ''}`} onClick={tutup} />
        </>
    );
}
