// UC-01 · Kelola Dokumen Mutu / SPMI (Super Admin & Admin Prodi).
import { useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import Badge from '../../../Components/Badge';
import Field from '../../../Components/Field';
import InputBerkas from '../../../Components/InputBerkas';
import Kosong from '../../../Components/Kosong';
import TombolHapus from '../../../Components/TombolHapus';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import { tanggal } from '../../../lib/format';

const kosongDokumen = {
    id: '',
    nomor_dokumen: '',
    judul: '',
    kategori: 'sop',
    versi: '1.0',
    tanggal_berlaku: '',
    is_publik: true,
    status: 'draf',
    berkas: null,
};

function ukuranTeks(byte) {
    if (!byte) return '–';
    if (byte >= 1024 * 1024) return `${(byte / (1024 * 1024)).toFixed(1)} MB`;
    return `${Math.max(1, Math.round(byte / 1024))} KB`;
}

export default function DokumenMutuAdmin({ dokumen = [], kpi = {}, kategori = {}, status = {}, url = {} }) {
    const form = useForm(kosongDokumen);
    const { data, setData, errors, processing } = form;
    const [kunciFile, setKunciFile] = useState(0);
    const [modeForm, setModeForm] = useState(false);
    const [cari, setCari] = useState('');
    const [filterKategori, setFilterKategori] = useState('');
    const [filterStatus, setFilterStatus] = useState('');

    const isi = (k) => (e) => setData(k, e.target.value);

    const daftarTampil = useMemo(() => {
        const q = cari.trim().toLowerCase();
        return dokumen.filter((d) => {
            if (filterKategori && d.kategori !== filterKategori) return false;
            if (filterStatus && d.status !== filterStatus) return false;
            if (!q) return true;
            return `${d.nomor_dokumen} ${d.judul}`.toLowerCase().includes(q);
        });
    }, [dokumen, cari, filterKategori, filterStatus]);

    function bukaTambah() {
        form.reset();
        form.clearErrors();
        setKunciFile((k) => k + 1);
        setModeForm(true);
    }

    function ubah(d) {
        form.clearErrors();
        setData({
            id: d.id,
            nomor_dokumen: d.nomor_dokumen,
            judul: d.judul,
            kategori: d.kategori,
            versi: d.versi,
            tanggal_berlaku: String(d.tanggal_berlaku ?? '').slice(0, 10),
            is_publik: Boolean(d.is_publik),
            status: d.status,
            berkas: null,
        });
        setKunciFile((k) => k + 1);
        setModeForm(true);
    }

    function batal() {
        form.reset();
        form.clearErrors();
        setKunciFile((k) => k + 1);
        setModeForm(false);
    }

    function kirim(e) {
        e.preventDefault();
        form.transform((d) => ({ ...d, is_publik: d.is_publik ? 1 : 0 }));
        form.post(url.simpan, { forceFormData: true, preserveScroll: true, onSuccess: batal });
    }

    return (
        <LayoutAdmin
            judul="Dokumen Mutu (SPMI)"
            subjudul={modeForm ? (data.id ? `Ubah dokumen mutu: ${data.nomor_dokumen}` : 'Unggah dokumen mutu baru') : 'Kelola kebijakan, manual, standar, SOP, formulir, panduan, dan laporan mutu prodi'}
            aksi={
                modeForm ? (
                    <button className="btn btn-outline" type="button" onClick={batal}>← Kembali ke Daftar Dokumen Mutu</button>
                ) : (
                    <>
                        <a className="btn btn-outline" href={url.publik} target="_blank" rel="noopener">
                            Halaman publik<span className="sr-only"> (membuka tab baru)</span>
                        </a>
                        <button className="btn" type="button" onClick={bukaTambah}>+ Unggah Dokumen Mutu</button>
                    </>
                )
            }
        >
            {modeForm ? (
                <form className="panel stack" id="form-dokumen-mutu" onSubmit={kirim} noValidate>
                    <div className="row-between">
                        <h2 style={{ margin: 0 }}>{data.id ? 'Ubah Dokumen Mutu' : 'Unggah Dokumen Mutu'}</h2>
                        <a className="muted" href={url.publik} target="_blank" rel="noopener" style={{ fontSize: 13 }}>
                            Halaman dokumen mutu publik<span className="sr-only"> (membuka tab baru)</span>
                        </a>
                    </div>
                    <div className="form-grid">
                        <Field label="Nomor dokumen *" error={errors.nomor_dokumen}>
                            <input className="input" value={data.nomor_dokumen} onChange={isi('nomor_dokumen')} maxLength={60} placeholder="mis. SPMI-IF/SOP/01" required />
                        </Field>
                        <Field label="Kategori *" error={errors.kategori}>
                            <select className="input" value={data.kategori} onChange={isi('kategori')}>
                                {Object.entries(kategori).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                            </select>
                        </Field>
                        <Field label="Judul dokumen *" error={errors.judul} lebar="1 / -1">
                            <input className="input" value={data.judul} onChange={isi('judul')} maxLength={255} required />
                        </Field>
                        <Field label="Versi *" error={errors.versi}>
                            <input className="input" value={data.versi} onChange={isi('versi')} maxLength={10} placeholder="1.0" required />
                        </Field>
                        <Field label="Tanggal berlaku *" error={errors.tanggal_berlaku}>
                            <input className="input" type="date" value={data.tanggal_berlaku} onChange={isi('tanggal_berlaku')} required />
                        </Field>
                        <Field label="Status *" error={errors.status}>
                            <select className="input" value={data.status} onChange={isi('status')}>
                                {Object.entries(status).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                            </select>
                        </Field>
                        <Field label={`Berkas PDF (≤ 5 MB)${data.id ? ' — kosongkan jika tidak diganti' : ' *'}`} error={errors.berkas}>
                            <InputBerkas key={kunciFile} jenis="dokumen" onPilih={(f) => setData('berkas', f)} />
                        </Field>
                        <label className="check" style={{ alignSelf: 'center' }}>
                            <input type="checkbox" checked={data.is_publik} onChange={(e) => setData('is_publik', e.target.checked)} />
                            {' '}Tampilkan untuk publik (bila status Terbit)
                        </label>
                    </div>
                    <div className="form-actions">
                        <button className="btn btn-outline" type="button" onClick={batal}>{data.id ? 'Batal ubah' : 'Batal'}</button>
                        <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan dokumen'}</button>
                    </div>
                </form>
            ) : (
                <>
                    <div className="grid-auto-sm">
                        <div className="kpi"><span className="l">Total dokumen</span><span className="n">{kpi.total ?? 0}</span></div>
                        <div className="kpi"><span className="l">Terbit &amp; publik</span><span className="n">{kpi.terbit_publik ?? 0}</span></div>
                        <div className="kpi"><span className="l">Draf</span><span className="n">{kpi.draf ?? 0}</span></div>
                        <div className="kpi"><span className="l">Arsip</span><span className="n">{kpi.arsip ?? 0}</span></div>
                    </div>

                    <section className="panel panel-flush">
                        <div className="table-toolbar">
                            <label className="field-grow">
                                <span className="sr-only">Cari dokumen</span>
                                <input className="input" type="search" placeholder="Cari nomor dokumen atau judul…" value={cari} onChange={(e) => setCari(e.target.value)} />
                            </label>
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
                                <caption className="sr-only">Daftar dokumen mutu</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Nomor</th>
                                        <th scope="col">Judul</th>
                                        <th scope="col">Kategori</th>
                                        <th scope="col">Versi</th>
                                        <th scope="col">Berlaku</th>
                                        <th scope="col">Akses</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Berkas</th>
                                        <th scope="col"><span className="sr-only">Aksi</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {daftarTampil.length > 0 ? daftarTampil.map((d) => (
                                        <tr key={d.id}>
                                            <td className="mono">{d.nomor_dokumen}</td>
                                            <td><strong>{d.judul}</strong></td>
                                            <td>{kategori[d.kategori] ?? d.kategori}</td>
                                            <td className="mono">{d.versi}</td>
                                            <td>{tanggal(d.tanggal_berlaku)}</td>
                                            <td>{d.is_publik ? 'Publik' : 'Internal'}</td>
                                            <td><Badge nilai={d.status} /></td>
                                            <td>
                                                <a href={d.url_unduh} target="_blank" rel="noopener">
                                                    PDF ({ukuranTeks(d.ukuran_byte)})
                                                </a>
                                            </td>
                                            <td className="row" style={{ gap: 12, flexWrap: 'nowrap' }}>
                                                <button type="button" className="link-btn" onClick={() => ubah(d)}>Ubah<span className="sr-only"> {d.judul}</span></button>
                                                <TombolHapus href={`/admin/dokumen-mutu/${d.id}`} konfirmasi={`Hapus dokumen "${d.nomor_dokumen} — ${d.judul}"?`} />
                                            </td>
                                        </tr>
                                    )) : (
                                        <Kosong
                                            kolom={9}
                                            kecil
                                            ikon="dokumen"
                                            judul="Belum ada dokumen mutu"
                                            pesan='Unggah dokumen SPMI melalui tombol "+ Unggah Dokumen Mutu" di atas.'
                                        />
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <div className="table-foot"><span>{daftarTampil.length} dokumen</span></div>
                    </section>
                </>
            )}
        </LayoutAdmin>
    );
}
