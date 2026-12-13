// PB-30 · Kelola Kurikulum & Mata Kuliah (Admin Prodi).
// Kurikulum yang ditandai "aktif" ditampilkan di halaman publik /kurikulum, per semester.
import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import Field from '../../../Components/Field';
import InputBerkas from '../../../Components/InputBerkas';
import Kosong from '../../../Components/Kosong';
import TombolHapus from '../../../Components/TombolHapus';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';

function FormKurikulum({ edit, url, selesai }) {
    const awal = { id: edit?.id ?? '', nama: edit?.nama ?? '', tahun_berlaku: edit?.tahun_berlaku ?? String(new Date().getFullYear()), aktif: edit ? Boolean(edit.aktif) : false, sk: null };
    const form = useForm(awal);
    const { data, setData, errors, processing } = form;
    function kirim(e) {
        e.preventDefault();
        form.transform((d) => ({ ...d, aktif: d.aktif ? 1 : 0 }));
        form.post(url.simpan, { forceFormData: true, preserveScroll: true, onSuccess: selesai });
    }
    return (
        <form className="panel stack" onSubmit={kirim} noValidate>
            <h2 style={{ margin: 0 }}>{edit ? `Ubah ${edit.nama}` : 'Kurikulum Baru'}</h2>
            <div className="form-grid">
                <Field label="Nama kurikulum *" error={errors.nama}><input className="input" value={data.nama} onChange={(e) => setData('nama', e.target.value)} placeholder="Kurikulum OBE 2024" maxLength={150} /></Field>
                <Field label="Tahun berlaku *" error={errors.tahun_berlaku}><input className="input" type="number" min="2000" max="2100" value={data.tahun_berlaku} onChange={(e) => setData('tahun_berlaku', e.target.value)} /></Field>
                <Field label="SK kurikulum (PDF ≤ 5 MB)" error={errors.sk}><InputBerkas jenis="dokumen" onPilih={(f) => setData('sk', f)} /></Field>
                <label className="check" style={{ alignSelf: 'center' }}><input type="checkbox" checked={data.aktif} onChange={(e) => setData('aktif', e.target.checked)} /> Jadikan kurikulum aktif (tampil di situs)</label>
            </div>
            <div className="form-actions">
                <button className="btn btn-outline" type="button" onClick={selesai}>Batal</button>
                <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan kurikulum'}</button>
            </div>
        </form>
    );
}

function FormMk({ kurikulum, edit, url, selesai }) {
    const form = useForm({
        kurikulum_id: kurikulum.id, id: edit?.id ?? '', kode: edit?.kode ?? '', nama: edit?.nama ?? '', sks: edit?.sks ?? 3,
        sifat: edit?.sifat ?? 'wajib', semester: edit?.semester ?? 1, deskripsi: edit?.deskripsi ?? '', rps: null,
    });
    const { data, setData, errors, processing } = form;
    const isi = (k) => (e) => setData(k, e.target.value);
    function kirim(e) {
        e.preventDefault();
        form.post(url.simpan_mk, { forceFormData: true, preserveScroll: true, onSuccess: selesai });
    }
    return (
        <form className="panel stack" id="form-mk" onSubmit={kirim} noValidate>
            <h2 style={{ margin: 0 }}>{edit ? `Ubah ${edit.kode}` : 'Tambah Mata Kuliah'} <span className="muted" style={{ fontSize: 14, fontWeight: 500 }}>· {kurikulum.nama}</span></h2>
            <div className="form-grid">
                <Field label="Kode *" error={errors.kode}><input className="input mono" value={data.kode} onChange={isi('kode')} placeholder="IF2201" maxLength={20} /></Field>
                <Field label="Nama mata kuliah *" error={errors.nama}><input className="input" value={data.nama} onChange={isi('nama')} maxLength={190} /></Field>
                <Field label="SKS *" error={errors.sks}><input className="input" type="number" min="1" max="12" value={data.sks} onChange={isi('sks')} /></Field>
                <Field label="Semester *" error={errors.semester}>
                    <select className="input" value={data.semester} onChange={isi('semester')}>{Array.from({ length: 14 }, (_, i) => <option key={i} value={i + 1}>Semester {i + 1}</option>)}</select>
                </Field>
                <Field label="Sifat *" error={errors.sifat}>
                    <select className="input" value={data.sifat} onChange={isi('sifat')}><option value="wajib">Wajib</option><option value="pilihan">Pilihan</option></select>
                </Field>
                <Field label="RPS (PDF ≤ 5 MB)" error={errors.rps}><InputBerkas jenis="dokumen" onPilih={(f) => setData('rps', f)} /></Field>
                <Field label="Deskripsi singkat" error={errors.deskripsi} lebar="1 / -1"><textarea className="input" rows={2} value={data.deskripsi} onChange={isi('deskripsi')} /></Field>
            </div>
            <div className="form-actions">
                <button className="btn btn-outline" type="button" onClick={selesai}>Batal</button>
                <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan mata kuliah'}</button>
            </div>
        </form>
    );
}

