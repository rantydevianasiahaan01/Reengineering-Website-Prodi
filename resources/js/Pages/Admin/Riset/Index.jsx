// PB-17/18/19 · Riset, Publikasi & Pengabdian (padanan admin/riset.blade.php).
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import Badge from '../../../Components/Badge';
import Field from '../../../Components/Field';
import Kosong from '../../../Components/Kosong';
import Tabs from '../../../Components/Tabs';
import TombolHapus from '../../../Components/TombolHapus';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import { potong, rupiahAngka, tanggal } from '../../../lib/format';
import InputBerkas from '../../../Components/InputBerkas';

function FormVerifikasiInline({ href, kembali, idPrefix, placeholder }) {
    const [catatan, setCatatan] = useState('');
    function kirim(keputusan) {
        router.post(href, { ...(kembali ? { kembali } : {}), keputusan, catatan }, { preserveScroll: true });
    }
    return (
        <form
            className="row"
            style={kembali ? { flexWrap: 'nowrap', alignItems: 'center' } : { marginTop: 6, flexWrap: 'nowrap' }}
            onSubmit={(e) => { e.preventDefault(); kirim('disetujui'); }}
        >
            <label className="sr-only" htmlFor={idPrefix}>Catatan</label>
            <input
                className="input"
                id={idPrefix}
                type="text"
                maxLength={500}
                value={catatan}
                onChange={(e) => setCatatan(e.target.value)}
                placeholder={placeholder}
                style={{ minWidth: kembali ? 200 : 150 }}
            />
            <button className="btn" type="button" onClick={() => kirim('disetujui')}>Setujui</button>
            <button className="btn btn-outline" type="button" onClick={() => kirim('ditolak')}>Tolak</button>
        </form>
    );
}

