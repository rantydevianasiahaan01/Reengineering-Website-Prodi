// Kelola Kalender Akademik (Super Admin & Admin Prodi).
// Item berstatus "terbit" tampil di halaman publik /kalender (tahun akademik terbaru).
import { useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import Badge from '../../../Components/Badge';
import Field from '../../../Components/Field';
import Kosong from '../../../Components/Kosong';
import TombolHapus from '../../../Components/TombolHapus';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import { tanggal } from '../../../lib/format';

function defaultTahunAkademik() {
    const now = new Date();
    const y = now.getMonth() >= 6 ? now.getFullYear() : now.getFullYear() - 1;
    return `${y}/${y + 1}`;
}

export default function KalenderAdmin({ acara = [], kpi = {}, periode = {}, kategori = {}, status = {}, url = {} }) {
    const kosongAcara = {
        id: '',
        tahun_akademik: kpi.tahun_terbaru || defaultTahunAkademik(),
        periode: 'ganjil',
        judul: '',
        kategori: 'akademik',
        tanggal_mulai: '',
        tanggal_selesai: '',
        keterangan: '',
        status: 'terbit',
    };

    const form = useForm(kosongAcara);
    const { data, setData, errors, processing } = form;
    const [modeForm, setModeForm] = useState(false);
    const [cari, setCari] = useState('');
    const [filterTahun, setFilterTahun] = useState('');
    const [filterPeriode, setFilterPeriode] = useState('');
    const [filterKategori, setFilterKategori] = useState('');
    const [filterStatus, setFilterStatus] = useState('');

    const isi = (k) => (e) => setData(k, e.target.value);

    const daftarTahun = useMemo(() => {
        return [...new Set(acara.map((a) => a.tahun_akademik))].sort().reverse();
    }, [acara]);

    const daftarTampil = useMemo(() => {
        const q = cari.trim().toLowerCase();
        return acara.filter((a) => {
            if (filterTahun && a.tahun_akademik !== filterTahun) return false;
            if (filterPeriode && a.periode !== filterPeriode) return false;
            if (filterKategori && a.kategori !== filterKategori) return false;
            if (filterStatus && a.status !== filterStatus) return false;
            if (!q) return true;
            return `${a.judul} ${a.keterangan ?? ''} ${a.tahun_akademik}`.toLowerCase().includes(q);
        });
    }, [acara, cari, filterTahun, filterPeriode, filterKategori, filterStatus]);

    function bukaTambah() {
        form.clearErrors();
        setData({
            ...kosongAcara,
            tahun_akademik: filterTahun || kpi.tahun_terbaru || defaultTahunAkademik(),
        });
        setModeForm(true);
    }

    function ubah(a) {
        form.clearErrors();
        setData({
            id: a.id,
            tahun_akademik: a.tahun_akademik,
            periode: a.periode,
            judul: a.judul,
            kategori: a.kategori,
            tanggal_mulai: String(a.tanggal_mulai ?? '').slice(0, 10),
            tanggal_selesai: a.tanggal_selesai ? String(a.tanggal_selesai).slice(0, 10) : '',
            keterangan: a.keterangan ?? '',
            status: a.status,
        });
        setModeForm(true);
    }

    function batal() {
        form.reset();
        form.clearErrors();
        setModeForm(false);
    }

    function kirim(e) {
        e.preventDefault();
        form.post(url.simpan, { preserveScroll: true, onSuccess: batal });
    }

    return (
        <LayoutAdmin
            judul="Kalender Akademik"
            subjudul={
                modeForm
                    ? (data.id ? `Ubah kegiatan: ${data.judul}` : 'Tambah kegiatan kalender akademik baru')
                    : 'Kelola jadwal kegiatan akademik per tahun akademik dan semester; jadwal berstatus Terbit tampil di halaman publik'
            }
            aksi={
                modeForm ? (
                    <button className="btn btn-outline" type="button" onClick={batal}>← Kembali ke Daftar Kalender</button>
                ) : (
                    <>
                        <a className="btn btn-outline" href={url.publik} target="_blank" rel="noopener">
                            Halaman publik<span className="sr-only"> (membuka tab baru)</span>
                        </a>
                        <button className="btn" type="button" onClick={bukaTambah}>+ Tambah Jadwal</button>
                    </>
                )
            }
        >
            {modeForm ? (
                <form className="panel stack" id="form-kalender" onSubmit={kirim} noValidate>
                    <div className="row-between">
                        <h2 style={{ margin: 0 }}>{data.id ? 'Ubah Kegiatan Kalender' : 'Tambah Kegiatan Kalender'}</h2>
                        <a className="muted" href={url.publik} target="_blank" rel="noopener" style={{ fontSize: 13 }}>
                            Halaman kalender publik<span className="sr-only"> (membuka tab baru)</span>
                        </a>
                    </div>
                    <div className="form-grid">
                        <Field label="Tahun akademik *" error={errors.tahun_akademik}>
                            <input
                                className="input"
                                value={data.tahun_akademik}
                                onChange={isi('tahun_akademik')}
                                maxLength={9}
                                placeholder="2026/2027"
                                required
                            />
                        </Field>
                        <Field label="Periode semester *" error={errors.periode}>
                            <select className="input" value={data.periode} onChange={isi('periode')}>
                                {Object.entries(periode).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                            </select>
                        </Field>
                        <Field label="Judul kegiatan *" error={errors.judul} lebar="1 / -1">
                            <input
                                className="input"
                                value={data.judul}
                                onChange={isi('judul')}
                                maxLength={190}
                                placeholder="mis. Pengisian KRS Semester Ganjil"
                                required
                            />
                        </Field>
                        <Field label="Kategori *" error={errors.kategori}>
                            <select className="input" value={data.kategori} onChange={isi('kategori')}>
                                {Object.entries(kategori).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                            </select>
                        </Field>
                        <Field label="Status *" error={errors.status}>
                            <select className="input" value={data.status} onChange={isi('status')}>
                                {Object.entries(status).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                            </select>
                        </Field>
                        <Field label="Tanggal mulai *" error={errors.tanggal_mulai}>
                            <input className="input" type="date" value={data.tanggal_mulai} onChange={isi('tanggal_mulai')} required />
                        </Field>
                        <Field label="Tanggal selesai (opsional)" error={errors.tanggal_selesai}>
                            <input className="input" type="date" value={data.tanggal_selesai} onChange={isi('tanggal_selesai')} />
                        </Field>
                        <Field label="Keterangan (opsional, maks. 300 karakter)" error={errors.keterangan} lebar="1 / -1">
                            <input
                                className="input"
                                value={data.keterangan}
                                onChange={isi('keterangan')}
                                maxLength={300}
                                placeholder="Catatan tambahan terkait jadwal"
                            />
                        </Field>
                    </div>
                    <div className="form-actions">
                        <button className="btn btn-outline" type="button" onClick={batal}>{data.id ? 'Batal ubah' : 'Batal'}</button>
                        <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan jadwal'}</button>
                    </div>
                </form>
            ) : (
                <>
                    <div className="grid-auto-sm">
                        <div className="kpi"><span className="l">Total jadwal</span><span className="n">{kpi.total ?? 0}</span></div>
                        <div className="kpi"><span className="l">Terbit (publik)</span><span className="n">{kpi.terbit ?? 0}</span></div>
                        <div className="kpi"><span className="l">Draf</span><span className="n">{kpi.draf ?? 0}</span></div>
                        <div className="kpi"><span className="l">Tahun terbaru</span><span className="n">{kpi.tahun_terbaru ?? '–'}</span></div>
                    </div>

                    <section className="panel panel-flush">
                        <div className="table-toolbar">
                            <label className="field-grow">
                                <span className="sr-only">Cari jadwal kalender</span>
                                <input className="input" type="search" placeholder="Cari kegiatan atau keterangan…" value={cari} onChange={(e) => setCari(e.target.value)} />
                            </label>
                            <select className="input" aria-label="Filter tahun akademik" value={filterTahun} onChange={(e) => setFilterTahun(e.target.value)}>
                                <option value="">Semua tahun</option>
                                {daftarTahun.map((t) => <option key={t} value={t}>{t}</option>)}
                            </select>
                            <select className="input" aria-label="Filter periode" value={filterPeriode} onChange={(e) => setFilterPeriode(e.target.value)}>
                                <option value="">Semua periode</option>
                                {Object.entries(periode).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                            </select>
                            <select className="input" aria-label="Filter kategori" value={filterKategori} onChange={(e) => setFilterKategori(e.target.value)}>
                                <option value="">Semua kategori</option>
                                {Object.entries(kategori).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                            </select>
                            <select className="input" aria-label="Filter status" value={filterStatus} onChange={(e) => setFilterStatus(e.target.value)}>
                                <option value="">Semua status</option>
                                {Object.entries(status).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                            </select>
                        </div>
                        <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                            <table className="data" style={{ minWidth: 920 }}>
                                <caption className="sr-only">Daftar kegiatan kalender akademik</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Tahun</th>
                                        <th scope="col">Periode</th>
                                        <th scope="col">Kegiatan</th>
                                        <th scope="col">Kategori</th>
                                        <th scope="col">Tanggal</th>
                                        <th scope="col">Status</th>
                                        <th scope="col"><span className="sr-only">Aksi</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {daftarTampil.length > 0 ? daftarTampil.map((a) => (
                                        <tr key={a.id}>
                                            <td className="mono">{a.tahun_akademik}</td>
                                            <td>{periode[a.periode] ?? a.periode}</td>
                                            <td>
                                                <strong>{a.judul}</strong>
                                                {a.keterangan && <div className="muted" style={{ fontSize: 13 }}>{a.keterangan}</div>}
                                            </td>
                                            <td>{kategori[a.kategori] ?? a.kategori}</td>
                                            <td>
                                                {tanggal(a.tanggal_mulai)}
                                                {a.tanggal_selesai ? ` – ${tanggal(a.tanggal_selesai)}` : ''}
                                            </td>
                                            <td><Badge nilai={a.status} /></td>
                                            <td className="row" style={{ gap: 12, flexWrap: 'nowrap' }}>
                                                <button type="button" className="link-btn" onClick={() => ubah(a)}>Ubah<span className="sr-only"> {a.judul}</span></button>
                                                <TombolHapus href={`/admin/kalender/${a.id}`} konfirmasi={`Hapus jadwal "${a.judul}"?`} />
                                            </td>
                                        </tr>
                                    )) : (
                                        <Kosong
                                            kolom={7}
                                            kecil
                                            ikon="kalender"
                                            judul="Belum ada jadwal kalender akademik"
                                            pesan='Tambahkan jadwal melalui tombol "+ Tambah Jadwal" di atas.'
                                        />
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <div className="table-foot"><span>{daftarTampil.length} jadwal</span></div>
                    </section>
                </>
            )}
        </LayoutAdmin>
    );
}
