// Titik masuk React (Inertia). Setiap halaman = satu file di resources/js/Pages/...
// Controller Laravel memanggil Inertia::render('Publik/Dosen/Index', [...data]) -> Pages/Publik/Dosen/Index.jsx
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
// Gaya halaman baru dari Figma Sprint 3 (melengkapi public/assets/css/*.css, tidak menimpanya)
import '../css/publik-tambahan.css';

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
    progress: { color: '#1F5FD1' },
});
