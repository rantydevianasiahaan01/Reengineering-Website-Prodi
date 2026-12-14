// Kelola pengajuan layanan publik (pengajuan_layanan) oleh Super Admin & Admin Prodi.
import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Kosong from '../../../Components/Kosong';
import Pager from '../../../Components/Pager';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import { tanggalJam } from '../../../lib/format';

const BADGE_STATUS = {
    baru: ['Baru', 'badge-warn'],
    diproses: ['Diproses', 'badge-info'],
    selesai: ['Selesai', 'badge-ok'],
    ditolak: ['Ditolak', 'badge-danger'],
};

function StatusBadge({ status }) {
    const [label, kelas] = BADGE_STATUS[status] ?? [status ?? '–', 'badge-outline'];
    return <span className={`badge ${kelas}`}>{label}</span>;
}

export default function LayananIndex({
    layanan = [],
    detail = null,
    kpi = {},
    paginasi = null,
    filter = {},
    statusPilihan = {},
    jenisPilihan = {},
    url = {},
}) {
    const [q, setQ] = useState(filter.q ?? '');
    const [status, setStatus] = useState(filter.status ?? '');
    const [jenis, setJenis] = useState(filter.jenis ?? '');
    const [statusBaru, setStatusBaru] = useState(detail?.status ?? 'diproses');
    const [catatanAdmin, setCatatanAdmin] = useState(detail?.catatan_admin ?? '');
    const [proses, setProses] = useState(false);

    useEffect(() => {
        setQ(filter.q ?? '');
        setStatus(filter.status ?? '');
        setJenis(filter.jenis ?? '');
    }, [filter.q, filter.status, filter.jenis]);

    useEffect(() => {
        if (detail) {
            setStatusBaru(detail.status ?? 'diproses');
            setCatatanAdmin(detail.catatan_admin ?? '');
        }
    }, [detail?.id, detail?.status, detail?.catatan_admin]);

    function navigasi(ubah = {}) {
        const dasar = {
            q: filter.q ?? '',
            status: filter.status ?? '',
            jenis: filter.jenis ?? '',
            halaman: paginasi?.halaman > 1 ? paginasi.halaman : '',
            buka: detail?.id ?? '',
            ...ubah,
        };
        const params = Object.fromEntries(Object.entries(dasar).filter(([, v]) => v !== '' && v !== null && v !== undefined));
        router.get(url.index, params, { preserveState: true, preserveScroll: true });
    }

    function simpanStatus(e) {
        e.preventDefault();
        if (!detail) return;
        setProses(true);
        router.post(
            `/admin/layanan/${detail.id}/status`,
            { status: statusBaru, catatan_admin: catatanAdmin },
            { preserveScroll: true, onFinish: () => setProses(false) }
        );
    }

    return (
        <LayoutAdmin
            judul="Layanan Masuk"
            subjudul="Tindak lanjuti pengajuan formulir layanan publik (surat, helpdesk, kerja sama, PMB, jaringan alumni, dan saran)"
            aksi={
                detail ? (
                    <button type="button" className="btn btn-outline" onClick={() => navigasi({ buka: '' })}>
                        ← Kembali ke Daftar Tiket
                    </button>
                ) : (
                    <a className="btn btn-outline" href={url.publik} target="_blank" rel="noopener">
                        Lihat formulir publik<span className="sr-only"> (membuka tab baru)</span>
                    </a>
                )
            }
        >
            <div className="grid-auto-sm">
                <div className="stat"><div className="n">{kpi.total ?? 0}</div><div className="l">Total tiket</div></div>
                <div className="stat"><div className="n">{kpi.baru ?? 0}</div><div className="l">Baru</div></div>
                <div className="stat"><div className="n">{kpi.diproses ?? 0}</div><div className="l">Diproses</div></div>
                <div className="stat"><div className="n">{kpi.selesai ?? 0}</div><div className="l">Selesai</div></div>
            </div>

            {detail && (
                <section className="panel stack" id="rincian-layanan">
                    <div className="row-between" style={{ gap: 12, flexWrap: 'wrap' }}>
                        <div>
                            <h2 style={{ margin: 0 }}>Tiket {detail.nomor_tiket} · {detail.jenis_label}</h2>
                            <span className="muted" style={{ fontSize: 13 }}>
                                {detail.nama} ({detail.email}{detail.hp ? ` · ${detail.hp}` : ''}{detail.instansi ? ` · ${detail.instansi}` : ''}) · {tanggalJam(detail.created_at)}
                            </span>
                        </div>
                        <StatusBadge status={detail.status} />
                    </div>

                    <div className="table-wrap">
                        <table className="data" style={{ minWidth: 520 }}>
                            <tbody>
                                {Object.entries(detail.data ?? {}).map(([k, v]) => (
                                    <tr key={k}>
                                        <th scope="row" style={{ width: 200, textTransform: 'capitalize' }}>{k.replace(/_/g, ' ')}</th>
                                        <td style={{ whiteSpace: 'pre-wrap' }}>{String(v ?? '–')}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    <form className="stack" onSubmit={simpanStatus}>
                        <div className="form-grid">
                            <label className="field">Status tindak lanjut
                                <select className="input" value={statusBaru} onChange={(e) => setStatusBaru(e.target.value)}>
                                    {Object.entries(statusPilihan).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                                </select>
                            </label>
                            <label className="field field-grow">Catatan admin (opsional)
                                <input className="input" value={catatanAdmin} onChange={(e) => setCatatanAdmin(e.target.value)} maxLength={500} placeholder="Catatan tindak lanjut..." />
                            </label>
                        </div>
                        <div className="row-between" style={{ gap: 12, flexWrap: 'wrap' }}>
                            <span className="muted" style={{ fontSize: 13 }}>
                                {detail.penangan ? `Ditangani oleh ${detail.penangan} pada ${tanggalJam(detail.updated_at)}` : 'Belum ditangani'}
                            </span>
                            <button type="submit" className="btn btn-solid" disabled={proses}>{proses ? 'Menyimpan…' : 'Simpan status'}</button>
                        </div>
                    </form>
                </section>
            )}

            <section className="panel panel-flush">
                <form className="table-toolbar" onSubmit={(e) => { e.preventDefault(); navigasi({ q, status, jenis, halaman: '', buka: '' }); }}>
                    <label className="field-grow">
                        <span className="sr-only">Cari tiket</span>
                        <input className="input" type="search" placeholder="Cari nomor tiket, nama, email, atau instansi" value={q} onChange={(e) => setQ(e.target.value)} />
                    </label>
                    <select className="input" aria-label="Filter jenis layanan" value={jenis} onChange={(e) => { setJenis(e.target.value); navigasi({ q, status, jenis: e.target.value, halaman: '', buka: '' }); }} style={{ width: 'auto', minWidth: 160 }}>
                        <option value="">Semua jenis</option>
                        {Object.entries(jenisPilihan).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                    </select>
                    <select className="input" aria-label="Filter status" value={status} onChange={(e) => { setStatus(e.target.value); navigasi({ q, status: e.target.value, jenis, halaman: '', buka: '' }); }} style={{ width: 'auto', minWidth: 140 }}>
                        <option value="">Semua status</option>
                        {Object.entries(statusPilihan).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                    </select>
                    <button type="submit" className="btn btn-outline">Cari</button>
                </form>

                <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                    <table className="data" style={{ minWidth: 900 }}>
                        <thead>
                            <tr>
                                <th scope="col">No. Tiket</th>
                                <th scope="col">Jenis</th>
                                <th scope="col">Pengirim</th>
                                <th scope="col">Status</th>
                                <th scope="col">Masuk</th>
                                <th scope="col"><span className="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            {layanan.length > 0 ? layanan.map((l) => (
                                <tr key={l.id}>
                                    <td><strong className="mono">{l.nomor_tiket}</strong></td>
                                    <td>{l.jenis_label}</td>
                                    <td><strong>{l.nama}</strong><br /><span className="muted" style={{ fontSize: 12 }}>{l.email}{l.instansi ? ` · ${l.instansi}` : ''}</span></td>
                                    <td><StatusBadge status={l.status} /></td>
                                    <td>{tanggalJam(l.created_at)}</td>
                                    <td><button type="button" className="link-btn" onClick={() => navigasi({ buka: l.id })}>Buka</button></td>
                                </tr>
                            )) : <Kosong kolom={6} kecil ikon="pesan" judul="Belum ada tiket layanan" pesan="Kiriman formulir layanan dari website publik akan muncul di sini." />}
                        </tbody>
                    </table>
                </div>

                <Pager paginasi={paginasi} satuan="tiket" keHalaman={(n) => navigasi({ halaman: n })} />
            </section>
        </LayoutAdmin>
    );
}
