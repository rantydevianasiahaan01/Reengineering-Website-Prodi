// PB-10 · Profil & Visi Misi publik (padanan public/profil.blade.php).
import { Link } from '@inertiajs/react';
import { gayaHeroFoto } from '../../Components/PageHero';
import Kosong from '../../Components/Kosong';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { baris, namaDosen, tahun, tanggalPanjang } from '../../lib/format';
import { useI18n } from '../../lib/i18n';

const namaPejabat = (s) => (s.dosen ? namaDosen(s.dosen) : (s.tendik_nama || '–'));

export default function Profil({ profil = null, misi = [], sasaran = [], struktur = [], akreditasi = [] }) {
    const { t } = useI18n();
    const misiUrut = [...misi].sort((a, b) => (a.urutan ?? 0) - (b.urutan ?? 0));
    const strukturUrut = [...struktur].sort((a, b) => (a.urutan ?? 0) - (b.urutan ?? 0));
    const akreditasiUrut = [...akreditasi].sort((a, b) => String(b.berlaku_mulai ?? '').localeCompare(String(a.berlaku_mulai ?? '')));
    const akreditasiAktif = akreditasiUrut.find((a) => a.aktif);
    const kaprodi = strukturUrut.find((s) => String(s.jabatan ?? '').toLowerCase().includes('ketua'));
    const tujuanBaris = baris(profil?.tujuan);

    return (
        <LayoutPublik judul={t('Profil & Visi Misi', 'Profile & Vision Mission')} deskripsi={t('Sejarah, visi, misi, tujuan, struktur organisasi, dan akreditasi prodi', 'History, vision, mission, objectives, organization structure, and accreditation')}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('profil')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / {t('Profil', 'Profile')}</div>
                    <h1>{t('Profil Program Studi', 'Study Program Profile')}</h1>
                    <p className="lead">{t('Identitas, arah pengembangan, dan tata kelola Program Studi S1 Informatika Institut Teknologi Del.', 'Identity, strategic direction, and governance of the Bachelor of Informatics Program at Institut Teknologi Del.')}</p>
                    <nav className="anchor-nav" aria-label={t('Bagian halaman', 'Page sections')}>
                        <a href="#sejarah">{t('Sejarah', 'History')}</a><a href="#vmts">{t('Visi & Misi', 'Vision & Mission')}</a><a href="#tujuan">{t('Tujuan & Sasaran', 'Objectives & Targets')}</a><a href="#struktur">{t('Struktur Organisasi', 'Organization')}</a><a href="#akreditasi">{t('Akreditasi', 'Accreditation')}</a>
                    </nav>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section id="sejarah" className="split">
                    <div className="stack">
                        <h2>{t('Sejarah Singkat', 'Brief History')}</h2>
                        {profil?.sejarah ? (
                            profil.sejarah.split(/\r?\n\s*\r?\n/).map((p, i) => <p key={i}>{p}</p>)
                        ) : (
                            <Kosong judul={t('Sejarah prodi belum diisi', 'Program history not yet available')} ikon="dokumen" kecil />
                        )}
                        {profil?.sambutan_kaprodi && (
                            <div className="card" style={{ flexDirection: 'row', gap: 16, alignItems: 'flex-start' }}>
                                <span className="avatar" aria-hidden="true">KP</span>
                                <div>
                                    <strong style={{ color: 'var(--ink)' }}>{t('Sambutan Ketua Program Studi', 'Head of Program Remarks')}</strong>
                                    <p style={{ fontSize: 15 }}>“{profil.sambutan_kaprodi}”</p>
                                    {kaprodi && <span className="muted" style={{ fontSize: 13 }}>{namaPejabat(kaprodi)}</span>}
                                </div>
                            </div>
                        )}
                    </div>
                    <div className="card">
                        <strong style={{ color: 'var(--ink)' }}>{t('Tonggak penting', 'Key milestones')}</strong>
                        <ul className="list-plain">
                            {[t('Pendirian program studi', 'Establishment of study program'), t('Akreditasi pertama', 'First accreditation'), t('Pembukaan bidang peminatan baru', 'Launch of new specialization tracks'), t('Akreditasi [peringkat]', 'Accreditation [rank]')].map((item, i) => (
                                <li key={i} style={{ display: 'flex', gap: 14 }}>
                                    <span className="mono" style={{ color: 'var(--accent)', width: 64, flex: 'none', fontSize: 13 }}>[20xx]</span>
                                    <span>{item}</span>
                                </li>
                            ))}
                        </ul>
                    </div>
                </section>

                <section id="vmts" className="stack">
                    <h2>{t('Visi & Misi', 'Vision & Mission')}</h2>
                    <div className="card">
                        <span className="eyebrow">{t('Visi', 'Vision')}</span>
                        {profil?.visi ? (
                            <>
                                <p className="vision">“{profil.visi}”</p>
                                {profil.sk_visi && <span className="muted" style={{ fontSize: 13 }}>{t('Ditetapkan melalui SK', 'Established by Decree')} {profil.sk_visi}</span>}
                                {profil.sk_visi_url && (
                                    <div style={{ marginTop: 8 }}>
                                        <a href={`/storage/${profil.sk_visi_url}`} target="_blank" rel="noopener noreferrer" style={{ fontWeight: 700 }}>
                                            {t('Unduh SK VMTS (PDF)', 'Download VMTS Decree (PDF)')}
                                        </a>
                                    </div>
                                )}
                            </>
                        ) : <Kosong judul={t('Visi belum diisi', 'Vision not yet set')} ikon="dokumen" kecil />}
                    </div>
                    <div className="card">
                        <span className="eyebrow">{t('Misi', 'Mission')}</span>
                        {misiUrut.length > 0 ? (
                            <ol style={{ margin: 0, paddingLeft: 22, display: 'flex', flexDirection: 'column', gap: 10 }}>
                                {misiUrut.map((m, i) => <li key={i}>{m.teks}</li>)}
                            </ol>
                        ) : <Kosong judul={t('Misi belum diisi', 'Mission not yet set')} ikon="dokumen" kecil />}
                    </div>
                </section>

                <section id="tujuan" className="split">
                    <div className="card">
                        <h2 style={{ fontSize: 24 }}>{t('Tujuan', 'Objectives')}</h2>
                        {tujuanBaris.length > 0 ? (
                            <ol style={{ margin: 0, paddingLeft: 22, display: 'flex', flexDirection: 'column', gap: 8 }}>
                                {tujuanBaris.map((item, i) => <li key={i}>{item}</li>)}
                            </ol>
                        ) : <Kosong judul={t('Tujuan belum diisi', 'Objectives not yet set')} ikon="dokumen" kecil />}
                    </div>
                    <div className="card">
                        <h2 style={{ fontSize: 24 }}>{t('Sasaran & Indikator', 'Targets & Indicators')}</h2>
                        <div className="table-wrap" style={{ border: 'none' }}>
                            <table className="data" style={{ minWidth: 460 }}>
                                <thead><tr><th scope="col">{t('Sasaran', 'Goal')}</th><th scope="col">{t('Indikator', 'Indicator')}</th><th scope="col">{t('Target', 'Target')}</th></tr></thead>
                                <tbody>
                                    {sasaran.length > 0 ? sasaran.map((s, i) => (
                                        <tr key={i}>
                                            <td><strong style={{ color: 'var(--ink)' }}>{s.sasaran}</strong></td>
                                            <td>{s.indikator}</td>
                                            <td><span className="mono">{s.target || '–'}</span></td>
                                        </tr>
                                    )) : <Kosong judul={t('Sasaran belum diisi', 'Targets not yet set')} ikon="dokumen" kecil kolom={3} />}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <section id="struktur" className="stack">
                    <h2>{t('Struktur Organisasi', 'Organization Structure')}</h2>
                    <div className="card">
                        {strukturUrut.length === 0 ? (
                            <Kosong judul={t('Struktur organisasi belum diisi', 'Organization structure not yet set')} ikon="orang" kecil />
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
                            <span className="eyebrow" style={{ color: '#8A4B00' }}>{t('Akreditasi saat ini', 'Current accreditation')}</span>
                            <span style={{ fontSize: 40, fontWeight: 800, color: 'var(--ink)' }}>{akreditasiAktif.peringkat}</span>
                            <span>{t('Lembaga', 'Agency')}: {akreditasiAktif.lembaga}</span>
                            <span>{t('SK', 'Decree')}: {akreditasiAktif.nomor_sk} · {t('Berlaku s.d.', 'Valid until')} {tanggalPanjang(akreditasiAktif.berlaku_sampai)}</span>
                            {akreditasiAktif.file_sertifikat && <a href={`/storage/${akreditasiAktif.file_sertifikat}`} style={{ fontWeight: 700 }}>{t('Unduh sertifikat (PDF)', 'Download certificate (PDF)')}</a>}
                        </div>
                    ) : (
                        <Kosong judul={t('Data akreditasi belum diisi', 'Accreditation data not yet set')} pesan={t('Peringkat akreditasi aktif akan tampil di sini.', 'Active accreditation rank will appear here.')} ikon="dokumen" />
                    )}
                    <div className="card">
                        <h2 style={{ fontSize: 22 }}>{t('Riwayat Akreditasi', 'Accreditation History')}</h2>
                        <div className="table-wrap" style={{ border: 'none' }}>
                            <table className="data" style={{ minWidth: 420 }}>
                                <thead><tr><th scope="col">{t('Periode', 'Period')}</th><th scope="col">{t('Peringkat', 'Rank')}</th><th scope="col">{t('Lembaga', 'Agency')}</th><th scope="col">{t('Dokumen', 'Document')}</th></tr></thead>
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
