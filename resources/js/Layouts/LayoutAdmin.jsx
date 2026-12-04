// Kerangka semua halaman admin React: Sidebar + judul halaman + Pesan + konten.
import { Head } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Pesan from '../Components/Pesan';
import Sidebar from '../Components/Sidebar';

export default function LayoutAdmin({ judul, subjudul, aksi, children }) {
    const [menuBuka, setMenuBuka] = useState(false);
    useEffect(() => {
        const esc = (e) => e.key === 'Escape' && setMenuBuka(false);
        document.addEventListener('keydown', esc);
        return () => document.removeEventListener('keydown', esc);
    }, []);
    return (
        <>
            <Head title={`Admin · ${judul}`}><meta name="robots" content="noindex, nofollow" /></Head>
            <a className="skip-link" href="#konten">Lewati ke konten</a>
            <div className="admin">
                <Sidebar buka={menuBuka} tutup={() => setMenuBuka(false)} />
                <main className="admin-main" id="konten">
                    <Pesan />
                    <div className="admin-top">
                        <div className="title">
                            <button className="nav-toggle" type="button" aria-controls="sidebar" aria-expanded={menuBuka} aria-label="Buka menu admin" onClick={() => setMenuBuka(!menuBuka)}>
                                <svg viewBox="0 0 24 24" fill="none" strokeWidth="2" strokeLinecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
                            </button>
                            <div><h1>{judul}</h1>{subjudul && <span className="muted" style={{ fontSize: 14 }}>{subjudul}</span>}</div>
                        </div>
                        {aksi && <div className="row">{aksi}</div>}
                    </div>
                    {children}
                </main>
            </div>
        </>
    );
}
