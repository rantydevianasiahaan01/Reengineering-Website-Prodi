// PB-10 · Profil & Visi Misi publik (padanan public/profil.blade.php).
import { Link } from '@inertiajs/react';
import { gayaHeroFoto } from '../../Components/PageHero';
import Kosong from '../../Components/Kosong';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { baris, namaDosen, tahun, tanggalPanjang } from '../../lib/format';

const namaPejabat = (s) => (s.dosen ? namaDosen(s.dosen) : (s.tendik_nama || '–'));

export default function Profil({ profil = null, misi = [], sasaran = [], struktur = [], akreditasi = [] }) {
    const misiUrut = [...misi].sort((a, b) => (a.urutan ?? 0) - (b.urutan ?? 0));
    const strukturUrut = [...struktur].sort((a, b) => (a.urutan ?? 0) - (b.urutan ?? 0));
    const akreditasiUrut = [...akreditasi].sort((a, b) => String(b.berlaku_mulai ?? '').localeCompare(String(a.berlaku_mulai ?? '')));
    const akreditasiAktif = akreditasiUrut.find((a) => a.aktif);
    const kaprodi = strukturUrut.find((s) => String(s.jabatan ?? '').toLowerCase().includes('ketua'));
    const tujuanBaris = baris(profil?.tujuan);

    return (
        <LayoutPublik judul="Profil & Visi Misi" deskripsi="Sejarah, visi, misi, tujuan, struktur organisasi, dan akreditasi prodi">
            <section className="page-hero ph-foto" style={gayaHeroFoto('profil')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">Beranda</Link> / Profil</div>
                    <h1>Profil Program Studi</h1>
                    <p className="lead">Identitas, arah pengembangan, dan tata kelola Program Studi S1 Informatika Institut Teknologi Del.</p>
                    <nav className="anchor-nav" aria-label="Bagian halaman">
                        <a href="#sejarah">Sejarah</a><a href="#vmts">Visi &amp; Misi</a><a href="#tujuan">Tujuan &amp; Sasaran</a><a href="#struktur">Struktur Organisasi</a><a href="#akreditasi">Akreditasi</a>
                    </nav>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section id="sejarah" className="split">
                    <div className="stack">
                        <h2>Sejarah Singkat</h2>
                        {profil?.sejarah ? (
                            profil.sejarah.split(/\r?\n\s*\r?\n/).map((p, i) => <p key={i}>{p}</p>)
                        ) : (
                            <Kosong judul="Sejarah prodi belum diisi" ikon="dokumen" kecil />
                        )}
                        {profil?.sambutan_kaprodi && (
                            <div className="card" style={{ flexDirection: 'row', gap: 16, alignItems: 'flex-start' }}>
                                <span className="avatar" aria-hidden="true">KP</span>
                                <div>
                                    <strong style={{ color: 'var(--ink)' }}>Sambutan Ketua Program Studi</strong>
                                    <p style={{ fontSize: 15 }}>“{profil.sambutan_kaprodi}”</p>
                                    {kaprodi && <span className="muted" style={{ fontSize: 13 }}>{namaPejabat(kaprodi)}</span>}
                                </div>
                            </div>
                        )}
                    </div>
                    <div className="card">
                        <strong style={{ color: 'var(--ink)' }}>Tonggak penting</strong>
                        <ul className="list-plain">
                            {['Pendirian program studi', 'Akreditasi pertama', 'Pembukaan bidang peminatan baru', 'Akreditasi [peringkat]'].map((item, i) => (
                                <li key={i} style={{ display: 'flex', gap: 14 }}>
                                    <span className="mono" style={{ color: 'var(--accent)', width: 64, flex: 'none', fontSize: 13 }}>[20xx]</span>
                                    <span>{item}</span>
                                </li>
                            ))}
                        </ul>
                    </div>
                </section>

                <section id="vmts" className="stack">
                    <h2>Visi &amp; Misi</h2>
                    <div className="card">
                        <span className="eyebrow">Visi</span>
                        {profil?.visi ? (
                            <>
                                <p className="vision">“{profil.visi}”</p>
                                {profil.sk_visi && <span className="muted" style={{ fontSize: 13 }}>Ditetapkan melalui SK {profil.sk_visi}</span>}
                            </>
                        ) : <Kosong judul="Visi belum diisi" ikon="dokumen" kecil />}
                    </div>
                    <div className="card">
                        <span className="eyebrow">Misi</span>
                        {misiUrut.length > 0 ? (
                            <ol style={{ margin: 0, paddingLeft: 22, display: 'flex', flexDirection: 'column', gap: 10 }}>
                                {misiUrut.map((m, i) => <li key={i}>{m.teks}</li>)}
                            </ol>
                        ) : <Kosong judul="Misi belum diisi" ikon="dokumen" kecil />}
                    </div>
                </section>

                <section id="tujuan" className="split">
                    <div className="card">
                        <h2 style={{ fontSize: 24 }}>Tujuan</h2>
                        {tujuanBaris.length > 0 ? (
                            <ol style={{ margin: 0, paddingLeft: 22, display: 'flex', flexDirection: 'column', gap: 8 }}>
                                {tujuanBaris.map((t, i) => <li key={i}>{t}</li>)}
                            </ol>
                        ) : <Kosong judul="Tujuan belum diisi" ikon="dokumen" kecil />}
                    </div>
                    <div className="card">
                        <h2 style={{ fontSize: 24 }}>Sasaran &amp; Indikator</h2>
                        <div className="table-wrap" style={{ border: 'none' }}>
                            <table className="data" style={{ minWidth: 460 }}>
                                <thead><tr><th scope="col">Sasaran</th><th scope="col">Indikator</th><th scope="col">Target</th></tr></thead>
                                <tbody>
                                    {sasaran.length > 0 ? sasaran.map((s, i) => (
                                        <tr key={i}>
                                            <td><strong style={{ color: 'var(--ink)' }}>{s.sasaran}</strong></td>
                                            <td>{s.indikator}</td>
                                            <td><span className="mono">{s.target || '–'}</span></td>
                                        </tr>
                                    )) : <Kosong judul="Sasaran belum diisi" ikon="dokumen" kecil kolom={3} />}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <section id="struktur" className="stack">
                    <h2>Struktur Organisasi</h2>
                    <div className="card">
                        {strukturUrut.length === 0 ? (
                            <Kosong judul="Struktur organisasi belum diisi" ikon="orang" kecil />
                        ) : (
                            <div className="org">
                                {strukturUrut.slice(0, 2).map((s, idx) => (
                                    <div key={idx} style={{ display: 'contents' }}>
                                        <div className={`org-box ${idx === 0 ? 'org-top' : 'org-mid'}`}>
                                            <small>{s.jabatan}</small><strong>{namaPejabat(s)}</strong>
                                        </div>
                                        {(idx === 0 || strukturUrut.length > 2) && <div className="org-line" />}
                                    </div>
                                ))}
                                {strukturUrut.length > 2 && (
                                    <div className="grid-auto-sm" style={{ width: '100%' }}>
                                        {strukturUrut.slice(2).map((s, idx) => (
                                            <div key={idx} className="org-box org-sub">
                                                <small>{s.jabatan}</small><strong style={{ color: 'var(--ink)' }}>{namaPejabat(s)}</strong>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </div>
                        )}
                    </div>
                </section>

                <section id="akreditasi" className="split">
                    {akreditasiAktif ? (
                        <div className="note stack" style={{ gap: 8 }}>
                            <span className="eyebrow" style={{ color: '#8A4B00' }}>Akreditasi saat ini</span>
                            <span style={{ fontSize: 40, fontWeight: 800, color: 'var(--ink)' }}>{akreditasiAktif.peringkat}</span>
                            <span>Lembaga: {akreditasiAktif.lembaga}</span>
                            <span>SK: {akreditasiAktif.nomor_sk} · Berlaku s.d. {tanggalPanjang(akreditasiAktif.berlaku_sampai)}</span>
                            {akreditasiAktif.file_sertifikat && <a href={`/storage/${akreditasiAktif.file_sertifikat}`} style={{ fontWeight: 700 }}>Unduh sertifikat (PDF)</a>}
                        </div>
                    ) : (
                        <Kosong judul="Data akreditasi belum diisi" pesan="Peringkat akreditasi aktif akan tampil di sini." ikon="dokumen" />
                    )}
                    <div className="card">
                        <h2 style={{ fontSize: 22 }}>Riwayat Akreditasi</h2>
                        <div className="table-wrap" style={{ border: 'none' }}>
                            <table className="data" style={{ minWidth: 420 }}>
                                <thead><tr><th scope="col">Periode</th><th scope="col">Peringkat</th><th scope="col">Lembaga</th><th scope="col">Dokumen</th></tr></thead>
                                <tbody>
                                    {akreditasiUrut.length > 0 ? akreditasiUrut.map((a, i) => (
                                        <tr key={i}>
                                            <td>{tahun(a.berlaku_mulai) || '–'}–{tahun(a.berlaku_sampai) || '–'}</td>
                                            <td>{a.peringkat}</td>
                                            <td>{a.lembaga}</td>
                                            <td>{a.file_sertifikat ? <a href={`/storage/${a.file_sertifikat}`}>SK (PDF)</a> : '–'}</td>
                                        </tr>
                                    )) : <Kosong judul="Belum ada riwayat akreditasi" ikon="dokumen" kecil kolom={4} />}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
        </LayoutPublik>
    );
}
