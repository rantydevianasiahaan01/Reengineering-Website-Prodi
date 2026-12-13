// PB-30 · Halaman Kurikulum & RPS (publik). Data dari kurikulum AKTIF di panel admin,
// ditampilkan per semester beserta mata kuliahnya; RPS dapat diunduh bila sudah diunggah.
import { Link } from '@inertiajs/react';
import { gayaHeroFoto } from '../../Components/PageHero';
import Kosong from '../../Components/Kosong';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { useI18n } from '../../lib/i18n';

export default function Kurikulum({ kurikulum = null, semester = [] }) {
    const { t } = useI18n();
    const semua = semester.flatMap((s) => s.mataKuliah);
    const jumlahSemester = kurikulum?.jumlah_semester ?? 8;
    const perSemester = Object.fromEntries(semester.map((s) => [s.semester, s]));

    return (
        <LayoutPublik judul={t('Kurikulum & RPS', 'Curriculum & Syllabus')} deskripsi={t('Struktur kurikulum per semester dan Rencana Pembelajaran Semester (RPS) Program Studi S1 Informatika', 'Semester curriculum structure and course syllabi (RPS) of the Informatics Study Program')}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('kurikulum')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / {t('Kurikulum & RPS', 'Curriculum & Syllabus')}</div>
                    <h1>{t('Kurikulum & RPS', 'Curriculum & Syllabus')}</h1>
                    <p className="lead">{kurikulum ? `${kurikulum.nama} (${t('berlaku sejak', 'effective since')} ${kurikulum.tahun})` : t('Struktur kurikulum S1 Informatika', 'Informatics Curriculum Structure')} — {t('sebaran mata kuliah per semester dan Rencana Pembelajaran Semester (RPS).', 'course distribution by semester and course syllabi.')}</p>
                    <div className="row" style={{ marginTop: 20 }}>
                        <a className="btn btn-gold" href="#rps">{t('Lihat RPS', 'View Syllabi')}</a>
                        {kurikulum?.sk_url && <a className="btn btn-ghost-light" href={kurikulum.sk_url} download>{t('Unduh SK kurikulum (PDF)', 'Download curriculum decree (PDF)')}</a>}
                    </div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section className="stack" id="struktur">
                    <h2 style={{ fontSize: 26 }}>{t('Struktur Kurikulum', 'Curriculum Structure')} {kurikulum?.tahun ?? ''}</h2>
                    <div className="grid-auto-sm" style={{ gridTemplateColumns: 'repeat(auto-fill,minmax(min(100%,190px),1fr))', maxWidth: 840 }}>
                        <div className="stat"><div className="n">{semua.length ? kurikulum.total_sks : '–'}</div><div className="l">{t('Total SKS', 'Total Credits')}</div></div>
                        <div className="stat"><div className="n">{semua.length ? jumlahSemester : '–'}</div><div className="l">{t('Semester', 'Semesters')}</div></div>
                        <div className="stat"><div className="n">{semua.length || '–'}</div><div className="l">{t('Jumlah mata kuliah', 'Total courses')}</div></div>
                    </div>
                    {semua.length === 0 ? (
                        <Kosong judul={t('Belum ada data kurikulum', 'No curriculum data yet')} pesan={t('Sebaran mata kuliah per semester akan tampil di sini setelah kurikulum aktif diisi melalui panel admin.', 'Course distribution will appear here once an active curriculum is added in the admin panel.')} ikon="dokumen" />
                    ) : (
                        <div className="grid-4">
                            {Array.from({ length: jumlahSemester }, (_, i) => {
                                const s = perSemester[i + 1];
                                return (
                                    <section key={i} className="card smt-card" aria-labelledby={`smt-${i + 1}`}>
                                        <div className="smt-head"><h3 id={`smt-${i + 1}`}>Semester {i + 1}</h3><span className="muted mono" style={{ fontSize: 13 }}>{s ? `${s.sks} ${t('SKS', 'Credits')}` : ''}</span></div>
                                        {s ? (
                                            <ul className="list-plain">
                                                {s.mataKuliah.map((mk) => (
                                                    <li key={mk.kode}>
                                                        <span>{mk.nama}{mk.sifat === 'pilihan' && <span className="muted"> ({t('pilihan', 'elective')})</span>}</span>
                                                        <span className="mono">{mk.sks} {t('SKS', 'Cr')}</span>
                                                    </li>
                                                ))}
                                            </ul>
                                        ) : <p className="muted" style={{ fontSize: 14 }}>{t('Belum ada mata kuliah.', 'No courses yet.')}</p>}
                                    </section>
                                );
                            })}
                        </div>
                    )}
                </section>
                <section id="rps">
                    <div className="section-head">
                        <h2 style={{ fontSize: 26 }}>{t('Rencana Pembelajaran Semester (RPS)', 'Course Syllabi (RPS)')}</h2>
                        <p className="muted">{t('Unduh RPS setiap mata kuliah.', 'Download the syllabus for each course.')}</p>
                    </div>
                    <div className="table-wrap">
                        <table className="data" style={{ minWidth: 720 }}>
                            <caption className="sr-only">{t('Daftar mata kuliah dan RPS', 'Course and syllabus list')}</caption>
                            <thead><tr><th scope="col">{t('Kode', 'Code')}</th><th scope="col">{t('Mata kuliah', 'Course')}</th><th scope="col">{t('Semester', 'Semester')}</th><th scope="col">{t('SKS', 'Credits')}</th><th scope="col">{t('Sifat', 'Type')}</th><th scope="col">{t('Dosen koordinator', 'Coordinator')}</th><th scope="col">RPS</th></tr></thead>
                            <tbody>
                                {semua.length > 0 ? semua.map((mk) => (
                                    <tr key={mk.kode}>
                                        <td className="mono">{mk.kode}</td><td>{mk.nama}</td><td>{mk.semester}</td><td>{mk.sks}</td>
                                        <td>{mk.sifat === 'pilihan' ? t('Pilihan', 'Elective') : t('Wajib', 'Mandatory')}</td><td>{mk.koordinator || '–'}</td>
                                        <td>{mk.rps_url ? <a href={mk.rps_url} download>{t('Unduh', 'Download')}<span className="sr-only"> RPS {mk.nama}</span></a> : '–'}</td>
                                    </tr>
                                )) : <Kosong judul={t('Belum ada data RPS', 'No syllabus data yet')} ikon="dokumen" kecil kolom={7} />}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </LayoutPublik>
    );
}
