// PB-30 · Kelola Berita & Pengumuman (Admin Prodi / Editor) + tab Mitra kerja sama.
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
const kosongMitra = { id: '', kategori: 'industri', nama: '', bentuk_kerja_sama: '', tautan: '', urutan: 0, tampil: true, logo: null, hapus_logo: false };

function TautanPublik({ href }) {
    return href ? <a href={href} target="_blank" rel="noopener">Lihat<span className="sr-only"> (membuka tab baru)</span></a> : <span className="muted">–</span>;
}

function FormBerita({ item, kategori, status, url, selesai }) {
    const form = useForm(item ? {
        id: item.id, judul: item.judul, kategori: item.kategori,
        ringkasan: item.ringkasan ?? '', isi: item.isi, status: item.status, gambar: null,
    } : kosongBerita);
    const { data, setData, errors, processing } = form;
    const isi = (k) => (e) => setData(k, e.target.value);

    function kirim(e) {
        e.preventDefault();
        form.post(url.simpan_berita, { forceFormData: true, preserveScroll: true, onSuccess: selesai });
    }

    return (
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
                <Field label="Gambar utama (JPG/PNG ≤ 2 MB)" error={errors.gambar}><InputBerkas jenis="foto" onPilih={(f) => setData('gambar', f)} /></Field>
                <Field label="Ringkasan (tampil di kartu berita)" error={errors.ringkasan} lebar="1 / -1"><textarea className="input" rows={2} value={data.ringkasan} onChange={isi('ringkasan')} maxLength={500} /></Field>
                <Field label="Isi berita *" error={errors.isi} lebar="1 / -1"><textarea className="input" rows={8} value={data.isi} onChange={isi('isi')} required placeholder="Pisahkan paragraf dengan baris baru." /></Field>
            </div>
            <div className="form-actions">
                <button className="btn btn-outline" type="button" onClick={selesai}>{data.id ? 'Batal ubah' : 'Batal'}</button>
                <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan berita'}</button>
            </div>
        </form>
    );
}

function FormPengumuman({ item, status, url, selesai }) {
    const form = useForm(item ? {
        id: item.id, judul: item.judul, isi: item.isi, penting: Boolean(item.penting),
        berlaku_sampai: item.berlaku_sampai ?? '', status: item.status, lampiran: null,
    } : kosongPengumuman);
    const { data, setData, errors, processing } = form;
    const isi = (k) => (e) => setData(k, e.target.value);

    function kirim(e) {
        e.preventDefault();
        form.transform((d) => ({ ...d, penting: d.penting ? 1 : 0 }));
        form.post(url.simpan_pengumuman, { forceFormData: true, preserveScroll: true, onSuccess: selesai });
    }

    return (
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
                <Field label="Lampiran (PDF ≤ 5 MB)" error={errors.lampiran}><InputBerkas jenis="dokumen" onPilih={(f) => setData('lampiran', f)} /></Field>
                <label className="check" style={{ alignSelf: 'center' }}><input type="checkbox" checked={data.penting} onChange={(e) => setData('penting', e.target.checked)} /> Tandai penting (tampil paling atas)</label>
                <Field label="Isi pengumuman *" error={errors.isi} lebar="1 / -1"><textarea className="input" rows={6} value={data.isi} onChange={isi('isi')} required /></Field>
            </div>
            <div className="form-actions">
                <button className="btn btn-outline" type="button" onClick={selesai}>{data.id ? 'Batal ubah' : 'Batal'}</button>
                <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan pengumuman'}</button>
            </div>
        </form>
    );
}

