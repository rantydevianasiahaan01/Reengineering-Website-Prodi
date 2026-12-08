// PB-19 · Halaman Riset publik (padanan public/riset.blade.php).
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { gayaHeroFoto } from '../../Components/PageHero';
import Kosong from '../../Components/Kosong';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { gabung } from '../../lib/format';

const INDEKS = {
    scopus: 'Scopus', wos: 'Web of Science', sinta_1: 'SINTA 1', sinta_2: 'SINTA 2', sinta_3: 'SINTA 3',
    sinta_4: 'SINTA 4', sinta_5: 'SINTA 5', sinta_6: 'SINTA 6', garuda: 'Garuda', tidak_terindeks: 'Tidak terindeks',
};
const SKEMA = { internal: 'Internal PT', hibah_nasional: 'Hibah nasional', mandiri: 'Mandiri', kerja_sama: 'Kerja sama', internasional: 'Internasional' };
const HKI = { paten: 'Paten', paten_sederhana: 'Paten sederhana', hak_cipta: 'Hak cipta', merek: 'Merek', desain_industri: 'Desain industri', lainnya: 'Lainnya' };

export default function Riset({ filter = {}, penelitian = [], publikasi = [], pkm = [], hki = [], roadmap = [], stat = {}, daftarTahun = [], kelompokKeahlian = [], urlDasar = '/riset' }) {
    const [tahun, setTahun] = useState(filter.tahun ? String(filter.tahun) : '');
    const [kk, setKk] = useState(filter.kk ? String(filter.kk) : '');
    const adaFilter = Boolean(filter.tahun || filter.kk);

    function terapkan(e) {
        e.preventDefault();
        const params = Object.fromEntries(Object.entries({ tahun, kk }).filter(([, v]) => v));
        router.get(urlDasar, params, { preserveState: true, preserveScroll: true });
    }

    return (
        <LayoutPublik judul="Riset Dosen" deskripsi="Roadmap, penelitian, publikasi, PkM, dan HKI dosen Informatika">
            <section className="page-hero ph-foto" style={gayaHeroFoto('riset')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">Beranda</Link> / Riset</div>
                    <h1>Penelitian &amp; Publikasi Dosen</h1>
                    <p className="lead">Roadmap, penelitian, publikasi ilmiah, pengabdian, dan kekayaan intelektual dosen Informatika yang telah diverifikasi prodi.</p>
                    <div className="grid-auto-sm" style={{ marginTop: 24 }}>
                        <div className="stat stat-dark"><div className="n">{stat.penelitian || '–'}</div><div className="l">Penelitian</div></div>
                        <div className="stat stat-dark"><div className="n">{stat.publikasi || '–'}</div><div className="l">Publikasi</div></div>
                        <div className="stat stat-dark"><div className="n">{stat.scopus || '–'}</div><div className="l">Terindeks Scopus</div></div>
                        <div className="stat stat-dark"><div className="n">{stat.pkm || '–'}</div><div className="l">Pengabdian (PkM)</div></div>
                        <div className="stat stat-dark"><div className="n">{stat.hki || '–'}</div><div className="l">HKI</div></div>
                    </div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section>
                    <div className="section-head"><h2 style={{ fontSize: 26 }}>Roadmap Penelitian</h2><p className="muted">Tema unggulan prodi beserta periodenya.</p></div>
                    <div className="grid-auto">
                        {roadmap.length > 0 ? roadmap.map((r) => (
                            <div key={r.id} className="card">
                                <span className="eyebrow" style={{ fontSize: 12 }}>{r.tahun_mulai}–{r.tahun_selesai} · {r.kelompok ?? 'Lintas KK'}</span>
                                <strong style={{ color: 'var(--ink)', fontSize: 17 }}>{r.tema}</strong>
                                {r.deskripsi && <span style={{ fontSize: 14 }}>{r.deskripsi}</span>}
                                <span className="muted" style={{ fontSize: 13 }}>{r.jumlah_penelitian} penelitian terkait</span>
                            </div>
                        )) : <Kosong judul="Roadmap penelitian belum diisi" ikon="dokumen" kecil />}
                    </div>
                </section>

                <form className="card row" role="search" aria-label="Saring riset" style={{ alignItems: 'flex-end' }} onSubmit={terapkan}>
                    <label className="field">Tahun
                        <select className="input" name="tahun" value={tahun} onChange={(e) => setTahun(e.target.value)}>
                            <option value="">Semua tahun</option>
                            {daftarTahun.map((t) => <option key={t} value={t}>{t}</option>)}
                        </select>
                    </label>
                    <label className="field">Kelompok keahlian
                        <select className="input" name="kk" value={kk} onChange={(e) => setKk(e.target.value)}>
                            <option value="">Semua KK</option>
                            {kelompokKeahlian.map((k) => <option key={k.id} value={k.id}>{k.nama}</option>)}
                        </select>
                    </label>
                    <button className="btn" type="submit">Terapkan</button>
                    {adaFilter && <Link className="btn btn-outline" href={urlDasar} onClick={() => { setTahun(''); setKk(''); }}>Reset</Link>}
                </form>

                <section id="penelitian">
                    <div className="section-head">
                        <h2 style={{ fontSize: 26 }}>Daftar Penelitian</h2>
                        {adaFilter && <p className="muted">{penelitian.length} penelitian sesuai filter</p>}
                    </div>
                    <div className="table-wrap">
                        <table className="data" style={{ minWidth: 760 }}>
                            <caption className="sr-only">Daftar penelitian dosen</caption>
                            <thead><tr><th scope="col">Judul</th><th scope="col">Peneliti</th><th scope="col">Skema</th><th scope="col">Kelompok keahlian</th><th scope="col">Tahun</th></tr></thead>
                            <tbody>
                                {penelitian.length > 0 ? penelitian.map((p, i) => (
                                    <tr key={p.id ?? i}>
                                        <td>
                                            <strong style={{ color: 'var(--ink)' }}>{p.judul}</strong>
                                            {p.tautan && <> · <a href={p.tautan} target="_blank" rel="noopener">Tautan<span className="sr-only"> (tab baru)</span></a></>}
                                        </td>
                                        <td><Link href={`/dosen/${p.dosen_id}`}>{p.nama_dosen}</Link></td>
                                        <td>{SKEMA[p.skema] ?? p.skema}</td>
                                        <td>{p.kelompok_keahlian ?? '–'}</td>
                                        <td>{p.tahun}</td>
                                    </tr>
                                )) : <Kosong judul={adaFilter ? 'Tidak ada penelitian untuk filter ini' : 'Belum ada data penelitian'} ikon="dokumen" kecil kolom={5} />}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="publikasi">
                    <div className="section-head"><h2 style={{ fontSize: 26 }}>Publikasi</h2></div>
                    {publikasi.length > 0 ? (
                        <div className="card" style={{ paddingTop: 4, paddingBottom: 4 }}>
                            <ul className="list-plain">
                                {publikasi.map((p, i) => (
                                    <li key={p.id ?? i} style={{ display: 'flex', flexWrap: 'wrap', gap: '6px 16px', alignItems: 'baseline' }}>
                                        <strong style={{ width: 110, flex: 'none', fontSize: 12, color: 'var(--accent)' }}>
                                            {INDEKS[p.indeksasi] ?? ''}{p.kuartil ? ` ${p.kuartil}` : ''}
                                        </strong>
                                        <span style={{ flex: '1 1 360px' }}>
                                            <strong style={{ color: 'var(--ink)' }}>{p.judul}</strong><br />
                                            <span className="muted" style={{ fontSize: 14 }}>
                                                <Link href={`/dosen/${p.dosen_id}`}>{p.nama_dosen}</Link> · {p.nama_media} · {p.tahun}
                                                {p.doi ? <> · <a href={`https://doi.org/${p.doi}`} target="_blank" rel="noopener">DOI<span className="sr-only"> (tab baru)</span></a></>
                                                    : p.tautan ? <> · <a href={p.tautan} target="_blank" rel="noopener">Tautan<span className="sr-only"> (tab baru)</span></a></> : null}
                                            </span>
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ) : <Kosong judul={adaFilter ? 'Tidak ada publikasi untuk filter ini' : 'Belum ada data publikasi'} ikon="dokumen" />}
                </section>

                <section className="grid-2">
                    <div className="card" id="pkm">
                        <h2 style={{ fontSize: 20 }}>Pengabdian kepada Masyarakat</h2>
                        {pkm.length > 0 ? pkm.map((p, i) => (
                            <p key={p.id ?? i} style={{ margin: 0 }}>
                                <strong style={{ color: 'var(--ink)' }}>{p.judul}</strong><br />
                                <span className="muted" style={{ fontSize: 14 }}>{gabung([p.nama_dosen, p.mitra, p.tahun])}</span>
                            </p>
                        )) : <p className="muted" style={{ margin: 0 }}>Belum ada data PkM.</p>}
                    </div>
                    <div className="card" id="hki">
                        <h2 style={{ fontSize: 20 }}>Kekayaan Intelektual</h2>
                        {hki.length > 0 ? hki.map((h, i) => (
                            <p key={h.id ?? i} style={{ margin: 0 }}>
                                <strong style={{ color: 'var(--ink)' }}>{h.judul}</strong><br />
                                <span className="muted" style={{ fontSize: 14 }}>{gabung([HKI[h.jenis] ?? h.jenis, h.nama_dosen, h.tahun])}</span>
                            </p>
                        )) : <p className="muted" style={{ margin: 0 }}>Belum ada data HKI.</p>}
                    </div>
                </section>
            </div>
        </LayoutPublik>
    );
}
