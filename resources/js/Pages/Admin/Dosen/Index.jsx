// PB-05 · Data Dosen di panel admin (versi React). Data dari HalamanController::dosen().
// Simpan & hapus tetap ke DosenController yang sama (validasi, upload foto/ijazah, aturan hapus tidak berubah).
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { Fragment, useEffect, useMemo, useState } from 'react';
import Badge from '../../../Components/Badge';
import Field from '../../../Components/Field';
import Kosong from '../../../Components/Kosong';
import Pager from '../../../Components/Pager';
import TombolHapus from '../../../Components/TombolHapus';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import InputBerkas from '../../../Components/InputBerkas';
import { tanggalJam } from '../../../lib/format';

const STATUS = { tetap: 'Dosen tetap', tidak_tetap: 'Dosen tidak tetap', luar_biasa: 'Dosen luar biasa', tugas_belajar: 'Tugas belajar' };
const JAFUNG = ['Tenaga Pengajar', 'Asisten Ahli', 'Lektor', 'Lektor Kepala', 'Profesor'];
const JENJANG = ['S1', 'S2', 'S3'];

function isianAwal(e) {
    const v = (k, d = '') => e?.[k] ?? d;
    return {
        id: e?.id ?? '',
        nama: v('nama'), gelar_depan: v('gelar_depan'), gelar_belakang: v('gelar_belakang'), jenis_kelamin: v('jenis_kelamin'),
        email: v('email'), no_telepon: v('no_telepon'),
        nidn: v('nidn'), nip: v('nip'), status_kepegawaian: v('status_kepegawaian', 'tetap'),
        jabatan_fungsional: e?.jafung ?? '', tmt_jabatan: e?.tmt_jabatan ?? '', sertifikasi_dosen: e?.sertifikasi_dosen ? '1' : '0',
        kelompok_keahlian_id: e?.kelompok_keahlian_id ? String(e.kelompok_keahlian_id) : '', bidang_keahlian: v('bidang_keahlian'),
        sinta_id: v('sinta_id'), scopus_id: v('scopus_id'), google_scholar: v('google_scholar'), orcid: v('orcid'), garuda_id: v('garuda_id'),
        pendidikan: Object.fromEntries(JENJANG.map((j) => [j, {
            perguruan_tinggi: e?.pendidikan?.[j]?.institusi ?? '', program_studi: e?.pendidikan?.[j]?.program_studi ?? '', tahun_lulus: e?.pendidikan?.[j]?.tahun_lulus ?? '',
        }])),
        ijazah: { S1: null, S2: null, S3: null },
        foto: null, biografi: v('biografi'),
        tampil_publik: e ? (e.tampil_publik ? '1' : '0') : '1',
        tampil_email: e?.tampil_email ? '1' : '0',
        akses_login: e?.akses_login ? '1' : '0',
        ...(e ? { aktif: e.aktif ? '1' : '0' } : {}),
    };
}