function FormRiset({ jenis, cfg, editData, modeDosen, dosenSaya, daftarDosen, roadmap, tahunSekarang, url }) {
    const initial = { id: editData?.id ?? '', bukti: null };
    if (!modeDosen) initial.dosen_id = editData?.dosen_id ? String(editData.dosen_id) : '';
    Object.entries(cfg.kolom).forEach(([k, [, tipe]]) => {
        if (editData && editData[k] !== null && editData[k] !== undefined) {
            initial[k] = String(editData[k]);
        } else {
            initial[k] = tipe === 'tahun' ? String(tahunSekarang) : '';
        }
    });

    const form = useForm(initial);
    const { data, setData, errors, processing } = form;
    const isi = (k) => (e) => setData(k, e.target.value);

    function kirim(e) {
        e.preventDefault();
        form.post(cfg.url_simpan, { forceFormData: true, preserveScroll: (p) => Object.keys(p.props.errors).length > 0 });
    }

    return (
        <form className="panel stack" id={`form-${jenis}`} onSubmit={kirim} noValidate>
            <div className="row-between">
                <h2 style={{ margin: 0 }}>{editData ? `Ubah ${cfg.label}` : (modeDosen ? `Ajukan ${cfg.label}` : `Formulir ${cfg.label}`)}</h2>
                <span className="muted" style={{ fontSize: 13 }}>* wajib · disimpan berstatus <b>Menunggu</b> sampai diverifikasi</span>
            </div>
            {editData && editData.status === 'ditolak' && editData.catatan_penolakan && (
                <p className="alert alert-error" style={{ margin: 0 }}>
                    <b>Alasan penolakan:</b> {editData.catatan_penolakan} — perbaiki lalu simpan untuk mengajukan ulang.
                </p>
            )}
            <fieldset className="group">
                <legend>Data {cfg.label}</legend>
                <div className="form-grid">
                    {!modeDosen && (
                        <Field label="Dosen *" error={errors.dosen_id}>
                            <select className="input" value={data.dosen_id} onChange={isi('dosen_id')} required>
                                <option value="">Pilih dosen</option>
                                {daftarDosen.map((o) => <option key={o.id} value={o.id}>{o.nama}</option>)}
                            </select>
                        </Field>
                    )}
                    {Object.entries(cfg.kolom).map(([k, [label, tipe, wajib, opsi]]) => {
                        const lebar = tipe === 'textarea' || k === 'judul' ? '1 / -1' : undefined;
                        return (
                            <Field key={k} label={`${label}${wajib ? ' *' : ''}`} error={errors[k]} lebar={lebar}>
                                {tipe === 'select' ? (
                                    <select className="input" value={data[k]} onChange={isi(k)} required={wajib}>
                                        {!wajib && <option value="">–</option>}
                                        {Object.entries(opsi).map(([ov, ol]) => <option key={ov} value={ov}>{ol}</option>)}
                                    </select>
                                ) : tipe === 'roadmap' ? (
                                    <select className="input" value={data[k]} onChange={isi(k)}>
                                        <option value="">–</option>
                                        {roadmap.map((r) => <option key={r.id} value={r.id}>{r.tema} ({r.tahun_mulai}–{r.tahun_selesai})</option>)}
                                    </select>
                                ) : tipe === 'textarea' ? (
                                    <textarea className="input" rows={4} maxLength={opsi} value={data[k]} onChange={isi(k)} />
                                ) : tipe === 'tahun' ? (
                                    <input className="input" type="number" min={1990} max={tahunSekarang + 1} value={data[k]} onChange={isi(k)} required />
                                ) : tipe === 'uang' ? (
                                    <input className="input" type="number" min={0} step={1000} value={data[k]} onChange={isi(k)} />
                                ) : tipe === 'date' ? (
                                    <input className="input" type="date" value={data[k]} onChange={isi(k)} />
                                ) : tipe === 'url' ? (
                                    <input className="input" type="url" placeholder="https://" maxLength={opsi} value={data[k]} onChange={isi(k)} />
                                ) : (
                                    <input className="input" type="text" maxLength={opsi || undefined} value={data[k]} onChange={isi(k)} required={wajib} />
                                )}
                            </Field>
                        );
                    })}
                    <Field label={`Bukti (PDF ≤ 5 MB / JPG/PNG ≤ 2 MB)${editData?.bukti_berkas_id ? '' : ' *'}`} error={errors.bukti}>
                        <InputBerkas jenis="bukti" required={!editData?.bukti_berkas_id} onPilih={(f) => setData('bukti', f)} />
                        {editData?.bukti_berkas_id && <span className="muted" style={{ fontSize: 12 }}>Sudah ada bukti; kosongkan bila tidak diganti</span>}
                    </Field>
                </div>
            </fieldset>
            <div className="form-actions">
                <Link className="btn btn-outline" href={`${url.dasar}?tab=${jenis}`}>{editData ? 'Batal ubah' : 'Batal'}</Link>
                <button className="btn" type="submit" disabled={processing || (modeDosen && !dosenSaya)}>
                    {processing ? 'Menyimpan…' : modeDosen ? 'Ajukan' : 'Simpan'}
                </button>
            </div>
        </form>
    );
}

