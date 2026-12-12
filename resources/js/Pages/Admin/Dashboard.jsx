// PB-26 · Dashboard kelengkapan data akreditasi & aktivitas terbaru (hanya untuk admin).
import { Link, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import Kosong from '../../Components/Kosong';
import LayoutAdmin from '../../Layouts/LayoutAdmin';
import { angka, tanggalPanjang, teksStatus } from '../../lib/format';

const WARNA_AKSI = {
    tambah: 'badge-ok',
    ubah: 'badge-info',
    terbit: 'badge-ok',
    hapus: 'badge-warn',
    login: 'badge-outline',
    logout: 'badge-outline',
};

/**
 * PB-27 · Pengingat akreditasi. Tampil mulai 6 bulan sebelum masa berlaku habis dan
 * tetap tampil (juga setelah lewat) sampai data akreditasi di menu Profil diperbarui.
 */
function PengingatAkreditasi({ daftar }) {
    if (!daftar.length) return null;
    return daftar.map((a) => {
        const lewat = a.sisa_hari < 0;
        const sisa = lewat
            ? `sudah berakhir ${angka(Math.abs(a.sisa_hari))} hari lalu`
            : a.sisa_hari === 0 ? 'berakhir hari ini' : `berakhir dalam ${angka(a.sisa_hari)} hari`;
        return (
            <section key={a.nomor_sk} className={`alert ${lewat ? 'alert-error' : 'alert-warn'}`} role="alert"
                style={{ display: 'flex', gap: 16, alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', margin: 0 }}>
                <span>
                    <strong>Pengingat akreditasi:</strong> akreditasi {a.lembaga} peringkat <strong>{a.peringkat}</strong> (SK {a.nomor_sk})
                    {' '}{sisa} — berlaku sampai <strong>{tanggalPanjang(a.berlaku_sampai)}</strong>. Segera siapkan reakreditasi.
                </span>
                <Link className="btn btn-sm" href={a.url}>Perbarui data akreditasi</Link>
            </section>
        );
    });
}

function DashboardNonAdmin() {
    const { auth, menu } = usePage().props;
    const item = Object.values(menu?.admin ?? {}).flat();

    return (
        <LayoutAdmin
            judul="Dashboard"
            subjudul={`Selamat datang, ${auth.user?.nama ?? ''} · Peran: ${auth.user?.peran_label ?? ''}`}
        >
            <section className="panel stack">
                <h2 style={{ margin: 0 }}>Menu Tersedia</h2>
                <p className="muted" style={{ fontSize: 14 }}>
                    Ringkasan kelengkapan data akreditasi dan log aktivitas hanya ditampilkan untuk Admin Prodi dan Super Admin.
                </p>
                <div className="grid-auto-sm">
                    {item.map((m) => (
                        <Link key={m.href} className="kpi" href={m.href}>
                            <span className="l">Modul</span>
                            <span className="n" style={{ fontSize: 18 }}>{m.label}</span>
                            <span className="more">Buka →</span>
                        </Link>
                    ))}
                </div>
            </section>
        </LayoutAdmin>
    );
}

export default function Dashboard({
    adalahAdmin = false,
    kpi = {},
    tindakan = [],
    kelengkapan = [],
    belumLengkap = [],
    totalBelumLengkap = 0,
    aktivitas = [],
    peran = [],
    urls = {},
    pengingatAkreditasi = [],
    jadwalPengingatAkreditasi = null,
}) {
    const { auth } = usePage().props;
    const [cari, setCari] = useState('');
    const [kategoriFilter, setKategoriFilter] = useState('Semua');

    const q = cari.trim().toLowerCase();

    const kelengkapanTampil = useMemo(() => (
        q ? kelengkapan.filter((k) => String(k.nama ?? '').toLowerCase().includes(q)) : kelengkapan
    ), [kelengkapan, q]);

    const belumLengkapTampil = useMemo(() => belumLengkap.filter((b) => {
        if (kategoriFilter !== 'Semua' && b.kategori !== kategoriFilter) return false;
        return !q || `${b.judul} ${b.keterangan} ${b.kategori}`.toLowerCase().includes(q);
    }), [belumLengkap, kategoriFilter, q]);

    const aktivitasTampil = useMemo(() => (
        q ? aktivitas.filter((a) => `${a.nama ?? ''} ${a.deskripsi ?? ''} ${a.modul ?? ''}`.toLowerCase().includes(q)) : aktivitas
    ), [aktivitas, q]);

    if (!adalahAdmin) {
        return <DashboardNonAdmin />;
    }

    const modulLengkap = kelengkapan.filter((k) => k.total > 0 && k.belum_lengkap === 0).length;

    return (
        <LayoutAdmin
            judul="Dashboard"
            subjudul={`Selamat datang, ${auth.user?.nama ?? ''} · Peran: ${auth.user?.peran_label ?? ''}`}
            aksi={
                <label style={{ minWidth: 'min(100%, 280px)' }}>
                    <span className="sr-only">Cari data</span>
                    <input
                        className="input"
                        type="search"
                        value={cari}
                        onChange={(e) => setCari(e.target.value)}
                        placeholder="Cari modul, dosen, aktivitas…"
                    />
                </label>
            }
        >
            <PengingatAkreditasi daftar={pengingatAkreditasi} />
            {pengingatAkreditasi.length === 0 && jadwalPengingatAkreditasi && (
                <section className="alert alert-ok" role="status" style={{ display: 'flex', gap: 16, alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', margin: 0 }}>
                    <span>
                        <strong>Jadwal pengingat akreditasi:</strong> Pengingat akreditasi {jadwalPengingatAkreditasi.lembaga} (SK {jadwalPengingatAkreditasi.nomor_sk}) terjadwal pada{' '}
                        <strong>{tanggalPanjang(jadwalPengingatAkreditasi.tanggal_pengingat)}</strong> (6 bulan sebelum masa berlaku {tanggalPanjang(jadwalPengingatAkreditasi.berlaku_sampai)}).
                    </span>
                    <Link className="btn btn-sm btn-outline" href={jadwalPengingatAkreditasi.url}>Lihat akreditasi</Link>
                </section>
            )}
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
                    <div className="row-between" style={{ marginBottom: 8 }}>
                        <h2 style={{ margin: 0 }}>Kelengkapan Data Akreditasi</h2>
                        {kelengkapan.length > 0 && (
                            <span className="muted" style={{ fontSize: 13 }}>{modulLengkap} / {kelengkapan.length} modul lengkap</span>
                        )}
                    </div>
                    {kelengkapanTampil.length === 0 ? (
                        <Kosong kecil ikon="cari" judul="Modul tidak ditemukan" pesan="Ubah kata kunci pencarian." />
                    ) : (
                        <ul className="list-plain">
                            {kelengkapanTampil.map((k) => {
                                const persen = Math.min(100, Math.max(0, Number(k.persen_lengkap ?? 0)));
                                const adaKurang = k.total > 0 && k.belum_lengkap > 0;
                                const lengkapSemua = k.total > 0 && k.belum_lengkap === 0;
                                return (
                                    <li key={k.kode} className="stack" style={{ gap: 6 }}>
                                        <div className="row-between" style={{ alignItems: 'center', gap: 8 }}>
                                            <span className="row" style={{ gap: 8, alignItems: 'center' }}>
                                                <Link href={k.url} style={{ fontSize: 14, fontWeight: 700 }}>{k.nama}</Link>
                                                {k.total === 0 ? (
                                                    <span className="badge badge-outline">Belum ada data</span>
                                                ) : adaKurang ? (
                                                    <span className="badge badge-warn">{k.belum_lengkap} belum lengkap</span>
                                                ) : (
                                                    <span className="badge badge-ok">Lengkap</span>
                                                )}
                                            </span>
                                            <span className="row" style={{ gap: 10, alignItems: 'baseline' }}>
                                                <span className="muted" style={{ fontSize: 12 }}>{k.lengkap}/{k.total}</span>
                                                <strong className="mono" style={{ color: 'var(--ink)' }}>
                                                    {k.total > 0 ? `${angka(persen)}%` : '–'}
                                                </strong>
                                            </span>
                                        </div>
                                        <div
                                            role="progressbar"
                                            aria-label={`Kelengkapan ${k.nama}`}
                                            aria-valuenow={Math.round(persen)}
                                            aria-valuemin={0}
                                            aria-valuemax={100}
                                            style={{ width: '100%', height: 7, borderRadius: 999, background: 'var(--line)', overflow: 'hidden' }}
                                        >
                                            <div style={{
                                                width: `${persen}%`,
                                                height: '100%',
                                                background: lengkapSemua ? 'var(--ok)' : 'var(--accent)',
                                            }} />
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </section>
            </div>

            <section className="panel stack">
                <div className="row-between" style={{ alignItems: 'center' }}>
                    <div>
                        <h2 style={{ margin: 0 }}>Data Belum Lengkap</h2>
                        <span className="muted" style={{ fontSize: 13 }}>
                            {totalBelumLengkap > 0
                                ? `${totalBelumLengkap} item perlu dilengkapi — klik untuk menuju halaman terkait.`
                                : 'Seluruh data pendukung akreditasi yang dipantau sudah lengkap.'}
                        </span>
                    </div>
                    <div className="chips" role="group" aria-label="Saring kategori data belum lengkap">
                        {['Semua', 'Dosen', 'Mahasiswa', 'Alumni'].map((kat) => (
                            <button
                                key={kat}
                                type="button"
                                className="chip"
                                style={{ minHeight: 34, padding: '0 12px', fontSize: 13 }}
                                aria-pressed={kategoriFilter === kat}
                                onClick={() => setKategoriFilter(kat)}
                            >
                                {kat}
                            </button>
                        ))}
                    </div>
                </div>
                {belumLengkapTampil.length === 0 ? (
                    <Kosong
                        kecil
                        ikon={q ? 'cari' : 'dokumen'}
                        judul={q ? 'Tidak ada data yang cocok' : 'Semua data pada kategori ini lengkap'}
                        pesan={q ? 'Ubah kata kunci pencarian.' : 'Data belum lengkap akan otomatis ditandai di sini.'}
                    />
                ) : (
                    <div className="table-wrap" style={{ border: 'none' }}>
                        <table className="data" style={{ minWidth: 640 }}>
                            <thead>
                                <tr>
                                    <th scope="col">Kategori</th>
                                    <th scope="col">Data</th>
                                    <th scope="col">Kekurangan</th>
                                    <th scope="col"><span className="sr-only">Aksi</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {belumLengkapTampil.map((item, i) => (
                                    <tr key={`${item.kode_modul}-${i}`}>
                                        <td><span className="badge badge-warn">{item.kategori}</span></td>
                                        <td><strong style={{ color: 'var(--ink)' }}>{item.judul}</strong></td>
                                        <td>{item.keterangan}</td>
                                        <td className="nowrap">
                                            <Link href={item.url} style={{ fontWeight: 700 }}>Lengkapi →</Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>

            <div className="split">
                <section className="panel">
                    <h2>Aktivitas Terbaru</h2>
                    {aktivitasTampil.length === 0 ? (
                        <Kosong kecil judul="Belum ada aktivitas" pesan="Perubahan data oleh admin dan dosen akan tercatat di sini." />
                    ) : (
                        <ul className="list-plain">
                            {aktivitasTampil.map((a, i) => (
                                <li key={a.id ?? i} className="row-between" style={{ alignItems: 'baseline', fontSize: 14 }}>
                                    <span className="row" style={{ gap: 8, alignItems: 'baseline' }}>
                                        {a.aksi && <span className={`badge ${WARNA_AKSI[a.aksi] ?? 'badge-outline'}`}>{teksStatus(a.aksi)}</span>}
                                        <span>
                                            {a.nama && <><strong style={{ color: 'var(--ink)' }}>{a.nama}</strong> · </>}
                                            {a.deskripsi}
                                        </span>
                                    </span>
                                    <span className="muted nowrap" title={a.waktu_teks}>{a.waktu_relatif}</span>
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
