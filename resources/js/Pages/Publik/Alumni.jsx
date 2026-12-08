// PB-24 & PB-25 · Halaman Alumni publik (padanan public/alumni.blade.php).
import { Link } from '@inertiajs/react';
import { gayaHeroFoto } from '../../Components/PageHero';
import Kosong from '../../Components/Kosong';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { gabung, inisial, potong, tanggalPanjang } from '../../lib/format';

export default function Alumni({
    tracer = null,
    cerita = [],
    kegiatanAlumni = [],
    lowongan = [],
    tracerAktif = false,
    urlTracer = '/alumni/tracer',
    urlJaringanAlumni = '/formulir/jaringan-alumni',
}) {
    const kegiatanUrut = [...kegiatanAlumni].sort((a, b) => String(b.tanggal ?? '').localeCompare(String(a.tanggal ?? '')));
    const lowonganUrut = [...lowongan].sort((a, b) => String(a.tutup ?? '').localeCompare(String(b.tutup ?? '')));

    return (
        <LayoutPublik judul="Alumni" deskripsi="Tracer study, kegiatan alumni, dan lowongan kerja">
            <section className="page-hero ph-foto" style={gayaHeroFoto('alumni')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">Beranda</Link> / Alumni</div>
                    <h1>Alumni Informatika</h1>
                    <p className="lead">Jejak lulusan, kegiatan ikatan alumni, peluang karier, dan hasil tracer study.</p>
                    <div className="row" style={{ marginTop: 20 }}>
                        {tracerAktif && <Link className="btn btn-gold" href={urlTracer}>Isi Tracer Study</Link>}
                        <Link className="btn btn-ghost-light" href={urlJaringanAlumni}>Gabung Jaringan Alumni</Link>
                    </div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section className="stack">
                    {!tracer ? (
                        <>
                            <h2 style={{ fontSize: 26 }}>Hasil Tracer Study</h2>
                            <Kosong judul="Hasil tracer study belum tersedia" pesan="Rekap tracer study akan tampil di sini setelah periode survei ditutup." ikon="dokumen" />
                        </>
                    ) : (
                        <>
                            <div>
                                <h2 style={{ fontSize: 26 }}>Hasil Tracer Study {tracer.periode ?? ''}</h2>
                                <p className="muted">Responden: {tracer.responden ?? '–'} lulusan{tracer.angkatan ? ` angkatan ${tracer.angkatan}` : ''}.</p>
                            </div>
                            <div className="grid-auto-sm">
                                <div className="stat" style={{ background: 'var(--surface)' }}><div className="n">{tracer.masa_tunggu !== null && tracer.masa_tunggu !== undefined ? `${tracer.masa_tunggu} bln` : '–'}</div><div className="l">Rata-rata masa tunggu kerja pertama</div></div>
                                <div className="stat" style={{ background: 'var(--surface)' }}><div className="n">{tracer.sesuai !== undefined ? `${tracer.sesuai}%` : '–'}</div><div className="l">Bekerja sesuai bidang informatika</div></div>
                                <div className="stat" style={{ background: 'var(--surface)' }}><div className="n">{tracer.bekerja !== undefined ? `${tracer.bekerja}%` : '–'}</div><div className="l">Bekerja / wirausaha / studi lanjut</div></div>
                                <div className="stat" style={{ background: 'var(--surface)' }}><div className="n">{tracer.kepuasan !== undefined ? `${tracer.kepuasan}/4` : '–'}</div><div className="l">Kepuasan pengguna lulusan</div></div>
                            </div>
                            <div className="grid-2">
                                {[['bidang', 'Status lulusan saat ini'], ['instansi', 'Jenis instansi tempat bekerja']].map(([kunci, judul]) => {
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
                                            ) : <Kosong judul="Belum ada data" ikon="dokumen" kecil />}
                                        </div>
                                    );
                                })}
                            </div>
                            {tracer.laporan && <a href={`/storage/${tracer.laporan}`} style={{ fontWeight: 700 }}>Unduh laporan tracer study lengkap (PDF)</a>}
                        </>
                    )}
                </section>

                <section>
                    <h2 style={{ fontSize: 26, marginBottom: 18 }}>Kegiatan Alumni</h2>
                    <div className="grid-4">
                        {kegiatanUrut.length > 0 ? kegiatanUrut.map((k, i) => (
                            <div key={i} className="card card-media">
                                {k.foto ? (
                                    <img src={`/storage/${k.foto}`} alt="" loading="lazy" style={{ width: '100%', height: 140, objectFit: 'cover' }} />
                                ) : <span className="ph" style={{ minHeight: 140 }}>[Foto kegiatan]</span>}
                                <div className="body">
                                    <span className="eyebrow" style={{ fontSize: 12 }}>{k.jenis}</span>
                                    <strong style={{ color: 'var(--ink)' }}>{k.judul}</strong>
                                    {k.deskripsi && <span style={{ fontSize: 14 }}>{potong(k.deskripsi, 100)}</span>}
                                    <span className="muted" style={{ fontSize: 13 }}>{gabung([tanggalPanjang(k.tanggal), k.lokasi])}</span>
                                </div>
                            </div>
                        )) : <Kosong judul="Belum ada kegiatan alumni" ikon="kalender" />}
                    </div>
                </section>

                <section>
                    <h2 style={{ fontSize: 26, marginBottom: 18 }}>Cerita Alumni</h2>
                    <div className="grid-3">
                        {cerita.length > 0 ? cerita.map((c, i) => (
                            <figure key={i} className="card" style={{ margin: 0 }}>
                                <blockquote style={{ margin: 0, fontSize: 16, color: 'var(--ink)' }}>“{c.testimoni}”</blockquote>
                                <figcaption className="row" style={{ flexWrap: 'nowrap' }}>
                                    <span className="avatar">{inisial(c.mahasiswa?.nama)}</span>
                                    <span className="stack" style={{ gap: 0 }}>
                                        <strong style={{ color: 'var(--ink)' }}>
                                            {c.mahasiswa?.nama}{c.mahasiswa?.angkatan ? `, angkatan ${c.mahasiswa.angkatan}` : ''}
                                        </strong>
                                        <span className="muted" style={{ fontSize: 14 }}>{gabung([c.jabatan, c.instansi], ' di ')}</span>
                                    </span>
                                </figcaption>
                            </figure>
                        )) : <Kosong judul="Belum ada cerita alumni" ikon="orang" />}
                    </div>
                </section>

                <section>
                    <h2 style={{ fontSize: 26, marginBottom: 18 }}>Lowongan Kerja &amp; Magang</h2>
                    {lowonganUrut.length > 0 ? (
                        <div className="card" style={{ paddingTop: 4, paddingBottom: 4 }}>
                            <ul className="list-plain">
                                {lowonganUrut.map((l, i) => (
                                    <li key={l.id ?? i} className="row-between" style={{ alignItems: 'center' }}>
                                        <span className="stack" style={{ gap: 2 }}>
                                            <strong style={{ color: 'var(--ink)' }}>{l.posisi}</strong>
                                            <span className="muted" style={{ fontSize: 14 }}>
                                                {gabung([l.perusahaan, l.lokasi, `Tutup ${tanggalPanjang(l.tutup)}`])}
                                            </span>
                                        </span>
                                        <span className="row">
                                            <span className="badge badge-outline">{l.jenis}</span>
                                            <a href={l.tautan} target="_blank" rel="noopener" style={{ fontWeight: 700, fontSize: 14 }}>
                                                Lamar<span className="sr-only"> {l.posisi} (tab baru)</span>
                                            </a>
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ) : <Kosong judul="Belum ada lowongan" ikon="inbox" />}
                </section>
            </div>
        </LayoutPublik>
    );
}