function FormMitra({ item, kategoriMitra, url, selesai }) {
    const form = useForm(item ? {
        id: item.id, kategori: item.kategori, nama: item.nama, bentuk_kerja_sama: item.bentuk_kerja_sama,
        tautan: item.tautan ?? '', urutan: item.urutan ?? 0, tampil: Boolean(item.tampil), logo: null, hapus_logo: false,
    } : kosongMitra);
    const { data, setData, errors, processing } = form;
    const isi = (k) => (e) => setData(k, e.target.value);

    function kirim(e) {
        e.preventDefault();
        form.transform((d) => ({ ...d, tampil: d.tampil ? 1 : 0, hapus_logo: d.hapus_logo ? 1 : 0 }));
        form.post(url.simpan_mitra, { forceFormData: true, preserveScroll: true, onSuccess: selesai });
    }

    return (
        <form className="panel stack" id="form-mitra" onSubmit={kirim} noValidate>
            <div className="row-between">
                <h2 style={{ margin: 0 }}>{data.id ? 'Ubah Mitra' : 'Tambah Mitra'}</h2>
                <a className="muted" href={url.mitra_publik} target="_blank" rel="noopener" style={{ fontSize: 13 }}>Lihat di halaman Profil<span className="sr-only"> (membuka tab baru)</span></a>
            </div>
            <div className="form-grid">
                <Field label="Nama mitra *" error={errors.nama} lebar="1 / -1"><input className="input" value={data.nama} onChange={isi('nama')} maxLength={190} required /></Field>
                <Field label="Kategori *" error={errors.kategori}>
                    <select className="input" value={data.kategori} onChange={isi('kategori')}>{Object.entries(kategoriMitra).map(([k, l]) => <option key={k} value={k}>{l}</option>)}</select>
                </Field>
                <Field label="Urutan tampil (kecil = lebih dulu)" error={errors.urutan}><input className="input" type="number" min={0} max={9999} value={data.urutan} onChange={isi('urutan')} /></Field>
                <Field label="Bentuk kerja sama *" error={errors.bentuk_kerja_sama} lebar="1 / -1"><textarea className="input" rows={4} value={data.bentuk_kerja_sama} onChange={isi('bentuk_kerja_sama')} maxLength={1000} required /></Field>
                <Field label="Tautan situs mitra (opsional)" error={errors.tautan}><input className="input" type="url" value={data.tautan} onChange={isi('tautan')} maxLength={500} placeholder="https://" /></Field>
                <Field label="Logo (JPG/PNG ≤ 2 MB, opsional)" error={errors.logo}><InputBerkas jenis="foto" onPilih={(f) => setData('logo', f)} /></Field>
                <label className="check" style={{ alignSelf: 'center' }}><input type="checkbox" checked={data.tampil} onChange={(e) => setData('tampil', e.target.checked)} /> Tampilkan di situs</label>
                {item?.logo_url && (
                    <label className="check" style={{ alignSelf: 'center' }}><input type="checkbox" checked={data.hapus_logo} onChange={(e) => setData('hapus_logo', e.target.checked)} /> Hapus logo saat ini</label>
                )}
            </div>
            <div className="form-actions">
                <button className="btn btn-outline" type="button" onClick={selesai}>{data.id ? 'Batal ubah' : 'Batal'}</button>
                <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan mitra'}</button>
            </div>
        </form>
    );
}

