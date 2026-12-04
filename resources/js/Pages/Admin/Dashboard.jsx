// Dashboard admin (padanan admin/dashboard.blade.php).
import { Link, usePage } from '@inertiajs/react';
import Kosong from '../../Components/Kosong';
import LayoutAdmin from '../../Layouts/LayoutAdmin';
import { angka } from '../../lib/format';

export default function Dashboard({ kpi = {}, tindakan = [], kelengkapan = [], aktivitas = [], peran = [], urls = {} }) {
    const { auth } = usePage().props;

    return (
        <LayoutAdmin
            judul="Dashboard"
            subjudul={`Selamat datang, ${auth.user?.nama ?? ''} · Peran: ${auth.user?.peran_label ?? ''}`}
            aksi={
                <label style={{ minWidth: 'min(100%, 280px)' }}>
                    <span className="sr-only">Cari data</span>
                    <input className="input" type="search" placeholder="Cari dosen, mahasiswa, kegiatan…" />
                </label>
            }
        >
            <div className="grid-auto-sm">
                <Link className="kpi" href={urls.dosen}><span className="l">Dosen tetap</span><span className="n">{kpi.dosen_tetap}</span><span className="more">Kelola →</span></Link>
                <Link className="kpi" href={urls.mahasiswa}><span className="l">Mahasiswa aktif</span><span className="n">{angka(kpi.mhs_aktif)}</span><span className="more">Kelola →</span></Link>
                <Link className="kpi" href={urls.riset}><span className="l">Penelitian tahun ini</span><span className="n">{kpi.penelitian}</span><span className="more">Kelola →</span></Link>
                <Link className="kpi" href={urls.riset}><span className="l">Publikasi tahun ini</span><span className="n">{kpi.publikasi}</span><span className="more">Kelola →</span></Link>
                <Link className="kpi" href={urls.kegiatan}><span className="l">Kegiatan bulan ini</span><span className="n">{kpi.kegiatan_bulan}</span><span className="more">Kelola →</span></Link>
                <Link className="kpi" href={urls.alumni}><span className="l">Alumni terdata</span><span className="n">{angka(kpi.alumni)}</span><span className="more">Kelola →</span></Link>
            </div>

            <div className="split">
                <section className="panel">
                    <h2>Perlu Tindakan</h2>
                    {tindakan.length === 0 ? (
                        <Kosong kecil judul="Tidak ada yang perlu ditindaklanjuti" pesan="Pengajuan, review, dan pengingat baru akan muncul di sini." />
                    ) : (
                        <ul className="list-plain">
                            {tindakan.map(([label, kelas, jumlah, teks, href], i) => (
                                <li key={i} className="row-between" style={{ alignItems: 'center', flexWrap: 'nowrap' }}>
                                    <span className="row" style={{ flexWrap: 'nowrap', gap: 10 }}>
                                        <span className={`badge ${kelas}`}>{label}</span>
                                        <span style={{ fontSize: 14 }}>{jumlah} {teks}</span>
                                    </span>
                                    <Link href={href} style={{ fontWeight: 700, fontSize: 14 }}>Buka</Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section className="panel">
                    <h2>Kelengkapan Data Akreditasi</h2>
                    <ul className="list-plain">
                        {kelengkapan.map((k, i) => (
                            <li key={i} className="row-between" style={{ alignItems: 'baseline' }}>
                                <span style={{ fontSize: 14 }}>{k.nama}</span>
                                {k.total > 0 ? (
                                    <strong className="mono" style={{ color: 'var(--ink)' }}>{angka(k.persen_lengkap)}%</strong>
                                ) : (
                                    <span className="muted" style={{ fontSize: 13 }}>Belum ada data</span>
                                )}
                            </li>
                        ))}
                    </ul>
                </section>
            </div>

            <div className="split">
                <section className="panel">
                    <h2>Aktivitas Terbaru</h2>
                    {aktivitas.length === 0 ? (
                        <Kosong kecil judul="Belum ada aktivitas" pesan="Perubahan data oleh admin dan dosen akan tercatat di sini." />
                    ) : (
                        <ul className="list-plain">
                            {aktivitas.map((a, i) => (
                                <li key={i} className="row-between" style={{ alignItems: 'baseline', fontSize: 14 }}>
                                    <span>
                                        {a.nama && <><strong style={{ color: 'var(--ink)' }}>{a.nama}</strong> · </>}
                                        {a.deskripsi}
                                    </span>
                                    <span className="muted nowrap">{a.waktu_relatif}</span>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section className="panel">
                    <h2>Aksi Cepat</h2>
                    <div className="grid-2" style={{ gridTemplateColumns: 'repeat(2,minmax(0,1fr))', gap: 10 }}>
                        <Link className="btn btn-dark" href={`${urls.dosen}#form`}>+ Tambah Dosen</Link>
                        <Link className="btn btn-dark" href={urls.mahasiswa}>Impor Mahasiswa</Link>
                        <Link className="btn btn-outline" href={`${urls.kegiatan}#form-keg`}>+ Kegiatan</Link>
                        <Link className="btn btn-outline" href={`${urls.riset}#form-riset`}>+ Penelitian</Link>
                        <Link className="btn btn-outline" href={urls.profil}>Profil Prodi</Link>
                        <Link className="btn btn-outline" href={`${urls.alumni}#form-tracer`}>Tracer Study</Link>
                    </div>
                    <h3 style={{ fontSize: 15, margin: '20px 0 8px' }}>Peran pengguna</h3>
                    <ul style={{ margin: 0, paddingLeft: 18, fontSize: 14 }}>
                        {peran.map((p, i) => (
                            <li key={i}><strong>{p.nama}</strong>{p.deskripsi ? ` — ${p.deskripsi}` : ''}</li>
                        ))}
                    </ul>
                </section>
            </div>
        </LayoutAdmin>
    );
}
