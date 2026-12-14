// PB-30, REQ-FU-31 & REQ-FU-37 · Kelola Kurikulum, Mata Kuliah & Keterkaitan RPS (Admin Prodi).
// Kurikulum yang ditandai "aktif" ditampilkan di halaman publik /kurikulum.
import { Link, router, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import Field from '../../../Components/Field';
import InputBerkas from '../../../Components/InputBerkas';
import Kosong from '../../../Components/Kosong';
import Pager from '../../../Components/Pager';
import TombolHapus from '../../../Components/TombolHapus';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import { ukuranFile } from '../../../lib/berkas';
import { tanggalJam } from '../../../lib/format';

function FormKurikulum({ edit, url, selesai }) {
    const awal = {
        id: edit?.id ?? '',
        nama: edit?.nama ?? '',
        tahun_berlaku: edit?.tahun_berlaku ?? String(new Date().getFullYear()),
        aktif: edit ? Boolean(edit.aktif) : false,
        sk: null,
    };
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
                <Field label="Nama kurikulum *" error={errors.nama}>
                    <input className="input" value={data.nama} onChange={(e) => setData('nama', e.target.value)} placeholder="Kurikulum OBE 2024" maxLength={150} />
                </Field>
                <Field label="Tahun berlaku *" error={errors.tahun_berlaku}>
                    <input className="input" type="number" min="2000" max="2100" value={data.tahun_berlaku} onChange={(e) => setData('tahun_berlaku', e.target.value)} />
                </Field>
                <Field label="SK kurikulum (PDF ≤ 5 MB)" error={errors.sk}>
                    <InputBerkas jenis="dokumen" onPilih={(f) => setData('sk', f)} />
                </Field>
                <label className="check" style={{ alignSelf: 'center' }}>
                    <input type="checkbox" checked={data.aktif} onChange={(e) => setData('aktif', e.target.checked)} /> Jadikan kurikulum aktif (tampil di situs)
                </label>
            </div>
            <div className="form-actions">
                <button className="btn btn-outline" type="button" onClick={selesai}>Batal</button>
                <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan kurikulum'}</button>
            </div>
        </form>
    );
}

