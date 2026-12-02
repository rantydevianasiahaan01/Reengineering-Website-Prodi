// Header situs publik — padanan partials/header.blade.php. Menu & tautan dari props bersama (server).
import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function Header() {
    const { site, auth, menu, url } = usePage().props;
    const [buka, setBuka] = useState(false);
    return (
        <>
            <div className="topbar"><div className="container">
                <span>Fakultas {site.fakultas} · {site.universitas}</span>
                <nav aria-label="Tautan sistem kampus">
                    <a href="#">SIAKAD</a><a href="#">E-Learning</a><a href="#">Repositori TA</a><a href="#">ID | EN</a>
                    {auth.user ? <a href={url.dashboard}>Dashboard Admin</a> : <a href={url.login}>Login Admin</a>}
                </nav>
            </div></div>
            <header className="site-header"><div className="container">
                <Link className="brand" href={url.beranda}>
                    <img className="brand-logo" src={url.logo} width="45" height="46" alt={`Logo ${site.universitas}`} />
                    <span className="brand-text"><strong>{site.prodi}</strong><span>{site.universitas}</span></span>
                </Link>
                <button className="nav-toggle" type="button" aria-controls="main-nav" aria-expanded={buka} aria-label="Buka menu" onClick={() => setBuka(!buka)}>
                    <svg viewBox="0 0 24 24" fill="none" strokeWidth="2" strokeLinecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
                </button>
                <nav className={`main-nav ${buka ? 'open' : ''}`} id="main-nav" aria-label="Menu utama">
                    {/* Halaman yang belum dipindah ke React memakai <a> biasa (muat ulang penuh) */}
                    {menu.publik.map((m) => <a key={m.href} href={m.href} aria-current={m.current ? 'page' : undefined}>{m.label}</a>)}
                    <a className="btn" href={url.pmb} aria-current={url.pmb_aktif ? 'page' : undefined}>Daftar PMB</a>
                </nav>
            </div></header>
        </>
    );
}
