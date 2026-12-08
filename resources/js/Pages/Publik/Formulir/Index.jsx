// Halaman daftar Formulir Layanan (padanan public/formulir.blade.php).
import { Link, usePage } from '@inertiajs/react';
import { gayaHeroFoto } from '../../../Components/PageHero';
import LayoutPublik from '../../../Layouts/LayoutPublik';

export default function FormulirIndex({ daftar = [] }) {
    const { url } = usePage().props;
    return (
        <LayoutPublik judul="Formulir Layanan" deskripsi="Formulir layanan publik Program Studi S1 Informatika">
            <section className="page-hero ph-foto" style={gayaHeroFoto('formulir')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">Beranda</Link> / Formulir Layanan</div>
                    <h1>Formulir Layanan</h1>
                    <p className="lead">Pilih layanan yang Anda butuhkan. Setiap formulir dibuka di halaman tersendiri.</p>
                </div>
            </section>
            <div className="container stack" style={{ gap: 40, paddingTop: 40, paddingBottom: 56 }}>
                <section>
                    <div className="section-head"><h2 style={{ fontSize: 26 }}>Pilih formulir</h2><p className="muted">Klik salah satu kartu untuk membuka formulirnya.</p></div>
                    <div className="grid-4">
                        {daftar.map((f, i) => (
                            <Link key={f.slug} className="card card-link frm-card" href={f.url}>
                                <span className="num-badge">{String(i + 1).padStart(2, '0')}</span>
                                <h3>{f.judul}</h3>
                                <span className="muted">{f.ringkas}</span>
                                <span className="more">Isi formulir →</span>
                            </Link>
                        ))}
                    </div>
                </section>
                <p className="note">Butuh bantuan memilih? Hubungi <Link href={url.helpdesk}>helpdesk akademik</Link>.</p>
            </div>
        </LayoutPublik>
    );
}