export default function KurikulumIndex({ daftar = [], pilih = null, mataKuliah = [], url = {} }) {
    const [modeForm, setModeForm] = useState(null);
    const [editK, setEditK] = useState(null);
    const [editMk, setEditMk] = useState(null);
    const [versi, setVersi] = useState(0);      // memaksa formulir kosong lagi setelah simpan
    const segar = () => { setModeForm(null); setEditK(null); setEditMk(null); setVersi((v) => v + 1); };
    const semester = [...new Set(mataKuliah.map((m) => m.semester))].sort((a, b) => a - b);

    return (
        <LayoutAdmin
            judul="Kurikulum & RPS"
            subjudul={modeForm === 'kurikulum' ? (editK ? `Ubah kurikulum ${editK.nama}` : 'Tambah kurikulum baru') : modeForm === 'mk' ? (editMk ? `Ubah mata kuliah ${editMk.kode}` : `Tambah mata kuliah · ${pilih?.nama ?? ''}`) : 'Kurikulum aktif tampil di halaman publik per semester'}
            aksi={
                modeForm ? (
                    <button className="btn btn-outline" type="button" onClick={segar}>← Kembali ke Daftar Kurikulum</button>
                ) : (
                    <>
                        <a className="btn btn-outline" href={url.publik} target="_blank" rel="noopener">Lihat halaman publik<span className="sr-only"> (membuka tab baru)</span></a>
                        <button className="btn" type="button" onClick={() => { setEditK(null); setModeForm('kurikulum'); }}>+ Tambah Kurikulum</button>
                    </>
                )
            }>
            {modeForm === 'kurikulum' ? (
                <FormKurikulum key={`k-${editK?.id ?? 'baru'}-${versi}`} edit={editK} url={url} selesai={segar} />
            ) : modeForm === 'mk' && pilih ? (
                <FormMk key={`mk-${editMk?.id ?? 'baru'}-${versi}`} kurikulum={pilih} edit={editMk} url={url} selesai={segar} />
            ) : (
                <>
                    <section className="panel panel-flush">
                        <div className="table-wrap" style={{ border: 'none' }}><table className="data" style={{ minWidth: 640 }}>
                            <caption className="sr-only">Daftar kurikulum</caption>
                            <thead><tr><th scope="col">Kurikulum</th><th scope="col">Tahun</th><th scope="col">Mata kuliah</th><th scope="col">Total SKS</th><th scope="col">Status</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                            <tbody>
                                {daftar.length > 0 ? daftar.map((k) => (
                                    <tr key={k.id} aria-current={pilih?.id === k.id ? 'true' : undefined} style={pilih?.id === k.id ? { background: 'var(--info-bg)' } : undefined}>
                                        <td><Link href={`${url.index}?k=${k.id}`}><strong>{k.nama}</strong></Link>{k.url_sk && <> · <a href={k.url_sk} target="_blank" rel="noopener">SK<span className="sr-only"> (membuka tab baru)</span></a></>}</td>
                                        <td>{k.tahun_berlaku}</td><td>{k.jumlah_mk}</td><td>{k.total_sks ?? 0}</td>
                                        <td>{k.aktif ? <span className="badge badge-ok">Aktif</span> : <span className="badge badge-outline">Tidak aktif</span>}</td>
                                        <td className="row" style={{ gap: 12, flexWrap: 'nowrap' }}>
                                            <button type="button" className="link-btn" onClick={() => { setEditK(k); setModeForm('kurikulum'); }}>Ubah<span className="sr-only"> {k.nama}</span></button>
                                            {!k.aktif && <TombolHapus href={`/admin/kurikulum/${k.id}`} konfirmasi={`Hapus ${k.nama} beserta sebaran mata kuliahnya?`} />}
                                        </td>
                                    </tr>
                                )) : <Kosong judul="Belum ada kurikulum" pesan='Buat kurikulum pertama melalui tombol "+ Tambah Kurikulum" di atas.' ikon="dokumen" kecil kolom={6} />}
                            </tbody>
                        </table></div>
                    </section>

                    {pilih && (
                        <section className="panel stack">
                            <div className="row-between">
                                <div>
                                    <h2 style={{ margin: 0 }}>Sebaran Mata Kuliah · {pilih.nama}</h2>
                                    <span className="muted" style={{ fontSize: 13 }}>{mataKuliah.length} mata kuliah · {pilih.total_sks ?? 0} SKS</span>
                                </div>
                                <button className="btn btn-sm" type="button" onClick={() => { setEditMk(null); setModeForm('mk'); }}>+ Tambah Mata Kuliah</button>
                            </div>
                            {semester.length === 0 ? <Kosong judul="Belum ada mata kuliah" pesan='Tambahkan mata kuliah melalui tombol "+ Tambah Mata Kuliah" di atas.' ikon="dokumen" kecil /> : semester.map((s) => {
                                const daftarMk = mataKuliah.filter((m) => m.semester === s);
                                return (
                                    <div key={s} className="table-wrap">
                                        <table className="data" style={{ minWidth: 640 }}>
                                            <caption style={{ textAlign: 'left', fontWeight: 800, padding: '10px 14px' }}>Semester {s} · {daftarMk.reduce((t, m) => t + Number(m.sks), 0)} SKS</caption>
                                            <thead><tr><th scope="col">Kode</th><th scope="col">Mata kuliah</th><th scope="col">SKS</th><th scope="col">Sifat</th><th scope="col">RPS</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                                            <tbody>
                                                {daftarMk.map((m) => (
                                                    <tr key={m.id}>
                                                        <td className="mono">{m.kode}</td><td>{m.nama}</td><td>{m.sks}</td><td>{m.sifat === 'pilihan' ? 'Pilihan' : 'Wajib'}</td>
                                                        <td>{m.url_rps ? <a href={m.url_rps} target="_blank" rel="noopener">PDF<span className="sr-only"> (membuka tab baru)</span></a> : <span className="muted">Belum ada</span>}</td>
                                                        <td className="row" style={{ gap: 12, flexWrap: 'nowrap' }}>
                                                            <button type="button" className="link-btn" onClick={() => { setEditMk(m); setModeForm('mk'); }}>Ubah<span className="sr-only"> {m.kode}</span></button>
                                                            <TombolHapus href={`/admin/kurikulum/${pilih.id}/mk/${m.id}`} konfirmasi={`Keluarkan ${m.kode} ${m.nama} dari kurikulum ini?`}>Keluarkan</TombolHapus>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                );
                            })}
                        </section>
                    )}
                </>
            )}
        </LayoutAdmin>
    );
}
