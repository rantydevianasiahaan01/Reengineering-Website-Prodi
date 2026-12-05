// Header situs publik — padanan partials/header.blade.php. Menu & tautan dari props bersama (server).
import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export default function Header() {
    const { site, auth, menu, url } = usePage().props;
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
                <span>Fakultas {site.fakultas} · {site.universitas}</span>
                <nav aria-label="Tautan sistem kampus">
                    <a href="#">SIAKAD</a><a href="#">E-Learning</a><a href="#">Repositori TA</a>{site.himasti_url && <a href={site.himasti_url} target="_blank" rel="noopener noreferrer">HIMASTI ↗<span className="sr-only"> (membuka tab baru)</span></a>}<a href="#">ID | EN</a>
                    {auth.user ? <Link href={url.dashboard}>Dashboard Admin</Link> : <Link href={url.login}>Login Admin</Link>}
                </nav>
            </div></div>
            <header className="site-header"><div className="container">
                <Link className="brand" href={url.beranda} onClick={() => setBuka(false)}>
                    <img className="brand-logo" src={url.logo} width="45" height="46" alt={`Logo ${site.universitas}`} />
                    <span className="brand-text"><strong>{site.prodi}</strong><span>{site.universitas}</span></span>
                </Link>
                <button className="nav-toggle" type="button" aria-controls="main-nav" aria-expanded={buka} aria-label={buka ? 'Tutup menu' : 'Buka menu'} onClick={() => setBuka(!buka)}>
                    <svg viewBox="0 0 24 24" fill="none" strokeWidth="2" strokeLinecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
                </button>
                <nav className={`main-nav ${buka ? 'open' : ''}`} id="main-nav" aria-label="Menu utama">
                    {menu.publik.map((m) => <Link key={m.href} href={m.href} aria-current={m.current ? 'page' : undefined} onClick={() => setBuka(false)}>{m.label}</Link>)}
                    <Link className="btn" href={url.pmb} aria-current={url.pmb_aktif ? 'page' : undefined} onClick={() => setBuka(false)}>Daftar PMB</Link>
                </nav>
            </div></header>
        </>
    );
}
