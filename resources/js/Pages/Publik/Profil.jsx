// PB-10 · Profil & Visi Misi publik (padanan public/profil.blade.php).
import { Link } from '@inertiajs/react';
import { useLayoutEffect, useRef } from 'react';
import { gayaHeroFoto } from '../../Components/PageHero';
import Kosong from '../../Components/Kosong';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { kurangiGerak } from '../../lib/animasi';
import { baris, inisial, namaDosen, tahun, tanggalPanjang } from '../../lib/format';
import { useI18n } from '../../lib/i18n';

const namaPejabat = (s) => (s.dosen ? namaDosen(s.dosen) : (s.tendik_nama || '–'));

const POLA_SOROT = new RegExp(
    `(${[
        'MarTuhan,\\s*Marroha,\\s*Marbisuk',
        'SK\\s+(?:[A-Za-z]+\\s+){1,4}No\\.\\s*[A-Za-z0-9/.-]*[A-Za-z0-9/-]',
        'rekayasa perangkat lunak,\\s*kecerdasan buatan,\\s*dan keamanan siber',
        'akreditasi unggul(?:/baik)?',
        'nilai kebaruan dan manfaat nyata',
        'Politeknik Informatika Del\\s*\\(PI Del\\)',
        'Diploma IV\\s*\\(D4\\)\\s*Teknik Informatika',
        'Fakultas Informatika dan Teknik Elektro\\s*\\(FITE\\)',
    ].join('|')})`,
    'gi',
);

export function sorotTeks(teks) {
    const str = String(teks ?? '');
    if (!str) return str;
    const hasil = [];
    let last = 0;
    let key = 0;
    for (const m of str.matchAll(POLA_SOROT)) {
        if (m.index > last) hasil.push(str.slice(last, m.index));
        hasil.push(<mark key={key++} className="prf-hl">{m[0]}</mark>);
        last = m.index + m[0].length;
    }
    if (last === 0) return str;
    if (last < str.length) hasil.push(str.slice(last));
    return hasil;
}

export function parseSejarahParagraf(teks) {
    const str = String(teks ?? '').trim();
    const m = str.match(/^(\d{4}(?:\s*[–—-]\s*(?:\d{4}|[A-Za-z]+))?)\s*\(([^)]+)\)\s*[.:–—-]?\s*(.+)$/s);
    if (!m) return { tahun: null, judul: null, isi: str };
    return { tahun: m[1].trim(), judul: m[2].trim(), isi: m[3].trim() };
}

export function parseSambutan(teks, kaprodiNama = null, kaprodiJabatan = null) {
    const bersih = String(teks ?? '').trim().replace(/^[“"]\s*|\s*[”"]$/g, '').trim();
    if (!bersih) return { isi: '', nama: kaprodiNama, jabatan: kaprodiJabatan };

    const mJabatan = bersih.match(/^(.*?)\s+(\bKetua Program Studi[^\r\n]*)$/s);
    if (!mJabatan) return { isi: bersih, nama: kaprodiNama, jabatan: kaprodiJabatan };

    const sebelumJabatan = mJabatan[1].trim();
    const jabatan = mJabatan[2].trim();
    const mNama = sebelumJabatan.match(
        /^(.*(?:\r?\n|(?<!\b(?:Prof|Dr|Ir|Drs|Dra|H|Hj))[.!?]))(?:\s*[—–-]\s*|\s+)((?:(?:Prof|Dr|Ir|Drs|Dra|H|Hj)\.\s+)*[A-Z][A-Za-z'’-]+(?:\s+(?:[A-Z]\.|[A-Za-z'’-]+)){0,5}(?:,\s*[A-Za-z0-9.\s-]+)*)\s*$/,
    );

    if (!mNama || !mNama[1].trim()) {
        return { isi: sebelumJabatan || bersih, nama: kaprodiNama, jabatan };
    }
    return { isi: mNama[1].trim(), nama: mNama[2].trim(), jabatan };
}

export function parseButirBerjudul(teks) {
    const str = String(teks ?? '').trim();
    const m = str.match(/^([^.:—–-]{2,55}?)\s*(?:\.|:|—|–)\s+(.+)$/s);
    if (!m) return { judul: null, isi: str };
    return { judul: m[1].trim(), isi: m[2].trim() };
}

export function bangunTonggak(sejarahItems, akreditasiAktif, labelAkreditasi = 'Akreditasi') {
    const items = (sejarahItems ?? [])
        .filter((item) => item?.tahun && item?.judul)
        .map((item) => ({
            tahun: item.tahun,
            judul: item.judul,
            href: `#${item.id}`,
            sorot: false,
        }));

    if (akreditasiAktif?.peringkat && !items.some((item) => /akreditasi/i.test(item.judul))) {
        items.push({
            tahun: tahun(akreditasiAktif.berlaku_mulai) || 'Aktif',
            judul: `${labelAkreditasi} ${akreditasiAktif.peringkat}${akreditasiAktif.lembaga ? ` (${akreditasiAktif.lembaga})` : ''}`,
            href: '#akreditasi',
            sorot: true,
        });
    }

    return items;
}

