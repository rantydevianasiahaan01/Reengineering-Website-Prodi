// Halaman Kurikulum & RPS (padanan public/kurikulum.blade.php).
import { Link } from '@inertiajs/react';
import HeroArt from '../../Components/HeroArt';
import Kosong from '../../Components/Kosong';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { namaDosen } from '../../lib/format';

export default function Kurikulum({ kurikulum = null, mataKuliah = [] }) {
    const mkUrut = [...mataKuliah].sort((a, b) => String(a.kode ?? '').localeCompare(String(b.kode ?? '')));
    const totalSks = mkUrut.reduce((s, mk) => s + Number(mk.sks ?? 0), 0);

    return (
        <LayoutPublik judul="Kurikulum & RPS" deskripsi="Struktur kurikulum OBE dan Rencana Pembelajaran Semester (RPS) Program Studi S1 Informatika">
            <section className="page-hero">
                <HeroArt art="dokumen" />
                <div className="container">
                    <div className="breadcrumb"><Link href="/">Beranda</Link> / Kurikulum &amp; RPS</div>
                    <h1>Kurikulum &amp; RPS</h1>
                    <p className="lead">Struktur kurikulum OBE S1 Informatika dan Rencana Pembelajaran Semester (RPS) setiap mata kuliah.</p>
                    <div className="row" style={{ marginTop: 20 }}>
                        <a className="btn btn-gold" href="#rps">Lihat RPS</a>
                        {kurikulum?.file && <a className="btn btn-ghost-light" href={`/storage/${kurikulum.file}`}>Unduh dokumen kurikulum (PDF)</a>}
                    </div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section className="stack" id="struktur">
                    <div>
                        <h2 style={{ fontSize: 26 }}>Struktur Kurikulum {kurikulum?.tahun ?? ''}</h2>
                        <p className="muted">{kurikulum?.deskripsi || 'Kurikulum berbasis Outcome-Based Education (OBE), mengacu pada KKNI level 6 dan rekomendasi ACM/IEEE.'}</p>
                    </div>
                    <div className="grid-auto-sm" style={{ gridTemplateColumns: 'repeat(auto-fill,minmax(min(100%,190px),1fr))', maxWidth: 840 }}>
                        <div className="stat"><div className="n">{mkUrut.length === 0 ? '–' : totalSks}</div><div className="l">Total SKS</div></div>
                        <div className="stat"><div className="n">8</div><div className="l">Semester (4 tahun)</div></div>
                        <div className="stat"><div className="n">{mkUrut.length === 0 ? '–' : mkUrut.length}</div><div className="l">Jumlah mata kuliah</div></div>
                    </div>
                    <div className="grid-4">
                        {mkUrut.length === 0 ? (
                            <Kosong judul="Belum ada data mata kuliah" pesan="Sebaran mata kuliah per semester akan tampil di sini setelah diisi melalui panel admin." ikon="dokumen" />
                        ) : (
                            Array.from({ length: 8 }, (_, idx) => {
                                const smt = idx + 1;
                                const daftar = mkUrut.filter((m) => Number(m.semester) === smt);
                                return (
                                    <div key={smt} className="card smt-card">
                                        <h3>Semester {smt}</h3>
                                        {daftar.length > 0 ? (
                                            <ul className="list-plain">
                                                {daftar.map((mk) => (
                                                    <li key={mk.kode}><span>{mk.nama}</span><span className="mono">{mk.sks ?? '–'} SKS</span></li>
                                                ))}
                                            </ul>
                                        ) : <p className="muted" style={{ fontSize: 14 }}>Belum ada mata kuliah.</p>}
                                    </div>
                                );
                            })
                        )}
                    </div>
                </section>
                <section id="rps">
                    <div className="section-head">
                        <h2 style={{ fontSize: 26 }}>Rencana Pembelajaran Semester (RPS)</h2>
                        <p className="muted">Unduh RPS terbaru untuk setiap mata kuliah.</p>
                    </div>
                    <div className="table-wrap">
                        <table className="data" style={{ minWidth: 720 }}>
                            <thead><tr><th scope="col">Kode</th><th scope="col">Mata kuliah</th><th scope="col">Semester</th><th scope="col">SKS</th><th scope="col">Dosen koordinator</th><th scope="col">RPS</th></tr></thead>
                            <tbody>
                                {mkUrut.length > 0 ? mkUrut.map((mk) => {
                                    const koor = mk.pengampu?.[0]?.dosen;
                                    return (
                                        <tr key={mk.kode}>
                                            <td>{mk.kode}</td><td>{mk.nama}</td><td>{mk.semester ?? '–'}</td><td>{mk.sks ?? '–'}</td>
                                            <td>{koor ? namaDosen(koor) : '–'}</td><td>–</td>
                                        </tr>
                                    );
                                }) : <Kosong judul="Belum ada data RPS" ikon="dokumen" kecil kolom={6} />}
                            </tbody>
                        </table>
                    </div>
                    <p className="note" style={{ marginTop: 16 }}>RPS diperbarui setiap awal semester oleh dosen koordinator mata kuliah.</p>
                </section>
            </div>
        </LayoutPublik>
    );
}
