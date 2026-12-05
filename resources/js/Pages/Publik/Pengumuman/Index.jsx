// PB-30 · Daftar pengumuman (publik). Penting di atas, lalu terbaru; 10 per halaman.
// Pengumuman yang lewat "berlaku sampai" otomatis tidak tampil (view v_pengumuman_publik).
import { Link } from '@inertiajs/react';
import { gayaHeroFoto } from '../../../Components/PageHero';
import Kosong from '../../../Components/Kosong';
import Paginasi from '../../../Components/Paginasi';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { tanggalPanjang } from '../../../lib/format';

export default function PengumumanIndex({ pengumuman }) {
    const daftar = pengumuman?.data ?? [];
    return (
        <LayoutPublik judul="Pengumuman" deskripsi="Pengumuman resmi Program Studi S1 Informatika">
            <section className="page-hero ph-foto" style={gayaHeroFoto('pengumuman')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">Beranda</Link> / Pengumuman</div>
                    <h1>Pengumuman</h1>
                    <p className="lead">Informasi resmi untuk mahasiswa, dosen, dan calon mahasiswa.</p>
                    <div className="row" style={{ marginTop: 20 }}><Link className="btn btn-gold" href="/berita">Lihat berita</Link></div>
                </div>
            </section>
            <div className="container" style={{ paddingTop: 40, paddingBottom: 56 }}>
                {daftar.length > 0 ? (
                    <ul className="pengumuman-list">
                        {daftar.map((p) => (
                            <li key={p.id} className="card" style={{ padding: 18 }}>
                                <Link href={p.url}>
                                    <span className="stack" style={{ gap: 4 }}>
                                        <span>{p.penting ? <span className="badge badge-warn">PENTING</span> : <span className="badge badge-info">INFO</span>}</span>
                                        <strong style={{ color: 'var(--ink)', fontSize: 17 }}>{p.judul}</strong>
                                        <span className="muted" style={{ fontSize: 14 }}>
                                            {tanggalPanjang(p.terbit_pada)}{p.berlaku_sampai ? ` · berlaku sampai ${tanggalPanjang(p.berlaku_sampai)}` : ''}{p.lampiran_url ? ' · ada lampiran PDF' : ''}
                                        </span>
                                    </span>
                                    <span aria-hidden="true" style={{ fontSize: 20 }}>→</span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                ) : <Kosong judul="Belum ada pengumuman" pesan="Pengumuman yang diterbitkan admin atau editor akan tampil di sini." ikon="kalender" />}
                <Paginasi halaman={pengumuman} label="Halaman pengumuman" />
            </div>
        </LayoutPublik>
    );
}
