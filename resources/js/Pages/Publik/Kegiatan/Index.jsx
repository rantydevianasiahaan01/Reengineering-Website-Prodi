// PB-20 & PB-22 · Halaman Kegiatan publik (filter kategori, tampilan daftar/kalender, & ekspor).
import { Link } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { gayaHeroFoto } from '../../../Components/PageHero';
import Kosong from '../../../Components/Kosong';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { gabung, hariTanggal, jam, slugify, tanggalPanjang } from '../../../lib/format';
import { useI18n } from '../../../lib/i18n';

const HARI_ID = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const HARI_EN = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const BULAN_PANJANG_ID = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const BULAN_PANJANG_EN = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

function parseTanggalKegiatan(val) {
    if (!val) return null;
    const s = String(val).trim().replace(/([+-]\d{2})$/, '$1:00');
    const d = new Date(/^\d{4}-\d{2}-\d{2}$/.test(s) ? `${s}T00:00:00` : s.replace(' ', 'T'));
    return Number.isNaN(d.getTime()) ? null : d;
}

function kunciHari(d) {
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

function KalenderKegiatan({ acara, kategoriFilter, isEn, t }) {
    const sekarang = new Date();
    const pilihBulanAwal = () => {
        const ref = acara.find((a) => {
            const d = parseTanggalKegiatan(a.selesai ?? a.mulai);
            return d && d >= sekarang;
        }) ?? acara[0];
        const d = parseTanggalKegiatan(ref?.mulai) ?? sekarang;
        return { tahun: d.getFullYear(), bulan: d.getMonth() };
    };

    const [periode, setPeriode] = useState(pilihBulanAwal);
    useEffect(() => {
        setPeriode(pilihBulanAwal());
    }, [kategoriFilter]);

    const { tahun, bulan } = periode;
    const awalBulan = new Date(tahun, bulan, 1);
    const akhirBulan = new Date(tahun, bulan + 1, 0);
    const offsetAwal = (awalBulan.getDay() + 6) % 7; // Senin = 0
    const jumlahHari = akhirBulan.getDate();

    const acaraPerHari = useMemo(() => {
        const peta = new Map();
        for (const a of acara) {
            const m = parseTanggalKegiatan(a.mulai);
            if (!m) continue;
            const s = parseTanggalKegiatan(a.selesai) ?? m;
            const cur = new Date(Math.max(new Date(m.getFullYear(), m.getMonth(), m.getDate()).getTime(), awalBulan.getTime()));
            const batas = new Date(Math.min(new Date(s.getFullYear(), s.getMonth(), s.getDate()).getTime(), akhirBulan.getTime()));
            while (cur <= batas) {
                const k = kunciHari(cur);
                if (!peta.has(k)) peta.set(k, []);
                peta.get(k).push(a);
                cur.setDate(cur.getDate() + 1);
            }
        }
        return peta;
    }, [acara, tahun, bulan]);

    const acaraBulanIni = useMemo(() => {
        return acara.filter((a) => {
            const m = parseTanggalKegiatan(a.mulai);
            const s = parseTanggalKegiatan(a.selesai) ?? m;
            if (!m) return false;
            const startDay = new Date(m.getFullYear(), m.getMonth(), m.getDate());
            const endDay = new Date(s.getFullYear(), s.getMonth(), s.getDate());
            return endDay >= awalBulan && startDay <= akhirBulan;
        });
    }, [acara, tahun, bulan]);

    const sel = [];
    for (let i = 0; i < offsetAwal; i += 1) sel.push(null);
    for (let h = 1; h <= jumlahHari; h += 1) sel.push(new Date(tahun, bulan, h));
    while (sel.length % 7 !== 0) sel.push(null);

    const geserBulan = (delta) => {
        const d = new Date(tahun, bulan + delta, 1);
        setPeriode({ tahun: d.getFullYear(), bulan: d.getMonth() });
    };

    const namaBulan = (isEn ? BULAN_PANJANG_EN : BULAN_PANJANG_ID)[bulan];
    const namaHari = isEn ? HARI_EN : HARI_ID;
    const kunciHariIni = kunciHari(sekarang);

    return (
        <section className="stack" style={{ gap: 20 }} aria-label={t('Kalender kegiatan', 'Events calendar')}>
            <div className="row-between keg-cal-head">
                <h2 style={{ fontSize: 24, margin: 0 }}>{namaBulan} {tahun}</h2>
                <div className="row" style={{ gap: 8 }}>
                    <button className="btn btn-outline btn-sm" type="button" onClick={() => geserBulan(-1)} aria-label={t('Bulan sebelumnya', 'Previous month')}>‹</button>
                    <button className="btn btn-outline btn-sm" type="button" onClick={() => setPeriode({ tahun: sekarang.getFullYear(), bulan: sekarang.getMonth() })}>{t('Bulan ini', 'This month')}</button>
                    <button className="btn btn-outline btn-sm" type="button" onClick={() => geserBulan(1)} aria-label={t('Bulan berikutnya', 'Next month')}>›</button>
                </div>
            </div>

            <div className="keg-cal-wrap">
                <div className="keg-cal-grid" role="grid" aria-label={`${namaBulan} ${tahun}`}>
                    {namaHari.map((h) => (
                        <div key={h} className="keg-cal-dow" role="columnheader">{h}</div>
                    ))}
                    {sel.map((tgl, idx) => {
                        if (!tgl) {
                            return <div key={`kosong-${idx}`} className="keg-cal-cell keg-cal-empty" aria-hidden="true" />;
                        }
                        const k = kunciHari(tgl);
                        const daftar = acaraPerHari.get(k) ?? [];
                        const hariIni = k === kunciHariIni;
                        return (
                            <div key={k} className={`keg-cal-cell${hariIni ? ' is-today' : ''}`} role="gridcell">
                                <span className="keg-cal-num">{tgl.getDate()}</span>
                                <div className="keg-cal-items">
                                    {daftar.map((ev) => (
                                        <Link key={ev.id} className="keg-cal-item" href={`/kegiatan/${ev.id}`} title={ev.judul}>
                                            <span className="keg-cal-time">{jam(ev.mulai)}</span> {ev.judul}
                                        </Link>
                                    ))}
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>

            <div className="stack" style={{ gap: 10 }}>
                <h3 style={{ fontSize: 18, margin: 0 }}>{t(`Daftar kegiatan pada ${namaBulan} ${tahun}`, `Events in ${namaBulan} ${tahun}`)}</h3>
                {acaraBulanIni.length > 0 ? acaraBulanIni.map((a) => (
                    <div key={a.id} className="card agenda">
                        <div className="date-block"><b>{hariTanggal(a.mulai).hari}</b><span>{hariTanggal(a.mulai).bulan}</span></div>
                        <div className="info">
                            <span className="eyebrow" style={{ fontSize: 12 }}>{a.kategori}</span>
                            <strong style={{ color: 'var(--ink)', fontSize: 16 }}>{a.judul}</strong>
                            <span className="muted" style={{ fontSize: 14 }}>{gabung([tanggalPanjang(a.mulai), jam(a.mulai), a.lokasi_tautan])}</span>
                        </div>
                        <Link className="btn btn-outline btn-sm" href={`/kegiatan/${a.id}`}>{t('Detail', 'Details')}</Link>
                    </div>
                )) : <Kosong judul={t('Tidak ada kegiatan pada bulan ini', 'No events this month')} ikon="kalender" kecil />}
            </div>
        </section>
    );
}

export default function KegiatanIndex({ agenda = [], kegiatan = [], foto = [], kategoriPilihan = [], urlEkspor = '/kegiatan/ekspor', urlSertifikat = '/kegiatan/sertifikat' }) {
    const { isEn, t } = useI18n();
    const [kategoriFilter, setKategoriFilter] = useState('semua');
    const [tampilan, setTampilan] = useState('daftar');
    const [fotoAktif, setFotoAktif] = useState(null);

    useEffect(() => {
        if (!fotoAktif) return undefined;
        const esc = (e) => { if (e.key === 'Escape') setFotoAktif(null); };
        document.addEventListener('keydown', esc);
        return () => document.removeEventListener('keydown', esc);
    }, [fotoAktif]);

    const agendaUrut = [...agenda].sort((a, b) => String(a.mulai ?? '').localeCompare(String(b.mulai ?? '')));
    const kegiatanUrut = [...kegiatan].sort((a, b) => String(b.mulai ?? '').localeCompare(String(a.mulai ?? '')));
    const semuaUrut = [...agendaUrut, ...kegiatanUrut];

    const kategoriUnik = [...new Set([
        ...kategoriPilihan,
        ...semuaUrut.map((k) => k.kategori),
    ].filter(Boolean))];

    const cocokKategori = (k) => kategoriFilter === 'semua' || slugify(k.kategori) === kategoriFilter || slugify(k.kategori_kode) === kategoriFilter;
    const agendaTampil = agendaUrut.filter(cocokKategori);
    const kegiatanTampil = kegiatanUrut.filter(cocokKategori);
    const semuaTampil = semuaUrut.filter(cocokKategori);

    const formatEkspor = tampilan === 'kalender' ? 'ics' : 'csv';
    const eksporHref = `${urlEkspor}?format=${formatEkspor}${kategoriFilter !== 'semua' ? `&kategori=${encodeURIComponent(kategoriFilter)}` : ''}`;

    return (
        <LayoutPublik judul={t('Kegiatan & Agenda', 'Events & Agenda')} deskripsi={t('Agenda dan dokumentasi kegiatan Program Studi S1 Informatika', 'Event agenda and documentation of the Informatics Study Program')}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('kegiatan')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / {t('Kegiatan', 'Events')}</div>
                    <h1>{t('Kegiatan & Agenda Prodi', 'Program Events & Agenda')}</h1>
                    <p className="lead">{t('Seminar, kuliah tamu, workshop, kompetisi, pengabdian, dan kegiatan akademik lainnya.', 'Seminars, guest lectures, workshops, competitions, community service, and other academic events.')}</p>
                    <div className="row" style={{ marginTop: 20 }}>
                        <Link className="btn btn-ghost-light" href={urlSertifikat}>{t('Unduh E-Sertifikat', 'Download E-Certificate')}</Link>
                    </div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 36, paddingTop: 32, paddingBottom: 56 }}>
                <div className="keg-toolbar">
                    <div className="chips" role="group" aria-label={t('Filter kategori kegiatan', 'Filter event category')}>
                        <button className="chip" type="button" aria-pressed={kategoriFilter === 'semua'} onClick={() => setKategoriFilter('semua')}>{t('Semua', 'All')}</button>
                        {kategoriUnik.map((kat) => {
                            const s = slugify(kat);
                            return (
                                <button key={s} className="chip" type="button" aria-pressed={kategoriFilter === s} onClick={() => setKategoriFilter(s)}>{kat}</button>
                            );
                        })}
                    </div>
                    <div className="row" style={{ gap: 8 }}>
                        <div className="chips" role="group" aria-label={t('Pilih tampilan', 'Select view')}>
                            <button className="chip" type="button" aria-pressed={tampilan === 'daftar'} onClick={() => setTampilan('daftar')}>{t('Daftar', 'List')}</button>
                            <button className="chip" type="button" aria-pressed={tampilan === 'kalender'} onClick={() => setTampilan('kalender')}>{t('Kalender', 'Calendar')}</button>
                        </div>
                        <a className="btn btn-outline btn-sm" href={eksporHref} download>{t('Ekspor', 'Export')}</a>
                    </div>
                </div>

                {tampilan === 'kalender' ? (
                    <KalenderKegiatan acara={semuaTampil} kategoriFilter={kategoriFilter} isEn={isEn} t={t} />
                ) : (
                    <>
                        <section>
                            <h2 style={{ fontSize: 26, marginBottom: 18 }}>{t('Agenda Mendatang', 'Upcoming Agenda')}</h2>
                            <div className="stack" style={{ gap: 12 }}>
                                {agendaTampil.length > 0 ? agendaTampil.map((a) => {
                                    const { hari, bulan } = hariTanggal(a.mulai);
                                    const waktu = `${jam(a.mulai)}${a.selesai ? `–${jam(a.selesai)}` : ''}`;
                                    return (
                                        <div key={a.id} className="card agenda">
                                            <div className="date-block"><b>{hari}</b><span>{bulan}</span></div>
                                            <div className="info">
                                                <span className="eyebrow" style={{ fontSize: 12 }}>{a.kategori}</span>
                                                <strong style={{ color: 'var(--ink)', fontSize: 17 }}>{a.judul}</strong>
                                                <span className="muted" style={{ fontSize: 14 }}>
                                                    {gabung([waktu, a.lokasi_tautan, a.pembicara ? `${t('Pembicara', 'Speaker')}: ${a.pembicara}` : null])}
                                                </span>
                                            </div>
                                            {a.buka_pendaftaran ? (
                                                <Link className="btn btn-dark btn-sm" href={`/kegiatan/${a.id}#daftar`}>{t('Daftar', 'Register')}<span className="sr-only"> {a.judul}</span></Link>
                                            ) : (
                                                <Link className="btn btn-outline btn-sm" href={`/kegiatan/${a.id}`}>{t('Detail', 'Details')}<span className="sr-only"> {a.judul}</span></Link>
                                            )}
                                        </div>
                                    );
                                }) : <Kosong judul={t('Belum ada agenda mendatang', 'No upcoming agenda')} ikon="kalender" kecil />}
                            </div>
                        </section>

                        <section>
                            <div className="row-between section-head">
                                <h2 style={{ fontSize: 26 }}>{t('Kegiatan Terlaksana', 'Past Events')}</h2>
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
                                                {tanggalPanjang(k.mulai)}{k.jumlah_hadir ? ` · ${k.jumlah_hadir} ${t('peserta', 'participants')}` : ''}
                                            </span>
                                        </span>
                                    </Link>
                                )) : <Kosong judul={t('Belum ada kegiatan', 'No events yet')} pesan={t('Kegiatan yang sudah terlaksana akan tampil di sini setelah diisi melalui panel admin.', 'Completed events will appear here once published from the admin panel.')} ikon="kalender" />}
                            </div>
                        </section>
                    </>
                )}

                <section>
                    <h2 style={{ fontSize: 26, marginBottom: 18 }}>{t('Galeri Dokumentasi', 'Documentation Gallery')}</h2>
                    <div className="grid-auto-sm">
                        {foto.length > 0 ? foto.map((f, i) => (
                            <figure key={i} style={{ margin: 0 }}>
                                <button
                                    type="button"
                                    onClick={() => setFotoAktif(f)}
                                    aria-label={t(`Perbesar foto: ${f.alt_text}`, `Enlarge photo: ${f.alt_text}`)}
                                    style={{ display: 'block', width: '100%', padding: 0, border: 0, background: 'transparent', cursor: 'zoom-in' }}
                                >
                                    <img src={`/storage/${f.file}`} alt={f.alt_text} loading="lazy" style={{ width: '100%', aspectRatio: '4/3', objectFit: 'cover', borderRadius: 8 }} />
                                </button>
                                {f.keterangan && <figcaption className="muted" style={{ fontSize: 13, marginTop: 4 }}>{f.keterangan}</figcaption>}
                            </figure>
                        )) : <Kosong judul={t('Belum ada foto dokumentasi', 'No documentation photos yet')} ikon="inbox" kecil />}
                    </div>
                </section>
            </div>
            {fotoAktif && (
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-label={fotoAktif.alt_text}
                    onClick={() => setFotoAktif(null)}
                    style={{
                        position: 'fixed', inset: 0, zIndex: 1000,
                        background: 'rgba(15, 23, 42, 0.85)',
                        display: 'flex', alignItems: 'center', justifyContent: 'center', padding: 24,
                    }}
                >
                    <div
                        className="card stack"
                        onClick={(e) => e.stopPropagation()}
                        style={{ maxWidth: 880, width: '100%', maxHeight: '90vh', overflow: 'auto', padding: 20, background: '#fff' }}
                    >
                        <div className="row-between">
                            <strong style={{ color: 'var(--ink)' }}>{fotoAktif.keterangan || fotoAktif.alt_text}</strong>
                            <button className="btn btn-outline btn-sm" type="button" onClick={() => setFotoAktif(null)}>Tutup</button>
                        </div>
                        <img
                            src={`/storage/${fotoAktif.file}`}
                            alt={fotoAktif.alt_text}
                            style={{ width: '100%', maxHeight: '72vh', objectFit: 'contain', borderRadius: 6 }}
                        />
                    </div>
                </div>
            )}
        </LayoutPublik>
    );
}