function FormMk({ kurikulum, edit, berkasRpsTersedia = [], url, selesai }) {
    const form = useForm({
        kurikulum_id: kurikulum.id,
        id: edit?.id ?? '',
        kode: edit?.kode ?? '',
        nama: edit?.nama ?? '',
        sks: edit?.sks ?? 3,
        sifat: edit?.sifat ?? 'wajib',
        semester: edit?.semester ?? 1,
        deskripsi: edit?.deskripsi ?? '',
        rps: null,
        rps_berkas_id: '',
        hapus_rps: false,
    });
    const { data, setData, errors, processing } = form;
    const isi = (k) => (e) => setData(k, e.target.value);

    function kirim(e) {
        e.preventDefault();
        form.transform((d) => ({ ...d, hapus_rps: d.hapus_rps ? 1 : 0 }));
        form.post(url.simpan_mk, { forceFormData: true, preserveScroll: true, onSuccess: selesai });
    }

    return (
        <form className="panel stack" id="form-mk" onSubmit={kirim} noValidate>
            <h2 style={{ margin: 0 }}>
                {edit ? `Ubah ${edit.kode}` : 'Tambah Mata Kuliah'}
                <span className="muted" style={{ fontSize: 14, fontWeight: 500 }}> · {kurikulum.nama}</span>
            </h2>
            <div className="form-grid">
                <Field label="Kode *" error={errors.kode}>
                    <input className="input mono" value={data.kode} onChange={isi('kode')} placeholder="IF2201" maxLength={20} />
                </Field>
                <Field label="Nama mata kuliah *" error={errors.nama}>
                    <input className="input" value={data.nama} onChange={isi('nama')} maxLength={190} />
                </Field>
                <Field label="SKS *" error={errors.sks}>
                    <input className="input" type="number" min="1" max="12" value={data.sks} onChange={isi('sks')} />
                </Field>
                <Field label="Semester *" error={errors.semester}>
                    <select className="input" value={data.semester} onChange={isi('semester')}>
                        {Array.from({ length: 14 }, (_, i) => <option key={i} value={i + 1}>Semester {i + 1}</option>)}
                    </select>
                </Field>
                <Field label="Sifat *" error={errors.sifat}>
                    <select className="input" value={data.sifat} onChange={isi('sifat')}>
                        <option value="wajib">Wajib</option>
                        <option value="pilihan">Pilihan</option>
                    </select>
                </Field>
                <Field label="Unggah RPS baru (PDF ≤ 5 MB)" error={errors.rps}>
                    <InputBerkas
                        jenis="dokumen"
                        onPilih={(f) => {
                            setData('rps', f);
                            if (f) {
                                setData('rps_berkas_id', '');
                                setData('hapus_rps', false);
                            }
                        }}
                    />
                </Field>
                <Field label="Atau pilih berkas RPS tersedia" error={errors.rps_berkas_id}>
                    <select
                        className="input"
                        value={data.rps_berkas_id}
                        onChange={(e) => {
                            setData('rps_berkas_id', e.target.value);
                            if (e.target.value) {
                                setData('rps', null);
                                setData('hapus_rps', false);
                            }
                        }}
                    >
                        <option value="">— Tidak memilih dari daftar —</option>
                        {berkasRpsTersedia.map((b) => (
                            <option key={b.id} value={b.id}>
                                {b.nama_asli} ({ukuranFile(b.ukuran_byte)})
                            </option>
                        ))}
                    </select>
                </Field>
                {edit?.url_rps && (
                    <div className="stack" style={{ gap: 6, gridColumn: '1 / -1', padding: 12, borderRadius: 10, background: 'var(--info-bg, #f4f7fb)' }}>
                        <div className="row-between" style={{ gap: 12 }}>
                            <span style={{ fontSize: 14 }}>
                                RPS saat ini: <strong>{edit.rps_nama ?? 'Berkas RPS.pdf'}</strong>
                                {edit.rps_ukuran ? ` (${ukuranFile(edit.rps_ukuran)})` : ''}
                            </span>
                            <a className="btn btn-outline btn-sm" href={edit.url_rps} target="_blank" rel="noopener">
                                Lihat PDF<span className="sr-only"> (membuka tab baru)</span>
                            </a>
                        </div>
                        <label className="check" style={{ fontSize: 13 }}>
                            <input
                                type="checkbox"
                                checked={data.hapus_rps}
                                onChange={(e) => {
                                    setData('hapus_rps', e.target.checked);
                                    if (e.target.checked) {
                                        setData('rps', null);
                                        setData('rps_berkas_id', '');
                                    }
                                }}
                            /> Lepas berkas RPS saat ini
                        </label>
                    </div>
                )}
                <Field label="Deskripsi singkat" error={errors.deskripsi} lebar="1 / -1">
                    <textarea className="input" rows={3} value={data.deskripsi} onChange={isi('deskripsi')} />
                </Field>
            </div>
            <div className="form-actions">
                <button className="btn btn-outline" type="button" onClick={selesai}>Batal</button>
                <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan mata kuliah'}</button>
            </div>
        </form>
    );
}

