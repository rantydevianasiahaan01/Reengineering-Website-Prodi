// Titik masuk React (Inertia). Setiap halaman = satu file di resources/js/Pages/...
// Controller Laravel memanggil Inertia::render('Publik/Dosen/Index', [...data]) -> Pages/Publik/Dosen/Index.jsx
import { createInertiaApp, router } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
// Gaya halaman baru dari Figma Sprint 3 (melengkapi public/assets/css/*.css, tidak menimpanya)
import '../css/publik-tambahan.css';
// Tema warna biru & navy (Figma terbaru) — menimpa warna saja, hapus baris ini untuk kembali ke tema lama
import '../css/tema-publik.css';
// Animasi: masking judul & parallax gambar (publik), transisi halaman & tombol squishy (publik & admin) (pasangan: lib/animasi.js)
import '../css/animasi-publik.css';
// Tema gelap (client-side via localStorage, visual murni di luar SRS)
import '../css/tema-gelap.css';
import { pasangTransisiHalaman } from './lib/animasi';

createInertiaApp({
    title: (judul) => (judul ? `${judul} | S1 Informatika Institut Teknologi Del` : 'S1 Informatika Institut Teknologi Del'),
    resolve: (nama) => {
        const halaman = import.meta.glob('./Pages/**/*.jsx', { eager: true });
        const h = halaman[`./Pages/${nama}.jsx`];
        if (!h) throw new Error(`Halaman React tidak ditemukan: Pages/${nama}.jsx`);
        return h;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: { color: '#2284C3' },
});

pasangTransisiHalaman(router);
