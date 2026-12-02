// Kerangka semua halaman publik React: skip-link, Header, Pesan, konten, Footer.
import { Head } from '@inertiajs/react';
import { useEffect } from 'react';
import Footer from '../Components/Footer';
import Header from '../Components/Header';
import Pesan from '../Components/Pesan';

export default function LayoutPublik({ judul, deskripsi, children }) {
    useEffect(() => {
        document.body.classList.add('publik');          // gaya publik.css (sama seperti layout Blade)
        return () => document.body.classList.remove('publik');
    }, []);
    return (
        <>
            <Head title={judul}>{deskripsi && <meta name="description" content={deskripsi} />}</Head>
            <a className="skip-link" href="#konten">Lewati ke konten</a>
            <Header />
            <main id="konten">
                <Pesan />
                {children}
            </main>
            <Footer />
        </>
    );
}
