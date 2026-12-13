// PB-24 & PB-25 · Halaman Alumni publik (padanan public/alumni.blade.php).
import { Link } from '@inertiajs/react';
import { gayaHeroFoto } from '../../Components/PageHero';
import Kosong from '../../Components/Kosong';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { gabung, inisial, potong, tanggalPanjang } from '../../lib/format';
import { useI18n } from '../../lib/i18n';

export default function Alumni({
    tracer = null,
    cerita = [],
    kegiatanAlumni = [],
    lowongan = [],
    tracerAktif = false,
    urlTracer = '/alumni/tracer',
    urlJaringanAlumni = '/formulir/jaringan-alumni',
    urlSurveiPengguna = '/alumni/survei-pengguna',
}) {
    const { t } = useI18n();
    const kegiatanUrut = [...kegiatanAlumni].sort((a, b) => String(b.tanggal ?? '').localeCompare(String(a.tanggal ?? '')));
    const lowonganUrut = [...lowongan].sort((a, b) => String(a.tutup ?? '').localeCompare(String(b.tutup ?? '')));

    return (
        <LayoutPublik judul={t('Alumni', 'Alumni')} deskripsi={t('Tracer study, kegiatan alumni, dan lowongan kerja', 'Tracer study, alumni events, and job opportunities')}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('alumni')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / Alumni</div>
                    <h1>{t('Alumni Informatika', 'Informatics Alumni')}</h1>
                    <p className="lead">{t('Jejak lulusan, kegiatan ikatan alumni, peluang karier, dan hasil tracer study.', 'Graduate tracks, alumni association events, career opportunities, and tracer study results.')}</p>
                    <div className="row" style={{ marginTop: 20 }}>
                        {tracerAktif && <Link className="btn btn-gold" href={urlTracer}>{t('Isi Tracer Study', 'Fill Tracer Study')}</Link>}
                        <Link className="btn btn-ghost-light" href={urlSurveiPengguna}>{t('Survei Pengguna Lulusan', 'Employer Survey')}</Link>
                        <Link className="btn btn-ghost-light" href={urlJaringanAlumni}>{t('Gabung Jaringan Alumni', 'Join Alumni Network')}</Link>
                    </div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section className="stack">
                    {!tracer ? (
                        <>
                            <h2 style={{ fontSize: 26 }}>{t('Hasil Tracer Study', 'Tracer Study Results')}</h2>
                            <Kosong judul={t('Hasil tracer study belum tersedia', 'Tracer study results not yet available')} pesan={t('Rekap tracer study akan tampil di sini setelah periode survei ditutup.', 'Tracer study summary will appear here after the survey period closes.')} ikon="dokumen" />
                        </>
                    ) : (
                        <>
                            <div>
                                <h2 style={{ fontSize: 26 }}>{t('Hasil Tracer Study', 'Tracer Study Results')} {tracer.periode ?? ''}</h2>
                                <p className="muted">{t('Responden', 'Respondents')}: {tracer.responden ?? '–'} {t('lulusan', 'graduates')}{tracer.angkatan ? ` ${t('angkatan', 'cohort')} ${tracer.angkatan}` : ''}.</p>
                            </div>
                            <div className="grid-auto-sm">
                                <div className="stat" style={{ background: 'var(--surface)' }}><div className="n">{tracer.masa_tunggu !== null && tracer.masa_tunggu !== undefined ? `${tracer.masa_tunggu} ${t('bln', 'mos')}` : '–'}</div><div className="l">{t('Rata-rata masa tunggu kerja pertama', 'Average time to first job')}</div></div>
                                <div className="stat" style={{ background: 'var(--surface)' }}><div className="n">{tracer.sesuai !== undefined ? `${tracer.sesuai}%` : '–'}</div><div className="l">{t('Bekerja sesuai bidang informatika', 'Employed in informatics field')}</div></div>
                                <div className="stat" style={{ background: 'var(--surface)' }}><div className="n">{tracer.bekerja !== undefined ? `${tracer.bekerja}%` : '–'}</div><div className="l">{t('Bekerja / wirausaha / studi lanjut', 'Employed / entrepreneur / further study')}</div></div>
                                <div className="stat" style={{ background: 'var(--surface)' }}><div className="n">{tracer.kepuasan !== null && tracer.kepuasan !== undefined ? `${tracer.kepuasan}/4` : '–'}</div><div className="l">{t('Kepuasan pengguna lulusan', 'Employer satisfaction')}</div></div>
                            </div>
                            <div className="grid-2">
                                {[['bidang', t('Status lulusan saat ini', 'Current graduate status')], ['instansi', t('Jenis instansi tempat bekerja', 'Employer organization types')]].map(([kunci, judul]) => {
                                    const entri = Object.entries(tracer[kunci] ?? {});
                                    return (
                                        <div key={kunci} className="card">
                                            <h3 style={{ fontSize: 17 }}>{judul}</h3>
                                            {entri.length > 0 ? (
                                                <ul className="list-plain">
                                                    {entri.map(([label, persen]) => (
                                                        <li key={label} className="row-between" style={{ alignItems: 'baseline' }}>
                                                            <span>{label}</span><span className="mono">{persen}%</span>
                                                        </li>
                                                    ))}
                                                </ul>
                                            ) : <Kosong judul={t('Belum ada data', 'No data yet')} ikon="dokumen" kecil />}
                                        </div>
                                    );
                                })}
                            </div>
                            {tracer.laporan && <a href={`/storage/${tracer.laporan}`} style={{ fontWeight: 700 }}>{t('Unduh laporan tracer study lengkap (PDF)', 'Download full tracer study report (PDF)')}</a>}
                        </>
                    )}
                </section>

                <section>
                    <h2 style={{ fontSize: 26, marginBottom: 18 }}>{t('Kegiatan Alumni', 'Alumni Events')}</h2>
                    <div className="grid-4">
                        {kegiatanUrut.length > 0 ? kegiatanUrut.map((k, i) => (
                            <div key={i} className="card card-media">
                                {k.foto ? (
                                    <img src={`/storage/${k.foto}`} alt="" loading="lazy" style={{ width: '100%', height: 140, objectFit: 'cover' }} />
                                ) : <span className="ph" style={{ minHeight: 140 }}>[{t('Foto kegiatan', 'Event photo')}]</span>}
                                <div className="body">
                                    <span className="eyebrow" style={{ fontSize: 12 }}>{k.jenis}</span>
                                    <strong style={{ color: 'var(--ink)' }}>{k.judul}</strong>
                                    {k.deskripsi && <span style={{ fontSize: 14 }}>{potong(k.deskripsi, 100)}</span>}
                                    <span className="muted" style={{ fontSize: 13 }}>{gabung([tanggalPanjang(k.tanggal), k.lokasi])}</span>
                                </div>
                            </div>
                        )) : <Kosong judul={t('Belum ada kegiatan alumni', 'No alumni events yet')} ikon="kalender" />}
                    </div>
                </section>

                <section>
                    <h2 style={{ fontSize: 26, marginBottom: 18 }}>{t('Cerita Alumni', 'Alumni Stories')}</h2>
                    <div className="grid-3">
                        {cerita.length > 0 ? cerita.map((c, i) => (
                            <figure key={i} className="card" style={{ margin: 0 }}>
                                <blockquote style={{ margin: 0, fontSize: 16, color: 'var(--ink)' }}>“{c.testimoni}”</blockquote>
                                <figcaption className="row" style={{ flexWrap: 'nowrap' }}>
                                    <span className="avatar">{inisial(c.mahasiswa?.nama)}</span>
                                    <span className="stack" style={{ gap: 0 }}>
                                        <strong style={{ color: 'var(--ink)' }}>
                                            {c.mahasiswa?.nama}{c.mahasiswa?.angkatan ? `, ${t('angkatan', 'cohort')} ${c.mahasiswa.angkatan}` : ''}
                                        </strong>
                                        <span className="muted" style={{ fontSize: 14 }}>{gabung([c.jabatan, c.instansi], t(' di ', ' at '))}</span>
                                    </span>
                                </figcaption>
                            </figure>
                        )) : <Kosong judul={t('Belum ada cerita alumni', 'No alumni stories yet')} ikon="orang" />}
                    </div>
                </section>

                <section>
                    <h2 style={{ fontSize: 26, marginBottom: 18 }}>{t('Lowongan Kerja & Magang', 'Jobs & Internships')}</h2>
                    {lowonganUrut.length > 0 ? (
                        <div className="card" style={{ paddingTop: 4, paddingBottom: 4 }}>
                            <ul className="list-plain">
                                {lowonganUrut.map((l, i) => (
                                    <li key={l.id ?? i} className="row-between" style={{ alignItems: 'center' }}>
                                        <span className="stack" style={{ gap: 2 }}>
                                            <strong style={{ color: 'var(--ink)' }}>{l.posisi}</strong>
                                            <span className="muted" style={{ fontSize: 14 }}>
                                                {gabung([l.perusahaan, l.lokasi, `${t('Tutup', 'Closes')} ${tanggalPanjang(l.tutup)}`])}
                                            </span>
                                        </span>
                                        <span className="row">
                                            <span className="badge badge-outline">{l.jenis}</span>
                                            <a href={l.tautan} target="_blank" rel="noopener" style={{ fontWeight: 700, fontSize: 14 }}>
                                                {t('Lamar', 'Apply')}<span className="sr-only"> {l.posisi} {t('(tab baru)', '(new tab)')}</span>
                                            </a>
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ) : <Kosong judul={t('Belum ada lowongan', 'No job openings yet')} ikon="inbox" />}
                </section>
            </div>
        </LayoutPublik>
    );
}
