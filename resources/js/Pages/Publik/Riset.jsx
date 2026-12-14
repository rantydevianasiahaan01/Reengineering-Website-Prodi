// PB-19 · Halaman Riset publik (padanan public/riset.blade.php).
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { gayaHeroFoto } from '../../Components/PageHero';
import Kosong from '../../Components/Kosong';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { gabung, rupiah } from '../../lib/format';
import { useI18n } from '../../lib/i18n';

const INDEKS = {
    scopus: 'Scopus', wos: 'Web of Science', sinta_1: 'SINTA 1', sinta_2: 'SINTA 2', sinta_3: 'SINTA 3',
    sinta_4: 'SINTA 4', sinta_5: 'SINTA 5', sinta_6: 'SINTA 6', garuda: 'Garuda', tidak_terindeks: 'Tidak terindeks',
};
const SKEMA = { internal: 'Internal PT', hibah_nasional: 'Hibah nasional', mandiri: 'Mandiri', kerja_sama: 'Kerja sama', internasional: 'Internasional' };
const HKI = { paten: 'Paten', paten_sederhana: 'Paten sederhana', hak_cipta: 'Hak cipta', merek: 'Merek', desain_industri: 'Desain industri', lainnya: 'Lainnya' };
const JENIS_PUBLIKASI = [
    ['semua', 'Semua', 'All'],
    ['jurnal', 'Jurnal', 'Journal'],
    ['prosiding', 'Prosiding', 'Proceedings'],
    ['majalah', 'Majalah', 'Magazine'],
    ['lainnya', 'Lainnya', 'Others'],
];