function Formulir({ edit, kelompokKeahlian, url }) {
    const form = useForm(isianAwal(edit));
    const { data, setData, errors, processing } = form;
    const isi = (k) => (ev) => setData(k, ev.target.value);
    const centang = (k) => (ev) => setData(k, ev.target.checked ? '1' : '0');
    const pend = (j, k) => (ev) => setData('pendidikan', { ...data.pendidikan, [j]: { ...data.pendidikan[j], [k]: ev.target.value } });

    function kirim(ev) {
        ev.preventDefault();
        form.post(url.simpan, { forceFormData: true, preserveScroll: (p) => Object.keys(p.props.errors).length > 0 });
    }

    return (
        <form className="panel stack" id="form" onSubmit={kirim} noValidate>
            <div className="row-between">
                <h2 style={{ margin: 0 }}>{edit ? `Ubah Data Dosen — ${edit.nama_lengkap}` : 'Formulir Dosen'}</h2>
                <span className="muted" style={{ fontSize: 13 }}>Kolom bertanda * wajib diisi</span>
            </div>
            <fieldset className="group"><legend>Identitas Pribadi</legend><div className="form-grid">
                <Field label="Nama lengkap *" error={errors.nama}><input className="input" value={data.nama} onChange={isi('nama')} placeholder="Nama tanpa gelar" required maxLength={150} /></Field>
                <Field label="Gelar depan" error={errors.gelar_depan}><input className="input" value={data.gelar_depan} onChange={isi('gelar_depan')} placeholder="Dr." maxLength={30} /></Field>
                <Field label="Gelar belakang" error={errors.gelar_belakang}><input className="input" value={data.gelar_belakang} onChange={isi('gelar_belakang')} placeholder="S.Kom., M.Kom." maxLength={50} /></Field>
                <Field label="Jenis kelamin" error={errors.jenis_kelamin}><select className="input" value={data.jenis_kelamin} onChange={isi('jenis_kelamin')}><option value="">Pilih</option><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></Field>
                <Field label="Email kampus" error={errors.email}><input className="input" type="email" value={data.email} onChange={isi('email')} placeholder="nama@del.ac.id (opsional)" /></Field>
                <Field label="No. telepon" error={errors.no_telepon}><input className="input" type="tel" value={data.no_telepon} onChange={isi('no_telepon')} placeholder="08xx" /></Field>
            </div></fieldset>
            <fieldset className="group"><legend>Kepegawaian</legend><div className="form-grid">
                <Field label="NIDN / NIDK *" error={errors.nidn}><input className="input" value={data.nidn} onChange={isi('nidn')} placeholder="10 digit" inputMode="numeric" maxLength={10} required /></Field>
                <Field label="NIP" error={errors.nip}><input className="input" value={data.nip} onChange={isi('nip')} placeholder="18 digit (opsional)" inputMode="numeric" maxLength={18} /></Field>
                <Field label="Status kepegawaian *" error={errors.status_kepegawaian}><select className="input" value={data.status_kepegawaian} onChange={isi('status_kepegawaian')}>{Object.entries(STATUS).map(([k, n]) => <option key={k} value={k}>{n}</option>)}</select></Field>
                <Field label="Jabatan fungsional" error={errors.jabatan_fungsional}><select className="input" value={data.jabatan_fungsional} onChange={isi('jabatan_fungsional')}><option value="">Belum ada / pilih</option>{JAFUNG.map((j) => <option key={j}>{j}</option>)}</select></Field>
                <Field label="TMT jabatan fungsional" error={errors.tmt_jabatan}><input className="input" type="date" value={data.tmt_jabatan} onChange={isi('tmt_jabatan')} /></Field>
                <Field label="Sertifikasi dosen" error={errors.sertifikasi_dosen}><select className="input" value={data.sertifikasi_dosen} onChange={isi('sertifikasi_dosen')}><option value="1">Sudah</option><option value="0">Belum</option></select></Field>
            </div></fieldset>
            <fieldset className="group"><legend>Kepakaran</legend><div className="form-grid">
                <Field label="Kelompok keahlian" error={errors.kelompok_keahlian_id}><select className="input" value={data.kelompok_keahlian_id} onChange={isi('kelompok_keahlian_id')}><option value="">Pilih kelompok keahlian</option>{kelompokKeahlian.map((k) => <option key={k.id} value={k.id}>{k.nama}</option>)}</select></Field>
                <Field label="Bidang keahlian (pisahkan koma)" error={errors.bidang_keahlian} lebar="span 2"><input className="input" value={data.bidang_keahlian} onChange={isi('bidang_keahlian')} placeholder="Machine learning, NLP" maxLength={255} /></Field>
            </div></fieldset>
            <fieldset className="group"><legend>Identitas Akademik Daring</legend><div className="form-grid">
                <Field label="ID SINTA" error={errors.sinta_id}><input className="input" value={data.sinta_id} onChange={isi('sinta_id')} placeholder="Angka ID SINTA" inputMode="numeric" /></Field>
                <Field label="Scopus Author ID" error={errors.scopus_id}><input className="input" value={data.scopus_id} onChange={isi('scopus_id')} placeholder="Angka Author ID" inputMode="numeric" /></Field>
                <Field label="Google Scholar URL" error={errors.google_scholar}><input className="input" type="url" value={data.google_scholar} onChange={isi('google_scholar')} placeholder="https://scholar.google.com/…" /></Field>
                <Field label="ORCID" error={errors.orcid}><input className="input" value={data.orcid} onChange={isi('orcid')} placeholder="0000-0000-0000-0000" /></Field>
                <Field label="ID GARUDA" error={errors.garuda_id}><input className="input" value={data.garuda_id} onChange={isi('garuda_id')} placeholder="Nomor" /></Field>
                {edit?.id && url.sinkronisasi && (
                    <div className="field" style={{ justifyContent: 'flex-end' }}>
                        <button
                            className="btn btn-outline btn-sm"
                            type="button"
                            onClick={() => router.post(url.sinkronisasi, { dosen_id: edit.id, sumber: 'sinta' }, { preserveScroll: true })}
                        >
                            Sinkronkan SINTA
                        </button>
                        {edit.sinta_diperbarui_pada && (
                            <span className="muted" style={{ fontSize: 12 }}>Terakhir: {tanggalJam(edit.sinta_diperbarui_pada)}</span>
                        )}
                    </div>
                )}
            </div></fieldset>
            <fieldset className="group"><legend>Riwayat Pendidikan</legend>
                <p className="muted" style={{ fontSize: 13, margin: '0 0 8px' }}>Kosongkan baris jenjang yang tidak ada. Ijazah tersimpan privat (tidak tampil di situs publik).</p>
                <div className="table-wrap" style={{ border: 'none' }}><table className="data" style={{ minWidth: 720 }}>
                    <thead><tr><th scope="col">Jenjang</th><th scope="col">Perguruan tinggi</th><th scope="col">Program studi</th><th scope="col">Tahun lulus</th><th scope="col">Ijazah (PDF)</th></tr></thead>
                    <tbody>{JENJANG.map((j) => (
                        <tr key={j}>
                            <th scope="row" style={{ color: 'var(--accent)' }}>{j}</th>
                            <td><input className="input" value={data.pendidikan[j].perguruan_tinggi} onChange={pend(j, 'perguruan_tinggi')} aria-label={`Perguruan tinggi ${j}`} placeholder="Nama perguruan tinggi" /></td>
                            <td><input className="input" value={data.pendidikan[j].program_studi} onChange={pend(j, 'program_studi')} aria-label={`Program studi ${j}`} placeholder="Program studi" /></td>
                            <td><input className="input" type="number" value={data.pendidikan[j].tahun_lulus} onChange={pend(j, 'tahun_lulus')} aria-label={`Tahun lulus ${j}`} placeholder="Tahun" min={1950} max={2100} style={{ width: 110 }} />
                                {errors[`pendidikan.${j}.tahun_lulus`] && <span style={{ color: 'var(--danger,#b42318)', fontSize: 12 }}>{errors[`pendidikan.${j}.tahun_lulus`]}</span>}</td>
                            <td><InputBerkas jenis="dokumen" className="" aria-label={`Ijazah ${j}`} onPilih={(f) => setData('ijazah', { ...data.ijazah, [j]: f })} />
                                {edit?.punya_ijazah?.[j] && <><br /><span className="muted" style={{ fontSize: 12 }}>Sudah ada ijazah tersimpan</span></>}
                                {errors[`ijazah.${j}`] && <span style={{ color: 'var(--danger,#b42318)', fontSize: 12 }}>{errors[`ijazah.${j}`]}</span>}</td>
                        </tr>
                    ))}</tbody>
                </table></div>
            </fieldset>
            <fieldset className="group stack"><legend>Foto, Biografi &amp; Visibilitas</legend>
                <div className="form-grid" style={{ gridTemplateColumns: 'repeat(auto-fit,minmax(min(100%,220px),1fr))' }}>
                    <Field label="Foto resmi (JPG/PNG, maks. 2 MB, rasio 3:4)" error={errors.foto}>
                        {edit?.foto_url ? <img src={edit.foto_url} alt="Foto saat ini" style={{ width: 120, aspectRatio: '3/4', objectFit: 'cover', borderRadius: 8 }} /> : <span className="dropzone">Belum ada foto</span>}
                        <InputBerkas jenis="foto" className="" onPilih={(f) => setData('foto', f)} />
                    </Field>
                    <Field label="Biografi singkat" error={errors.biografi} lebar="span 2"><textarea className="input" rows={7} value={data.biografi} onChange={isi('biografi')} placeholder="Fokus riset, pengalaman, minat pengajaran" /></Field>
                </div>
                <div className="row" style={{ gap: '10px 24px' }}>
                    <label className="check"><input type="checkbox" checked={data.tampil_publik === '1'} onChange={centang('tampil_publik')} /> Tampilkan di situs publik</label>
                    <label className="check"><input type="checkbox" checked={data.tampil_email === '1'} onChange={centang('tampil_email')} /> Tampilkan email</label>
                    <label className="check"><input type="checkbox" checked={data.akses_login === '1'} onChange={centang('akses_login')} /> Beri akses login dosen (edit profil sendiri)</label>
                    {edit && <label className="check"><input type="checkbox" checked={data.aktif === '1'} onChange={centang('aktif')} /> Masih aktif di prodi</label>}
                </div>
            </fieldset>
            <div className="form-actions">
                <Link className="btn btn-outline" href={url.daftar}>{edit ? 'Batal ubah' : 'Batal'}</Link>
                <button className="btn" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : edit ? 'Simpan Perubahan' : 'Simpan Dosen'}</button>
            </div>
        </form>
    );
}

