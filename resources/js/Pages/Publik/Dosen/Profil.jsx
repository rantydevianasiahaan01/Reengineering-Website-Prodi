// PB-07 · Profil detail dosen (versi React). Data dari PublikController::dosenProfil().
import { Link } from '@inertiajs/react';
import Kosong from '../../../Components/Kosong';
import Tabs from '../../../Components/Tabs';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { angka, gabung, rupiah, tahun, tanggal, tanggalPanjang } from '../../../lib/format';

const POLA_PERIODE = /^(?:\d{4}|(?:Jan|Feb|Mar|Apr|Mei|Jun|Jul|Agu|Sep|Okt|Nov|Des)\s+\d{4})/i;

export function parseBiografi(teks) {
    const blokList = String(teks ?? '')
        .split(/\r?\n\s*\r?\n/)
        .map((b) => b.trim())
        .filter(Boolean);

    return blokList.map((blok) => {
        const barisList = blok.split(/\r?\n/).map((l) => l.trim()).filter(Boolean);
        const adaBullet = barisList.some((l) => /^[•\-*]\s+/.test(l));
        if (!adaBullet) {
            return { tipe: 'paragraf', teks: barisList.join(' ') };
        }

        let judul = null;
        let mulai = 0;
        if (!/^[•\-*]\s+/.test(barisList[0])) {
            judul = barisList[0].replace(/:\s*$/, '').trim();
            mulai = 1;
        }

        const items = barisList.slice(mulai).map((l) => {
            const bersih = l.replace(/^[•\-*]\s+/, '').trim();
            const m = bersih.match(/^([^:]{2,45}):\s+(.+)$/);
            if (!m) {
                return { jenis: 'polos', label: null, teks: bersih };
            }
            const label = m[1].trim();
            return {
                jenis: POLA_PERIODE.test(label) ? 'periode' : 'label',
                label,
                teks: m[2].trim(),
            };
        });

        return { tipe: 'daftar', judul, items };
    });
}

/** Kartu berjudul berisi daftar; tampil "kosong" bila datanya belum ada. */
function Daftar({ judul, data, kosong, ikon = 'dokumen', ukuran = 20, render }) {
    return (
        <div className="card">
            <h2 style={{ fontSize: ukuran }}>{judul}</h2>
            {data.length ? <ul className="list-plain">{data.map((x, i) => <li key={i}>{render(x)}</li>)}</ul> : <Kosong judul={kosong} ikon={ikon} kecil />}
        </div>
    );
}

/** PB-31 · Kartu metrik SINTA & Scopus (hasil pembaruan terakhir oleh admin). */
function Metrik({ metrik }) {
    const sinta = metrik?.sinta ?? { skor: 0, skor_3_tahun: 0, diperbarui_pada: null };
    const scopus = metrik?.scopus ?? { h_index: 0, dokumen: 0, sitasi: 0, diperbarui_pada: null };
    const kotak = (n, l) => <div className="stat" style={{ padding: '10px 12px' }}><div className="n" style={{ fontSize: 22 }}>{n ?? 0}</div><div className="l">{l}</div></div>;
    return (
        <section aria-labelledby="judul-metrik" className="stack" style={{ gap: 8 }}>
            <h2 id="judul-metrik" style={{ fontSize: 16, margin: 0 }}>Metrik Riset</h2>
            <div className="grid-2" style={{ gridTemplateColumns: 'repeat(2,minmax(0,1fr))', gap: 8 }}>
                {kotak(angka(sinta.skor ?? 0), 'Skor SINTA')}{kotak(angka(sinta.skor_3_tahun ?? 0), 'SINTA 3 tahun')}
            </div>
            <span className="muted" style={{ fontSize: 12 }}>
                {sinta.diperbarui_pada ? `SINTA diperbarui ${tanggalPanjang(sinta.diperbarui_pada)}` : 'SINTA belum disinkronkan'}
            </span>
            <div className="grid-3" style={{ gridTemplateColumns: 'repeat(3,minmax(0,1fr))', gap: 8 }}>
                {kotak(scopus.h_index ?? 0, 'h-index Scopus')}{kotak(angka(scopus.dokumen ?? 0), 'Dokumen')}{kotak(angka(scopus.sitasi ?? 0), 'Sitasi')}
            </div>
            <span className="muted" style={{ fontSize: 12 }}>
                {scopus.diperbarui_pada ? `Scopus diperbarui ${tanggalPanjang(scopus.diperbarui_pada)}` : 'Scopus belum disinkronkan'}
            </span>
        </section>
    );
}