export default function Riset({ filter = {}, penelitian = [], publikasi = [], pkm = [], hki = [], roadmap = [], stat = {}, daftarTahun = [], kelompokKeahlian = [], daftarDosen = [], urlDasar = '/riset' }) {
    const { t } = useI18n();
    const [tahun, setTahun] = useState(filter.tahun ? String(filter.tahun) : '');
    const [kk, setKk] = useState(filter.kk ? String(filter.kk) : '');
    const [dosen, setDosen] = useState(filter.dosen ? String(filter.dosen) : '');
    const [jenisPublikasi, setJenisPublikasi] = useState(filter.jenis ?? 'semua');
    const adaFilter = Boolean(filter.tahun || filter.kk || filter.dosen);
    const publikasiTampil = jenisPublikasi === 'semua'
        ? publikasi
        : publikasi.filter((p) => String(p.jenis ?? '').toLowerCase() === jenisPublikasi);
    const labelJenis = Object.fromEntries(JENIS_PUBLIKASI.map(([k, idLbl, enLbl]) => [k, t(idLbl, enLbl)]));

    function terapkan(e) {
        e.preventDefault();
        const params = Object.fromEntries(Object.entries({ tahun, kk, dosen }).filter(([, v]) => v));
        router.get(urlDasar, params, { preserveState: true, preserveScroll: true });
    }

    return (
        <LayoutPublik judul={t('Riset Dosen', 'Lecturer Research')} deskripsi={t('Roadmap, penelitian, publikasi, PkM, dan HKI dosen Informatika', 'Research roadmap, grants, publications, community service, and IP of Informatics lecturers')}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('riset')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / {t('Riset', 'Research')}</div>
                    <h1>{t('Penelitian & Publikasi Dosen', 'Lecturer Research & Publications')}</h1>
                    <p className="lead">{t('Roadmap, penelitian, publikasi ilmiah, pengabdian, dan kekayaan intelektual dosen Informatika yang telah diverifikasi prodi.', 'Verified research roadmap, projects, scientific publications, community service, and intellectual property of Informatics lecturers.')}</p>
                    <div className="grid-auto-sm" style={{ marginTop: 24 }}>
                        <div className="stat stat-dark"><div className="n">{stat.penelitian || '–'}</div><div className="l">{t('Penelitian', 'Research')}</div></div>
                        <div className="stat stat-dark"><div className="n">{stat.publikasi || '–'}</div><div className="l">{t('Publikasi', 'Publications')}</div></div>
                        <div className="stat stat-dark"><div className="n">{stat.scopus || '–'}</div><div className="l">{t('Terindeks Scopus', 'Scopus Indexed')}</div></div>
                        <div className="stat stat-dark"><div className="n">{stat.pkm || '–'}</div><div className="l">{t('Pengabdian (PkM)', 'Community Service')}</div></div>
                        <div className="stat stat-dark"><div className="n">{stat.hki || '–'}</div><div className="l">{t('HKI', 'IP Rights')}</div></div>
                        <div className="stat stat-dark"><div className="n" style={{ fontSize: 22 }}>{stat.dana_hibah ? rupiah(stat.dana_hibah) : 'Rp 0'}</div><div className="l">{t('Dana Hibah', 'Research Grants')}</div></div>
                    </div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section>
                    <div className="section-head"><h2 style={{ fontSize: 26 }}>{t('Roadmap Penelitian', 'Research Roadmap')}</h2><p className="muted">{t('Tema unggulan prodi beserta periodenya.', 'Leading research themes and periods.')}</p></div>
                    <div className="grid-auto">
                        {roadmap.length > 0 ? roadmap.map((r) => (
                            <div key={r.id} className="card">
                                <span className="eyebrow" style={{ fontSize: 12 }}>{r.tahun_mulai}–{r.tahun_selesai} · {r.kelompok ?? t('Lintas KK', 'Cross-Group')}</span>
                                <strong style={{ color: 'var(--ink)', fontSize: 17 }}>{r.tema}</strong>
                                {r.deskripsi && <span style={{ fontSize: 14 }}>{r.deskripsi}</span>}
                                <span className="muted" style={{ fontSize: 13 }}>{r.jumlah_penelitian} {t('penelitian terkait', 'related projects')}</span>
                            </div>
                        )) : <Kosong judul={t('Roadmap penelitian belum diisi', 'Research roadmap not yet set')} ikon="dokumen" kecil />}
                    </div>
                </section>

                <form className="card row" role="search" aria-label={t('Saring riset', 'Filter research')} style={{ alignItems: 'flex-end' }} onSubmit={terapkan}>
                    <label className="field">{t('Tahun', 'Year')}
                        <select className="input" name="tahun" value={tahun} onChange={(e) => setTahun(e.target.value)}>
                            <option value="">{t('Semua tahun', 'All years')}</option>
                            {daftarTahun.map((th) => <option key={th} value={th}>{th}</option>)}
                        </select>
                    </label>
                    <label className="field">{t('Kelompok keahlian', 'Expertise group')}
                        <select className="input" name="kk" value={kk} onChange={(e) => setKk(e.target.value)}>
                            <option value="">{t('Semua KK', 'All groups')}</option>
                            {kelompokKeahlian.map((k) => <option key={k.id} value={k.id}>{k.nama}</option>)}
                        </select>
                    </label>
                    <label className="field">{t('Dosen peneliti', 'Lecturer')}
                        <select className="input" name="dosen" value={dosen} onChange={(e) => setDosen(e.target.value)}>
                            <option value="">{t('Semua dosen', 'All lecturers')}</option>
                            {daftarDosen.map((d) => <option key={d.id} value={d.id}>{d.nama}</option>)}
                        </select>
                    </label>
                    <button className="btn" type="submit">{t('Terapkan', 'Apply')}</button>
                    {adaFilter && <Link className="btn btn-outline" href={urlDasar} onClick={() => { setTahun(''); setKk(''); setDosen(''); }}>{t('Reset', 'Reset')}</Link>}
                </form>

                <section id="penelitian">
                    <div className="section-head">
                        <h2 style={{ fontSize: 26 }}>{t('Daftar Penelitian', 'Research List')}</h2>
                        {adaFilter && <p className="muted">{penelitian.length} {t('penelitian sesuai filter', 'matching research projects')}</p>}
                    </div>
                    <div className="table-wrap">
                        <table className="data" style={{ minWidth: 760 }}>
                            <caption className="sr-only">{t('Daftar penelitian dosen', 'Lecturer research list')}</caption>
                            <thead><tr><th scope="col">{t('Judul', 'Title')}</th><th scope="col">{t('Peneliti', 'Researcher')}</th><th scope="col">{t('Skema', 'Scheme')}</th><th scope="col">{t('Kelompok keahlian', 'Expertise group')}</th><th scope="col">{t('Tahun', 'Year')}</th></tr></thead>
                            <tbody>
                                {penelitian.length > 0 ? penelitian.map((p, i) => (
                                    <tr key={p.id ?? i}>
                                        <td>
                                            <strong style={{ color: 'var(--ink)' }}>{p.judul}</strong>
                                            {p.tautan && <> · <a href={p.tautan} target="_blank" rel="noopener">{t('Tautan', 'Link')}<span className="sr-only"> {t('(tab baru)', '(new tab)')}</span></a></>}
                                            {p.abstrak && <p className="muted" style={{ fontSize: 13, margin: '4px 0 0' }}>{p.abstrak}</p>}
                                        </td>
                                        <td><Link href={`/dosen/${p.dosen_id}`}>{p.nama_dosen}</Link></td>
                                        <td>{SKEMA[p.skema] ?? p.skema}</td>
                                        <td>{p.kelompok_keahlian ?? '–'}</td>
                                        <td>{p.tahun}</td>
                                    </tr>
                                )) : <Kosong judul={adaFilter ? t('Tidak ada penelitian untuk filter ini', 'No research matches this filter') : t('Belum ada data penelitian', 'No research data yet')} ikon="dokumen" kecil kolom={5} />}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="publikasi">
                    <div className="row-between section-head">
                        <h2 style={{ fontSize: 26 }}>{t('Publikasi', 'Publications')}</h2>
                        <div className="chips" role="group" aria-label={t('Filter jenis publikasi', 'Filter publication type')}>
                            {JENIS_PUBLIKASI.map(([val, lblId, lblEn]) => (
                                <button key={val} className="chip" type="button" aria-pressed={jenisPublikasi === val} onClick={() => setJenisPublikasi(val)}>
                                    {t(lblId, lblEn)}
                                </button>
                            ))}
                        </div>
                    </div>
                    {publikasiTampil.length > 0 ? (
                        <div className="card" style={{ paddingTop: 4, paddingBottom: 4 }}>
                            <ul className="list-plain">
                                {publikasiTampil.map((p, i) => (
                                    <li key={p.id ?? i} style={{ display: 'flex', flexWrap: 'wrap', gap: '6px 16px', alignItems: 'baseline' }}>
                                        <strong style={{ width: 130, flex: 'none', fontSize: 12, color: 'var(--accent)' }}>
                                            {INDEKS[p.indeksasi] ?? ''}{p.kuartil ? ` ${p.kuartil}` : ''}
                                            {p.jenis && <span className="muted" style={{ display: 'block', fontWeight: 600 }}>{labelJenis[p.jenis] ?? p.jenis}</span>}
                                        </strong>
                                        <span style={{ flex: '1 1 360px' }}>
                                            <strong style={{ color: 'var(--ink)' }}>{p.judul}</strong><br />
                                            <span className="muted" style={{ fontSize: 14 }}>
                                                <Link href={`/dosen/${p.dosen_id}`}>{p.nama_dosen}</Link> · {p.nama_media} · {p.tahun}
                                                {p.doi ? <> · <a href={`https://doi.org/${p.doi}`} target="_blank" rel="noopener">DOI<span className="sr-only"> {t('(tab baru)', '(new tab)')}</span></a></>
                                                    : p.tautan ? <> · <a href={p.tautan} target="_blank" rel="noopener">{t('Tautan', 'Link')}<span className="sr-only"> {t('(tab baru)', '(new tab)')}</span></a></> : null}
                                            </span>
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ) : <Kosong judul={adaFilter || jenisPublikasi !== 'semua' ? t('Tidak ada publikasi untuk filter ini', 'No publications match this filter') : t('Belum ada data publikasi', 'No publications yet')} ikon="dokumen" />}
                </section>

                <section className="grid-2">
                    <div className="card" id="pkm">
                        <h2 style={{ fontSize: 20 }}>{t('Pengabdian kepada Masyarakat', 'Community Service')}</h2>
                        {pkm.length > 0 ? pkm.map((p, i) => (
                            <p key={p.id ?? i} style={{ margin: 0 }}>
                                <strong style={{ color: 'var(--ink)' }}>{p.judul}</strong><br />
                                <span className="muted" style={{ fontSize: 14 }}>{gabung([p.nama_dosen, p.mitra, p.tahun])}</span>
                            </p>
                        )) : <p className="muted" style={{ margin: 0 }}>{t('Belum ada data PkM.', 'No community service data yet.')}</p>}
                    </div>
                    <div className="card" id="hki">
                        <h2 style={{ fontSize: 20 }}>{t('Kekayaan Intelektual', 'Intellectual Property')}</h2>
                        {hki.length > 0 ? hki.map((h, i) => (
                            <p key={h.id ?? i} style={{ margin: 0 }}>
                                <strong style={{ color: 'var(--ink)' }}>{h.judul}</strong><br />
                                <span className="muted" style={{ fontSize: 14 }}>{gabung([HKI[h.jenis] ?? h.jenis, h.nama_dosen, h.tahun])}</span>
                            </p>
                        )) : <p className="muted" style={{ margin: 0 }}>{t('Belum ada data HKI.', 'No IP rights data yet.')}</p>}
                    </div>
                </section>
            </div>
        </LayoutPublik>
    );
}
