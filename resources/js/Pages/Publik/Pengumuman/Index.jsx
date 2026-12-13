// PB-30 · Daftar pengumuman (publik). Penting di atas, lalu terbaru; 10 per halaman.
// Pengumuman yang lewat "berlaku sampai" otomatis tidak tampil (view v_pengumuman_publik).
import { Link } from '@inertiajs/react';
import { gayaHeroFoto } from '../../../Components/PageHero';
import Kosong from '../../../Components/Kosong';
import Paginasi from '../../../Components/Paginasi';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { tanggalPanjang } from '../../../lib/format';
import { useI18n } from '../../../lib/i18n';

export default function PengumumanIndex({ pengumuman }) {
    const { t } = useI18n();
    const daftar = pengumuman?.data ?? [];
    return (
        <LayoutPublik judul={t('Pengumuman', 'Announcements')} deskripsi={t('Pengumuman resmi Program Studi S1 Informatika', 'Official announcements of the Informatics Study Program')}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('pengumuman')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / {t('Pengumuman', 'Announcements')}</div>
                    <h1>{t('Pengumuman', 'Announcements')}</h1>
                    <p className="lead">{t('Informasi resmi untuk mahasiswa, dosen, dan calon mahasiswa.', 'Official information for students, lecturers, and prospective students.')}</p>
                    <div className="row" style={{ marginTop: 20 }}><Link className="btn btn-gold" href="/berita">{t('Lihat berita', 'View news')}</Link></div>
                </div>
            </section>
            <div className="container" style={{ paddingTop: 40, paddingBottom: 56 }}>
                {daftar.length > 0 ? (
                    <ul className="pengumuman-list">
                        {daftar.map((p) => (
                            <li key={p.id} className="card" style={{ padding: 18 }}>
                                <Link href={p.url}>
                                    <span className="stack" style={{ gap: 4 }}>
                                        <span>{p.penting ? <span className="badge badge-warn">{t('PENTING', 'IMPORTANT')}</span> : <span className="badge badge-info">INFO</span>}</span>
                                        <strong style={{ color: 'var(--ink)', fontSize: 17 }}>{p.judul}</strong>
                                        <span className="muted" style={{ fontSize: 14 }}>
                                            {tanggalPanjang(p.terbit_pada)}{p.berlaku_sampai ? ` · ${t('berlaku sampai', 'valid until')} ${tanggalPanjang(p.berlaku_sampai)}` : ''}{p.lampiran_url ? ` · ${t('ada lampiran PDF', 'PDF attachment available')}` : ''}
                                        </span>
                                    </span>
                                    <span aria-hidden="true" style={{ fontSize: 20 }}>→</span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                ) : <Kosong judul={t('Belum ada pengumuman', 'No announcements yet')} pesan={t('Pengumuman yang diterbitkan admin atau editor akan tampil di sini.', 'Published announcements will appear here.')} ikon="kalender" />}
                <Paginasi halaman={pengumuman} label={t('Halaman pengumuman', 'Announcements pagination')} />
            </div>
        </LayoutPublik>
    );
}
