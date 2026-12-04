// PB-30 · Kelola Berita & Pengumuman (Admin Prodi / Editor).
// Hanya yang berstatus "Terbit" tampil di situs publik (/berita, /pengumuman, dan beranda).
import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import Badge from '../../../Components/Badge';
import Field from '../../../Components/Field';
import InputBerkas from '../../../Components/InputBerkas';
import Kosong from '../../../Components/Kosong';
import Tabs from '../../../Components/Tabs';
import TombolHapus from '../../../Components/TombolHapus';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import { tanggal } from '../../../lib/format';

const kosongBerita = { id: '', judul: '', kategori: 'umum', ringkasan: '', isi: '', status: 'draf', gambar: null };
const kosongPengumuman = { id: '', judul: '', isi: '', penting: false, berlaku_sampai: '', status: 'draf', lampiran: null };

function TautanPublik({ href }) {
    return href ? <a href={href} target="_blank" rel="noopener">Lihat<span className="sr-only"> (membuka tab baru)</span></a> : <span className="muted">–</span>;
}

function TabBerita({ berita, kategori, status, url }) {
    const form = useForm(kosongBerita);
    const { data, setData, errors, processing } = form;
    const [kunciFile, setKunciFile] = useState(0);   // reset input file setelah simpan
    const isi = (k) => (e) => setData(k, e.target.value);

    function ubah(b) {
        form.clearErrors();
        setData({ id: b.id, judul: b.judul, kategori: b.kategori, ringkasan: b.ringkasan ?? '', isi: b.isi, status: b.status, gambar: null });
        document.getElementById('form-berita')?.scrollIntoView({ behavior: 'smooth' });
    }
    function batal() { form.reset(); form.clearErrors(); setKunciFile((k) => k + 1); }
    function kirim(e) {
        e.preventDefault();
        form.post(url.simpan_berita, { forceFormData: true, preserveScroll: true, onSuccess: batal });
    }

    return (
        <>
            <form className="panel stack" id="form-berita" onSubmit={kirim} noValidate>
                <div className="row-between">
                    <h2 style={{ margin: 0 }}>{data.id ? 'Ubah Berita' : 'Tulis Berita'}</h2>
                    <a className="muted" href={url.berita_publik} target="_blank" rel="noopener" style={{ fontSize: 13 }}>Halaman berita publik<span className="sr-only"> (membuka tab baru)</span></a>
                </div>
                <div className="form-grid">
                    <Field label="Judul *" error={errors.judul} lebar="1 / -1"><input className="input" value={data.judul} onChange={isi('judul')} maxLength={255} required /></Field>
                    <Field label="Kategori *" error={errors.kategori}>
                        <select className="input" value={data.kategori} onChange={isi('kategori')}>{Object.entries(kategori).map(([k, l]) => <option key={k} value={k}>{l}</option>)}</select>
                    </Field>
                    <Field label="Status *" error={errors.status}>
                        <select className="input" value={data.status} onChange={isi('status')}>{Object.entries(status).map(([k, l]) => <option key={k} value={k}>{l}</option>)}</select>
                    </Field>
                    <Field label="Gambar utama (JPG/PNG ≤ 2 MB)" error={errors.gambar}><InputBerkas key={kunciFile} jenis="foto" onPilih={(f) => setData('gambar', f)} /></Field>
                    <Field label="Ringkasan (tampil di kartu berita)" error={errors.ringkasan} lebar="1 / -1"><textarea className="input" rows={2} value={data.ringkasan} onChange={isi('ringkasan')} maxLength={500} /></Field>
                    <Field label="Isi berita *" error={errors.isi} lebar="1 / -1"><textarea className="input" rows={8} value={data.isi} onChange={isi('isi')} required placeholder="Pisahkan paragraf dengan baris baru." /></Field>
                </div>
                <div className="form-actions">
                    <button className="btn btn-outline" type="button" onClick={batal}>{data.id ? 'Batal ubah' : 'Kosongkan'}</button>
                    <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan berita'}</button>
                </div>
            </form>
            <section className="panel panel-flush">
                <div className="table-wrap" style={{ border: 'none' }}><table className="data" style={{ minWidth: 760 }}>
                    <caption className="sr-only">Daftar berita</caption>
                    <thead><tr><th scope="col">Judul</th><th scope="col">Kategori</th><th scope="col">Status</th><th scope="col">Terbit</th><th scope="col">Penulis</th><th scope="col">Publik</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        {berita.length > 0 ? berita.map((b) => (
                            <tr key={b.id}>
                                <td><strong>{b.judul}</strong></td><td>{kategori[b.kategori]}</td><td><Badge nilai={b.status} /></td>
                                <td>{b.diterbitkan_pada ? tanggal(b.diterbitkan_pada) : '–'}</td><td>{b.penulis}</td><td><TautanPublik href={b.url_publik} /></td>
                                <td className="row" style={{ gap: 12, flexWrap: 'nowrap' }}>
                                    <button type="button" className="link-btn" onClick={() => ubah(b)}>Ubah<span className="sr-only"> {b.judul}</span></button>
                                    <TombolHapus href={`/admin/berita/${b.id}`} konfirmasi={`Hapus berita "${b.judul}"?`} />
                                </td>
                            </tr>
                        )) : <Kosong judul="Belum ada berita" pesan="Tulis berita pertama melalui formulir di atas." ikon="dokumen" kecil kolom={7} />}
                    </tbody>
                </table></div>
            </section>
        </>
    );
}