function BarisPengajuan({ p }) {
    const [catatan, setCatatan] = useState('');
    function kirim(keputusan) {
        router.post(p.url_verifikasi, { keputusan, catatan }, { preserveScroll: true });
    }
    const kunci = Object.keys(p.data_perubahan ?? {}).filter((k) => {
        const lama = p.data_sebelumnya?.[k] ?? '';
        const baru = p.data_perubahan?.[k] ?? '';
        return String(lama) !== String(baru);
    });
    return (
        <div className="card stack" id={`pengajuan-dosen-${p.id}`} style={{ gap: 10 }}>
            <div className="row-between">
                <div>
                    <strong style={{ color: 'var(--ink)' }}>{p.nama_dosen}</strong>{' '}
                    <span className="muted" style={{ fontSize: 13 }}>NIDN {p.nidn} · {tanggalJam(p.created_at)}</span>
                </div>
                <Badge nilai={p.status} />
            </div>
            <div className="table-wrap">
                <table className="data" style={{ minWidth: 520 }}>
                    <thead><tr><th scope="col">Kolom</th><th scope="col">Data Lama</th><th scope="col">Usulan Baru</th></tr></thead>
                    <tbody>
                        {(kunci.length > 0 ? kunci : Object.keys(p.data_perubahan ?? {})).map((k) => (
                            <tr key={k}>
                                <td className="mono">{k}</td>
                                <td className="muted">{p.data_sebelumnya?.[k] === null || p.data_sebelumnya?.[k] === undefined || p.data_sebelumnya?.[k] === '' ? '–' : String(p.data_sebelumnya[k])}</td>
                                <td><strong>{p.data_perubahan?.[k] === null || p.data_perubahan?.[k] === undefined || p.data_perubahan?.[k] === '' ? '–' : String(p.data_perubahan[k])}</strong></td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <div className="row" style={{ alignItems: 'flex-end', gap: 10 }}>
                <label className="field field-grow">Catatan penolakan (wajib bila ditolak)
                    <input className="input" type="text" value={catatan} onChange={(e) => setCatatan(e.target.value)} placeholder="mis. Lengkapi ijazah S3" maxLength={500} />
                </label>
                <button className="btn btn-sm" type="button" onClick={() => kirim('disetujui')}>Setujui</button>
                <button className="btn btn-outline btn-sm" type="button" onClick={() => kirim('ditolak')}>Tolak</button>
            </div>
        </div>
    );
}

const NON_FORM_ERRORS = new Set(['hapus', 'impor', 'berkas', 'sinkron_cis', 'sinkron', 'sinkron_0', 'keputusan', 'catatan']);

export default function DosenAdmin({ kpi, adalahAdmin = false, pengajuanPerubahan = [], dosen, kelompokKeahlian, edit, modeTambah = false, url }) {
    const { flash, errors } = usePage().props;
    const hasilImpor = flash?.impor_dosen_hasil;
    const [cari, setCari] = useState('');
    const [filterJafung, setFilterJafung] = useState('');
    const [filterStatus, setFilterStatus] = useState('');
    const [halaman, setHalaman] = useState(1);
    const [bukaImpor, setBukaImpor] = useState(Boolean(hasilImpor || errors.impor || errors.berkas));
    const [cisProses, setCisProses] = useState(false);
    const formImpor = useForm({ berkas: null });
    const adaErrorForm = Object.keys(errors ?? {}).some((k) => !NON_FORM_ERRORS.has(k));
    const modeForm = Boolean(edit) || Boolean(modeTambah) || adaErrorForm;

    const tampil = useMemo(() => {
        const q = cari.trim().toLowerCase();
        return dosen.filter((d) => {
            if (q && !`${d.nama_lengkap} ${d.nidn}`.toLowerCase().includes(q)) return false;
            if (filterJafung && d.jafung !== filterJafung) return false;
            if (filterStatus === 'aktif' && !d.aktif) return false;
            if (filterStatus === 'nonaktif' && d.aktif) return false;
            return true;
        });
    }, [cari, filterJafung, filterStatus, dosen]);

    useEffect(() => {
        setHalaman(1);
    }, [cari, filterJafung, filterStatus, dosen.length]);

    const perHalaman = 15;
    const totalDosen = tampil.length;
    const terakhir = Math.max(1, Math.ceil(totalDosen / perHalaman));
    const halAktif = Math.min(halaman, terakhir);
    const offset = (halAktif - 1) * perHalaman;
    const barisDosen = tampil.slice(offset, offset + perHalaman);
    const paginasi = {
        total: totalDosen,
        halaman: halAktif,
        terakhir,
        dari: totalDosen > 0 ? offset + 1 : 0,
        sampai: totalDosen > 0 ? Math.min(totalDosen, offset + perHalaman) : 0,
    };

    function kirimImpor(e) {
        e.preventDefault();
        formImpor.post(url.impor, { forceFormData: true, preserveScroll: true });
    }

    function sinkronCis() {
        setCisProses(true);
        router.post(url.sinkron_cis, {}, {
            preserveScroll: true,
            onFinish: () => setCisProses(false),
        });
    }

    return (
        <LayoutAdmin
            judul="Data Dosen"
            subjudul={modeForm ? (edit ? `Ubah data ${edit.nama_lengkap}` : 'Tambah data dosen baru') : `${kpi.tetap} dosen tetap · ${kpi.tidak_tetap} dosen tidak tetap · ${kpi.tugas_belajar} tugas belajar`}
            aksi={
                modeForm ? (
                    <Link className="btn btn-outline" href={url.daftar}>← Kembali ke Daftar Dosen</Link>
                ) : (
                    <>
                        {url.impor && <button className="btn btn-outline" type="button" onClick={() => setBukaImpor((v) => !v)}>Impor Excel / PDDikti</button>}
                        {url.sinkron_cis && <button className="btn btn-outline" type="button" disabled={cisProses} onClick={sinkronCis}>{cisProses ? 'Menyinkronkan CIS…' : 'Sinkronkan CIS'}</button>}
                        {url.tambah && <Link className="btn" href={url.tambah} preserveScroll={false}>+ Tambah Dosen</Link>}
                    </>
                )
            }>
            {errors.sinkron_cis && <p className="alert alert-error" role="alert">{errors.sinkron_cis}</p>}
            {errors.sinkron && <p className="alert alert-error" role="alert">{errors.sinkron}</p>}
            {errors.sinkron_0 && <p className="alert alert-error" role="alert">{errors.sinkron_0}</p>}
            {modeForm ? (
                /* key = id dosen: formulir diisi ulang setiap pindah dosen yang diedit */
                <Formulir key={edit?.id ?? 'baru'} edit={edit} kelompokKeahlian={kelompokKeahlian} url={url} />
            ) : (
                <>
                    <div className="grid-auto-sm">
                        {[['tetap', 'Dosen tetap'], ['tidak_tetap', 'Tidak tetap'], ['tugas_belajar', 'Tugas belajar'], ['s3', 'Bergelar S3'], ['belum_lengkap', 'Data belum lengkap']].map(([k, l]) => (
                            <div key={k} className="kpi"><span className="l">{l}</span><span className="n">{kpi[k]}</span></div>
                        ))}
                    </div>
                    {(bukaImpor || hasilImpor || errors.impor || errors.berkas) && url.impor && (
                        <section className="panel stack" id="impor-dosen">
                            <div className="row-between">
                                <h2 style={{ margin: 0 }}>Impor Excel / PDDikti Data Dosen</h2>
                                {url.templat && <a href={url.templat} style={{ fontWeight: 700 }}>Unduh templat (CSV)</a>}
                            </div>
                            {(errors.impor || errors.berkas) && <p className="alert alert-error" role="alert" style={{ margin: 0 }}>{errors.impor ?? errors.berkas}</p>}
                            <form className="row" style={{ alignItems: 'flex-end' }} onSubmit={kirimImpor}>
                                <label className="field field-grow">File Excel (.xlsx) atau CSV
                                    <input className="input" type="file" name="berkas" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required onChange={(e) => formImpor.setData('berkas', e.target.files[0] ?? null)} />
                                </label>
                                <button className="btn" type="submit" disabled={formImpor.processing}>{formImpor.processing ? 'Mengimpor…' : 'Impor'}</button>
                            </form>
                            {hasilImpor && (
                                <div className="stack" style={{ gap: 8 }}>
                                    <p className="alert alert-ok" style={{ margin: 0 }}>
                                        Ringkasan impor: <strong>{hasilImpor.berhasil} berhasil</strong>, <strong>{hasilImpor.gagal?.length ?? 0} galat</strong>.
                                    </p>
                                    {hasilImpor.gagal?.length > 0 && (
                                        <div className="table-wrap">
                                            <table className="data">
                                                <thead><tr><th scope="col">Baris</th><th scope="col">NIDN</th><th scope="col">Alasan</th></tr></thead>
                                                <tbody>{hasilImpor.gagal.map((g, idx) => <tr key={idx}><td>{g.baris}</td><td>{g.nidn}</td><td>{g.alasan}</td></tr>)}</tbody>
                                            </table>
                                        </div>
                                    )}
                                </div>
                            )}
                        </section>
                    )}
                    {adalahAdmin && pengajuanPerubahan.length > 0 && (
                        <section className="panel stack" id="antrean-perubahan-dosen">
                            <h2 style={{ margin: 0 }}>Antrean Pengajuan Perubahan Profil ({pengajuanPerubahan.length})</h2>
                            {errors.keputusan && <p className="alert alert-error" role="alert" style={{ margin: 0 }}>{errors.keputusan}</p>}
                            {errors.catatan && <p className="alert alert-error" role="alert" style={{ margin: 0 }}>{errors.catatan}</p>}
                            {pengajuanPerubahan.map((p) => <BarisPengajuan key={p.id} p={p} />)}
                        </section>
                    )}
                    <section className="panel panel-flush">
                        <div className="table-toolbar">
                            <label className="field-grow"><span className="sr-only">Cari</span><input className="input" type="search" placeholder="Cari nama atau NIDN" value={cari} onChange={(e) => setCari(e.target.value)} /></label>
                            <select className="input" aria-label="Filter jabatan fungsional" value={filterJafung} onChange={(e) => setFilterJafung(e.target.value)} style={{ width: 'auto', minWidth: 170 }}>
                                <option value="">Semua jafung</option>
                                {JAFUNG.map((j) => <option key={j} value={j}>{j}</option>)}
                            </select>
                            <select className="input" aria-label="Filter status" value={filterStatus} onChange={(e) => setFilterStatus(e.target.value)} style={{ width: 'auto', minWidth: 150 }}>
                                <option value="">Semua status</option>
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Tidak aktif</option>
                            </select>
                        </div>
                        <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}><table className="data" style={{ minWidth: 1040 }}>
                            <thead><tr><th scope="col">Nama</th><th scope="col">NIDN</th><th scope="col">Jafung</th><th scope="col">Pendidikan</th><th scope="col">Kelompok keahlian</th><th scope="col">Serdos</th><th scope="col">Status</th><th scope="col">Kelengkapan</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                            <tbody>
                                {barisDosen.map((d) => (
                                    <tr key={d.id}>
                                        <td><span className="row" style={{ flexWrap: 'nowrap', gap: 10 }}><span className="avatar avatar-sm">{d.inisial}</span><strong style={{ color: 'var(--ink)' }}>{d.nama_lengkap}</strong></span></td>
                                        <td><span className="mono">{d.nidn}</span></td>
                                        <td>{d.jafung ?? '–'}</td><td>{d.pendidikan ?? '–'}</td><td>{d.kelompok ?? '–'}</td>
                                        <td>{d.serdos ? 'Ya' : 'Belum'}</td>
                                        <td>{d.aktif ? <Badge nilai={d.status_kepegawaian} /> : <span className="badge badge-dark">Tidak aktif</span>}</td>
                                        <td><span className="mono">{d.persen !== null ? `${d.persen}%` : '–'}</span></td>
                                        <td><span className="nowrap">
                                            {/* Edit & Hapus hanya untuk admin (server tidak mengirim URL-nya ke dosen) */}
                                            {d.url_edit && <Link href={d.url_edit} style={{ fontWeight: 700 }}>Edit</Link>}
                                            {d.aktif && <>{d.url_edit && ' · '}<a href={d.url_publik} target="_blank" rel="noopener">Lihat<span className="sr-only"> (membuka tab baru)</span></a></>}
                                            {d.url_hapus && <>{' · '}<TombolHapus
                                                href={d.url_hapus}
                                                konfirmasi={`Hapus data dosen ${d.nama_lengkap}?`}
                                                pesan="Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan."
                                            /></>}
                                        </span></td>
                                    </tr>
                                ))}
                                {tampil.length === 0 && <Kosong kolom={9} kecil ikon={cari || filterJafung || filterStatus ? 'cari' : 'orang'} judul={cari || filterJafung || filterStatus ? 'Dosen tidak ditemukan' : 'Belum ada data dosen'} pesan={cari || filterJafung || filterStatus ? 'Ubah kata kunci atau filter pencarian.' : url.tambah ? 'Tambahkan dosen pertama melalui tombol "+ Tambah Dosen" di atas.' : 'Data dosen dikelola oleh admin prodi.'} />}
                            </tbody>
                        </table></div>
                        <Pager paginasi={paginasi} satuan="dosen" keHalaman={setHalaman} />
                    </section>
                </>
            )}
        </LayoutAdmin>
    );
}
