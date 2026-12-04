// Berita & Pengumuman — daftar (Figma: "Publik / Berita & Pengumuman" desktop 1440 & mobile 375).
// Data dari BeritaController::index(). Filter, cari, dan halaman diproses server: ?kategori=&q=&halaman=
// Props: berita[], paginasi{}, filter{kategori,q}, kategoriPilihan[{nilai,label}], urlDasar
import { router } from '@inertiajs/react';
import { useState } from 'react';
import KartuBerita from '../../../Components/KartuBerita';
import Kosong from '../../../Components/Kosong';
import PageHero from '../../../Components/PageHero';
import Pager from '../../../Components/Pager';
import LayoutPublik from '../../../Layouts/LayoutPublik';

export default function BeritaIndex({ berita = [], paginasi, filter = {}, kategoriPilihan = [], urlDasar = '/berita' }) {
    const [q, setQ] = useState(filter.q ?? '');

    function muat(ubah) {
        const data = Object.fromEntries(Object.entries({ kategori: filter.kategori, q: filter.q, ...ubah }).filter(([, v]) => v));
        router.get(urlDasar, data, { preserveState: true, preserveScroll: true });
    }

    const adaFilter = Boolean(filter.kategori || filter.q);
    const chips = [{ nilai: '', label: 'Semua' }, ...kategoriPilihan];

    return (
        <LayoutPublik judul="Berita & Pengumuman" deskripsi="Kabar terbaru, prestasi, dan pengumuman resmi Program Studi S1 Informatika">
            {/* TODO: simpan foto latar di public/assets/img/hero/berita.jpg (ekspor dari Figma) */}
            <PageHero
                judul="Berita & Pengumuman"
                lead="Kabar terbaru, prestasi, dan pengumuman resmi Program Studi S1 Informatika."
                foto="/assets/img/hero/berita.jpg"
            />

            <div className="container section stack brt-wadah">
                <div className="row-between brt-kepala">
                    <div>
                        <h2 className="brt-h2">Terbaru</h2>
                        <span className="muted">Diurutkan dari yang terbaru · hanya konten berstatus <b>Terbit</b> yang ditampilkan</span>
                    </div>
                    <form role="search" className="brt-cari" onSubmit={(e) => { e.preventDefault(); muat({ q, halaman: null }); }}>
                        <label className="field">
                            <span className="sr-only">Cari judul berita</span>
                            <input className="input" type="search" name="q" value={q} maxLength={100}
                                placeholder="Cari judul berita" onChange={(e) => setQ(e.target.value)} />
                        </label>
                    </form>
                </div>

                <div className="chips" role="group" aria-label="Filter kategori berita">
                    {chips.map((k) => (
                        <button key={k.nilai || 'semua'} className="chip" type="button"
                            aria-pressed={(filter.kategori ?? '') === k.nilai}
                            onClick={() => muat({ kategori: k.nilai, halaman: null })}>
                            {k.label}
                        </button>
                    ))}
                </div>

                {berita.length > 0 ? (
                    <div className="grid-3 brt-grid" id="daftar-berita">
                        {berita.map((b) => <KartuBerita key={b.slug} b={b} />)}
                    </div>
                ) : (
                    <Kosong
                        ikon={adaFilter ? 'cari' : 'dokumen'}
                        judul={adaFilter ? 'Tidak ada berita yang cocok' : 'Belum ada berita'}
                        pesan={adaFilter ? 'Ubah kata kunci atau pilih kategori lain.' : 'Berita yang sudah terbit akan tampil di sini.'}
                    />
                )}

                <Pager paginasi={paginasi} satuan="berita" keHalaman={(n) => muat({ halaman: n > 1 ? n : null })} />
            </div>
        </LayoutPublik>
    );
}
