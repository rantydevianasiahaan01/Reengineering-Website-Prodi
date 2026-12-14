// US-09 · Halaman khusus Log Aktivitas (khusus Super Admin) dengan pencarian, filter modul, dan paginasi.
import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Kosong from '../../../Components/Kosong';
import Pager from '../../../Components/Pager';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import { tanggalJam } from '../../../lib/format';

export default function LogAktivitasIndex({ logs = [], modulPilihan = [], filter = {}, paginasi = null, url = {} }) {
    const [q, setQ] = useState(filter.q ?? '');
    const [modul, setModul] = useState(filter.modul ?? '');

    useEffect(() => {
        setQ(filter.q ?? '');
        setModul(filter.modul ?? '');
    }, [filter.q, filter.modul]);

    function navigasi(ubah = {}) {
        const dasar = {
            q: filter.q ?? '',
            modul: filter.modul ?? '',
            halaman: paginasi?.halaman > 1 ? paginasi.halaman : '',
            ...ubah,
        };
        const params = Object.fromEntries(Object.entries(dasar).filter(([, v]) => v !== '' && v !== null && v !== undefined));
        router.get(url.index, params, { preserveState: true, preserveScroll: true });
    }

    return (
        <LayoutAdmin
            judul="Log Aktivitas"
            subjudul="Catatan audit perubahan data, verifikasi, dan aktivitas autentikasi pengguna panel admin"
        >
            <section className="panel panel-flush">
                <form className="table-toolbar" onSubmit={(e) => { e.preventDefault(); navigasi({ q, modul, halaman: '' }); }}>
                    <label className="field-grow">
                        <span className="sr-only">Cari aktivitas</span>
                        <input
                            className="input"
                            type="search"
                            placeholder="Cari pelaku, aksi, modul, atau deskripsi..."
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                        />
                    </label>
                    <select
                        className="input"
                        aria-label="Filter modul"
                        value={modul}
                        onChange={(e) => {
                            setModul(e.target.value);
                            navigasi({ q, modul: e.target.value, halaman: '' });
                        }}
                        style={{ width: 'auto', minWidth: 180 }}
                    >
                        <option value="">Semua modul</option>
                        {modulPilihan.map((m) => (
                            <option key={m} value={m}>{m}</option>
                        ))}
                    </select>
                    <button type="submit" className="btn btn-outline">Cari</button>
                    {(filter.q || filter.modul) && (
                        <button
                            type="button"
                            className="btn btn-outline"
                            onClick={() => {
                                setQ('');
                                setModul('');
                                navigasi({ q: '', modul: '', halaman: '' });
                            }}
                        >
                            Reset
                        </button>
                    )}
                </form>

                <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                    <table className="data" style={{ minWidth: 880 }}>
                        <thead>
                            <tr>
                                <th scope="col">Waktu</th>
                                <th scope="col">Pelaku</th>
                                <th scope="col">Aksi</th>
                                <th scope="col">Modul</th>
                                <th scope="col">Rincian</th>
                            </tr>
                        </thead>
                        <tbody>
                            {logs.length > 0 ? logs.map((l) => (
                                <tr key={l.id}>
                                    <td className="nowrap">{tanggalJam(l.created_at)}</td>
                                    <td>
                                        <strong>{l.pelaku}</strong>
                                        {l.pelaku_email && <><br /><span className="muted" style={{ fontSize: 12 }}>{l.pelaku_email}</span></>}
                                    </td>
                                    <td><span className="badge badge-info">{l.aksi}</span></td>
                                    <td><span className="mono">{l.modul}{l.entitas_id ? ` #${l.entitas_id}` : ''}</span></td>
                                    <td>{l.deskripsi || '–'}</td>
                                </tr>
                            )) : (
                                <Kosong kolom={5} kecil ikon="cari" judul="Belum ada catatan log" pesan="Ubah filter pencarian atau lakukan aktivitas di panel admin." />
                            )}
                        </tbody>
                    </table>
                </div>

                <Pager paginasi={paginasi} satuan="log" keHalaman={(n) => navigasi({ halaman: n })} />
            </section>
        </LayoutAdmin>
    );
}
