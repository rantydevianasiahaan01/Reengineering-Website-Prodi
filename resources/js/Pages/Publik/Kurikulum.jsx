// PB-30 & REQ-FU-31 · Halaman Kurikulum & RPS (publik). Data dari kurikulum AKTIF di panel admin:
// ringkasan struktur per semester (#struktur) dan daftar mata kuliah & RPS dengan pencarian + paginasi (#rps).
import { Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Kosong from '../../Components/Kosong';
import { gayaHeroFoto } from '../../Components/PageHero';
import Pager from '../../Components/Pager';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { ukuranFile } from '../../lib/berkas';
import { potong } from '../../lib/format';
import { useI18n } from '../../lib/i18n';

export default function Kurikulum({
    kurikulum = null,
    semester = [],
    mataKuliah = [],
    paginasi = null,
    semesterPilihan = [],
    filter = {},
    urlDasar = '/kurikulum',
}) {
    const { t } = useI18n();
    const semua = semester.flatMap((s) => s.mataKuliah);
    const jumlahSemester = kurikulum?.jumlah_semester ?? 8;
    const perSemester = Object.fromEntries(semester.map((s) => [s.semester, s]));

    const [q, setQ] = useState(filter.q ?? '');
    const [smt, setSmt] = useState(filter.semester ? String(filter.semester) : '');
    const [sifat, setSifat] = useState(filter.sifat ?? '');
    const [rps, setRps] = useState(filter.rps ?? '');

    useEffect(() => {
        setQ(filter.q ?? '');
        setSmt(filter.semester ? String(filter.semester) : '');
        setSifat(filter.sifat ?? '');
        setRps(filter.rps ?? '');
    }, [filter.q, filter.semester, filter.sifat, filter.rps]);

    const adaFilter = Boolean(filter.q || filter.semester || filter.sifat || filter.rps);

    function saring(ubah = {}) {
        const dasar = {
            q,
            semester: smt,
            sifat,
            rps,
            ...(Object.prototype.hasOwnProperty.call(ubah, 'halaman') ? {} : { halaman: '' }),
            ...ubah,
        };
        const params = Object.fromEntries(Object.entries(dasar).filter(([, v]) => v !== '' && v !== null && v !== undefined));
        router.get(urlDasar, params, { preserveState: true, preserveScroll: true });
    }

    return (
        <LayoutPublik
            judul={t('Kurikulum & RPS', 'Curriculum & Syllabus')}
            deskripsi={t('Struktur kurikulum per semester dan Rencana Pembelajaran Semester (RPS) Program Studi S1 Informatika', 'Semester curriculum structure and course syllabi (RPS) of the Informatics Study Program')}
        >
            <section className="page-hero ph-foto" style={gayaHeroFoto('kurikulum')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / {t('Kurikulum & RPS', 'Curriculum & Syllabus')}</div>
                    <h1>{t('Kurikulum & RPS', 'Curriculum & Syllabus')}</h1>
                    <p className="lead">
                        {kurikulum ? `${kurikulum.nama} (${t('berlaku sejak', 'effective since')} ${kurikulum.tahun})` : t('Struktur kurikulum S1 Informatika', 'Informatics Curriculum Structure')} — {t('sebaran mata kuliah per semester dan Rencana Pembelajaran Semester (RPS).', 'course distribution by semester and course syllabi.')}
                    </p>
                    <div className="row" style={{ marginTop: 20 }}>
                        <a className="btn btn-gold" href="#rps">{t('Cari Mata Kuliah & RPS', 'Search Courses & RPS')}</a>
                        {kurikulum?.sk_url && <a className="btn btn-ghost-light" href={kurikulum.sk_url} download>{t('Unduh SK kurikulum (PDF)', 'Download curriculum decree (PDF)')}</a>}
                    </div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section className="stack" id="struktur">
                    <h2 style={{ fontSize: 26 }}>{t('Struktur Kurikulum', 'Curriculum Structure')} {kurikulum?.tahun ?? ''}</h2>
                    <div className="grid-auto-sm" style={{ gridTemplateColumns: 'repeat(auto-fill,minmax(min(100%,190px),1fr))', maxWidth: 900 }}>
                        <div className="stat"><div className="n">{semua.length ? kurikulum.total_sks : '–'}</div><div className="l">{t('Total SKS', 'Total Credits')}</div></div>
                        <div className="stat"><div className="n">{semua.length ? jumlahSemester : '–'}</div><div className="l">{t('Semester', 'Semesters')}</div></div>
                        <div className="stat"><div className="n">{semua.length || '–'}</div><div className="l">{t('Jumlah mata kuliah', 'Total courses')}</div></div>
                        <div className="stat"><div className="n">{semua.length ? (kurikulum?.jumlah_rps ?? 0) : '–'}</div><div className="l">{t('RPS tersedia', 'Available RPS')}</div></div>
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
                <section className="stack" id="rps">
                    <div className="section-head">
                        <h2 style={{ fontSize: 26 }}>{t('Daftar Mata Kuliah & Rencana Pembelajaran Semester (RPS)', 'Course List & Syllabi (RPS)')}</h2>
                        <p className="muted">{t('Cari mata kuliah berdasarkan kode, nama, atau dosen koordinator dan unduh berkas RPS yang tersedia.', 'Search courses by code, name, or coordinator and download available RPS files.')}</p>
                    </div>

                    <form className="row" role="search" style={{ alignItems: 'flex-end' }} onSubmit={(e) => { e.preventDefault(); saring(); }}>
                        <label className="field field-grow">
                            {t('Cari mata kuliah', 'Search courses')}
                            <input
                                className="input"
                                type="search"
                                name="q"
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                                placeholder={t('Cari kode, nama mata kuliah, atau dosen…', 'Search code, course name, or lecturer…')}
                                maxLength={100}
                            />
                        </label>
                        <label className="field">
                            {t('Semester', 'Semester')}
                            <select className="input" name="semester" value={smt} onChange={(e) => { setSmt(e.target.value); saring({ semester: e.target.value }); }}>
                                <option value="">{t('Semua semester', 'All semesters')}</option>
                                {semesterPilihan.map((s) => (
                                    <option key={s} value={s}>Semester {s}</option>
                                ))}
                            </select>
                        </label>
                        <label className="field">
                            {t('Sifat', 'Type')}
                            <select className="input" name="sifat" value={sifat} onChange={(e) => { setSifat(e.target.value); saring({ sifat: e.target.value }); }}>
                                <option value="">{t('Semua sifat', 'All types')}</option>
                                <option value="wajib">{t('Wajib', 'Mandatory')}</option>
                                <option value="pilihan">{t('Pilihan', 'Elective')}</option>
                            </select>
                        </label>
                        <label className="field">
                            {t('Ketersediaan RPS', 'RPS Status')}
                            <select className="input" name="rps" value={rps} onChange={(e) => { setRps(e.target.value); saring({ rps: e.target.value }); }}>
                                <option value="">{t('Semua RPS', 'All RPS')}</option>
                                <option value="ada">{t('Ada RPS', 'RPS available')}</option>
                                <option value="belum">{t('Belum ada RPS', 'No RPS yet')}</option>
                            </select>
                        </label>
                        <button className="btn btn-solid" type="submit">{t('Cari', 'Search')}</button>
                        {adaFilter && (
                            <Link className="btn btn-outline" href={urlDasar} preserveScroll>{t('Reset', 'Reset')}</Link>
                        )}
                    </form>

                    {adaFilter && (
                        <p className="muted" style={{ margin: 0 }} aria-live="polite">
                            {t(`${paginasi?.total ?? mataKuliah.length} dari ${semua.length} mata kuliah ditemukan.`, `${paginasi?.total ?? mataKuliah.length} of ${semua.length} courses found.`)}
                        </p>
                    )}

                    {mataKuliah.length > 0 ? (
                        <>
                            <div className="table-wrap">
                                <table className="data" style={{ minWidth: 760 }}>
                                    <caption className="sr-only">{t('Daftar mata kuliah dan RPS', 'Course and syllabus list')}</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col">{t('Kode', 'Code')}</th>
                                            <th scope="col">{t('Mata kuliah', 'Course')}</th>
                                            <th scope="col">{t('Semester', 'Semester')}</th>
                                            <th scope="col">{t('SKS', 'Credits')}</th>
                                            <th scope="col">{t('Sifat', 'Type')}</th>
                                            <th scope="col">{t('Dosen koordinator', 'Coordinator')}</th>
                                            <th scope="col">RPS</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {mataKuliah.map((mk) => (
                                            <tr key={mk.kode}>
                                                <td className="mono">{mk.kode}</td>
                                                <td>
                                                    <strong style={{ color: 'var(--ink)' }}>{mk.nama}</strong>
                                                    {mk.deskripsi && (
                                                        <div className="muted" style={{ fontSize: 13, marginTop: 2 }}>{potong(mk.deskripsi, 120)}</div>
                                                    )}
                                                </td>
                                                <td>{mk.semester}</td>
                                                <td>{mk.sks}</td>
                                                <td>{mk.sifat === 'pilihan' ? t('Pilihan', 'Elective') : t('Wajib', 'Mandatory')}</td>
                                                <td>{mk.koordinator || '–'}</td>
                                                <td>
                                                    {mk.rps_url ? (
                                                        <div className="row" style={{ gap: 8, flexWrap: 'nowrap', alignItems: 'center' }}>
                                                            <a className="btn btn-outline btn-sm" href={mk.rps_url} target="_blank" rel="noopener">
                                                                {t('Lihat', 'View')}<span className="sr-only"> RPS {mk.nama}</span>
                                                            </a>
                                                            <a className="btn btn-outline btn-sm" href={`${mk.rps_url}?unduh=1`} download>
                                                                {t('Unduh', 'Download')}{mk.rps_ukuran ? ` (${ukuranFile(mk.rps_ukuran)})` : ''}
                                                            </a>
                                                        </div>
                                                    ) : (
                                                        <span className="muted">–</span>
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                            <Pager
                                paginasi={paginasi}
                                satuan={t('mata kuliah', 'courses')}
                                keHalaman={(n) => saring({ halaman: n > 1 ? n : '' })}
                            />
                        </>
                    ) : (
                        <Kosong
                            ikon={adaFilter ? 'cari' : 'dokumen'}
                            judul={adaFilter ? t('Mata kuliah tidak ditemukan', 'No courses found') : t('Belum ada data RPS', 'No syllabus data yet')}
                            pesan={adaFilter
                                ? t('Tidak ada mata kuliah yang cocok dengan kata kunci atau filter yang dipilih.', 'No courses match your search query or selected filters.')
                                : t('Daftar mata kuliah dan RPS akan tampil di sini setelah kurikulum aktif diisi.', 'Course and syllabus records will appear here once the active curriculum is populated.')}
                        />
                    )}
                </section>
            </div>
        </LayoutPublik>
    );
}
