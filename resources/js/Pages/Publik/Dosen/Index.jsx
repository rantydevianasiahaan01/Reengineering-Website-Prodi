// PB-06 · Direktori dosen (versi React). Data dari PublikController::dosen().
// Props: dosen[], statistik{}, kelompokKeahlian[], tendik[], filter{q,kk,jafung}, jafungPilihan[], urlDasar
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { gayaHeroFoto } from '../../../Components/PageHero';
import Kosong from '../../../Components/Kosong';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { gabung } from '../../../lib/format';
import { useI18n } from '../../../lib/i18n';

function KartuDosen({ d, t }) {
    return (
        <Link className="card card-media card-link dsn-card" href={d.url}>
            <span className="dsn-foto" aria-hidden="true">{d.foto_url && <img src={d.foto_url} alt="" loading="lazy" />}<b>{d.inisial}</b></span>
            <span className="body">
                {d.kk_nama && <span className="eyebrow">{d.kk_nama}</span>}
                <strong style={{ color: 'var(--ink)' }}>{d.nama_lengkap}</strong>
                <span className="muted" style={{ fontSize: 15 }}>{gabung([d.jabatan_fungsional, d.jenjang, d.jabatan_struktural])}</span>
                <span style={{ fontSize: 14 }}>{d.sinta_id ? `SINTA ID ${d.sinta_id}` : `NIDN ${d.nidn}`}</span>
                {d.bidang_keahlian && <span style={{ fontSize: 14 }}>{t('Keahlian', 'Expertise')}: {d.bidang_keahlian}</span>}
                <span className="more">{t('Lihat profil →', 'View profile →')}</span>
            </span>
        </Link>
    );
}

export default function DosenIndex({ dosen, statistik, kelompokKeahlian, tendik, filter, jafungPilihan, urlDasar }) {
    const { t } = useI18n();
    const [q, setQ] = useState(filter.q);
    const [jafung, setJafung] = useState(filter.jafung);
    const adaFilter = Boolean(filter.q || filter.kk || filter.jafung);

    // Filter tetap diproses server (URL bisa dibagikan): ?q=&kk=&jafung=
    function cari(ubah) {
        const data = Object.fromEntries(Object.entries({ ...filter, ...ubah }).filter(([, v]) => v));
        router.get(urlDasar, data, { preserveState: true, preserveScroll: true });
    }

    const angka = (n) => (statistik.total ? n : '–');
    return (
        <LayoutPublik judul={t('Direktori Dosen', 'Lecturer Directory')} deskripsi={t('Daftar dosen Program Studi S1 Informatika beserta kepakarannya', 'Informatics Study Program lecturers and their areas of expertise')}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('dosen')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / {t('Dosen', 'Lecturers')}</div>
                    <h1>{t('Dosen & Tenaga Pendidik', 'Lecturers & Academic Staff')}</h1>
                    <p className="lead">{t('Kenali dosen kami beserta kepakaran, riset, dan rekam jejak publikasinya.', 'Meet our lecturers along with their expertise, research, and publication track record.')}</p>
                    <div className="grid-auto-sm" style={{ marginTop: 24 }}>
                        {[['tetap', t('Total dosen tetap', 'Permanent lecturers')], ['guru_besar', t('Guru Besar', 'Professors')], ['lektor_kepala', t('Lektor Kepala', 'Associate Professors')], ['lektor', t('Lektor', 'Assistant Professors')], ['s3', t('Bergelar S3', 'Ph.D. Holders')]].map(([k, l]) => (
                            <div key={k} className="stat stat-dark"><div className="n">{angka(statistik[k])}</div><div className="l">{l}</div></div>
                        ))}
                    </div>
                </div>
            </section>
            <div className="container section stack">
                <form className="row" style={{ alignItems: 'flex-end' }} role="search" onSubmit={(e) => { e.preventDefault(); cari({ q, jafung }); }}>
                    <label className="field field-grow">{t('Cari dosen', 'Search lecturers')}
                        <input className="input" type="search" name="q" value={q} onChange={(e) => setQ(e.target.value)} placeholder={t('Nama, NIDN, atau bidang keahlian', 'Name, NIDN, or expertise')} maxLength={100} />
                    </label>
                    <label className="field">{t('Jabatan fungsional', 'Academic rank')}
                        <select className="input" name="jafung" value={jafung} onChange={(e) => setJafung(e.target.value)}>
                            <option value="">{t('Semua', 'All')}</option>
                            {jafungPilihan.map((j) => <option key={j}>{j}</option>)}
                        </select>
                    </label>
                    <button className="btn btn-solid" type="submit">{t('Cari', 'Search')}</button>
                    {adaFilter && <Link className="btn btn-outline" href={urlDasar} onClick={() => { setQ(''); setJafung(''); }}>{t('Reset', 'Reset')}</Link>}
                </form>
                <nav className="chips" aria-label={t('Filter kelompok keahlian', 'Filter expertise group')}>
                    <button type="button" className="chip" aria-current={!filter.kk ? 'true' : undefined} onClick={() => cari({ kk: '' })}>{t('Semua', 'All')}</button>
                    {kelompokKeahlian.map((kk) => (
                        <button key={kk.kode} type="button" className="chip" aria-current={filter.kk === kk.kode ? 'true' : undefined} onClick={() => cari({ kk: kk.kode })}>{kk.nama}</button>
                    ))}
                </nav>
                {adaFilter && statistik.total > 0 && <p className="muted" style={{ margin: 0 }} aria-live="polite">{t(`${dosen.length} dari ${statistik.total} dosen ditemukan.`, `${dosen.length} of ${statistik.total} lecturers found.`)}</p>}
                <div className="grid-4" id="daftar-dosen">
                    {dosen.map((d) => <KartuDosen key={d.id} d={d} t={t} />)}
                    {dosen.length === 0 && (adaFilter && statistik.total > 0
                        ? <Kosong judul={t('Dosen tidak ditemukan', 'No lecturers found')} pesan={t('Tidak ada dosen yang cocok dengan kata kunci atau filter yang dipilih.', 'No lecturers match the selected keywords or filters.')} ikon="cari" aksi={{ teks: t('Tampilkan semua dosen', 'Show all lecturers'), href: urlDasar }} />
                        : <Kosong judul={t('Belum ada data dosen', 'No lecturer data yet')} pesan={t('Daftar dosen akan tampil di sini setelah diisi melalui panel admin.', 'The lecturer directory will appear here once populated from the admin panel.')} ikon="orang" />)}
                </div>
                <h2 style={{ fontSize: 24, marginTop: 24 }}>{t('Tenaga Kependidikan & Laboran', 'Educational & Lab Staff')}</h2>
                <div className="grid-4">
                    {tendik.map((item, i) => <div key={i} className="card" style={{ gap: 2 }}><strong style={{ color: 'var(--ink)' }}>{item.nama}</strong><span className="muted" style={{ fontSize: 14 }}>{item.tugas}</span></div>)}
                    {tendik.length === 0 && <Kosong judul={t('Belum ada data tenaga kependidikan', 'No staff data yet')} ikon="orang" kecil />}
                </div>
            </div>
        </LayoutPublik>
    );
}