export default function KontenIndex({ tab = 'berita', berita = [], pengumuman = [], mitra = [], kategori = {}, kategoriMitra = {}, status = {}, url = {} }) {
    const [tabAktif, setTabAktif] = useState(tab);
    const [modeForm, setModeForm] = useState(null);
    const [editItem, setEditItem] = useState(null);

    function bukaForm(jenis, item = null) {
        setTabAktif(jenis);
        setEditItem(item);
        setModeForm(jenis);
    }

    function tutupForm() {
        setEditItem(null);
        setModeForm(null);
    }

    return (
        <LayoutAdmin
            judul="Berita, Pengumuman & Mitra"
            subjudul={modeForm === 'berita' ? (editItem ? `Ubah berita: ${editItem.judul}` : 'Tulis berita baru') : modeForm === 'pengumuman' ? (editItem ? `Ubah pengumuman: ${editItem.judul}` : 'Buat pengumuman baru') : modeForm === 'mitra' ? (editItem ? `Ubah mitra: ${editItem.nama}` : 'Tambah mitra baru') : 'Konten berstatus Terbit tampil di situs publik, terbaru lebih dulu'}
            aksi={
                modeForm ? (
                    <button className="btn btn-outline" type="button" onClick={tutupForm}>
                        ← Kembali ke {modeForm === 'berita' ? 'Daftar Berita' : modeForm === 'mitra' ? 'Daftar Mitra' : 'Daftar Pengumuman'}
                    </button>
                ) : (
                    <button className="btn" type="button" onClick={() => bukaForm(tabAktif)}>
                        {tabAktif === 'pengumuman' ? '+ Buat Pengumuman' : tabAktif === 'mitra' ? '+ Tambah Mitra' : '+ Tulis Berita'}
                    </button>
                )
            }
        >
            {modeForm === 'berita' ? (
                <FormBerita key={`berita-${editItem?.id ?? 'baru'}`} item={editItem} kategori={kategori} status={status} url={url} selesai={tutupForm} />
            ) : modeForm === 'pengumuman' ? (
                <FormPengumuman key={`pengumuman-${editItem?.id ?? 'baru'}`} item={editItem} status={status} url={url} selesai={tutupForm} />
            ) : modeForm === 'mitra' ? (
                <FormMitra key={`mitra-${editItem?.id ?? 'baru'}`} item={editItem} kategoriMitra={kategoriMitra} url={url} selesai={tutupForm} />
            ) : (
                <Tabs key={tabAktif} id="konten" label="Jenis konten" awal={tabAktif} tabs={[
                    {
                        kunci: 'berita',
                        judul: `Berita (${berita.length})`,
                        isi: (
                            <section className="panel panel-flush">
                                <div className="table-toolbar">
                                    <span className="muted field-grow" style={{ fontSize: 13 }}>Kelola artikel berita program studi</span>
                                    <a className="btn btn-outline btn-sm" href={url.berita_publik} target="_blank" rel="noopener">Halaman publik<span className="sr-only"> (membuka tab baru)</span></a>
                                    <button className="btn btn-sm" type="button" onClick={() => bukaForm('berita')}>+ Tulis Berita</button>
                                </div>
                                <div className="table-wrap" style={{ border: 'none' }}><table className="data" style={{ minWidth: 760 }}>
                                    <caption className="sr-only">Daftar berita</caption>
                                    <thead><tr><th scope="col">Judul</th><th scope="col">Kategori</th><th scope="col">Status</th><th scope="col">Terbit</th><th scope="col">Penulis</th><th scope="col">Publik</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                                    <tbody>
                                        {berita.length > 0 ? berita.map((b) => (
                                            <tr key={b.id}>
                                                <td><strong>{b.judul}</strong></td><td>{kategori[b.kategori]}</td><td><Badge nilai={b.status} /></td>
                                                <td>{b.diterbitkan_pada ? tanggal(b.diterbitkan_pada) : '–'}</td><td>{b.penulis}</td><td><TautanPublik href={b.url_publik} /></td>
                                                <td className="row" style={{ gap: 12, flexWrap: 'nowrap' }}>
                                                    <button type="button" className="link-btn" onClick={() => bukaForm('berita', b)}>Ubah<span className="sr-only"> {b.judul}</span></button>
                                                    <TombolHapus href={`/admin/berita/${b.id}`} konfirmasi={`Hapus berita "${b.judul}"?`} />
                                                </td>
                                            </tr>
                                        )) : <Kosong judul="Belum ada berita" pesan='Tulis berita pertama melalui tombol "+ Tulis Berita" di atas.' ikon="dokumen" kecil kolom={7} />}
                                    </tbody>
                                </table></div>
                            </section>
                        ),
                    },
                    {
                        kunci: 'pengumuman',
                        judul: `Pengumuman (${pengumuman.length})`,
                        isi: (
                            <section className="panel panel-flush">
                                <div className="table-toolbar">
                                    <span className="muted field-grow" style={{ fontSize: 13 }}>Kelola pengumuman program studi</span>
                                    <button className="btn btn-sm" type="button" onClick={() => bukaForm('pengumuman')}>+ Buat Pengumuman</button>
                                </div>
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
                                                    <button type="button" className="link-btn" onClick={() => bukaForm('pengumuman', p)}>Ubah<span className="sr-only"> {p.judul}</span></button>
                                                    <TombolHapus href={`/admin/pengumuman/${p.id}`} konfirmasi={`Hapus pengumuman "${p.judul}"?`} />
                                                </td>
                                            </tr>
                                        )) : <Kosong judul="Belum ada pengumuman" pesan='Buat pengumuman pertama melalui tombol "+ Buat Pengumuman" di atas.' ikon="kalender" kecil kolom={7} />}
                                    </tbody>
                                </table></div>
                            </section>
                        ),
                    },
                    {
                        kunci: 'mitra',
                        judul: `Mitra (${mitra.length})`,
                        isi: (
                            <section className="panel panel-flush">
                                <div className="table-toolbar">
                                    <span className="muted field-grow" style={{ fontSize: 13 }}>Mitra yang ditandai "Tampil" muncul di Beranda dan halaman Profil (bagian Mitra), dikelompokkan per kategori</span>
                                    <a className="btn btn-outline btn-sm" href={url.mitra_publik} target="_blank" rel="noopener">Halaman publik<span className="sr-only"> (membuka tab baru)</span></a>
                                    <button className="btn btn-sm" type="button" onClick={() => bukaForm('mitra')}>+ Tambah Mitra</button>
                                </div>
                                <div className="table-wrap" style={{ border: 'none' }}><table className="data" style={{ minWidth: 820 }}>
                                    <caption className="sr-only">Daftar mitra kerja sama</caption>
                                    <thead><tr><th scope="col">Nama mitra</th><th scope="col">Kategori</th><th scope="col">Bentuk kerja sama</th><th scope="col">Urutan</th><th scope="col">Situs</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                                    <tbody>
                                        {mitra.length > 0 ? mitra.map((m) => (
                                            <tr key={m.id}>
                                                <td><div className="row" style={{ gap: 10, flexWrap: 'nowrap' }}>{m.logo_url && <img src={m.logo_url} alt="" style={{ height: 32, width: 'auto', maxWidth: 80, objectFit: 'contain', background: '#fff', borderRadius: 4 }} />}<strong>{m.nama}</strong></div></td>
                                                <td>{kategoriMitra[m.kategori] ?? m.kategori}</td>
                                                <td style={{ maxWidth: 360 }}><span className="muted" style={{ fontSize: 13 }}>{m.bentuk_kerja_sama.length > 120 ? `${m.bentuk_kerja_sama.slice(0, 120)}…` : m.bentuk_kerja_sama}</span></td>
                                                <td>{m.urutan}</td>
                                                <td>{m.tampil ? <span className="badge badge-ok">Tampil</span> : <span className="badge">Disembunyikan</span>}</td>
                                                <td className="row" style={{ gap: 12, flexWrap: 'nowrap' }}>
                                                    <button type="button" className="link-btn" onClick={() => bukaForm('mitra', m)}>Ubah<span className="sr-only"> {m.nama}</span></button>
                                                    <TombolHapus href={`/admin/mitra/${m.id}`} konfirmasi={`Hapus mitra "${m.nama}"?`} />
                                                </td>
                                            </tr>
                                        )) : <Kosong judul="Belum ada mitra" pesan='Tambahkan mitra melalui tombol "+ Tambah Mitra" di atas.' ikon="dokumen" kecil kolom={6} />}
                                    </tbody>
                                </table></div>
                            </section>
                        ),
                    },
                ]} />
            )}
        </LayoutAdmin>
    );
}
