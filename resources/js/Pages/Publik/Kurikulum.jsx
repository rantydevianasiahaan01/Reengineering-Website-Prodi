// PB-30 · Halaman Kurikulum & RPS (publik). Data dari kurikulum AKTIF di panel admin,
// ditampilkan per semester beserta mata kuliahnya; RPS dapat diunduh bila sudah diunggah.
import { Link } from '@inertiajs/react';
import { gayaHeroFoto } from '../../Components/PageHero';
import Kosong from '../../Components/Kosong';
import LayoutPublik from '../../Layouts/LayoutPublik';

export default function Kurikulum({ kurikulum = null, semester = [] }) {
    const semua = semester.flatMap((s) => s.mataKuliah);
    const jumlahSemester = kurikulum?.jumlah_semester ?? 8;
    const perSemester = Object.fromEntries(semester.map((s) => [s.semester, s]));

    return (
        <LayoutPublik judul="Kurikulum & RPS" deskripsi="Struktur kurikulum per semester dan Rencana Pembelajaran Semester (RPS) Program Studi S1 Informatika">
            <section className="page-hero ph-foto" style={gayaHeroFoto('kurikulum')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">Beranda</Link> / Kurikulum &amp; RPS</div>
                    <h1>Kurikulum &amp; RPS</h1>
                    <p className="lead">{kurikulum ? `${kurikulum.nama} (berlaku sejak ${kurikulum.tahun})` : 'Struktur kurikulum S1 Informatika'} — sebaran mata kuliah per semester dan Rencana Pembelajaran Semester (RPS).</p>
                    <div className="row" style={{ marginTop: 20 }}>
                        <a className="btn btn-gold" href="#rps">Lihat RPS</a>
                        {kurikulum?.sk_url && <a className="btn btn-ghost-light" href={kurikulum.sk_url} download>Unduh SK kurikulum (PDF)</a>}
                    </div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section className="stack" id="struktur">
                    <h2 style={{ fontSize: 26 }}>Struktur Kurikulum {kurikulum?.tahun ?? ''}</h2>
                    <div className="grid-auto-sm" style={{ gridTemplateColumns: 'repeat(auto-fill,minmax(min(100%,190px),1fr))', maxWidth: 840 }}>
                        <div className="stat"><div className="n">{semua.length ? kurikulum.total_sks : '–'}</div><div className="l">Total SKS</div></div>
                        <div className="stat"><div className="n">{semua.length ? jumlahSemester : '–'}</div><div className="l">Semester</div></div>
                        <div className="stat"><div className="n">{semua.length || '–'}</div><div className="l">Jumlah mata kuliah</div></div>
                    </div>
                    {semua.length === 0 ? (
                        <Kosong judul="Belum ada data kurikulum" pesan="Sebaran mata kuliah per semester akan tampil di sini setelah kurikulum aktif diisi melalui panel admin." ikon="dokumen" />
                    ) : (
                        <div className="grid-4">
                            {Array.from({ length: jumlahSemester }, (_, i) => {
                                const s = perSemester[i + 1];
                                return (
                                    <section key={i} className="card smt-card" aria-labelledby={`smt-${i + 1}`}>
                                        <div className="smt-head"><h3 id={`smt-${i + 1}`}>Semester {i + 1}</h3><span className="muted mono" style={{ fontSize: 13 }}>{s ? `${s.sks} SKS` : ''}</span></div>
                                        {s ? (
                                            <ul className="list-plain">
                                                {s.mataKuliah.map((mk) => (
                                                    <li key={mk.kode}>
                                                        <span>{mk.nama}{mk.sifat === 'pilihan' && <span className="muted"> (pilihan)</span>}</span>
                                                        <span className="mono">{mk.sks} SKS</span>
                                                    </li>
                                                ))}
                                            </ul>
                                        ) : <p className="muted" style={{ fontSize: 14 }}>Belum ada mata kuliah.</p>}
                                    </section>
                                );
                            })}
                        </div>
                    )}
                </section>
                <section id="rps">
                    <div className="section-head">
                        <h2 style={{ fontSize: 26 }}>Rencana Pembelajaran Semester (RPS)</h2>
                        <p className="muted">Unduh RPS setiap mata kuliah.</p>
                    </div>
                    <div className="table-wrap">
                        <table className="data" style={{ minWidth: 720 }}>
                            <caption className="sr-only">Daftar mata kuliah dan RPS</caption>
                            <thead><tr><th scope="col">Kode</th><th scope="col">Mata kuliah</th><th scope="col">Semester</th><th scope="col">SKS</th><th scope="col">Sifat</th><th scope="col">Dosen koordinator</th><th scope="col">RPS</th></tr></thead>
                            <tbody>
                                {semua.length > 0 ? semua.map((mk) => (
                                    <tr key={mk.kode}>
                                        <td className="mono">{mk.kode}</td><td>{mk.nama}</td><td>{mk.semester}</td><td>{mk.sks}</td>
                                        <td>{mk.sifat === 'pilihan' ? 'Pilihan' : 'Wajib'}</td><td>{mk.koordinator || '–'}</td>
                                        <td>{mk.rps_url ? <a href={mk.rps_url} download>Unduh<span className="sr-only"> RPS {mk.nama}</span></a> : '–'}</td>
                                    </tr>
                                )) : <Kosong judul="Belum ada data RPS" ikon="dokumen" kecil kolom={7} />}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </LayoutPublik>
    );
}
