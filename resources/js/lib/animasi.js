// Animasi halaman publik (dipanggil dari LayoutPublik):
//  1. Masking: teks (judul, label, paragraf pembuka, angka statistik) "naik" dari balik garis,
//     dan komponen (kartu, statistik, chip, tombol, panel, kolom footer) tersingkap dari atas ke bawah
//     saat masuk layar. Komponen bersebelahan muncul bergantian (stagger).
//  2. Parallax gambar: foto hero halaman & foto kartu bergeser pelan saat digulir.
// Ringan: hanya IntersectionObserver + 1 requestAnimationFrame per frame gulir, tanpa library.
// Semua dimatikan bila pengguna memilih "kurangi animasi" di sistem operasinya.
// Carousel beranda (.bd-hero) punya animasi sendiri di tema-publik.css, jadi dilewati di sini.

// Teks: animasi "naik dari balik garis"
const PILIH_TEKS = [
    'h1', 'h2', 'h3', 'h4',
    '.eyebrow', '.bd-eyebrow', '.breadcrumb', '.lead', '.bd-lead',
    '.section-head p', '.bd-head p', '.bd-panel-sub',
    '.stat .n', '.bd-stat .n', '.stat .l', '.bd-stat .l',
].join(', ');
// Komponen: animasi "tersingkap" (clip dari atas ke bawah + sedikit naik)
const PILIH_BLOK = [
    '.card', '.bd-card', '.bd-stat', '.stat', '.bd-glass', '.bd-quick > a', '.glr-kartu',
    '.chip', '.btn', '.bd-btn', '.badge', '.alert', '.note', '.table-wrap', '.kv',
    '.bd-mutu', '.bd-logos > *', '.bd-link', '.more',
].join(', ');
const LEWATI = '.bd-slides, dialog, .ntf-wadah';   // carousel punya animasi sendiri; dialog & toast jangan
const LEWATI_BLOK = 'form, table';                   // isi formulir & tabel tidak ikut tersingkap
const MAKS_URUT = 4;                                 // jeda bergantian maksimal 4 × 80 ms
const PILIH_PARALLAX = '.page-hero.ph-foto, .card-media img, .glr-kartu img, .brt-detail-foto';

export function kurangiGerak() {
    return typeof window === 'undefined' || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
}

export function pasangAnimasi(main) {
    if (!main || kurangiGerak() || !('IntersectionObserver' in window)) return () => {};

    // ---------- 1. Masking text ----------
    const amatiMask = new IntersectionObserver((entri) => {
        entri.forEach((e) => {
            if (!e.isIntersecting) return;
            e.target.classList.add('terlihat');
            amatiMask.unobserve(e.target);
        });
    }, { rootMargin: '0px 0px -8% 0px' });

    // ---------- 2. Parallax gambar ----------
    const tampak = new Set();
    let bingkai = 0;
    const hitung = () => {
        bingkai = 0;
        const tinggiLayar = window.innerHeight;
        tampak.forEach((el) => {
            const r = el.getBoundingClientRect();
            // -1 = elemen di bawah layar, 0 = di tengah layar, 1 = di atas layar
            const p = (tinggiLayar / 2 - (r.top + r.height / 2)) / (tinggiLayar / 2 + r.height / 2);
            el.style.setProperty('--plx-y', Math.max(-1, Math.min(1, p)).toFixed(3));
        });
    };
    const minta = () => { if (!bingkai && tampak.size) bingkai = requestAnimationFrame(hitung); };
    const amatiGambar = new IntersectionObserver((entri) => {
        entri.forEach((e) => (e.isIntersecting ? tampak.add(e.target) : tampak.delete(e.target)));
        minta();
    }, { rootMargin: '15% 0px' });

    // Pindai ulang bila isi halaman berubah (mis. filter/halaman berikutnya tanpa pindah halaman)
    const footer = document.querySelector('.site-footer');
    const pasangMask = (el, kelas) => {
        if (el.dataset.animasi || el.closest(LEWATI)) return;
        if (kelas === 'mask-blok' && el.parentElement?.closest(LEWATI_BLOK)) return;
        // urutan di antara saudara yang juga beranimasi → jeda bergantian
        let urut = 0;
        for (const c of el.parentElement?.children ?? []) {
            if (c === el) break;
            if (c.dataset.animasi) urut += 1;
        }
        el.dataset.animasi = '1';
        if (urut) el.style.setProperty('--urut', Math.min(urut, MAKS_URUT));
        el.classList.add(kelas);
        amatiMask.observe(el);
    };
    const pindai = () => {
        // satu query (urutan dokumen) supaya hitungan --urut antar saudara benar
        main.querySelectorAll(`${PILIH_TEKS}, ${PILIH_BLOK}`).forEach((el) => {
            pasangMask(el, el.matches(PILIH_TEKS) ? 'mask-teks' : 'mask-blok');
        });
        footer?.querySelectorAll('h3, h4, .container > * > *').forEach((el) => {
            pasangMask(el, el.matches('h3, h4') ? 'mask-teks' : 'mask-blok');
        });
        main.querySelectorAll(PILIH_PARALLAX).forEach((el) => {
            if (el.dataset.parallax) return;
            el.dataset.parallax = '1';
            el.classList.add('plx-gambar');
            amatiGambar.observe(el);
        });
    };
    let jadwalPindai = 0;
    const amatiIsi = new MutationObserver(() => {
        if (!jadwalPindai) jadwalPindai = requestAnimationFrame(() => { jadwalPindai = 0; pindai(); });
    });

    pindai();
    amatiIsi.observe(main, { childList: true, subtree: true });
    window.addEventListener('scroll', minta, { passive: true });
    window.addEventListener('resize', minta);

    return () => {
        amatiMask.disconnect();
        amatiGambar.disconnect();
        amatiIsi.disconnect();
        window.removeEventListener('scroll', minta);
        window.removeEventListener('resize', minta);
        if (bingkai) cancelAnimationFrame(bingkai);
        if (jadwalPindai) cancelAnimationFrame(jadwalPindai);
    };
}

// ---------- 3. Transisi pindah halaman ----------
// Dipasang sekali di app.jsx. Saat pindah ke halaman lain (GET, alamat berbeda), isi halaman
// memudar keluar; halaman baru lalu memudar masuk (CSS: body.publik & .admin main#konten).
// Kirim formulir, filter, dan paginasi di halaman yang sama TIDAK memicu transisi ini.
export function pasangTransisiHalaman(router) {
    if (typeof window === 'undefined' || kurangiGerak()) return;
    // Safari iOS baru menjalankan :active (efek tombol squishy) bila ada pendengar touchstart
    document.addEventListener('touchstart', () => {}, { passive: true });
    if (typeof router?.on !== 'function') return;
    const html = document.documentElement;
    router.on('start', (event) => {
        const visit = event.detail.visit;
        if (String(visit.method).toLowerCase() !== 'get') return;
        const tujuan = new URL(visit.url, window.location.href);
        if (tujuan.pathname !== window.location.pathname) html.classList.add('pindah-halaman');
    });
    router.on('finish', () => html.classList.remove('pindah-halaman'));
}
