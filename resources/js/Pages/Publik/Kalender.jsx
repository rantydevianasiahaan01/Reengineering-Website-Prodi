// Halaman Kalender Akademik (padanan public/kalender.blade.php).
import { Link } from '@inertiajs/react';
import HeroArt from '../../Components/HeroArt';
import LayoutPublik from '../../Layouts/LayoutPublik';

const KEGIATAN = [
    'Pengisian KRS',
    'Perkuliahan dimulai',
    'Batas perubahan KRS',
    'Ujian Tengah Semester (UTS)',
    'Ujian Akhir Semester (UAS)',
    'Batas pengumpulan nilai',
    'Libur semester',
    'Wisuda',
];

export default function Kalender() {
    return (
        <LayoutPublik judul="Kalender Akademik" deskripsi="Jadwal kegiatan akademik semester Ganjil dan Genap Program Studi S1 Informatika">
            <section className="page-hero">
                <HeroArt art="kalender" />
                <div className="container">
                    <div className="breadcrumb"><Link href="/">Beranda</Link> / Kalender Akademik</div>
                    <h1>Kalender Akademik</h1>
                    <p className="lead">Jadwal kegiatan akademik semester Ganjil dan Genap tahun akademik [20xx/20xx].</p>
                    <div className="row" style={{ marginTop: 20 }}>
                        <a className="btn btn-gold" href="#">Unduh kalender (PDF)</a>
                        <a className="btn btn-ghost-light" href="#genap">Semester Genap</a>
                    </div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                {[['ganjil', 'Ganjil'], ['genap', 'Genap']].map(([id, smt]) => (
                    <section key={id} id={id}>
                        <h2 style={{ fontSize: 26, marginBottom: 18 }}>Semester {smt} [20xx/20xx]</h2>
                        <div className="table-wrap">
                            <table className="data" style={{ minWidth: 620 }}>
                                <thead><tr><th scope="col">Kegiatan</th><th scope="col">Tanggal mulai</th><th scope="col">Tanggal selesai</th><th scope="col">Keterangan</th></tr></thead>
                                <tbody>
                                    {KEGIATAN.map((k) => <tr key={k}><td>{k}</td><td>[tanggal]</td><td>[tanggal]</td><td>[keterangan]</td></tr>)}
                                </tbody>
                            </table>
                        </div>
                    </section>
                ))}
                <p className="note">Perubahan jadwal diumumkan melalui halaman Beranda dan SIAKAD.</p>
            </div>
        </LayoutPublik>
    );
}