function FormRoadmap({ editRoadmap, kelompokKeahlian, tahunSekarang, url }) {
    const form = useForm({
        id: editRoadmap?.id ?? '',
        tema: editRoadmap?.tema ?? '',
        tahun_mulai: editRoadmap?.tahun_mulai ? String(editRoadmap.tahun_mulai) : String(tahunSekarang),
        tahun_selesai: editRoadmap?.tahun_selesai ? String(editRoadmap.tahun_selesai) : String(tahunSekarang + 4),
        kelompok_keahlian_id: editRoadmap?.kelompok_keahlian_id ? String(editRoadmap.kelompok_keahlian_id) : '',
        urutan: editRoadmap?.urutan !== undefined && editRoadmap?.urutan !== null ? String(editRoadmap.urutan) : '0',
        deskripsi: editRoadmap?.deskripsi ?? '',
        aktif: editRoadmap ? (editRoadmap.aktif ? '1' : '0') : '1',
    });
    const { data, setData, errors, processing } = form;
    const isi = (k) => (e) => setData(k, e.target.value);

    function kirim(e) {
        e.preventDefault();
        form.post(url.simpan_roadmap, { preserveScroll: (p) => Object.keys(p.props.errors).length > 0 });
    }

    return (
        <form className="panel stack" id="form-roadmap" onSubmit={kirim} noValidate>
            <h2 style={{ margin: 0 }}>{editRoadmap ? 'Ubah Tema Roadmap' : 'Tambah Tema Roadmap'}</h2>
            <div className="form-grid">
                <Field label="Tema *" error={errors.tema} lebar="1 / -1"><input className="input" type="text" maxLength={200} required value={data.tema} onChange={isi('tema')} /></Field>
                <Field label="Tahun mulai *" error={errors.tahun_mulai}><input className="input" type="number" min={2000} max={2100} required value={data.tahun_mulai} onChange={isi('tahun_mulai')} /></Field>
                <Field label="Tahun selesai *" error={errors.tahun_selesai}><input className="input" type="number" min={2000} max={2100} required value={data.tahun_selesai} onChange={isi('tahun_selesai')} /></Field>
                <Field label="Kelompok keahlian" error={errors.kelompok_keahlian_id}>
                    <select className="input" value={data.kelompok_keahlian_id} onChange={isi('kelompok_keahlian_id')}>
                        <option value="">Lintas KK</option>
                        {kelompokKeahlian.map((k) => <option key={k.id} value={k.id}>{k.nama}</option>)}
                    </select>
                </Field>
                <Field label="Urutan" error={errors.urutan}><input className="input" type="number" min={0} max={999} value={data.urutan} onChange={isi('urutan')} /></Field>
                <Field label="Deskripsi" error={errors.deskripsi} lebar="1 / -1"><textarea className="input" rows={3} maxLength={3000} value={data.deskripsi} onChange={isi('deskripsi')} /></Field>
                <label className="check">
                    <input type="checkbox" checked={data.aktif === '1'} onChange={(e) => setData('aktif', e.target.checked ? '1' : '0')} />
                    {' '}Tampilkan di halaman publik
                </label>
            </div>
            <div className="form-actions">
                <Link className="btn btn-outline" href={`${url.dasar}?tab=roadmap`}>{editRoadmap ? 'Batal ubah' : 'Batal'}</Link>
                <button className="btn" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan'}</button>
            </div>
        </form>
    );
}

const KOLOM_TABEL = {
    penelitian: [['skema', 'Skema'], ['sumber_dana', 'Sumber dana'], ['jumlah_dana', 'Dana']],
    publikasi: [['nama_media', 'Jurnal / prosiding'], ['indeksasi', 'Indeksasi']],
    pkm: [['mitra', 'Mitra'], ['lokasi', 'Lokasi']],
    hki: [['jenis', 'Jenis'], ['nomor_pendaftaran', 'No. pendaftaran']],
};

const NON_FORM_ERRORS = new Set(['sinkron', 'sinkron_0', 'keputusan', 'catatan', 'hapus']);
const ROADMAP_ERROR_FIELDS = new Set(['tema', 'tahun_mulai', 'tahun_selesai']);

function deteksiModeErrorRiset(errors, tabAwal, jenisConfig) {
    const kunci = Object.keys(errors ?? {}).filter((k) => !NON_FORM_ERRORS.has(k));
    if (kunci.length === 0) return null;
    if (kunci.some((k) => ROADMAP_ERROR_FIELDS.has(k))) return 'roadmap';
    if (jenisConfig[tabAwal]) return tabAwal;
    return 'penelitian';
}

