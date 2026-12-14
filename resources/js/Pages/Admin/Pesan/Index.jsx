// REQ-FU-149..152 · Kelola Pesan Masuk dari halaman Kontak (Admin Prodi & Super Admin).
import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Kosong from '../../../Components/Kosong';
import Pager from '../../../Components/Pager';
import TombolHapus from '../../../Components/TombolHapus';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import { potong, tanggalJam } from '../../../lib/format';

const BADGE_STATUS = {
    baru: ['Baru', 'badge-warn'],
    dibaca: ['Dibaca', 'badge-info'],
    selesai: ['Selesai', 'badge-ok'],
};

function StatusBadge({ status }) {
    const [label, kelas] = BADGE_STATUS[status] ?? [status ?? '–', 'badge-outline'];
    return <span className={`badge ${kelas}`}>{label}</span>;
}

export default function PesanIndex({
    pesan = [],
    detail = null,
    kpi = {},
    paginasi = null,
    filter = {},
    statusPilihan = {},
    url = {},
}) {
    const [q, setQ] = useState(filter.q ?? '');
    const [status, setStatus] = useState(filter.status ?? '');
    const [prosesStatus, setProsesStatus] = useState(false);

    useEffect(() => {
        setQ(filter.q ?? '');
        setStatus(filter.status ?? '');
    }, [filter.q, filter.status]);

    const adaFilter = Boolean(filter.q || filter.status);

    function navigasi(ubah = {}) {
        const dasar = {
            q: filter.q ?? '',
            status: filter.status ?? '',
            halaman: paginasi?.halaman > 1 ? paginasi.halaman : '',
            lihat: detail?.id ?? '',
            ...ubah,
        };
        const params = Object.fromEntries(Object.entries(dasar).filter(([, v]) => v !== '' && v !== null && v !== undefined));
        router.get(url.index, params, { preserveState: true, preserveScroll: true });
    }

    function cariSubmit(e) {
        e.preventDefault();
        navigasi({ q, status, halaman: '', lihat: '' });
    }

    function ubahStatusPesan(id, statusBaru) {
        setProsesStatus(true);
        router.post(
            `/admin/pesan/${id}/status`,
            {
                status: statusBaru,
                q: filter.q ?? '',
                filter_status: filter.status ?? '',
                halaman: paginasi?.halaman ?? 1,
            },
            {
                preserveScroll: true,
                onFinish: () => setProsesStatus(false),
            }
        );
    }

    return (
        <LayoutAdmin
            judul="Pesan Masuk"
            subjudul="Kelola pertanyaan dan pesan pengunjung yang dikirim melalui halaman Kontak"
            aksi={
                detail ? (
                    <button
                        className="btn btn-outline"
                        type="button"
                        onClick={() => navigasi({ lihat: '' })}
                    >
                        ← Kembali ke Daftar Pesan
                    </button>
                ) : (
                    <a className="btn btn-outline" href={url.publik} target="_blank" rel="noopener">
                        Lihat halaman kontak<span className="sr-only"> (membuka tab baru)</span>
                    </a>
                )
            }
        >
            <div className="grid-auto-sm">
                <div className="stat"><div className="n">{kpi.total ?? 0}</div><div className="l">Total pesan</div></div>
                <div className="stat"><div className="n">{kpi.baru ?? 0}</div><div className="l">Baru</div></div>
                <div className="stat"><div className="n">{kpi.dibaca ?? 0}</div><div className="l">Dibaca</div></div>
                <div className="stat"><div className="n">{kpi.selesai ?? 0}</div><div className="l">Selesai</div></div>
            </div>

            {detail && (
                <section className="panel stack" id="rincian-pesan" aria-labelledby="judul-rincian-pesan">
                    <div className="row-between" style={{ gap: 12, flexWrap: 'wrap' }}>
                        <div>
                            <h2 id="judul-rincian-pesan" style={{ margin: 0 }}>{detail.subjek}</h2>
                            <span className="muted" style={{ fontSize: 13 }}>
                                Dari <strong>{detail.nama}</strong> ({' '}
                                <a href={`mailto:${detail.email}`}>{detail.email}</a>) · Diterima {tanggalJam(detail.created_at)}
                            </span>
                        </div>
                        <StatusBadge status={detail.status} />
                    </div>

                    <div
                        style={{
                            padding: 16,
                            borderRadius: 12,
                            background: 'var(--info-bg, #f6f8fc)',
                            whiteSpace: 'pre-wrap',
                            lineHeight: 1.6,
                            fontSize: 15,
                        }}
                    >
                        {detail.pesan}
                    </div>

                    <div className="row-between" style={{ gap: 12, flexWrap: 'wrap' }}>
                        <div className="muted" style={{ fontSize: 13 }}>
                            {detail.dibaca_pada
                                ? `Terakhir ditangani ${tanggalJam(detail.updated_at)}${detail.penangan ? ` oleh ${detail.penangan}` : ''}`
                                : 'Pesan belum ditandai dibaca'}
                        </div>
                        <div className="row" style={{ gap: 10 }}>
                            <button
                                type="button"
                                className="btn btn-outline btn-sm"
                                disabled={prosesStatus || detail.status === 'dibaca'}
                                onClick={() => ubahStatusPesan(detail.id, 'dibaca')}
                            >
                                Tandai Dibaca
                            </button>
                            <button
                                type="button"
                                className="btn btn-sm"
                                disabled={prosesStatus || detail.status === 'selesai'}
                                onClick={() => ubahStatusPesan(detail.id, 'selesai')}
                            >
                                Tandai Selesai
                            </button>
                            <TombolHapus
                                href={`/admin/pesan/${detail.id}`}
                                konfirmasi={`Hapus pesan dari ${detail.nama}?`}
                                pesan={`Subjek: "${detail.subjek}". Pesan yang dihapus tidak dapat dikembalikan.`}
                                teksYa="Ya, hapus pesan"
                            >
                                Hapus Pesan
                            </TombolHapus>
                        </div>
                    </div>
                </section>
            )}

            <section className="panel panel-flush">
                <form className="table-toolbar" role="search" onSubmit={cariSubmit}>
                    <label className="field-grow">
                        <span className="sr-only">Cari pesan</span>
                        <input
                            className="input"
                            type="search"
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            placeholder="Cari nama pengirim, email, atau subjek…"
                            maxLength={100}
                        />
                    </label>
                    <label>
                        <span className="sr-only">Status pesan</span>
                        <select
                            className="input"
                            style={{ width: 'auto' }}
                            value={status}
                            onChange={(e) => {
                                const nilai = e.target.value;
                                setStatus(nilai);
                                navigasi({ q, status: nilai, halaman: '', lihat: '' });
                            }}
                        >
                            <option value="">Semua status</option>
                            {Object.entries(statusPilihan).map(([kode, label]) => (
                                <option key={kode} value={kode}>{label}</option>
                            ))}
                        </select>
                    </label>
                    <button className="btn btn-outline" type="submit">Terapkan</button>
                    {adaFilter && (
                        <button
                            className="btn btn-outline"
                            type="button"
                            onClick={() => {
                                setQ('');
                                setStatus('');
                                navigasi({ q: '', status: '', halaman: '', lihat: '' });
                            }}
                        >
                            Reset
                        </button>
                    )}
                </form>

                <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                    <table className="data" style={{ minWidth: 760 }}>
                        <caption className="sr-only">Daftar pesan masuk dari formulir kontak</caption>
                        <thead>
                            <tr>
                                <th scope="col">Pengirim</th>
                                <th scope="col">Subjek &amp; cuplikan</th>
                                <th scope="col">Waktu</th>
                                <th scope="col">Status</th>
                                <th scope="col"><span className="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            {pesan.length > 0 ? pesan.map((p) => (
                                <tr
                                    key={p.id}
                                    aria-current={detail?.id === p.id ? 'true' : undefined}
                                    style={detail?.id === p.id ? { background: 'var(--info-bg)' } : undefined}
                                >
                                    <td>
                                        <strong>{p.nama}</strong>
                                        <div className="muted" style={{ fontSize: 13 }}>{p.email}</div>
                                    </td>
                                    <td>
                                        <strong>{p.subjek}</strong>
                                        <div className="muted" style={{ fontSize: 13 }}>{potong(p.pesan, 90)}</div>
                                    </td>
                                    <td className="nowrap">{tanggalJam(p.created_at)}</td>
                                    <td><StatusBadge status={p.status} /></td>
                                    <td className="row" style={{ gap: 12, flexWrap: 'nowrap' }}>
                                        <button
                                            type="button"
                                            className="link-btn"
                                            onClick={() => navigasi({ lihat: p.id })}
                                        >
                                            Lihat rincian<span className="sr-only"> pesan dari {p.nama}</span>
                                        </button>
                                        <TombolHapus
                                            href={`/admin/pesan/${p.id}`}
                                            konfirmasi={`Hapus pesan dari ${p.nama}?`}
                                            pesan={`Subjek: "${p.subjek}". Pesan yang dihapus tidak dapat dikembalikan.`}
                                        />
                                    </td>
                                </tr>
                            )) : (
                                <Kosong
                                    judul={adaFilter ? 'Pesan tidak ditemukan' : 'Belum ada pesan masuk'}
                                    pesan={adaFilter
                                        ? 'Tidak ada pesan yang cocok dengan kata kunci atau filter status.'
                                        : 'Pesan yang dikirim pengunjung melalui halaman Kontak akan tampil di sini.'}
                                    ikon={adaFilter ? 'cari' : 'inbox'}
                                    kecil
                                    kolom={5}
                                />
                            )}
                        </tbody>
                    </table>
                </div>

                <Pager
                    paginasi={paginasi}
                    satuan="pesan"
                    keHalaman={(n) => navigasi({ halaman: n > 1 ? n : '', lihat: '' })}
                />
            </section>
        </LayoutAdmin>
    );
}
