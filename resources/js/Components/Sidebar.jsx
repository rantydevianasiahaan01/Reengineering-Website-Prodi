// Sidebar panel admin — padanan partials/sidebar.blade.php. Menu sudah difilter per peran di server.
import { Link, router, usePage } from '@inertiajs/react';
import { Fragment } from 'react';

export default function Sidebar({ buka, tutup }) {
    const { site, auth, menu, url } = usePage().props;
    return (
        <>
            <aside className={`sidebar ${buka ? 'open' : ''}`} id="sidebar" aria-label="Navigasi admin">
                <Link className="brand" href={url.dashboard} onClick={tutup}><span className="brand-mark" aria-hidden="true">&lt;/&gt;</span><span className="brand-text"><strong>Admin Prodi</strong><span>{site.prodi}</span></span></Link>
                <nav aria-label="Menu admin">
                    {Object.entries(menu.admin).map(([bagian, item]) => (
                        <Fragment key={bagian}>
                            <div className="nav-label">{bagian}</div>
                            {item.map((i) => <Link key={i.href} href={i.href} aria-current={i.current ? 'page' : undefined} onClick={tutup}>{i.label}</Link>)}
                        </Fragment>
                    ))}
                </nav>
                <Link className="side-link" href={url.beranda} onClick={tutup}>Lihat situs publik ↗</Link>
                <button className="side-link side-link-btn" type="button" onClick={() => router.post(url.logout)}>Keluar ({auth.user?.nama})</button>
            </aside>
            <div className={`scrim ${buka ? 'show' : ''}`} onClick={tutup} />
        </>
    );
}
