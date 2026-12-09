// Kerangka semua halaman publik React: skip-link, Header, Pesan, konten, Footer.
import { Head, usePage } from '@inertiajs/react';
import { useEffect, useLayoutEffect, useRef } from 'react';
import Footer from '../Components/Footer';
import Header from '../Components/Header';
import Pesan from '../Components/Pesan';
import { pasangAnimasi } from '../lib/animasi';
import { useI18n } from '../lib/i18n';

// pesan={false}: halaman yang menampilkan pesan/error di dalam formulirnya sendiri (mis. Login).
export default function LayoutPublik({ judul, deskripsi, children, pesan = true }) {
    const { locale = 'id' } = usePage().props;
    const { t } = useI18n();
    useEffect(() => {
        document.documentElement.lang = locale;
    }, [locale]);
    useEffect(() => {
        document.body.classList.add('publik');          // gaya publik.css (sama seperti layout Blade)
        return () => document.body.classList.remove('publik');
    }, []);
    // Masking text + parallax gambar (lib/animasi.js). useLayoutEffect: judul sudah
    // disembunyikan sebelum layar digambar, jadi tidak ada kedipan.
    const mainRef = useRef(null);
    useLayoutEffect(() => pasangAnimasi(mainRef.current), []);
    return (
        <>
            <Head title={judul}>{deskripsi && <meta name="description" content={deskripsi} />}</Head>
            <a className="skip-link" href="#konten">{t('Lewati ke konten', 'Skip to content')}</a>
            <Header />
            <main id="konten" ref={mainRef}>
                {pesan && <Pesan />}
                {children}
            </main>
            <Footer />
        </>
    );
}
