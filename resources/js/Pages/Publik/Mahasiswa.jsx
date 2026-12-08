// PB-14 & PB-16 · Halaman Mahasiswa publik (padanan public/mahasiswa.blade.php).
import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { gayaHeroFoto } from '../../Components/PageHero';
import Kosong from '../../Components/Kosong';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { angka, gabung, namaDosen, tahun, teksStatus } from '../../lib/format';

const TINGKAT = [
    ['semua', 'Semua'],
    ['internasional', 'Internasional'],
    ['nasional', 'Nasional'],
    ['regional', 'Regional'],
    ['internal', 'Internal'],
];

export default function Mahasiswa({ statMahasiswa = {}, perAngkatan = [], prestasi = [], karya = [] }) {
    const [filterTingkat, setFilterTingkat] = useState('semua');
    const angkatanUrut = [...perAngkatan].sort((a, b) => Number(b.angkatan) - Number(a.angkatan));
    const maksDiterima = Math.max(1, ...angkatanUrut.map((r) => Number(r.diterima ?? 0)));
    const prestasiUrut = [...prestasi].sort((a, b) => String(b.tanggal ?? '').localeCompare(String(a.tanggal ?? '')));
    const prestasiTampil = filterTingkat === 'semua'
        ? prestasiUrut
        : prestasiUrut.filter((p) => String(p.tingkat ?? '').toLowerCase() === filterTingkat);

    return (
        <LayoutPublik judul="Mahasiswa" deskripsi="Statistik, prestasi, dan karya mahasiswa Informatika">
            <section className="page-hero ph-foto" style={gayaHeroFoto('mahasiswa')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">Beranda</Link> / Mahasiswa</div>
                    <h1>Mahasiswa Informatika</h1>
                    <p className="lead">Statistik mahasiswa, prestasi, karya, dan wadah pengembangan diri. Data pribadi seperti IPK per mahasiswa hanya tersedia di SIAKAD.</p>
                    <div className="grid-auto-sm" style={{ marginTop: 24 }}>
                        <div className="stat stat-dark"><div className="n">{statMahasiswa.aktif ?? '–'}</div><div className="l">Mahasiswa aktif</div></div>
                        <div className="stat stat-dark"><div className="n">{statMahasiswa.ipk ?? '–'}</div><div className="l">Rata-rata IPK prodi</div></div>
                        <div className="stat stat-dark"><div className="n">{statMahasiswa.rasio !== undefined ? `1 : ${statMahasiswa.rasio}` : '–'}</div><div className="l">Rasio dosen : mahasiswa</div></div>
                        <div className="stat stat-dark"><div className="n">{statMahasiswa.prestasi ?? '–'}</div><div className="l">Prestasi tahun ini</div></div>
                        <div className="stat stat-dark"><div className="n">{statMahasiswa.masa_studi !== undefined ? `${statMahasiswa.masa_studi} bln` : '–'}</div><div className="l">Rata-rata masa studi</div></div>
                    </div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section>
                    <div className="section-head">
                        <h2 style={{ fontSize: 26 }}>Data Mahasiswa per Angkatan</h2>
                        <p className="muted">Dihitung otomatis dari data mahasiswa prodi. Hanya angka rekap — tanpa data pribadi.</p>
                    </div>
                    {angkatanUrut.length > 0 && (
                        <div className="card" style={{ marginBottom: 16 }} aria-hidden="true">
                            <strong style={{ color: 'var(--ink)' }}>Jumlah mahasiswa per angkatan</strong>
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
                            <caption className="sr-only">Rekap mahasiswa per angkatan</caption>
                            <thead><tr><th scope="col">Angkatan</th><th scope="col">Diterima</th><th scope="col">Aktif</th><th scope="col">Cuti</th><th scope="col">Lulus</th><th scope="col">Rata-rata IPK</th></tr></thead>
                            <tbody>
                                {angkatanUrut.length > 0 ? angkatanUrut.map((r) => (
                                    <tr key={r.angkatan}>
                                        <td><strong style={{ color: 'var(--ink)' }}>{r.angkatan}</strong></td>
                                        <td>{r.diterima ?? '–'}</td><td>{r.aktif ?? '–'}</td><td>{r.cuti ?? '–'}</td><td>{r.lulus ?? '–'}</td>
                                        <td>{r.rata_ipk !== null && r.rata_ipk !== undefined ? angka(r.rata_ipk, 2) : '–'}</td>
                                    </tr>
                                )) : <Kosong judul="Belum ada data mahasiswa" pesan="Rekap per angkatan akan tampil di sini setelah data mahasiswa diisi." ikon="orang" kecil kolom={6} />}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section>
                    <div className="row-between section-head">
                        <h2 style={{ fontSize: 26 }}>Prestasi Mahasiswa</h2>
                        <div className="chips" role="group" aria-label="Filter tingkat prestasi">
                            {TINGKAT.map(([val, lbl]) => (
                                <button key={val} className="chip" type="button" aria-pressed={filterTingkat === val} onClick={() => setFilterTingkat(val)}>
                                    {lbl}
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
                                        {gabung([p.nama_mahasiswa, p.penyelenggara, p.tanggal ? tahun(p.tanggal) : null])}
                                    </span>
                                    {p.tautan_portofolio && (
                                        <a href={p.tautan_portofolio} target="_blank" rel="noopener" style={{ fontSize: 14, fontWeight: 700 }}>
                                            Lihat portofolio<span className="sr-only"> (tab baru)</span>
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
                        }) : <Kosong judul="Belum ada data prestasi" pesan="Prestasi yang sudah disetujui akan tampil di sini." ikon="inbox" />}
                    </div>
                </section>

                <section>
                    <h2 style={{ fontSize: 26, marginBottom: 18 }}>Karya &amp; Proyek Mahasiswa</h2>
                    <div className="grid-3">
                        {karya.length > 0 ? karya.map((k, i) => (
                            <div key={i} className="card">
                                {k.jenis && <span className="eyebrow" style={{ fontSize: 12 }}>{k.jenis}</span>}
                                <strong style={{ color: 'var(--ink)', fontSize: 17 }}>{k.judul}</strong>
                                {k.deskripsi && <span style={{ fontSize: 14 }}>{k.deskripsi}</span>}
                                {k.pembimbing && <span className="muted" style={{ fontSize: 13 }}>Pembimbing: {namaDosen(k.pembimbing)}</span>}
                                {(k.tautan_demo || k.tautan_repo) && (
                                    <span className="row" style={{ fontWeight: 700, fontSize: 14 }}>
                                        {k.tautan_demo && <a href={k.tautan_demo} target="_blank" rel="noopener">Demo<span className="sr-only"> (membuka tab baru)</span></a>}
                                        {k.tautan_repo && <a href={k.tautan_repo} target="_blank" rel="noopener">Repositori<span className="sr-only"> (membuka tab baru)</span></a>}
                                    </span>
                                )}
                            </div>
                        )) : <Kosong judul="Belum ada karya mahasiswa" ikon="dokumen" />}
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
