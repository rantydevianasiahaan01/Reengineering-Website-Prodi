// PB-14 & PB-16 · Halaman Mahasiswa publik (padanan public/mahasiswa.blade.php).
import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { gayaHeroFoto } from '../../Components/PageHero';
import Kosong from '../../Components/Kosong';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { angka, gabung, namaDosen, tahun, teksStatus } from '../../lib/format';
import { useI18n } from '../../lib/i18n';

const TINGKAT = [
    ['semua', 'Semua', 'All'],
    ['internasional', 'Internasional', 'International'],
    ['nasional', 'Nasional', 'National'],
    ['regional', 'Regional', 'Regional'],
    ['internal', 'Internal', 'Internal'],
];

const PER_HALAMAN = 12;

const JENIS_KARYA = {
    aplikasi: ['Aplikasi', 'Application'], penelitian: ['Penelitian', 'Research'], desain: ['Desain', 'Design'],
    startup: ['Startup', 'Startup'], lainnya: ['Lainnya', 'Other'],
};

export default function Mahasiswa({ statMahasiswa = {}, perAngkatan = [], prestasi = [], karya = [] }) {
    const { t } = useI18n();
    const [filterTingkat, setFilterTingkat] = useState('semua');
    const angkatanUrut = [...perAngkatan].sort((a, b) => Number(b.angkatan) - Number(a.angkatan));
    const maksDiterima = Math.max(1, ...angkatanUrut.map((r) => Number(r.diterima ?? 0)));
    const [batas, setBatas] = useState(PER_HALAMAN);
    // urut: tahun terbaru, lalu tanggal (prestasi impor bisa hanya punya tahun)
    const prestasiUrut = [...prestasi].sort((a, b) => (Number(b.tahun ?? 0) - Number(a.tahun ?? 0))
        || String(b.tanggal ?? '').localeCompare(String(a.tanggal ?? '')));
    const prestasiFilter = filterTingkat === 'semua'
        ? prestasiUrut
        : prestasiUrut.filter((p) => String(p.tingkat ?? '').toLowerCase() === filterTingkat);
    const prestasiTampil = prestasiFilter.slice(0, batas);

    return (
        <LayoutPublik judul={t('Mahasiswa', 'Students')} deskripsi={t('Statistik, prestasi, dan karya mahasiswa Informatika', 'Informatics student statistics, achievements, and projects')}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('mahasiswa')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / {t('Mahasiswa', 'Students')}</div>
                    <h1>{t('Mahasiswa Informatika', 'Informatics Students')}</h1>
                    <p className="lead">{t('Statistik mahasiswa, prestasi, karya, dan wadah pengembangan diri. Data pribadi seperti IPK per mahasiswa hanya tersedia di SIAKAD.', 'Student statistics, achievements, projects, and student development. Personal data such as individual GPA is only available in SIAKAD.')}</p>
                    <div className="grid-auto-sm" style={{ marginTop: 24 }}>
                        <div className="stat stat-dark"><div className="n">{statMahasiswa.aktif ?? '–'}</div><div className="l">{t('Mahasiswa aktif', 'Active students')}</div></div>
                        <div className="stat stat-dark"><div className="n">{statMahasiswa.ipk ?? '–'}</div><div className="l">{t('Rata-rata IPK prodi', 'Program average GPA')}</div></div>
                        <div className="stat stat-dark"><div className="n">{statMahasiswa.rasio !== undefined ? `1 : ${statMahasiswa.rasio}` : '–'}</div><div className="l">{t('Rasio dosen : mahasiswa', 'Lecturer : student ratio')}</div></div>
                        <div className="stat stat-dark"><div className="n">{statMahasiswa.prestasi ?? '–'}</div><div className="l">{t('Prestasi tahun ini', 'Achievements this year')}</div></div>
                        <div className="stat stat-dark"><div className="n">{statMahasiswa.masa_studi !== undefined ? `${statMahasiswa.masa_studi} ${t('bln', 'mos')}` : '–'}</div><div className="l">{t('Rata-rata masa studi', 'Average study duration')}</div></div>
                    </div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section>
                    <div className="section-head">
                        <h2 style={{ fontSize: 26 }}>{t('Data Mahasiswa per Angkatan', 'Student Data by Cohort')}</h2>
                        <p className="muted">{t('Dihitung otomatis dari data mahasiswa prodi. Hanya angka rekap — tanpa data pribadi.', 'Automatically calculated from student records. Aggregate numbers only — no personal data.')}</p>
                    </div>
                    {angkatanUrut.length > 0 && (
                        <div className="card" style={{ marginBottom: 16 }} aria-hidden="true">
                            <strong style={{ color: 'var(--ink)' }}>{t('Jumlah mahasiswa per angkatan', 'Number of students per cohort')}</strong>
                            {angkatanUrut.map((r) => (
                                <div key={r.angkatan} style={{ display: 'grid', gridTemplateColumns: '64px 1fr 48px', gap: 10, alignItems: 'center', fontSize: 14 }}>
                                    <span>{r.angkatan}</span>
                                    <span style={{ background: 'var(--line,#e5e7eb)', borderRadius: 6, height: 14, overflow: 'hidden' }}>
                                        <span style={{ display: 'block', height: '100%', width: `${Math.round((Number(r.diterima) / maksDiterima) * 100)}%`, background: 'var(--brand,#1d4ed8)' }} />
                                    </span>
                                    <span style={{ textAlign: 'right', fontWeight: 700 }}>{r.diterima}</span>
                                </div>
                            ))}
                        </div>
                    )}
                    <div className="table-wrap">
                        <table className="data" style={{ minWidth: 620 }}>
                            <caption className="sr-only">{t('Rekap mahasiswa per angkatan', 'Student summary by cohort')}</caption>
                            <thead><tr><th scope="col">{t('Angkatan', 'Cohort')}</th><th scope="col">{t('Diterima', 'Admitted')}</th><th scope="col">{t('Aktif', 'Active')}</th><th scope="col">{t('Cuti', 'On Leave')}</th><th scope="col">{t('Lulus', 'Graduated')}</th><th scope="col">{t('Rata-rata IPK', 'Avg GPA')}</th></tr></thead>
                            <tbody>
                                {angkatanUrut.length > 0 ? angkatanUrut.map((r) => (
                                    <tr key={r.angkatan}>
                                        <td><strong style={{ color: 'var(--ink)' }}>{r.angkatan}</strong></td>
                                        <td>{r.diterima ?? '–'}</td><td>{r.aktif ?? '–'}</td><td>{r.cuti ?? '–'}</td><td>{r.lulus ?? '–'}</td>
                                        <td>{r.rata_ipk !== null && r.rata_ipk !== undefined ? angka(r.rata_ipk, 2) : '–'}</td>
                                    </tr>
                                )) : <Kosong judul={t('Belum ada data mahasiswa', 'No student data yet')} pesan={t('Rekap per angkatan akan tampil di sini setelah data mahasiswa diisi.', 'Cohort summary will appear here once student data is entered.')} ikon="orang" kecil kolom={6} />}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section>
                    <div className="row-between section-head">
                        <h2 style={{ fontSize: 26 }}>{t('Prestasi Mahasiswa', 'Student Achievements')}</h2>
                        <div className="chips" role="group" aria-label={t('Filter tingkat prestasi', 'Filter achievement level')}>
                            {TINGKAT.map(([val, lblId, lblEn]) => (
                                <button key={val} className="chip" type="button" aria-pressed={filterTingkat === val} onClick={() => { setFilterTingkat(val); setBatas(PER_HALAMAN); }}>
                                    {t(lblId, lblEn)}
                                </button>
                            ))}
                        </div>
                    </div>
                    <div className="grid-auto">
                        {prestasiTampil.length > 0 ? prestasiTampil.map((p, i) => {
                            const isi = (
                                <>
                                    <span className="badge badge-dark" style={{ alignSelf: 'flex-start' }}>{teksStatus(p.tingkat)}</span>
                                    <strong style={{ color: 'var(--ink)' }}>{p.peringkat} — {p.nama_kegiatan}</strong>
                                    <span className="muted" style={{ fontSize: 14 }}>
                                        {gabung([p.nama_mahasiswa, p.penyelenggara, p.tahun ?? (p.tanggal ? tahun(p.tanggal) : null)])}
                                    </span>
                                    {p.tautan_portofolio && (
                                        <a href={p.tautan_portofolio} target="_blank" rel="noopener" style={{ fontSize: 14, fontWeight: 700 }}>
                                            {t('Lihat portofolio', 'View portfolio')}<span className="sr-only"> {t('(tab baru)', '(new tab)')}</span>
                                        </a>
                                    )}
                                </>
                            );
                            return (
                                <div key={p.id ?? i} className={`card ${p.foto ? 'card-media' : ''}`}>
                                    {p.foto ? (
                                        <>
                                            <img src={`/storage/${p.foto}`} alt={`${p.nama_mahasiswa ?? ''} — ${p.peringkat} ${p.nama_kegiatan}`} loading="lazy" style={{ width: '100%', aspectRatio: '4/3', objectFit: 'cover' }} />
                                            <div className="body">{isi}</div>
                                        </>
                                    ) : isi}
                                </div>
                            );
                        }) : <Kosong judul={t('Belum ada data prestasi', 'No achievements yet')} pesan={t('Prestasi yang sudah disetujui akan tampil di sini.', 'Approved achievements will appear here.')} ikon="inbox" />}
                    </div>
                    {prestasiFilter.length > batas && (
                        <div style={{ display: 'flex', justifyContent: 'center', marginTop: 16 }}>
                            <button className="btn btn-outline" type="button" onClick={() => setBatas((b) => b + PER_HALAMAN)}>
                                {t(`Tampilkan lebih banyak (${prestasiFilter.length - batas} lagi)`, `Show more (${prestasiFilter.length - batas} more)`)}
                            </button>
                        </div>
                    )}
                </section>

                <section id="karya">
                    <h2 style={{ fontSize: 26, marginBottom: 18 }}>{t('Karya & Proyek Mahasiswa', 'Student Works & Projects')}</h2>
                    <div className="grid-3">
                        {karya.length > 0 ? karya.map((k, i) => (
                            <div key={i} className="card">
                                {k.gambar && <img src={`/storage/${k.gambar}`} alt="" loading="lazy" style={{ width: '100%', height: 170, objectFit: 'cover', borderRadius: 8 }} />}
                                {k.jenis && <span className="eyebrow" style={{ fontSize: 12 }}>{JENIS_KARYA[k.jenis] ? t(...JENIS_KARYA[k.jenis]) : k.jenis}{k.tahun ? ` · ${k.tahun}` : ''}</span>}
                                <strong style={{ color: 'var(--ink)', fontSize: 17 }}>{k.judul}</strong>
                                {k.deskripsi && <span style={{ fontSize: 14 }}>{k.deskripsi}</span>}
                                {k.anggota && <span className="muted" style={{ fontSize: 13 }}>{t('Tim', 'Team')}: {k.anggota}</span>}
                                {k.pembimbing && <span className="muted" style={{ fontSize: 13 }}>{t('Pembimbing', 'Advisor')}: {namaDosen(k.pembimbing)}</span>}
                                {(k.tautan_demo || k.tautan_repo) && (
                                    <span className="row" style={{ fontWeight: 700, fontSize: 14 }}>
                                        {k.tautan_demo && <a href={k.tautan_demo} target="_blank" rel="noopener">Demo<span className="sr-only"> {t('(membuka tab baru)', '(opens in new tab)')}</span></a>}
                                        {k.tautan_repo && <a href={k.tautan_repo} target="_blank" rel="noopener">{t('Repositori', 'Repository')}<span className="sr-only"> {t('(membuka tab baru)', '(opens in new tab)')}</span></a>}
                                    </span>
                                )}
                            </div>
                        )) : <Kosong judul={t('Belum ada karya mahasiswa', 'No student works yet')} ikon="dokumen" />}
                    </div>
                </section>

                <section className="grid-2">
                    <div className="card">
                        <h2 style={{ fontSize: 20 }}>Organisasi &amp; Komunitas</h2>
                        <ul style={{ margin: 0, paddingLeft: 20 }}>
                            <li><a href="#">Himpunan Mahasiswa Informatika</a> (situs resmi himpunan)</li>
                            <li>Kelompok studi: [AI Club], [Cyber Security Club], [Competitive Programming]</li>
                            <li>Asisten laboratorium &amp; asisten praktikum</li>
                        </ul>
                    </div>
                    <div className="card">
                        <h2 style={{ fontSize: 20 }}>Beasiswa &amp; Layanan</h2>
                        <ul style={{ margin: 0, paddingLeft: 20 }}>
                            <li>Penerima beasiswa tahun ini: {statMahasiswa.beasiswa ?? '–'} mahasiswa</li>
                            <li>Konseling akademik bersama dosen wali</li>
                            <li>Pengajuan surat &amp; formulir online</li>
                        </ul>
                    </div>
                </section>
            </div>
        </LayoutPublik>
    );
}
