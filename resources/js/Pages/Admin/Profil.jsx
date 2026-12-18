// PB-09 & PB-11 · Editor Profil & Visi Misi prodi (padanan admin/profil.blade.php).
import { router, useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import Field from '../../Components/Field';
import Kosong from '../../Components/Kosong';
import LayoutAdmin from '../../Layouts/LayoutAdmin';
import { tanggalJam } from '../../lib/format';
import InputBerkas from '../../Components/InputBerkas';

const PERINGKAT = [
    ['unggul', 'Unggul'], ['baik_sekali', 'Baik Sekali'], ['baik', 'Baik'], ['A', 'A'], ['B', 'B'], ['C', 'C'],
];
const LEMBAGA = ['LAM INFOKOM', 'BAN-PT'];

export default function ProfilAdmin({
    vmts = null,
    misi = [],
    sasaran = [],
    struktur = {},
    akreditasi = null,
    riwayat = [],
    pejabat = [],
    jabatanStruktur = [],
    jabatanMulti = [],
    urlSimpan,
}) {
    const multiSet = useMemo(() => new Set(jabatanMulti), [jabatanMulti]);

    const initialStruktur = Object.fromEntries(
        jabatanStruktur.map((j) => {
            const raw = struktur[j];
            const list = Array.isArray(raw) ? raw : (raw ? [raw] : []);
            const values = list
                .map((s) => (s?.dosen_id ? `dosen:${s.dosen_id}` : (s?.tendik_id ? `tendik:${s.tendik_id}` : '')))
                .filter(Boolean);
            return [j, multiSet.has(j) ? (values.length > 0 ? values : ['']) : (values[0] ?? '')];
        }),
    );

    const form = useForm({
        visi: vmts?.visi ?? '',
        sk_visi_nomor: vmts?.sk_visi_nomor ?? '',
        sk_visi: null,
        misi: misi.length > 0 ? misi.map((m) => m.teks) : [''],
        tujuan: vmts?.tujuan ?? '',
        sasaranRows: sasaran.length > 0
            ? sasaran.map((s) => ({ sasaran: s.sasaran ?? '', indikator: s.indikator ?? '', target: s.target ?? '' }))
            : [{ sasaran: '', indikator: '', target: '' }],
        sejarah: vmts?.sejarah ?? '',
        sambutan_kaprodi: vmts?.sambutan_kaprodi ?? '',
        catatan_perubahan: '',
        struktur: initialStruktur,
        akreditasi: {
            peringkat: akreditasi?.peringkat ?? '',
            lembaga: akreditasi?.lembaga ?? 'LAM INFOKOM',
            nomor_sk: akreditasi?.nomor_sk ?? '',
            berlaku_mulai: akreditasi?.berlaku_mulai ?? '',
            berlaku_sampai: akreditasi?.berlaku_sampai ?? '',
            pengingat_aktif: akreditasi ? (akreditasi.pengingat_aktif ? '1' : '0') : '1',
        },
        sertifikat: null,
    });

    const [resetKey, setResetKey] = useState(0);
    const { data, setData, errors, processing } = form;

    function batal() {
        form.reset();
        form.clearErrors();
        setResetKey((k) => k + 1);
    }

    const tanggalPengingat = useMemo(() => {
        if (data.akreditasi.pengingat_aktif !== '1') return null;
        const src = data.akreditasi.berlaku_sampai || akreditasi?.berlaku_sampai;
        if (!src || !/^\d{4}-\d{2}-\d{2}$/.test(String(src))) {
            return akreditasi?.tanggal_pengingat ?? null;
        }
        const [y, m, d] = String(src).split('-').map(Number);
        const dt = new Date(Date.UTC(y, m - 1, d));
        const targetMonth = dt.getUTCMonth() - 6;
        const t = new Date(Date.UTC(dt.getUTCFullYear(), targetMonth, 1));
        const maxDay = new Date(Date.UTC(t.getUTCFullYear(), t.getUTCMonth() + 1, 0)).getUTCDate();
        t.setUTCDate(Math.min(dt.getUTCDate(), maxDay));
        const pad = (n) => String(n).padStart(2, '0');
        return `${pad(t.getUTCDate())}-${pad(t.getUTCMonth() + 1)}-${t.getUTCFullYear()}`;
    }, [data.akreditasi.pengingat_aktif, data.akreditasi.berlaku_sampai, akreditasi]);

    function kirim(aksi) {
        form.transform((d) => {
            const { sasaranRows, ...sisa } = d;
            return {
                ...sisa,
                aksi,
                sasaran: {
                    sasaran: sasaranRows.map((r) => r.sasaran),
                    indikator: sasaranRows.map((r) => r.indikator),
                    target: sasaranRows.map((r) => r.target),
                },
            };
        });
        form.post(urlSimpan, { forceFormData: true, preserveScroll: (p) => Object.keys(p.props.errors).length > 0 });
    }

    function ubahMisi(i, val) {
        const next = [...data.misi];
        next[i] = val;
        setData('misi', next);
    }

    function naikMisi(i) {
        if (i === 0) return;
        const next = [...data.misi];
        [next[i - 1], next[i]] = [next[i], next[i - 1]];
        setData('misi', next);
    }

    function hapusMisi(i) {
        if (data.misi.length <= 1) {
            setData('misi', ['']);
            return;
        }
        setData('misi', data.misi.filter((_, idx) => idx !== i));
    }

    function ubahSasaran(i, k, val) {
        const next = data.sasaranRows.map((r, idx) => (idx === i ? { ...r, [k]: val } : r));
        setData('sasaranRows', next);
    }

    function pulihkan(r) {
        if (window.confirm(`Jadikan versi ${r.nomor_versi} sebagai versi aktif di situs?`)) {
            router.post(r.url_pulihkan, {}, { preserveScroll: true });
        }
    }

    const subjudul = vmts
        ? `Versi ${vmts.nomor_versi} (${vmts.is_aktif ? 'aktif di situs' : 'draf'}) · ${tanggalJam(vmts.dibuat_pada)} oleh ${vmts.pengubah}`
        : 'Belum ada versi — isi formulir lalu klik Terbitkan';

    return (
        <LayoutAdmin
            judul="Profil & Visi Misi"
            subjudul={subjudul}
            aksi={
                <>
                    <button className="btn btn-outline" type="button" disabled={processing} onClick={batal}>Batal</button>  
                    <button className="btn btn-outline" type="button" disabled={processing} onClick={() => kirim('draf')}>Simpan draf</button>
                    <button className="btn" type="button" disabled={processing} onClick={() => kirim('terbit')}>Terbitkan</button>
                </>
            }
        >
            <form className="split split-main" id="form-profil" onSubmit={(e) => { e.preventDefault(); kirim('terbit'); }} noValidate>
                <div className="stack">
                    <section className="panel stack">
                        <h2 style={{ margin: 0 }}>Visi</h2>
                        <Field label="Rumusan visi *" error={errors.visi}>
                            <textarea
                                className="input"
                                rows={3}
                                required
                                value={data.visi}
                                onChange={(e) => setData('visi', e.target.value)}
                                placeholder="Contoh: Menjadi program studi informatika yang unggul dan berdaya saing internasional dalam pengembangan teknologi cerdas pada tahun 20xx."
                            />
                        </Field>
                        <div className="form-grid">
                            <Field label="Nomor SK penetapan" error={errors.sk_visi_nomor}>
                                <input className="input" type="text" placeholder="Nomor SK" value={data.sk_visi_nomor} onChange={(e) => setData('sk_visi_nomor', e.target.value)} />
                            </Field>
                            <Field label="Dokumen SK (PDF, maks. 5 MB)" error={errors.sk_visi}>
                                {vmts?.sk_nama && (
                                    <span className="muted" style={{ fontSize: 12 }}>
                                        Tersimpan: {vmts.sk_nama}
                                        {vmts?.sk_visi_url && (
                                            <> · <a href={vmts.sk_visi_url} target="_blank" rel="noopener noreferrer" style={{ fontWeight: 700 }}>Unduh SK VMTS (PDF)</a></>
                                        )}
                                    </span>
                                )}
                                <InputBerkas key={`sk-${resetKey}`} jenis="dokumen" onPilih={(f) => setData('sk_visi', f)} />
                            </Field>
                        </div>
                    </section>

                    <section className="panel">
                        <div className="row-between" style={{ alignItems: 'center', marginBottom: 12 }}>
                            <h2 style={{ margin: 0 }}>Misi *</h2>
                            <button className="btn btn-outline btn-sm" type="button" onClick={() => setData('misi', [...data.misi, ''])}>+ Tambah butir</button>
                        </div>
                        {errors.misi && <p className="field-error" role="alert" style={{ color: 'var(--danger,#b42318)', fontSize: 13 }}>{errors.misi}</p>}
                        <div id="misi-list">
                            {data.misi.map((m, i) => (
                                <div key={i} className="misi-row">
                                    <span className="no">{i + 1}</span>
                                    <textarea
                                        className="input"
                                        rows={2}
                                        aria-label={`Misi ${i + 1}`}
                                        placeholder={i === 0 ? 'Tulis butir misi pertama' : undefined}
                                        value={m}
                                        onChange={(e) => ubahMisi(i, e.target.value)}
                                    />
                                    <button className="icon-btn" type="button" aria-label="Naikkan" onClick={() => naikMisi(i)}>↑</button>
                                    <button className="icon-btn danger" type="button" aria-label="Hapus butir" onClick={() => hapusMisi(i)}>✕</button>
                                </div>
                            ))}
                        </div>
                    </section>

                    <section className="panel stack">
                        <h2 style={{ margin: 0 }}>Tujuan &amp; Sasaran</h2>
                        <Field label="Tujuan * (satu butir per baris)" error={errors.tujuan}>
                            <textarea className="input" rows={4} required placeholder="Satu tujuan per baris" value={data.tujuan} onChange={(e) => setData('tujuan', e.target.value)} />
                        </Field>
                        {errors.sasaran && <p className="field-error" role="alert" style={{ color: 'var(--danger,#b42318)', fontSize: 13 }}>{errors.sasaran}</p>}
                        <div className="table-wrap" style={{ border: 'none' }}>
                            <table className="data" style={{ minWidth: 560 }}>
                                <thead><tr><th scope="col">Sasaran</th><th scope="col">Indikator</th><th scope="col">Target</th></tr></thead>
                                <tbody>
                                    {data.sasaranRows.map((x, i) => (
                                        <tr key={i}>
                                            <td><input className="input" aria-label="Sasaran" placeholder={i === 0 ? 'Contoh: Lulusan tepat waktu' : ''} value={x.sasaran} onChange={(e) => ubahSasaran(i, 'sasaran', e.target.value)} /></td>
                                            <td><input className="input" aria-label="Indikator" placeholder={i === 0 ? 'Contoh: Persentase lulus ≤ 4 tahun' : ''} value={x.indikator} onChange={(e) => ubahSasaran(i, 'indikator', e.target.value)} /></td>
                                            <td><input className="input" aria-label="Target" placeholder="%" value={x.target} onChange={(e) => ubahSasaran(i, 'target', e.target.value)} style={{ width: 110 }} /></td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                        <button
                            className="btn btn-outline btn-sm"
                            type="button"
                            style={{ alignSelf: 'flex-start' }}
                            onClick={() => setData('sasaranRows', [...data.sasaranRows, { sasaran: '', indikator: '', target: '' }])}
                        >
                            + Tambah sasaran
                        </button>
                    </section>

                    <section className="panel stack">
                        <h2 style={{ margin: 0 }}>Sejarah &amp; Sambutan Kaprodi</h2>
                        <div className="editor">
                            <div className="editor-bar">
                                <button type="button" aria-label="Tebal"><b>B</b></button>
                                <button type="button" aria-label="Miring"><i>I</i></button>
                                <button type="button">Daftar</button>
                                <button type="button">Tautan</button>
                                <button type="button">Gambar</button>
                            </div>
                            <label>
                                <span className="sr-only">Isi sejarah</span>
                                <textarea
                                    className="input"
                                    rows={6}
                                    required
                                    value={data.sejarah}
                                    onChange={(e) => setData('sejarah', e.target.value)}
                                    placeholder="Program Studi S1 Informatika didirikan pada tahun … berdasarkan SK …"
                                />
                            </label>
                        </div>
                        {errors.sejarah && <span className="field-error" role="alert" style={{ color: 'var(--danger,#b42318)', fontSize: 13 }}>{errors.sejarah}</span>}
                        <p className="muted" style={{ fontSize: 12, margin: 0 }}>Sejarah * — pisahkan paragraf dengan baris kosong.</p>
                        <Field label="Sambutan Kaprodi" error={errors.sambutan_kaprodi}>
                            <textarea className="input" rows={3} placeholder="Kutipan sambutan Kaprodi" value={data.sambutan_kaprodi} onChange={(e) => setData('sambutan_kaprodi', e.target.value)} />
                        </Field>
                        <Field label="Catatan perubahan (untuk riwayat versi)" error={errors.catatan_perubahan}>
                            <input className="input" type="text" maxLength={255} placeholder="Contoh: Pembaruan misi sesuai renstra 2026" value={data.catatan_perubahan} onChange={(e) => setData('catatan_perubahan', e.target.value)} />
                        </Field>
                    </section>
                </div>

                <div className="stack">
                    <section className="panel stack">
                        <h2 style={{ margin: 0 }}>Struktur Organisasi</h2>
                        <p className="muted" style={{ fontSize: 13 }}>Nama diambil dari Data Dosen agar foto &amp; gelar selalu sinkron.</p>
                        {jabatanStruktur.map((jabatan) => {
                            const isMulti = multiSet.has(jabatan);
                            const nilaiList = isMulti
                                ? (Array.isArray(data.struktur[jabatan]) ? data.struktur[jabatan] : [data.struktur[jabatan] || ''])
                                : null;

                            if (!isMulti) {
                                return (
                                    <Field key={jabatan} label={jabatan} error={errors[`struktur.${jabatan}`]}>
                                        <select
                                            className="input"
                                            value={data.struktur[jabatan] ?? ''}
                                            onChange={(e) => setData('struktur', { ...data.struktur, [jabatan]: e.target.value })}
                                        >
                                            <option value="">{pejabat.length === 0 ? 'Belum ada data dosen / tendik' : 'Kosong / pilih dosen atau tendik'}</option>
                                            {pejabat.map((p) => <option key={p.nilai} value={p.nilai}>{p.nama}</option>)}
                                        </select>
                                    </Field>
                                );
                            }

                            return (
                                <div key={jabatan} className="stack" style={{ gap: 8 }}>
                                    <div className="row-between" style={{ alignItems: 'center' }}>
                                        <span style={{ fontSize: 13, fontWeight: 600 }}>{jabatan}</span>
                                        <button
                                            className="btn btn-outline btn-sm"
                                            type="button"
                                            onClick={() => setData('struktur', { ...data.struktur, [jabatan]: [...nilaiList, ''] })}
                                        >
                                            + Tambah anggota
                                        </button>
                                    </div>
                                    {nilaiList.map((val, idx) => (
                                        <div key={idx} className="row" style={{ gap: 8, alignItems: 'center', flexWrap: 'nowrap' }}>
                                            <select
                                                className="input"
                                                aria-label={`${jabatan} ${idx + 1}`}
                                                value={val}
                                                onChange={(e) => {
                                                    const next = [...nilaiList];
                                                    next[idx] = e.target.value;
                                                    setData('struktur', { ...data.struktur, [jabatan]: next });
                                                }}
                                            >
                                                <option value="">{pejabat.length === 0 ? 'Belum ada data dosen / tendik' : 'Kosong / pilih dosen atau tendik'}</option>
                                                {pejabat.map((p) => <option key={p.nilai} value={p.nilai}>{p.nama}</option>)}
                                            </select>
                                            {nilaiList.length > 1 && (
                                                <button
                                                    className="icon-btn danger"
                                                    type="button"
                                                    aria-label={`Hapus anggota ${jabatan} ${idx + 1}`}
                                                    onClick={() => {
                                                        const next = nilaiList.filter((_, i) => i !== idx);
                                                        setData('struktur', { ...data.struktur, [jabatan]: next.length ? next : [''] });
                                                    }}
                                                >
                                                    ✕
                                                </button>
                                            )}
                                        </div>
                                    ))}
                                    {errors[`struktur.${jabatan}`] && (
                                        <span className="field-error" role="alert" style={{ color: 'var(--danger,#b42318)', fontSize: 13 }}>
                                            {errors[`struktur.${jabatan}`]}
                                        </span>
                                    )}
                                </div>
                            );
                        })}
                    </section>

                    <section className="panel stack" id="akreditasi">
                        <h2 style={{ margin: 0 }}>Akreditasi</h2>
                        <Field label="Peringkat" error={errors['akreditasi.peringkat']}>
                            <select
                                className="input"
                                value={data.akreditasi.peringkat}
                                onChange={(e) => setData('akreditasi', { ...data.akreditasi, peringkat: e.target.value })}
                            >
                                <option value="">Pilih peringkat</option>
                                {PERINGKAT.map(([kode, nama]) => <option key={kode} value={kode}>{nama}</option>)}
                            </select>
                        </Field>
                        <Field label="Lembaga" error={errors['akreditasi.lembaga']}>
                            <select
                                className="input"
                                value={data.akreditasi.lembaga}
                                onChange={(e) => setData('akreditasi', { ...data.akreditasi, lembaga: e.target.value })}
                            >
                                {LEMBAGA.map((l) => <option key={l} value={l}>{l}</option>)}
                            </select>
                        </Field>
                        <Field label="Nomor SK" error={errors['akreditasi.nomor_sk']}>
                            <input
                                className="input"
                                type="text"
                                placeholder="Nomor SK"
                                value={data.akreditasi.nomor_sk}
                                onChange={(e) => setData('akreditasi', { ...data.akreditasi, nomor_sk: e.target.value })}
                            />
                        </Field>
                        <div className="form-grid" style={{ gridTemplateColumns: 'repeat(2,minmax(0,1fr))' }}>
                            <Field label="Berlaku mulai" error={errors['akreditasi.berlaku_mulai']}>
                                <input
                                    className="input"
                                    type="date"
                                    value={data.akreditasi.berlaku_mulai}
                                    onChange={(e) => setData('akreditasi', { ...data.akreditasi, berlaku_mulai: e.target.value })}
                                />
                            </Field>
                            <Field label="Berlaku s.d." error={errors['akreditasi.berlaku_sampai']}>
                                <input
                                    className="input"
                                    type="date"
                                    value={data.akreditasi.berlaku_sampai}
                                    onChange={(e) => setData('akreditasi', { ...data.akreditasi, berlaku_sampai: e.target.value })}
                                />
                            </Field>
                        </div>
                        <Field label="Sertifikat (PDF, maks. 5 MB)" error={errors.sertifikat}>
                            {akreditasi?.sertifikat_nama && <span className="muted" style={{ fontSize: 12 }}>Tersimpan: {akreditasi.sertifikat_nama}</span>}
                            <InputBerkas key={`sert-${resetKey}`} jenis="dokumen" onPilih={(f) => setData('sertifikat', f)} />
                        </Field>
                        <label className="check">
                            <input
                                type="checkbox"
                                checked={data.akreditasi.pengingat_aktif === '1'}
                                onChange={(e) => setData('akreditasi', { ...data.akreditasi, pengingat_aktif: e.target.checked ? '1' : '0' })}
                            />
                            {' '}Ingatkan admin 6 bulan sebelum kedaluwarsa
                        </label>
                        {tanggalPengingat && (
                            <p className="alert alert-ok" role="status" style={{ fontSize: 13, margin: 0 }}>
                                Pengingat akreditasi terjadwal pada <strong>{tanggalPengingat}</strong> (6 bulan sebelum masa berlaku berakhir).
                            </p>
                        )}
                        <p className="muted" style={{ fontSize: 12, margin: 0 }}>Nomor SK berbeda = periode akreditasi baru; periode lama tetap tersimpan sebagai riwayat.</p>
                    </section>

                    <section className="panel">
                        <h2>Riwayat Versi</h2>
                        {riwayat.length === 0 ? (
                            <Kosong kecil ikon="dokumen" judul="Belum ada riwayat versi" pesan="Setiap kali profil diterbitkan, versinya tersimpan di sini dan bisa dipulihkan." />
                        ) : (
                            <ul className="list-plain" style={{ fontSize: 14 }}>
                                {riwayat.map((r) => (
                                    <li key={r.id}>
                                        Versi {r.nomor_versi} · {tanggalJam(r.dibuat_pada)} · {r.diubah_oleh}
                                        {r.catatan_perubahan && <> · <span className="muted">{r.catatan_perubahan}</span></>}
                                        {' '}
                                        {r.is_aktif ? (
                                            <span className="badge badge-ok">Aktif</span>
                                        ) : (
                                            <> · <button type="button" className="link-danger" style={{ color: 'var(--accent)' }} onClick={() => pulihkan(r)}>
                                                {r.dipulihkan_dari ? 'Aktifkan' : 'Pulihkan'}
                                            </button></>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>
            </form>
        </LayoutAdmin>
    );
}