// Inisial untuk mitra tanpa logo: abaikan tanda baca, mis. "BRIN (Badan ...)" -> "BB".
const inisialMitra = (nama) => inisial(String(nama ?? '').replace(/[^\p{L}\p{N}\s]/gu, ' '));

const KATEGORI_EN = {
    industri: 'Industry & Technology Partners',
    perguruan_tinggi: 'Universities & Academic Consortia',
    riset: 'Research & Cyber Security Institutions',
};

export default function Profil({ profil = null, misi = [], sasaran = [], struktur = [], akreditasi = [], mitra = [] }) {
    const { t, isEn } = useI18n();
    const wadahRef = useRef(null);
    const misiUrut = [...misi].sort((a, b) => (a.urutan ?? 0) - (b.urutan ?? 0));
    const strukturUrut = [...struktur].sort((a, b) => (a.urutan ?? 0) - (b.urutan ?? 0));
    const akreditasiUrut = [...akreditasi].sort((a, b) => String(b.berlaku_mulai ?? '').localeCompare(String(a.berlaku_mulai ?? '')));
    const akreditasiAktif = akreditasiUrut.find((a) => a.aktif);
    const kaprodi = strukturUrut.find((s) => String(s.jabatan ?? '').toLowerCase().includes('ketua'));
    const kaprodiNama = kaprodi ? namaPejabat(kaprodi) : null;
    const tujuanBaris = baris(profil?.tujuan);
    const sejarahParagraf = profil?.sejarah
        ? profil.sejarah.split(/\r?\n\s*\r?\n/).map((p) => p.trim()).filter(Boolean)
        : [];
    const sejarahItems = sejarahParagraf.map((p, i) => ({
        ...parseSejarahParagraf(p),
        id: `sejarah-item-${i}`,
    }));
    const tonggakItems = bangunTonggak(sejarahItems, akreditasiAktif, t('Akreditasi', 'Accreditation'));
    const sambutan = profil?.sambutan_kaprodi
        ? parseSambutan(profil.sambutan_kaprodi, kaprodiNama, kaprodi?.jabatan ?? null)
        : null;
    const sambutanParagraf = sambutan?.isi
        ? sambutan.isi.split(/\r?\n\s*\r?\n/).map((p) => p.trim()).filter(Boolean)
        : [];

    useLayoutEffect(() => {
        const wadah = wadahRef.current;
        if (!wadah || kurangiGerak() || !('IntersectionObserver' in window)) return () => {};
        wadah.classList.add('prf-js');
        const observer = new IntersectionObserver(
            (entri) => {
                const terlihat = entri
                    .filter((e) => e.isIntersecting)
                    .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
                terlihat.forEach((e, idx) => {
                    if (idx) e.target.style.setProperty('--prf-delay', `${Math.min(idx, 6) * 130}ms`);
                    e.target.classList.add('prf-terlihat');
                    observer.unobserve(e.target);
                });
            },
            { threshold: 0.05, rootMargin: '0px 0px -40px 0px' },
        );
        wadah.querySelectorAll('[data-prf-reveal]').forEach((el) => observer.observe(el));
        return () => {
            observer.disconnect();
            wadah.classList.remove('prf-js');
        };
    }, []);

    return (
        <LayoutPublik judul={t('Profil & Visi Misi', 'Profile & Vision Mission')} deskripsi={t('Sejarah, visi, misi, tujuan, struktur organisasi, dan akreditasi prodi', 'History, vision, mission, objectives, organization structure, and accreditation')}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('profil')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / {t('Profil', 'Profile')}</div>
                    <h1>{t('Profil Program Studi', 'Study Program Profile')}</h1>
                    <p className="lead">{t('Identitas, arah pengembangan, dan tata kelola Program Studi S1 Informatika Institut Teknologi Del.', 'Identity, strategic direction, and governance of the Bachelor of Informatics Program at Institut Teknologi Del.')}</p>
                    <nav className="anchor-nav" aria-label={t('Bagian halaman', 'Page sections')}>
                        <a href="#sejarah">{t('Sejarah', 'History')}</a><a href="#vmts">{t('Visi & Misi', 'Vision & Mission')}</a><a href="#tujuan">{t('Tujuan & Sasaran', 'Objectives & Targets')}</a><a href="#struktur">{t('Struktur Organisasi', 'Organization')}</a><a href="#akreditasi">{t('Akreditasi', 'Accreditation')}</a><a href="#mitra">{t('Mitra', 'Partners')}</a>
                    </nav>
                </div>
            </section>
            <div ref={wadahRef} className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section id="sejarah" className="split prf-sejarah-split">
                    <div className="stack">
                        <h2 className="prf-heading">{t('Sejarah Singkat', 'Brief History')}</h2>
                        {sejarahItems.length > 0 ? (
                            <div className="prf-sejarah-list">
                                {sejarahItems.map((item, i) => (
                                    <article key={i} id={item.id} className="prf-sejarah-item prf-reveal" data-prf-reveal>
                                        {(item.tahun || item.judul) && (
                                            <div className="prf-sejarah-head">
                                                {item.tahun && <span className="prf-sejarah-tahun">{item.tahun}</span>}
                                                {item.judul && <strong className="prf-sejarah-judul">{item.judul}</strong>}
                                            </div>
                                        )}
                                        <p className="prf-teks-rata">{sorotTeks(item.isi)}</p>
                                    </article>
                                ))}
                            </div>
                        ) : (
                            <Kosong judul={t('Sejarah prodi belum diisi', 'Program history not yet available')} ikon="dokumen" kecil />
                        )}
                        {sambutan && (
                            <figure className="card prf-sambutan">
                                <div className="prf-sambutan-head prf-reveal" data-prf-reveal>
                                    <span className="prf-sambutan-avatar" aria-hidden="true">KP</span>
                                    <div>
                                        <span className="prf-sambutan-badge">{t('Kata Sambutan', 'Welcome Remarks')}</span>
                                        <strong className="prf-sambutan-title">{t('Sambutan Ketua Program Studi', 'Head of Program Remarks')}</strong>
                                    </div>
                                </div>
                                <blockquote className="prf-sambutan-isi">
                                    {sambutanParagraf.map((p, i) => (
                                        <p key={i} className="prf-teks-rata prf-reveal" data-prf-reveal>
                                            {i === 0 ? '“' : ''}
                                            {sorotTeks(p)}
                                            {i === sambutanParagraf.length - 1 ? '”' : ''}
                                        </p>
                                    ))}
                                </blockquote>
                                {(sambutan.nama || sambutan.jabatan) && (
                                    <figcaption className="prf-sambutan-ttd prf-reveal" data-prf-reveal>
                                        {sambutan.nama && <span className="prf-sambutan-nama">{sambutan.nama}</span>}
                                        {sambutan.jabatan && <span className="prf-sambutan-jabatan">{sambutan.jabatan}</span>}
                                    </figcaption>
                                )}
                            </figure>
                        )}
                    </div>
                    <aside className="card prf-tonggak">
                        <div className="prf-tonggak-head">
                            <span className="prf-sambutan-badge">{t('Linimasa', 'Timeline')}</span>
                            <strong className="prf-tonggak-title">{t('Tonggak Penting', 'Key Milestones')}</strong>
                        </div>
                        {tonggakItems.length > 0 ? (
                            <ul className="prf-tonggak-list">
                                {tonggakItems.map((item, i) => (
                                    <li key={i} className={`prf-tonggak-item prf-reveal${item.sorot ? ' is-sorot' : ''}`} data-prf-reveal>
                                        <a className="prf-tonggak-link" href={item.href}>
                                            <span className="prf-tonggak-tahun">{item.tahun}</span>
                                            <span className="prf-tonggak-judul">{item.judul}</span>
                                        </a>
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <Kosong judul={t('Tonggak penting belum tersedia', 'Key milestones not yet available')} ikon="dokumen" kecil />
                        )}
                    </aside>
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
                            <ol className="prf-tujuan-list">
                                {misiUrut.map((m, i) => {
                                    const butir = parseButirBerjudul(m.teks);
                                    return (
                                        <li key={i} className="prf-tujuan-item prf-reveal" data-prf-reveal>
                                            <span className="prf-tujuan-no" aria-hidden="true">{i + 1}</span>
                                            <div className="prf-tujuan-body">
                                                {butir.judul && <strong className="prf-tujuan-judul">{butir.judul}</strong>}
                                                <p className="prf-teks-rata">{sorotTeks(butir.isi)}</p>
                                            </div>
                                        </li>
                                    );
                                })}
                            </ol>
                        ) : <Kosong judul={t('Misi belum diisi', 'Mission not yet set')} ikon="dokumen" kecil />}
                    </div>
                </section>

                <section id="tujuan" className="split">
                    <div className="card">
                        <h2 className="prf-heading" style={{ fontSize: 24 }}>{t('Tujuan', 'Objectives')}</h2>
                        {tujuanBaris.length > 0 ? (
                            <ol className="prf-tujuan-list">
                                {tujuanBaris.map((item, i) => {
                                    const butir = parseButirBerjudul(item);
                                    return (
                                        <li key={i} className="prf-tujuan-item prf-reveal" data-prf-reveal>
                                            <span className="prf-tujuan-no" aria-hidden="true">{i + 1}</span>
                                            <div className="prf-tujuan-body">
                                                {butir.judul && <strong className="prf-tujuan-judul">{butir.judul}</strong>}
                                                <p className="prf-teks-rata">{sorotTeks(butir.isi)}</p>
                                            </div>
                                        </li>
                                    );
                                })}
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
                                {(() => {
                                    const pimpinan = strukturUrut.filter((s) => (s.urutan ?? 0) <= 2);
                                    const kelompok = [];
                                    const seen = new Map();
                                    for (const s of strukturUrut.filter((x) => (x.urutan ?? 0) > 2)) {
                                        if (!seen.has(s.jabatan)) {
                                            const item = { jabatan: s.jabatan, anggota: [] };
                                            seen.set(s.jabatan, item);
                                            kelompok.push(item);
                                        }
                                        seen.get(s.jabatan).anggota.push(namaPejabat(s));
                                    }
                                    return (
                                        <>
                                            {pimpinan.map((s, idx) => (
                                                <div key={idx} style={{ display: 'contents' }}>
                                                    <div className={`org-box ${(s.urutan ?? 0) === 1 ? 'org-top' : 'org-mid'}`}>
                                                        <small>{s.jabatan}</small><strong>{namaPejabat(s)}</strong>
                                                    </div>
                                                    {(idx < pimpinan.length - 1 || kelompok.length > 0) && <div className="org-line" />}
                                                </div>
                                            ))}
                                            {kelompok.length > 0 && (
                                                <div className="grid-auto-sm" style={{ width: '100%' }}>
                                                    {kelompok.map((g, idx) => (
                                                        <div key={idx} className="org-box org-sub">
                                                            <small>{g.jabatan}</small>
                                                            {g.anggota.map((nama, i) => (
                                                                <strong key={i} style={{ color: 'var(--ink)', display: 'block', marginTop: i > 0 ? 4 : 2 }}>{nama}</strong>
                                                            ))}
                                                        </div>
                                                    ))}
                                                </div>
                                            )}
                                        </>
                                    );
                                })()}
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

                <section id="mitra" className="stack" aria-labelledby="judul-mitra">
                    <div className="stack" style={{ gap: 6 }}>
                        <span className="eyebrow">{t('Kerja sama', 'Partnerships')}</span>
                        <h2 id="judul-mitra" style={{ margin: 0 }}>{t('Mitra Program Studi', 'Study Program Partners')}</h2>
                        <p className="muted" style={{ margin: 0 }}>{t('Industri, perguruan tinggi, dan lembaga riset yang bekerja sama dengan Program Studi S1 Informatika IT Del.', 'Industry, universities, and research institutions partnering with the Informatics Study Program at IT Del.')}</p>
                    </div>
                    {mitra.length > 0 ? mitra.map((k) => (
                        <div key={k.kategori} className="stack" style={{ gap: 14 }}>
                            <h3 className="mitra-kategori">{isEn ? (KATEGORI_EN[k.kategori] ?? k.judul) : k.judul} <span className="muted">({k.mitra.length})</span></h3>
                            <ul className="mitra-grid">
                                {k.mitra.map((m) => (
                                    <li key={m.id} className="card mitra-kartu">
                                        <div className="mitra-kepala">
                                            {m.logo_url ? <img src={m.logo_url} alt="" className="mitra-logo" loading="lazy" /> : <span className="mitra-inisial" aria-hidden="true">{inisialMitra(m.nama)}</span>}
                                            <strong>{m.tautan ? <a href={m.tautan} target="_blank" rel="noopener noreferrer">{m.nama}<span className="sr-only"> ({t('membuka tab baru', 'opens in a new tab')})</span></a> : m.nama}</strong>
                                        </div>
                                        <p>{m.bentuk_kerja_sama}</p>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )) : <Kosong judul={t('Belum ada data mitra', 'No partners yet')} pesan={t('Daftar mitra kerja sama akan tampil di sini.', 'The list of partners will appear here.')} ikon="dokumen" />}
                    <p className="muted" style={{ margin: 0 }}>
                        {t('Tertarik bekerja sama?', 'Interested in partnering?')} <Link href="/formulir/kerja-sama" style={{ fontWeight: 700 }}>{t('Ajukan kerja sama →', 'Propose partnership →')}</Link>
                    </p>
                </section>
            </div>
        </LayoutPublik>
    );
}
