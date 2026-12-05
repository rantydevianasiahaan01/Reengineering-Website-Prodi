// PB-06 · Direktori dosen (versi React). Data dari PublikController::dosen().
// Props: dosen[], statistik{}, kelompokKeahlian[], tendik[], filter{q,kk,jafung}, jafungPilihan[], urlDasar
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { gayaHeroFoto } from '../../../Components/PageHero';
import Kosong from '../../../Components/Kosong';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { gabung } from '../../../lib/format';

function KartuDosen({ d }) {
    return (
        <Link className="card card-media card-link dsn-card" href={d.url}>
            <span className="dsn-foto" aria-hidden="true">{d.foto_url && <img src={d.foto_url} alt="" loading="lazy" />}<b>{d.inisial}</b></span>
            <span className="body">
                {d.kk_nama && <span className="eyebrow">{d.kk_nama}</span>}
                <strong style={{ color: 'var(--ink)' }}>{d.nama_lengkap}</strong>
                <span className="muted" style={{ fontSize: 15 }}>{gabung([d.jabatan_fungsional, d.jenjang, d.jabatan_struktural])}</span>
                <span style={{ fontSize: 14 }}>{d.sinta_id ? `SINTA ID ${d.sinta_id}` : `NIDN ${d.nidn}`}</span>
                {d.bidang_keahlian && <span style={{ fontSize: 14 }}>Keahlian: {d.bidang_keahlian}</span>}
                <span className="more">Lihat profil →</span>
            </span>
        </Link>
    );
}

export default function DosenIndex({ dosen, statistik, kelompokKeahlian, tendik, filter, jafungPilihan, urlDasar }) {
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
        <LayoutPublik judul="Direktori Dosen" deskripsi="Daftar dosen Program Studi S1 Informatika beserta kepakarannya">
            <section className="page-hero ph-foto" style={gayaHeroFoto('dosen')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">Beranda</Link> / Dosen</div>
                    <h1>Dosen &amp; Tenaga Pendidik</h1>
                    <p className="lead">Kenali dosen kami beserta kepakaran, riset, dan rekam jejak publikasinya.</p>
                    <div className="grid-auto-sm" style={{ marginTop: 24 }}>
                        {[['tetap', 'Total dosen tetap'], ['guru_besar', 'Guru Besar'], ['lektor_kepala', 'Lektor Kepala'], ['lektor', 'Lektor'], ['s3', 'Bergelar S3']].map(([k, l]) => (
                            <div key={k} className="stat stat-dark"><div className="n">{angka(statistik[k])}</div><div className="l">{l}</div></div>
                        ))}
                    </div>
                </div>
            </section>
            <div className="container section stack">
                <form className="row" style={{ alignItems: 'flex-end' }} role="search" onSubmit={(e) => { e.preventDefault(); cari({ q, jafung }); }}>
                    <label className="field field-grow">Cari dosen
                        <input className="input" type="search" name="q" value={q} onChange={(e) => setQ(e.target.value)} placeholder="Nama, NIDN, atau bidang keahlian" maxLength={100} />
                    </label>
                    <label className="field">Jabatan fungsional
                        <select className="input" name="jafung" value={jafung} onChange={(e) => setJafung(e.target.value)}>
                            <option value="">Semua</option>
                            {jafungPilihan.map((j) => <option key={j}>{j}</option>)}
                        </select>
                    </label>
                    <button className="btn btn-solid" type="submit">Cari</button>
                    {adaFilter && <Link className="btn btn-outline" href={urlDasar} onClick={() => { setQ(''); setJafung(''); }}>Reset</Link>}
                </form>
                <nav className="chips" aria-label="Filter kelompok keahlian">
                    <button type="button" className="chip" aria-current={!filter.kk ? 'true' : undefined} onClick={() => cari({ kk: '' })}>Semua</button>
                    {kelompokKeahlian.map((kk) => (
                        <button key={kk.kode} type="button" className="chip" aria-current={filter.kk === kk.kode ? 'true' : undefined} onClick={() => cari({ kk: kk.kode })}>{kk.nama}</button>
                    ))}
                </nav>
                {adaFilter && statistik.total > 0 && <p className="muted" style={{ margin: 0 }} aria-live="polite">{dosen.length} dari {statistik.total} dosen ditemukan.</p>}
                <div className="grid-4" id="daftar-dosen">
                    {dosen.map((d) => <KartuDosen key={d.id} d={d} />)}
                    {dosen.length === 0 && (adaFilter && statistik.total > 0
                        ? <Kosong judul="Dosen tidak ditemukan" pesan="Tidak ada dosen yang cocok dengan kata kunci atau filter yang dipilih." ikon="cari" aksi={{ teks: 'Tampilkan semua dosen', href: urlDasar }} />
                        : <Kosong judul="Belum ada data dosen" pesan="Daftar dosen akan tampil di sini setelah diisi melalui panel admin." ikon="orang" />)}
                </div>
                <h2 style={{ fontSize: 24, marginTop: 24 }}>Tenaga Kependidikan &amp; Laboran</h2>
                <div className="grid-4">
                    {tendik.map((t, i) => <div key={i} className="card" style={{ gap: 2 }}><strong style={{ color: 'var(--ink)' }}>{t.nama}</strong><span className="muted" style={{ fontSize: 14 }}>{t.tugas}</span></div>)}
                    {tendik.length === 0 && <Kosong judul="Belum ada data tenaga kependidikan" ikon="orang" kecil />}
                </div>
            </div>
        </LayoutPublik>
    );
}