function FormRps({ kurikulum, mk, berkasRpsTersedia = [], url, selesai }) {
    const [modeSumber, setModeSumber] = useState('unggah');
    const [cariBerkas, setCariBerkas] = useState('');
    const form = useForm({
        kurikulum_id: kurikulum.id,
        rps: null,
        rps_berkas_id: mk?.rps_berkas_id ? String(mk.rps_berkas_id) : '',
    });
    const { data, setData, errors, processing } = form;

    const berkasTampil = useMemo(() => {
        const q = cariBerkas.trim().toLowerCase();
        if (!q) {
            return berkasRpsTersedia;
        }
        return berkasRpsTersedia.filter((b) => String(b.nama_asli ?? '').toLowerCase().includes(q));
    }, [berkasRpsTersedia, cariBerkas]);

    const berkasDipilih = useMemo(
        () => berkasRpsTersedia.find((b) => String(b.id) === String(data.rps_berkas_id)) ?? null,
        [berkasRpsTersedia, data.rps_berkas_id]
    );

    function pilihMode(mode) {
        setModeSumber(mode);
        form.clearErrors();
        if (mode === 'unggah') {
            setData('rps_berkas_id', '');
        } else {
            setData('rps', null);
        }
    }

    function kirim(e) {
        e.preventDefault();
        form.post(`/admin/kurikulum/mk/${mk.id}/rps`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: selesai,
        });
    }

    return (
        <form className="panel stack" id="form-rps" onSubmit={kirim} noValidate>
            <div className="row-between" style={{ gap: 12 }}>
                <div>
                    <h2 style={{ margin: 0 }}>Kaitkan Berkas RPS · {mk.kode}</h2>
                    <p className="muted" style={{ margin: '4px 0 0', fontSize: 14 }}>
                        {mk.nama} · Semester {mk.semester} · {mk.sks} SKS · {kurikulum.nama}
                    </p>
                </div>
            </div>

            <div className="panel" style={{ background: 'var(--info-bg, #f6f8fc)', padding: 14 }}>
                {mk.url_rps ? (
                    <div className="row-between" style={{ gap: 12, flexWrap: 'wrap' }}>
                        <div className="stack" style={{ gap: 2 }}>
                            <span style={{ fontSize: 13 }} className="muted">Berkas RPS terpasang saat ini</span>
                            <strong>{mk.rps_nama ?? 'Berkas RPS.pdf'}</strong>
                            <span className="muted" style={{ fontSize: 13 }}>
                                {mk.rps_ukuran ? ukuranFile(mk.rps_ukuran) : 'PDF'}
                                {mk.rps_dibuat ? ` · Diunggah ${tanggalJam(mk.rps_dibuat)}` : ''}
                            </span>
                        </div>
                        <div className="row" style={{ gap: 10 }}>
                            <a className="btn btn-outline btn-sm" href={mk.url_rps} target="_blank" rel="noopener">
                                Lihat PDF<span className="sr-only"> (membuka tab baru)</span>
                            </a>
                            <TombolHapus
                                href={`/admin/kurikulum/mk/${mk.id}/rps?k=${kurikulum.id}`}
                                konfirmasi={`Lepas berkas RPS dari mata kuliah ${mk.kode} ${mk.nama}?`}
                                pesan="Berkas akan dilepas dari mata kuliah ini dan tidak lagi tampil di halaman publik."
                                teksYa="Ya, lepas RPS"
                            >
                                Lepas RPS
                            </TombolHapus>
                        </div>
                    </div>
                ) : (
                    <span className="muted" style={{ fontSize: 14 }}>Belum ada berkas RPS yang dikaitkan pada mata kuliah ini.</span>
                )}
            </div>

            <div className="chips" role="group" aria-label="Pilih sumber berkas RPS">
                <button
                    type="button"
                    className="chip"
                    aria-pressed={modeSumber === 'unggah'}
                    onClick={() => pilihMode('unggah')}
                >
                    Unggah Berkas PDF Baru
                </button>
                <button
                    type="button"
                    className="chip"
                    aria-pressed={modeSumber === 'daftar'}
                    onClick={() => pilihMode('daftar')}
                >
                    Pilih dari Berkas Tersedia ({berkasRpsTersedia.length})
                </button>
            </div>

            {modeSumber === 'unggah' ? (
                <Field label="Berkas RPS (PDF ≤ 5 MB) *" error={errors.rps}>
                    <InputBerkas
                        jenis="dokumen"
                        onPilih={(f) => {
                            setData('rps', f);
                            setData('rps_berkas_id', '');
                        }}
                    />
                </Field>
            ) : (
                <div className="stack" style={{ gap: 12 }}>
                    <Field label="Cari berkas PDF yang sudah diunggah" lebar="1 / -1">
                        <input
                            className="input"
                            type="search"
                            value={cariBerkas}
                            onChange={(e) => setCariBerkas(e.target.value)}
                            placeholder="Ketik nama berkas PDF…"
                            maxLength={100}
                        />
                    </Field>
                    <Field label="Pilih berkas RPS *" error={errors.rps_berkas_id} lebar="1 / -1">
                        <select
                            className="input"
                            value={data.rps_berkas_id}
                            onChange={(e) => {
                                setData('rps_berkas_id', e.target.value);
                                setData('rps', null);
                            }}
                        >
                            <option value="">— Pilih berkas PDF —</option>
                            {berkasTampil.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {b.nama_asli} · {ukuranFile(b.ukuran_byte)}
                                    {b.dipakai_count > 0 ? ` (dipakai ${b.dipakai_count} MK)` : ''}
                                </option>
                            ))}
                        </select>
                    </Field>
                    {berkasDipilih && (
                        <div className="row" style={{ gap: 10, alignItems: 'center' }}>
                            <a className="btn btn-outline btn-sm" href={berkasDipilih.url} target="_blank" rel="noopener">
                                Pratinjau PDF terpilih<span className="sr-only"> (membuka tab baru)</span>
                            </a>
                            <span className="muted" style={{ fontSize: 13 }}>
                                {berkasDipilih.nama_asli} · {ukuranFile(berkasDipilih.ukuran_byte)}
                            </span>
                        </div>
                    )}
                    {url.unggah && (
                        <p className="muted" style={{ margin: 0, fontSize: 13 }}>
                            Ingin mengunggah banyak PDF RPS sekaligus? Gunakan menu{' '}
                            <Link href={url.unggah}>Unggah Banyak File</Link>, lalu kaitkan berkasnya di sini.
                        </p>
                    )}
                </div>
            )}

            <div className="form-actions">
                <button className="btn btn-outline" type="button" onClick={selesai}>Batal</button>
                <button className="btn btn-solid" type="submit" disabled={processing}>
                    {processing ? 'Menyimpan…' : 'Kaitkan Berkas RPS'}
                </button>
            </div>
        </form>
    );
}

