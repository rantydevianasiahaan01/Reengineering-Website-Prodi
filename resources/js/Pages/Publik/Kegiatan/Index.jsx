// PB-20 & PB-22 · Halaman Kegiatan publik (padanan public/kegiatan.blade.php).
import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { gayaHeroFoto } from '../../../Components/PageHero';
import Kosong from '../../../Components/Kosong';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { gabung, hariTanggal, jam, slugify, tanggalPanjang } from '../../../lib/format';

export default function KegiatanIndex({ agenda = [], kegiatan = [], foto = [] }) {
    const [kategoriFilter, setKategoriFilter] = useState('semua');
    const agendaUrut = [...agenda].sort((a, b) => String(a.mulai ?? '').localeCompare(String(b.mulai ?? '')));
    const kegiatanUrut = [...kegiatan].sort((a, b) => String(b.mulai ?? '').localeCompare(String(a.mulai ?? '')));
    const kategoriUnik = [...new Set(kegiatanUrut.map((k) => k.kategori).filter(Boolean))];
    const kegiatanTampil = kategoriFilter === 'semua'
        ? kegiatanUrut
        : kegiatanUrut.filter((k) => slugify(k.kategori) === kategoriFilter);

    return (
        <LayoutPublik judul="Kegiatan & Agenda" deskripsi="Agenda dan dokumentasi kegiatan Program Studi S1 Informatika">
            <section className="page-hero ph-foto" style={gayaHeroFoto('kegiatan')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">Beranda</Link> / Kegiatan</div>
                    <h1>Kegiatan &amp; Agenda Prodi</h1>
                    <p className="lead">Seminar, kuliah tamu, workshop, kompetisi, pengabdian, dan kegiatan akademik lainnya.</p>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section>
                    <h2 style={{ fontSize: 26, marginBottom: 18 }}>Agenda Mendatang</h2>
                    <div className="stack" style={{ gap: 12 }}>
                        {agendaUrut.length > 0 ? agendaUrut.map((a) => {
                            const { hari, bulan } = hariTanggal(a.mulai);
                            const waktu = `${jam(a.mulai)}${a.selesai ? `–${jam(a.selesai)}` : ''}`;
                            return (
                                <div key={a.id} className="card agenda">
                                    <div className="date-block"><b>{hari}</b><span>{bulan}</span></div>
                                    <div className="info">
                                        <span className="eyebrow" style={{ fontSize: 12 }}>{a.kategori}</span>
                                        <strong style={{ color: 'var(--ink)', fontSize: 17 }}>{a.judul}</strong>
                                        <span className="muted" style={{ fontSize: 14 }}>
                                            {gabung([waktu, a.lokasi_tautan, a.pembicara ? `Pembicara: ${a.pembicara}` : null])}
                                        </span>
                                    </div>
                                    {a.buka_pendaftaran ? (
                                        <Link className="btn btn-dark btn-sm" href={`/kegiatan/${a.id}#daftar`}>Daftar<span className="sr-only"> {a.judul}</span></Link>
                                    ) : (
                                        <Link className="btn btn-outline btn-sm" href={`/kegiatan/${a.id}`}>Detail<span className="sr-only"> {a.judul}</span></Link>
                                    )}
                                </div>
                            );
                        }) : <Kosong judul="Belum ada agenda mendatang" ikon="kalender" kecil />}
                    </div>
                </section>

                <section>
                    <div className="row-between section-head">
                        <h2 style={{ fontSize: 26 }}>Kegiatan Terlaksana</h2>
                        {kegiatanUrut.length > 0 && (
                            <div className="chips" role="group" aria-label="Filter kategori kegiatan">
                                <button className="chip" type="button" aria-pressed={kategoriFilter === 'semua'} onClick={() => setKategoriFilter('semua')}>Semua</button>
                                {kategoriUnik.map((kat) => {
                                    const s = slugify(kat);
                                    return (
                                        <button key={s} className="chip" type="button" aria-pressed={kategoriFilter === s} onClick={() => setKategoriFilter(s)}>{kat}</button>
                                    );
                                })}
                            </div>
                        )}
                    </div>
                    <div className="grid-auto">
                        {kegiatanTampil.length > 0 ? kegiatanTampil.map((k) => (
                            <Link key={k.id} className="card card-media card-link" href={`/kegiatan/${k.id}`}>
                                {k.poster ? (
                                    <img src={`/storage/${k.poster}`} alt="" loading="lazy" style={{ width: '100%', height: 150, objectFit: 'cover' }} />
                                ) : (
                                    <span className="ph" style={{ minHeight: 150 }} aria-hidden="true" />
                                )}
                                <span className="body">
                                    <span className="eyebrow" style={{ fontSize: 12 }}>{k.kategori}</span>
                                    <strong style={{ color: 'var(--ink)' }}>{k.judul}</strong>
                                    <span className="muted" style={{ fontSize: 13 }}>
                                        {tanggalPanjang(k.mulai)}{k.jumlah_hadir ? ` · ${k.jumlah_hadir} peserta` : ''}
                                    </span>
                                </span>
                            </Link>
                        )) : <Kosong judul="Belum ada kegiatan" pesan="Kegiatan yang sudah terlaksana akan tampil di sini setelah diisi melalui panel admin." ikon="kalender" />}
                    </div>
                </section>

                <section>
                    <h2 style={{ fontSize: 26, marginBottom: 18 }}>Galeri Dokumentasi</h2>
                    <div className="grid-auto-sm">
                        {foto.length > 0 ? foto.map((f, i) => (
                            <figure key={i} style={{ margin: 0 }}>
                                <img src={`/storage/${f.file}`} alt={f.alt_text} loading="lazy" style={{ width: '100%', aspectRatio: '4/3', objectFit: 'cover', borderRadius: 8 }} />
                                {f.keterangan && <figcaption className="muted" style={{ fontSize: 13, marginTop: 4 }}>{f.keterangan}</figcaption>}
                            </figure>
                        )) : <Kosong judul="Belum ada foto dokumentasi" ikon="inbox" kecil />}
                    </div>
                </section>
            </div>
        </LayoutPublik>
    );
}
