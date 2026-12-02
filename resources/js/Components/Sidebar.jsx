// Sidebar panel admin — padanan partials/sidebar.blade.php. Menu sudah difilter per peran di server.
import { router, usePage } from '@inertiajs/react';
import { Fragment } from 'react';

export default function Sidebar({ buka, tutup }) {
    const { site, auth, menu, url } = usePage().props;
    return (
        <>
            <aside className={`sidebar ${buka ? 'open' : ''}`} id="sidebar" aria-label="Navigasi admin">
                <a className="brand" href={url.dashboard}><span className="brand-mark" aria-hidden="true">&lt;/&gt;</span><span className="brand-text"><strong>Admin Prodi</strong><span>{site.prodi}</span></span></a>
                <nav aria-label="Menu admin">
                    {Object.entries(menu.admin).map(([bagian, item]) => (
                        <Fragment key={bagian}>
                            <div className="nav-label">{bagian}</div>
                            {item.map((i) => <a key={i.href} href={i.href} aria-current={i.current ? 'page' : undefined}>{i.label}</a>)}
                        </Fragment>
                    ))}
                </nav>
                <a className="side-link" href={url.beranda}>Lihat situs publik ↗</a>
                <button className="side-link side-link-btn" type="button" onClick={() => router.post(url.logout)}>Keluar ({auth.user?.nama})</button>
            </aside>
            <div className={`scrim ${buka ? 'show' : ''}`} onClick={tutup} />
        </>
    );
}