export default function DosenProfil({ dosen, info, tautan, metrik = null, urlDaftar }) {
    const ink = { color: 'var(--ink)' };
    const blokBiografi = dosen.biografi ? parseBiografi(dosen.biografi) : [];
    const keahlianTags = String(dosen.bidang_keahlian ?? '')
        .split(',')
        .map((s) => s.trim())
        .filter(Boolean);
    const tabs = [
        {
            kunci: 'bio', judul: 'Biodata & Pendidikan', isi: (
                <>
                    <div className="card">
                        <h2 style={{ fontSize: 22 }}>Ringkasan</h2>
                        {blokBiografi.length > 0 ? (
                            <div className="dsn-bio-stack">
                                {blokBiografi.map((blok, i) => (
                                    blok.tipe === 'paragraf' ? (
                                        <p key={i} className="dsn-bio-paragraf">{blok.teks}</p>
                                    ) : (
                                        <div key={i} className="dsn-bio-grup">
                                            {blok.judul && <strong className="dsn-bio-grup-judul">{blok.judul}</strong>}
                                            <ul className="dsn-bio-list">
                                                {blok.items.map((item, idx) => (
                                                    <li key={idx} className={`dsn-bio-item${item.jenis === 'periode' ? ' has-periode' : ''}`}>
                                                        {item.jenis === 'periode' ? (
                                                            <>
                                                                <span className="dsn-bio-periode">{item.label}</span>
                                                                <span>{item.teks}</span>
                                                            </>
                                                        ) : item.jenis === 'label' ? (
                                                            <>
                                                                <span className="dsn-bio-dot" aria-hidden="true" />
                                                                <span><strong className="dsn-bio-label">{item.label}:</strong> {item.teks}</span>
                                                            </>
                                                        ) : (
                                                            <>
                                                                <span className="dsn-bio-dot" aria-hidden="true" />
                                                                <span>{item.teks}</span>
                                                            </>
                                                        )}
                                                    </li>
                                                ))}
                                            </ul>
                                        </div>
                                    )
                                ))}
                            </div>
                        ) : (
                            <Kosong judul="Biografi belum diisi" ikon="dokumen" kecil />
                        )}
                        {keahlianTags.length > 0 && (
                            <div className="dsn-keahlian">
                                <strong className="dsn-keahlian-judul">Bidang keahlian</strong>
                                <div className="dsn-keahlian-tags">
                                    {keahlianTags.map((tag, i) => (
                                        <span key={i} className="dsn-keahlian-tag">{tag}</span>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                    <Daftar judul="Riwayat Pendidikan" ukuran={22} data={dosen.pendidikan} kosong="Riwayat pendidikan belum diisi"
                        render={(p) => <div className="dsn-edu"><strong>{p.jenjang}</strong><span><strong style={ink}>{p.prodi || '–'}</strong><br />{gabung([p.perguruan_tinggi, p.tahun_lulus])}</span></div>} />
                    <Daftar judul="Riwayat Jabatan Fungsional" ukuran={22} data={dosen.riwayatJafung} kosong="Riwayat jabatan belum diisi"
                        render={(j) => <><strong style={ink}>{j.jabatan}</strong><br /><span className="muted" style={{ fontSize: 15 }}>TMT {tanggal(j.tmt)}</span></>} />
                </>
            ),
        },
        {
            kunci: 'ajar', judul: 'Pengajaran', isi: (
                <Daftar judul="Mata Kuliah yang Diampu" data={dosen.pengampu} kosong="Belum ada data pengajaran" ikon="kalender"
                    render={(a) => <div className="row-between" style={{ alignItems: 'baseline' }}><span><span className="mono" style={{ color: 'var(--accent)' }}>{a.kode}</span> · <strong style={ink}>{a.nama}</strong></span><span className="muted">{a.sks > 0 ? `${a.sks} SKS · ` : ''}{a.semester}</span></div>} />
            ),
        },
        {
            kunci: 'riset', judul: 'Penelitian', isi: (
                <Daftar judul="Penelitian" data={dosen.penelitian} kosong="Belum ada data penelitian"
                    render={(r) => <><span className="mono muted" style={{ fontSize: 12 }}>{gabung([tahun(r.mulai), r.skema || r.sumber_dana, r.dana ? rupiah(r.dana) : null])}</span><br /><strong style={ink}>{r.judul}</strong></>} />
            ),
        },
        {
            kunci: 'pub', judul: 'Publikasi', isi: (
                <Daftar judul="Publikasi" data={dosen.publikasi} kosong="Belum ada data publikasi"
                    render={(p) => <><span className="badge badge-dark">{p.indeks || p.jenis}</span><br /><strong style={ink}>{p.judul}</strong><br /><span className="muted" style={{ fontSize: 14 }}>{gabung([p.nama_forum, p.volume_hal, p.tahun], ', ')}</span>{p.doi && <> · <a href={`https://doi.org/${p.doi}`} target="_blank" rel="noopener">DOI<span className="sr-only"> (membuka tab baru)</span></a></>}</>} />
            ),
        },
        {
            // PB-33 · buku karya dosen
            kunci: 'buku', judul: 'Buku', isi: (
                <Daftar judul="Buku" data={dosen.buku ?? []} kosong="Belum ada data buku" ikon="dokumen"
                    render={(b) => <><span className="mono muted" style={{ fontSize: 12 }}>{gabung([b.tahun, b.isbn ? `ISBN ${b.isbn}` : null])}</span><br /><strong style={ink}>{b.judul}</strong><br /><span className="muted" style={{ fontSize: 14 }}>{b.penerbit}</span>{b.tautan && <> · <a href={b.tautan} target="_blank" rel="noopener">Tautan<span className="sr-only"> buku {b.judul} (membuka tab baru)</span></a></>}</>} />
            ),
        },
        {
            kunci: 'pkm', judul: 'Pengabdian', isi: (
                <Daftar judul="Pengabdian kepada Masyarakat" data={dosen.pkm} kosong="Belum ada data pengabdian"
                    render={(k) => <><strong style={ink}>{k.judul}</strong><br /><span className="muted" style={{ fontSize: 14 }}>{gabung([k.lokasi, tahun(k.tanggal), k.mitra ? `Mitra: ${k.mitra}` : null])}</span></>} />
            ),
        },
        {
            kunci: 'hki', judul: 'HKI & Penghargaan', isi: (
                <Daftar judul="HKI & Penghargaan" data={dosen.hki} kosong="Belum ada data HKI"
                    render={(h) => <div style={{ display: 'flex', gap: 12, flexWrap: 'wrap' }}><strong style={{ color: 'var(--accent)', width: 110, flex: 'none', fontSize: 13 }}>{h.jenis}</strong><span>{h.judul}{h.nomor && ` · No. ${h.nomor}`}</span></div>} />
            ),
        },
    ];

    return (
        <LayoutPublik judul={dosen.nama} deskripsi="Profil, pendidikan, pengajaran, penelitian, dan publikasi dosen">
            <div className="container section">
                <div className="breadcrumb muted" style={{ marginBottom: 16 }}><Link href={urlDaftar}>Dosen</Link> / {dosen.nama}</div>
                <div className="split split-side">
                    <aside className="card dsn-side" style={{ gap: 14 }}>
                        <span className="dsn-foto dsn-foto-lg" role="img" aria-label={`Foto ${dosen.nama}`}>{dosen.foto_url && <img src={dosen.foto_url} alt="" />}<b>{dosen.inisial}</b></span>
                        <div>
                            <h1 style={{ fontSize: 28, lineHeight: 1.2, marginBottom: 6 }}>{dosen.nama_lengkap}</h1>
                            <span className="muted" style={{ fontSize: 17, lineHeight: 1.5 }}>{gabung([dosen.jabatan_fungsional, dosen.jabatan_struktural, dosen.kk_nama ? `KK ${dosen.kk_nama}` : null])}</span>
                        </div>
                        <Metrik metrik={metrik} />
                        <dl className="kv">{info.map(([k, v, mono]) => <div key={k} style={{ display: 'contents' }}><dt>{k}</dt><dd className={mono ? 'mono' : undefined}>{v}</dd></div>)}</dl>
                        {tautan.length > 0 && (
                            <div className="grid-2" style={{ gridTemplateColumns: 'repeat(2,minmax(0,1fr))', gap: 8 }}>
                                {tautan.map(([label, href]) => <a key={label} className="btn btn-outline btn-sm" href={href} target="_blank" rel="noopener">{label}<span className="sr-only"> (membuka tab baru)</span></a>)}
                            </div>
                        )}
                    </aside>
                    <div className="stack"><Tabs id="dosen" label="Rekam jejak dosen" tabs={tabs} /></div>
                </div>
            </div>
        </LayoutPublik>
    );
}
