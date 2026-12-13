// Halaman Kalender Akademik (padanan public/kalender.blade.php).
// Data dari PublikInformasiController::kalender() — view v_kalender_publik (status 'terbit'),
// tahun akademik terbaru, dikelompokkan per periode (ganjil / genap / pendek).
// Props: tahunAkademik ('2026/2027' | null), acara[{id, periode, judul, kategori, tanggal_mulai, tanggal_selesai, keterangan}]
import { Link } from '@inertiajs/react';
import Kosong from '../../Components/Kosong';
import { gayaHeroFoto } from '../../Components/PageHero';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { tanggalPanjang } from '../../lib/format';
import { useI18n } from '../../lib/i18n';

const PERIODE = [['ganjil', 'Ganjil'], ['genap', 'Genap'], ['pendek', 'Pendek']];
const KATEGORI = { akademik: 'Akademik', ujian: 'Ujian', registrasi: 'Registrasi', libur: 'Libur', wisuda: 'Wisuda', lainnya: 'Lainnya' };

export default function Kalender({ tahunAkademik = null, acara = [] }) {
    const { t } = useI18n();
    const kelompok = PERIODE
        .map(([id, label]) => [id, label, acara.filter((a) => a.periode === id)])
        .filter(([, , isi]) => isi.length > 0);

    return (
        <LayoutPublik judul={t('Kalender Akademik', 'Academic Calendar')} deskripsi={t('Jadwal kegiatan akademik Program Studi S1 Informatika', 'Academic calendar of the Informatics Study Program')}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('kalender')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / {t('Kalender Akademik', 'Academic Calendar')}</div>
                    <h1>{t('Kalender Akademik', 'Academic Calendar')}</h1>
                    <p className="lead">
                        {tahunAkademik ? `Jadwal kegiatan akademik tahun akademik ${tahunAkademik}.` : 'Jadwal kegiatan akademik Program Studi S1 Informatika.'}
                    </p>
                    {kelompok.length > 1 && (
                        <div className="row" style={{ marginTop: 20 }}>
                            {kelompok.map(([id, label]) => <a key={id} className="btn btn-ghost-light" href={`#${id}`}>Semester {label}</a>)}
                        </div>
                    )}
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                {kelompok.length === 0 && (
                    <Kosong ikon="dokumen" judul="Kalender akademik belum tersedia" pesan="Jadwal yang sudah diterbitkan admin akan tampil di sini." />
                )}
                {kelompok.map(([id, label, isi]) => (
                    <section key={id} id={id}>
                        <h2 style={{ fontSize: 26, marginBottom: 18 }}>Semester {label} {tahunAkademik}</h2>
                        <div className="table-wrap">
                            <table className="data" style={{ minWidth: 620 }}>
                                <thead><tr><th scope="col">Kegiatan</th><th scope="col">Tanggal mulai</th><th scope="col">Tanggal selesai</th><th scope="col">Keterangan</th></tr></thead>
                                <tbody>
                                    {isi.map((a) => (
                                        <tr key={a.id}>
                                            <td>{a.judul}{a.kategori && <> <span className="badge badge-muted">{KATEGORI[a.kategori] ?? a.kategori}</span></>}</td>
                                            <td>{tanggalPanjang(a.tanggal_mulai)}</td>
                                            <td>{a.tanggal_selesai ? tanggalPanjang(a.tanggal_selesai) : '–'}</td>
                                            <td>{a.keterangan || '–'}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </section>
                ))}
                {kelompok.length > 0 && <p className="note">Perubahan jadwal diumumkan melalui halaman Beranda dan SIAKAD.</p>}
            </div>
        </LayoutPublik>
    );
}