export default function RisetAdmin({
    kpi = {}, data = {}, edit = null, antrean = [], roadmap = [], editRoadmap = null, modeTambah = null,
    kelompokKeahlian = [], daftarDosen = [], modeDosen = false, dosenSaya = null,
    jenisConfig = {}, tabAwal = 'penelitian', tahunSekarang = new Date().getFullYear(), url = {},
}) {
    const { errors } = usePage().props;
    const [cariPerJenis, setCariPerJenis] = useState({ penelitian: '', publikasi: '', pkm: '', hki: '' });
    const [sinkronProses, setSinkronProses] = useState(false);
    const modeCrud = edit?.jenis
        ? edit.jenis
        : editRoadmap
            ? 'roadmap'
            : modeTambah ?? deteksiModeErrorRiset(errors, tabAwal, jenisConfig);

    function sinkronPublikasi() {
        setSinkronProses(true);
        router.post(url.sinkronisasi, { sumber: 'semua', kembali: 'riset' }, {
            preserveScroll: true,
            onFinish: () => setSinkronProses(false),
        });
    }

    const daftarJenis = useMemo(() => Object.entries(jenisConfig), [jenisConfig]);

    const tabs = [];
    if (!modeDosen) {
        tabs.push({
            kunci: 'antrean',
            judul: `Antrean verifikasi (${antrean.length})`,
            isi: (
                <section className="panel panel-flush">
                    <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                        <table className="data" style={{ minWidth: 980 }}>
                            <caption className="sr-only">Pengajuan dosen yang menunggu verifikasi</caption>
                            <thead><tr><th scope="col">Jenis</th><th scope="col">Judul</th><th scope="col">Dosen</th><th scope="col">Tahun</th><th scope="col">Diajukan</th><th scope="col">Keputusan</th></tr></thead>
                            <tbody>
                                {antrean.length > 0 ? antrean.map((a) => (
                                    <tr key={`${a.jenis}-${a.id}`}>
                                        <td>{jenisConfig[a.jenis]?.label ?? a.jenis}</td>
                                        <td><Link href={a.url_edit}>{a.judul}</Link></td>
                                        <td>{a.nama_dosen}</td>
                                        <td>{a.tahun}</td>
                                        <td>{tanggal(a.created_at)}</td>
                                        <td><FormVerifikasiInline href={a.url_verifikasi} kembali="antrean" idPrefix={`cat-${a.jenis}-${a.id}`} placeholder="Catatan (wajib bila ditolak)" /></td>
                                    </tr>
                                )) : <Kosong kolom={6} kecil ikon="inbox" judul="Tidak ada pengajuan menunggu" pesan="Pengajuan baru dari dosen akan muncul di sini." />}
                            </tbody>
                        </table>
                    </div>
                </section>
            ),
        });
    }

    daftarJenis.forEach(([jenis, cfg]) => {
        const rows = data[jenis] ?? [];
        const q = (cariPerJenis[jenis] ?? '').trim().toLowerCase();
        const tampil = q ? rows.filter((r) => `${r.judul ?? ''} ${r.nama_dosen ?? ''}`.toLowerCase().includes(q)) : rows;
        const kolomExtra = KOLOM_TABEL[jenis] ?? [];

        tabs.push({
            kunci: jenis,
            judul: cfg.label,
            isi: (
                <section className="panel panel-flush">
                    <div className="table-toolbar">
                        <label className="field-grow">
                            <span className="sr-only">Cari</span>
                            <input className="input" type="search" placeholder="Cari judul atau dosen" value={cariPerJenis[jenis] ?? ''} onChange={(e) => setCariPerJenis({ ...cariPerJenis, [jenis]: e.target.value })} />
                        </label>
                        {jenis === 'publikasi' && !modeDosen && url.sinkronisasi && (
                            <button className="btn btn-outline btn-sm" type="button" disabled={sinkronProses} onClick={sinkronPublikasi}>
                                {sinkronProses ? 'Menyinkronkan…' : 'Sinkronkan'}
                            </button>
                        )}
                        <Link className="btn btn-sm" href={cfg.url_tambah}>+ {modeDosen ? 'Ajukan' : 'Tambah'} {cfg.label}</Link>
                    </div>
                    <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                        <table className="data" id={`rst-${jenis}`} style={{ minWidth: 980 }}>
                            <thead>
                                <tr>
                                    <th scope="col">Judul</th>
                                    {!modeDosen && <th scope="col">Dosen</th>}
                                    <th scope="col">Tahun</th>
                                    {kolomExtra.map(([k, kt]) => <th key={k} scope="col">{kt}</th>)}
                                    <th scope="col">Bukti</th>
                                    <th scope="col">Status</th>
                                    <th scope="col"><span className="sr-only">Aksi</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                {tampil.length > 0 ? tampil.map((x) => (
                                    <tr key={x.id}>
                                        <td>{x.judul}</td>
                                        {!modeDosen && <td>{x.nama_dosen}</td>}
                                        <td>{x.tahun}</td>
                                        {kolomExtra.map(([k]) => {
                                            let val = x[k] ?? '–';
                                            if (k === 'jumlah_dana') {
                                                val = x[k] !== null && x[k] !== undefined ? `Rp ${rupiahAngka(x[k])}` : '–';
                                            } else if (cfg.kolom?.[k]?.[1] === 'select') {
                                                val = cfg.kolom[k][3]?.[x[k]] ?? '–';
                                            }
                                            return <td key={k}>{val}</td>;
                                        })}
                                        <td>{x.url_bukti ? <a href={x.url_bukti} target="_blank" rel="noopener">Lihat<span className="sr-only"> (membuka tab baru)</span></a> : '–'}</td>
                                        <td>
                                            <Badge nilai={x.status} />
                                            {x.status === 'ditolak' && x.catatan_penolakan && (
                                                <><br /><span style={{ fontSize: 12, color: 'var(--danger,#b42318)' }}><b>Alasan:</b> {x.catatan_penolakan}</span></>
                                            )}
                                        </td>
                                        <td>
                                            <span className="nowrap">
                                                <Link href={x.url_edit} style={{ fontWeight: 700 }}>{modeDosen && x.status === 'ditolak' ? 'Perbaiki' : 'Edit'}</Link>
                                                {(!modeDosen || x.status !== 'disetujui') && (
                                                    <> · <TombolHapus href={x.url_hapus} konfirmasi={`Hapus data "${potong(x.judul, 60)}"?`} /></>
                                                )}
                                            </span>
                                            {!modeDosen && x.status === 'menunggu' && (
                                                <FormVerifikasiInline href={x.url_verifikasi} idPrefix={`c-${jenis}-${x.id}`} placeholder="Catatan bila ditolak" />
                                            )}
                                        </td>
                                    </tr>
                                )) : (
                                    <Kosong
                                        kolom={kolomExtra.length + (modeDosen ? 5 : 6)}
                                        kecil
                                        ikon="dokumen"
                                        judul={`Belum ada data ${cfg.label.toLowerCase()}`}
                                        pesan={`Tambahkan melalui tombol "+ ${modeDosen ? 'Ajukan' : 'Tambah'} ${cfg.label}" di atas.`}
                                    />
                                )}
                            </tbody>
                        </table>
                    </div>
                    <div className="table-foot"><span>{tampil.length} data</span></div>
                </section>
            ),
        });
    });

    if (!modeDosen) {
        tabs.push({
            kunci: 'roadmap',
            judul: 'Roadmap',
            isi: (
                <section className="panel panel-flush">
                    <div className="table-toolbar">
                        <span className="muted field-grow" style={{ fontSize: 13 }}>Tema roadmap penelitian program studi</span>
                        <Link className="btn btn-sm" href={url.tambah_roadmap}>+ Tambah Roadmap</Link>
                    </div>
                    <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                        <table className="data" style={{ minWidth: 760 }}>
                            <caption className="sr-only">Roadmap penelitian prodi</caption>
                            <thead><tr><th scope="col">Urutan</th><th scope="col">Tema</th><th scope="col">Periode</th><th scope="col">Kelompok keahlian</th><th scope="col">Tampil</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                            <tbody>
                                {roadmap.length > 0 ? roadmap.map((r) => (
                                    <tr key={r.id}>
                                        <td>{r.urutan}</td>
                                        <td><b>{r.tema}</b>{r.deskripsi && <><br /><span className="muted" style={{ fontSize: 13 }}>{potong(r.deskripsi, 120)}</span></>}</td>
                                        <td>{r.tahun_mulai}–{r.tahun_selesai}</td>
                                        <td>{r.kelompok ?? 'Lintas KK'}</td>
                                        <td>{r.aktif ? 'Ya' : 'Tidak'}</td>
                                        <td><span className="nowrap">
                                            <Link href={r.url_edit} style={{ fontWeight: 700 }}>Edit</Link>
                                            {' · '}
                                            <TombolHapus href={r.url_hapus} konfirmasi={`Hapus tema roadmap "${r.tema}"?`} />
                                        </span></td>
                                    </tr>
                                )) : <Kosong kolom={6} kecil ikon="dokumen" judul="Belum ada roadmap" pesan='Tambahkan tema roadmap melalui tombol "+ Tambah Roadmap" di atas.' />}
                            </tbody>
                        </table>
                    </div>
                </section>
            ),
        });
    }

    const labelCrud = modeCrud === 'roadmap' ? 'Roadmap' : (jenisConfig[modeCrud]?.label ?? modeCrud);
    const editDataCrud = modeCrud && modeCrud !== 'roadmap' && edit?.jenis === modeCrud ? edit.data : null;

    return (
        <LayoutAdmin
            judul={modeDosen ? 'Pengajuan Riset Saya' : 'Riset, Publikasi & Pengabdian'}
            subjudul={modeCrud ? (modeCrud === 'roadmap' ? (editRoadmap ? 'Ubah tema roadmap penelitian' : 'Tambah tema roadmap penelitian') : (editDataCrud ? `Ubah ${labelCrud}` : `${modeDosen ? 'Ajukan' : 'Tambah'} ${labelCrud}`)) : (modeDosen ? 'Ajukan penelitian, publikasi, PkM, dan HKI. Data tampil publik setelah diverifikasi Admin Prodi.' : 'Dosen mengajukan data sendiri; admin memverifikasi sebelum tampil')}
            aksi={
                modeCrud ? (
                    <Link className="btn btn-outline" href={`${url.dasar}?tab=${modeCrud}`}>← Kembali ke Daftar {labelCrud}</Link>
                ) : (!modeDosen && url.ekspor_akreditasi ? (
                    <a className="btn btn-outline" href={url.ekspor_akreditasi}>Ekspor rekap akreditasi</a>
                ) : null)
            }
        >
            {(errors.sinkron || errors.sinkron_0) && (
                <p className="alert alert-error" role="alert">{errors.sinkron ?? errors.sinkron_0}</p>
            )}
            {modeDosen && !dosenSaya && (
                <p className="alert alert-error">Akun Anda belum ditautkan ke data dosen, sehingga belum bisa mengajukan. Hubungi Admin Prodi.</p>
            )}
            {modeCrud === 'roadmap' ? (
                <FormRoadmap key={editRoadmap?.id ?? 'baru'} editRoadmap={editRoadmap} kelompokKeahlian={kelompokKeahlian} tahunSekarang={tahunSekarang} url={url} />
            ) : modeCrud && jenisConfig[modeCrud] ? (
                <FormRiset
                    key={`${modeCrud}-${editDataCrud?.id ?? 'baru'}`}
                    jenis={modeCrud}
                    cfg={jenisConfig[modeCrud]}
                    editData={editDataCrud}
                    modeDosen={modeDosen}
                    dosenSaya={dosenSaya}
                    daftarDosen={daftarDosen}
                    roadmap={roadmap}
                    tahunSekarang={tahunSekarang}
                    url={url}
                />
            ) : (
                <>
                    <div className="grid-auto-sm">
                        <div className="kpi"><span className="l">Penelitian {tahunSekarang}</span><span className="n">{kpi.penelitian}</span></div>
                        <div className="kpi"><span className="l">Dana hibah {tahunSekarang}</span><span className="n">Rp {rupiahAngka(kpi.dana)}</span></div>
                        <div className="kpi"><span className="l">Publikasi {tahunSekarang}</span><span className="n">{kpi.publikasi}</span></div>
                        <div className="kpi"><span className="l">PkM {tahunSekarang}</span><span className="n">{kpi.pkm}</span></div>
                        <div className="kpi"><span className="l">Menunggu verifikasi</span><span className="n">{kpi.menunggu}</span></div>
                    </div>
                    <Tabs id="rst" label="Bagian riset" tabs={tabs} awal={tabAwal} />
                </>
            )}
        </LayoutAdmin>
    );
}