export default function KurikulumIndex({
    daftar = [],
    paginasiKurikulum = null,
    filterKurikulum = {},
    pilih = null,
    ringkasanMk = {},
    semesterPilihan = [],
    mataKuliah = [],
    paginasiMk = null,
    filterMk = {},
    berkasRpsTersedia = [],
    url = {},
}) {
    const [modeForm, setModeForm] = useState(null);
    const [editK, setEditK] = useState(null);
    const [editMk, setEditMk] = useState(null);
    const [rpsMk, setRpsMk] = useState(null);
    const [versi, setVersi] = useState(0); // memaksa formulir kosong lagi setelah simpan

    const [qk, setQk] = useState(filterKurikulum.qk ?? '');
    const [fm, setFm] = useState({
        q: filterMk.q ?? '',
        semester: filterMk.semester ? String(filterMk.semester) : '',
        sifat: filterMk.sifat ?? '',
        rps: filterMk.rps ?? '',
    });

    useEffect(() => {
        setQk(filterKurikulum.qk ?? '');
    }, [filterKurikulum.qk]);

    useEffect(() => {
        setFm({
            q: filterMk.q ?? '',
            semester: filterMk.semester ? String(filterMk.semester) : '',
            sifat: filterMk.sifat ?? '',
            rps: filterMk.rps ?? '',
        });
    }, [filterMk.q, filterMk.semester, filterMk.sifat, filterMk.rps]);

    const segar = () => {
        setModeForm(null);
        setEditK(null);
        setEditMk(null);
        setRpsMk(null);
        setVersi((v) => v + 1);
    };

    const adaFilterKurikulum = Boolean(filterKurikulum.qk);
    const adaFilterMk = Boolean(filterMk.q || filterMk.semester || filterMk.sifat || filterMk.rps);

    function navigasi(ubah = {}) {
        const dasar = {
            k: pilih?.id ?? '',
            qk: filterKurikulum.qk ?? '',
            hk: paginasiKurikulum?.halaman > 1 ? paginasiKurikulum.halaman : '',
            q: filterMk.q ?? '',
            semester: filterMk.semester ?? '',
            sifat: filterMk.sifat ?? '',
            rps: filterMk.rps ?? '',
            halaman: paginasiMk?.halaman > 1 ? paginasiMk.halaman : '',
            ...ubah,
        };
        const params = Object.fromEntries(Object.entries(dasar).filter(([, v]) => v !== '' && v !== null && v !== undefined));
        router.get(url.index, params, { preserveState: true, preserveScroll: true });
    }

    function cariKurikulumSubmit(e) {
        e.preventDefault();
        navigasi({ qk, hk: '' });
    }

    function filterMkSubmit(e) {
        e.preventDefault();
        navigasi({ ...fm, halaman: '' });
    }

    const subjudul = modeForm === 'kurikulum'
        ? (editK ? `Ubah kurikulum ${editK.nama}` : 'Tambah kurikulum baru')
        : modeForm === 'mk'
            ? (editMk ? `Ubah mata kuliah ${editMk.kode}` : `Tambah mata kuliah · ${pilih?.nama ?? ''}`)
            : modeForm === 'rps'
                ? `Kaitkan berkas RPS · ${rpsMk?.kode ?? ''}`
                : 'Kurikulum aktif tampil di halaman publik per semester';

    return (
        <LayoutAdmin
            judul="Kurikulum & RPS"
            subjudul={subjudul}
            aksi={
                modeForm ? (
                    <button className="btn btn-outline" type="button" onClick={segar}>← Kembali ke Daftar Kurikulum</button>
                ) : (
                    <>
                        <a className="btn btn-outline" href={url.publik} target="_blank" rel="noopener">
                            Lihat halaman publik<span className="sr-only"> (membuka tab baru)</span>
                        </a>
                        <button className="btn" type="button" onClick={() => { setEditK(null); setModeForm('kurikulum'); }}>
                            + Tambah Kurikulum
                        </button>
                    </>
                )
            }
        >
            {modeForm === 'kurikulum' ? (
                <FormKurikulum key={`k-${editK?.id ?? 'baru'}-${versi}`} edit={editK} url={url} selesai={segar} />
            ) : modeForm === 'mk' && pilih ? (
                <FormMk
                    key={`mk-${editMk?.id ?? 'baru'}-${versi}`}
                    kurikulum={pilih}
                    edit={editMk}
                    berkasRpsTersedia={berkasRpsTersedia}
                    url={url}
                    selesai={segar}
                />
            ) : modeForm === 'rps' && pilih && rpsMk ? (
                <FormRps
                    key={`rps-${rpsMk.id}-${versi}`}
                    kurikulum={pilih}
                    mk={rpsMk}
                    berkasRpsTersedia={berkasRpsTersedia}
                    url={url}
                    selesai={segar}
                />
            ) : (
                <>
                    <section className="panel panel-flush">
                        <form className="table-toolbar" role="search" onSubmit={cariKurikulumSubmit}>
                            <label className="field-grow">
                                <span className="sr-only">Cari kurikulum</span>
                                <input
                                    className="input"
                                    type="search"
                                    value={qk}
                                    onChange={(e) => setQk(e.target.value)}
                                    placeholder="Cari nama kurikulum atau tahun berlaku…"
                                    maxLength={100}
                                />
                            </label>
                            <button className="btn btn-outline" type="submit">Terapkan</button>
                            {adaFilterKurikulum && (
                                <button
                                    className="btn btn-outline"
                                    type="button"
                                    onClick={() => { setQk(''); navigasi({ qk: '', hk: '' }); }}
                                >
                                    Reset
                                </button>
                            )}
                        </form>
                        <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                            <table className="data" style={{ minWidth: 640 }}>
                                <caption className="sr-only">Daftar kurikulum</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Kurikulum</th>
                                        <th scope="col">Tahun</th>
                                        <th scope="col">Mata kuliah</th>
                                        <th scope="col">Total SKS</th>
                                        <th scope="col">Status</th>
                                        <th scope="col"><span className="sr-only">Aksi</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {daftar.length > 0 ? daftar.map((k) => (
                                        <tr
                                            key={k.id}
                                            aria-current={pilih?.id === k.id ? 'true' : undefined}
                                            style={pilih?.id === k.id ? { background: 'var(--info-bg)' } : undefined}
                                        >
                                            <td>
                                                <button
                                                    type="button"
                                                    className="link-btn"
                                                    style={{ fontWeight: 700, textAlign: 'left' }}
                                                    onClick={() => navigasi({ k: k.id, q: '', semester: '', sifat: '', rps: '', halaman: '' })}
                                                >
                                                    {k.nama}
                                                </button>
                                                {k.url_sk && (
                                                    <>
                                                        {' · '}
                                                        <a href={k.url_sk} target="_blank" rel="noopener">
                                                            SK<span className="sr-only"> (membuka tab baru)</span>
                                                        </a>
                                                    </>
                                                )}
                                            </td>
                                            <td>{k.tahun_berlaku}</td>
                                            <td>{k.jumlah_mk}</td>
                                            <td>{k.total_sks ?? 0}</td>
                                            <td>{k.aktif ? <span className="badge badge-ok">Aktif</span> : <span className="badge badge-outline">Tidak aktif</span>}</td>
                                            <td className="row" style={{ gap: 12, flexWrap: 'nowrap' }}>
                                                <button type="button" className="link-btn" onClick={() => { setEditK(k); setModeForm('kurikulum'); }}>
                                                    Ubah<span className="sr-only"> {k.nama}</span>
                                                </button>
                                                {!k.aktif && (
                                                    <TombolHapus
                                                        href={`/admin/kurikulum/${k.id}`}
                                                        konfirmasi={`Hapus ${k.nama} beserta sebaran mata kuliahnya?`}
                                                    />
                                                )}
                                            </td>
                                        </tr>
                                    )) : (
                                        <Kosong
                                            judul={adaFilterKurikulum ? 'Kurikulum tidak ditemukan' : 'Belum ada kurikulum'}
                                            pesan={adaFilterKurikulum ? 'Ubah kata kunci pencarian kurikulum.' : 'Buat kurikulum pertama melalui tombol "+ Tambah Kurikulum" di atas.'}
                                            ikon={adaFilterKurikulum ? 'cari' : 'dokumen'}
                                            kecil
                                            kolom={6}
                                        />
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <Pager
                            paginasi={paginasiKurikulum}
                            satuan="kurikulum"
                            keHalaman={(n) => navigasi({ hk: n > 1 ? n : '' })}
                        />
                    </section>

                    {pilih && (
                        <section className="panel panel-flush">
                            <div className="row-between" style={{ padding: '16px 18px 0', gap: 12 }}>
                                <div>
                                    <h2 style={{ margin: 0 }}>Sebaran Mata Kuliah &amp; RPS · {pilih.nama}</h2>
                                    <span className="muted" style={{ fontSize: 13 }}>
                                        {ringkasanMk.total_mk ?? 0} mata kuliah · {ringkasanMk.total_sks ?? 0} SKS · {ringkasanMk.jumlah_rps ?? 0} RPS terkait
                                    </span>
                                </div>
                                <button className="btn btn-sm" type="button" onClick={() => { setEditMk(null); setModeForm('mk'); }}>
                                    + Tambah Mata Kuliah
                                </button>
                            </div>

                            <form className="table-toolbar" role="search" onSubmit={filterMkSubmit}>
                                <label className="field-grow">
                                    <span className="sr-only">Cari mata kuliah</span>
                                    <input
                                        className="input"
                                        type="search"
                                        value={fm.q}
                                        onChange={(e) => setFm({ ...fm, q: e.target.value })}
                                        placeholder="Cari kode atau nama mata kuliah…"
                                        maxLength={100}
                                    />
                                </label>
                                <label>
                                    <span className="sr-only">Semester</span>
                                    <select
                                        className="input"
                                        style={{ width: 'auto' }}
                                        value={fm.semester}
                                        onChange={(e) => {
                                            const nilai = e.target.value;
                                            setFm({ ...fm, semester: nilai });
                                            navigasi({ ...fm, semester: nilai, halaman: '' });
                                        }}
                                    >
                                        <option value="">Semua semester</option>
                                        {semesterPilihan.map((s) => (
                                            <option key={s} value={s}>Semester {s}</option>
                                        ))}
                                    </select>
                                </label>
                                <label>
                                    <span className="sr-only">Sifat</span>
                                    <select
                                        className="input"
                                        style={{ width: 'auto' }}
                                        value={fm.sifat}
                                        onChange={(e) => {
                                            const nilai = e.target.value;
                                            setFm({ ...fm, sifat: nilai });
                                            navigasi({ ...fm, sifat: nilai, halaman: '' });
                                        }}
                                    >
                                        <option value="">Semua sifat</option>
                                        <option value="wajib">Wajib</option>
                                        <option value="pilihan">Pilihan</option>
                                    </select>
                                </label>
                                <label>
                                    <span className="sr-only">Status RPS</span>
                                    <select
                                        className="input"
                                        style={{ width: 'auto' }}
                                        value={fm.rps}
                                        onChange={(e) => {
                                            const nilai = e.target.value;
                                            setFm({ ...fm, rps: nilai });
                                            navigasi({ ...fm, rps: nilai, halaman: '' });
                                        }}
                                    >
                                        <option value="">Semua status RPS</option>
                                        <option value="ada">Sudah ada RPS</option>
                                        <option value="belum">Belum ada RPS</option>
                                    </select>
                                </label>
                                <button className="btn btn-outline" type="submit">Terapkan</button>
                                {adaFilterMk && (
                                    <button
                                        className="btn btn-outline"
                                        type="button"
                                        onClick={() => {
                                            const kosong = { q: '', semester: '', sifat: '', rps: '' };
                                            setFm(kosong);
                                            navigasi({ ...kosong, halaman: '' });
                                        }}
                                    >
                                        Reset
                                    </button>
                                )}
                            </form>

                            <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                                <table className="data" style={{ minWidth: 780 }}>
                                    <caption className="sr-only">Daftar mata kuliah kurikulum {pilih.nama}</caption>
                                    <thead>
                                        <tr>
                                            <th scope="col">Kode</th>
                                            <th scope="col">Mata kuliah</th>
                                            <th scope="col">Semester</th>
                                            <th scope="col">SKS</th>
                                            <th scope="col">Sifat</th>
                                            <th scope="col">Berkas RPS</th>
                                            <th scope="col"><span className="sr-only">Aksi</span></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {mataKuliah.length > 0 ? mataKuliah.map((m) => (
                                            <tr key={m.id}>
                                                <td className="mono">{m.kode}</td>
                                                <td><strong>{m.nama}</strong></td>
                                                <td>Semester {m.semester}</td>
                                                <td>{m.sks}</td>
                                                <td>{m.sifat === 'pilihan' ? 'Pilihan' : 'Wajib'}</td>
                                                <td>
                                                    {m.url_rps ? (
                                                        <div className="stack" style={{ gap: 2 }}>
                                                            <a href={m.url_rps} target="_blank" rel="noopener">
                                                                {m.rps_nama ?? 'RPS.pdf'}<span className="sr-only"> (membuka tab baru)</span>
                                                            </a>
                                                            {m.rps_ukuran && (
                                                                <span className="muted" style={{ fontSize: 12 }}>{ukuranFile(m.rps_ukuran)}</span>
                                                            )}
                                                        </div>
                                                    ) : (
                                                        <span className="muted">Belum ada</span>
                                                    )}
                                                </td>
                                                <td className="row" style={{ gap: 12, flexWrap: 'nowrap' }}>
                                                    <button
                                                        type="button"
                                                        className="link-btn"
                                                        onClick={() => { setRpsMk(m); setModeForm('rps'); }}
                                                    >
                                                        {m.url_rps ? 'Ubah RPS' : 'Kaitkan RPS'}<span className="sr-only"> {m.kode}</span>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        className="link-btn"
                                                        onClick={() => { setEditMk(m); setModeForm('mk'); }}
                                                    >
                                                        Ubah<span className="sr-only"> {m.kode}</span>
                                                    </button>
                                                    <TombolHapus
                                                        href={`/admin/kurikulum/${pilih.id}/mk/${m.id}`}
                                                        konfirmasi={`Keluarkan ${m.kode} ${m.nama} dari kurikulum ini?`}
                                                    >
                                                        Keluarkan
                                                    </TombolHapus>
                                                </td>
                                            </tr>
                                        )) : (
                                            <Kosong
                                                judul={adaFilterMk ? 'Mata kuliah tidak ditemukan' : 'Belum ada mata kuliah'}
                                                pesan={adaFilterMk ? 'Ubah kata kunci atau filter pencarian mata kuliah.' : 'Tambahkan mata kuliah melalui tombol "+ Tambah Mata Kuliah" di atas.'}
                                                ikon={adaFilterMk ? 'cari' : 'dokumen'}
                                                kecil
                                                kolom={7}
                                            />
                                        )}
                                    </tbody>
                                </table>
                            </div>
                            <Pager
                                paginasi={paginasiMk}
                                satuan="mata kuliah"
                                keHalaman={(n) => navigasi({ halaman: n > 1 ? n : '' })}
                            />
                        </section>
                    )}
                </>
            )}
        </LayoutAdmin>
    );
}
