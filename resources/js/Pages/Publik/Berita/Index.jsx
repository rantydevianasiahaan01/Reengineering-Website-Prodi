// PB-30 · Berita (publik) — tampilan sesuai Figma "Publik / Berita & Pengumuman" (desktop 1440 & mobile 375).
// Data dari InformasiController::berita(): view v_berita_publik (hanya status 'terbit'), 9 per halaman.
// Props: berita (paginator Laravel: data, links, total, ...), kategori {kode: label}, kategoriAktif, urlDasar
// Chip "Pengumuman" menuju halaman /pengumuman (pengumuman punya tabel & halaman sendiri).
import { Link, router } from '@inertiajs/react';
import KartuBerita from '../../../Components/KartuBerita';
import Kosong from '../../../Components/Kosong';
import PageHero from '../../../Components/PageHero';
import Paginasi from '../../../Components/Paginasi';
import LayoutPublik from '../../../Layouts/LayoutPublik';

export default function BeritaIndex({ berita, kategori = {}, kategoriAktif = null, urlDasar = '/berita' }) {
    const daftar = berita?.data ?? [];
    const pilih = (k) => router.get(urlDasar, k ? { kategori: k } : {}, { preserveScroll: true });

    return (
        <LayoutPublik judul="Berita & Pengumuman" deskripsi="Kabar terbaru, prestasi, dan pengumuman resmi Program Studi S1 Informatika">
            {/* Foto latar: public/assets/img/hero/berita.jpg (ekspor dari Figma). Tanpa file ini hero tampil gradasi biru. */}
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
                </div>

                <div className="chips" role="group" aria-label="Filter kategori berita">
                    <button className="chip" type="button" aria-pressed={!kategoriAktif} onClick={() => pilih(null)}>Semua</button>
                    <Link className="chip" href="/pengumuman">Pengumuman</Link>
                    {Object.entries(kategori).map(([kode, label]) => (
                        <button key={kode} className="chip" type="button" aria-pressed={kategoriAktif === kode} onClick={() => pilih(kode)}>{label}</button>
                    ))}
                </div>

                {daftar.length > 0 ? (
                    <div className="grid-3 brt-grid" id="daftar-berita">
                        {daftar.map((b) => <KartuBerita key={b.id} b={b} />)}
                    </div>
                ) : (
                    <Kosong
                        ikon={kategoriAktif ? 'cari' : 'dokumen'}
                        judul={kategoriAktif ? 'Belum ada berita di kategori ini' : 'Belum ada berita'}
                        pesan={kategoriAktif ? 'Pilih kategori lain atau lihat semua berita.' : 'Berita berstatus Terbit akan tampil di sini.'}
                    />
                )}

                <Paginasi halaman={berita} label="Halaman berita" />
            </div>
        </LayoutPublik>
    );
}