function TabPengumuman({ pengumuman, status, url }) {
    const form = useForm(kosongPengumuman);
    const { data, setData, errors, processing } = form;
    const [kunciFile, setKunciFile] = useState(0);
    const isi = (k) => (e) => setData(k, e.target.value);

    function ubah(p) {
        form.clearErrors();
        setData({ id: p.id, judul: p.judul, isi: p.isi, penting: Boolean(p.penting), berlaku_sampai: p.berlaku_sampai ?? '', status: p.status, lampiran: null });
        document.getElementById('form-pengumuman')?.scrollIntoView({ behavior: 'smooth' });
    }
    function batal() { form.reset(); form.clearErrors(); setKunciFile((k) => k + 1); }
    function kirim(e) {
        e.preventDefault();
        form.transform((d) => ({ ...d, penting: d.penting ? 1 : 0 }));
        form.post(url.simpan_pengumuman, { forceFormData: true, preserveScroll: true, onSuccess: batal });
    }

    return (
        <>
            <form className="panel stack" id="form-pengumuman" onSubmit={kirim} noValidate>
                <div className="row-between">
                    <h2 style={{ margin: 0 }}>{data.id ? 'Ubah Pengumuman' : 'Buat Pengumuman'}</h2>
                    <span className="muted" style={{ fontSize: 13 }}>Tidak tampil lagi setelah tanggal "berlaku sampai"</span>
                </div>
                <div className="form-grid">
                    <Field label="Judul *" error={errors.judul} lebar="1 / -1"><input className="input" value={data.judul} onChange={isi('judul')} maxLength={255} required /></Field>
                    <Field label="Status *" error={errors.status}>
                        <select className="input" value={data.status} onChange={isi('status')}>{Object.entries(status).map(([k, l]) => <option key={k} value={k}>{l}</option>)}</select>
                    </Field>
                    <Field label="Berlaku sampai" error={errors.berlaku_sampai}><input className="input" type="date" value={data.berlaku_sampai} onChange={isi('berlaku_sampai')} /></Field>
                    <Field label="Lampiran (PDF ≤ 5 MB)" error={errors.lampiran}><InputBerkas key={kunciFile} jenis="dokumen" onPilih={(f) => setData('lampiran', f)} /></Field>
                    <label className="check" style={{ alignSelf: 'center' }}><input type="checkbox" checked={data.penting} onChange={(e) => setData('penting', e.target.checked)} /> Tandai penting (tampil paling atas)</label>
                    <Field label="Isi pengumuman *" error={errors.isi} lebar="1 / -1"><textarea className="input" rows={6} value={data.isi} onChange={isi('isi')} required /></Field>
                </div>
                <div className="form-actions">
                    <button className="btn btn-outline" type="button" onClick={batal}>{data.id ? 'Batal ubah' : 'Kosongkan'}</button>
                    <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan pengumuman'}</button>
                </div>
            </form>
            <section className="panel panel-flush">
                <div className="table-wrap" style={{ border: 'none' }}><table className="data" style={{ minWidth: 760 }}>
                    <caption className="sr-only">Daftar pengumuman</caption>
                    <thead><tr><th scope="col">Judul</th><th scope="col">Status</th><th scope="col">Terbit</th><th scope="col">Berlaku sampai</th><th scope="col">Lampiran</th><th scope="col">Publik</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        {pengumuman.length > 0 ? pengumuman.map((p) => (
                            <tr key={p.id}>
                                <td>{p.penting && <span className="badge badge-warn" style={{ marginRight: 6 }}>Penting</span>}<strong>{p.judul}</strong></td>
                                <td><Badge nilai={p.status} />{p.kedaluwarsa && <span className="muted" style={{ fontSize: 12 }}> (kedaluwarsa)</span>}</td>
                                <td>{p.diterbitkan_pada ? tanggal(p.diterbitkan_pada) : '–'}</td><td>{p.berlaku_sampai ? tanggal(p.berlaku_sampai) : 'Tanpa batas'}</td>
                                <td>{p.url_lampiran ? <a href={p.url_lampiran} target="_blank" rel="noopener">PDF<span className="sr-only"> (membuka tab baru)</span></a> : '–'}</td>
                                <td><TautanPublik href={p.kedaluwarsa ? null : p.url_publik} /></td>
                                <td className="row" style={{ gap: 12, flexWrap: 'nowrap' }}>
                                    <button type="button" className="link-btn" onClick={() => ubah(p)}>Ubah<span className="sr-only"> {p.judul}</span></button>
                                    <TombolHapus href={`/admin/pengumuman/${p.id}`} konfirmasi={`Hapus pengumuman "${p.judul}"?`} />
                                </td>
                            </tr>
                        )) : <Kosong judul="Belum ada pengumuman" ikon="kalender" kecil kolom={7} />}
                    </tbody>
                </table></div>
            </section>
        </>
    );
}

export default function KontenIndex({ tab = 'berita', berita = [], pengumuman = [], kategori = {}, status = {}, url = {} }) {
    return (
        <LayoutAdmin judul="Berita & Pengumuman" subjudul="Konten berstatus Terbit tampil di situs publik, terbaru lebih dulu">
            <Tabs id="konten" label="Jenis konten" awal={tab} tabs={[
                { kunci: 'berita', judul: `Berita (${berita.length})`, isi: <TabBerita berita={berita} kategori={kategori} status={status} url={url} /> },
                { kunci: 'pengumuman', judul: `Pengumuman (${pengumuman.length})`, isi: <TabPengumuman pengumuman={pengumuman} status={status} url={url} /> },
            ]} />
        </LayoutAdmin>
    );
}
