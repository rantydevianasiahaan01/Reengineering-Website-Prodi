// PB-12/13/14/15 · Data Mahasiswa, Impor, Prestasi, Tugas Akhir, dan Karya Mahasiswa (padanan admin/mahasiswa.blade.php).
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { Fragment, useMemo, useState } from 'react';
import Badge from '../../../Components/Badge';
import Field from '../../../Components/Field';
import Kosong from '../../../Components/Kosong';
import Tabs from '../../../Components/Tabs';
import TombolHapus from '../../../Components/TombolHapus';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import { angka, inputDatetime, tanggalJam, teksStatus } from '../../../lib/format';
import InputBerkas from '../../../Components/InputBerkas';

const BEASISWA = [['tidak', 'Tidak'], ['KIP_kuliah', 'KIP Kuliah'], ['prestasi', 'Beasiswa prestasi'], ['lainnya', 'Lainnya']];
const TINGKAT = [['internasional', 'Internasional'], ['nasional', 'Nasional'], ['regional', 'Regional/Provinsi'], ['internal', 'Internal']];
const KATEGORI_PRESTASI = [['akademik', 'Akademik'], ['non_akademik', 'Non-akademik']];
const TAHAP_TA = ['pengajuan_judul', 'proposal', 'seminar_hasil', 'sidang', 'revisi', 'selesai'];
const STATUS_TA = [['berjalan', 'Berjalan'], ['lulus', 'Lulus'], ['tidak_lulus', 'Tidak lulus']];

function FormMahasiswa({ editMhs, daftarDosen, peminatan, statusPilihan, jalurPilihan, tahunSekarang, url }) {
    const v = (k, d = '') => editMhs?.[k] ?? d;
    const form = useForm({
        id: editMhs?.id ?? '',
        nim: v('nim'), nama: v('nama'), jenis_kelamin: v('jenis_kelamin'),
        tempat_lahir: v('tempat_lahir'), tanggal_lahir: v('tanggal_lahir'),
        email: v('email'), hp: v('hp'), asal_sekolah: v('asal_sekolah'),
        angkatan: v('angkatan'), jalur_masuk: v('jalur_masuk'), status: v('status', 'aktif'),
        semester: v('semester'), ipk: v('ipk'), sks_lulus: v('sks_lulus'),
        dosen_wali_id: editMhs?.dosen_wali_id ? String(editMhs.dosen_wali_id) : '',
        peminatan_id: editMhs?.peminatan_id ? String(editMhs.peminatan_id) : '',
        beasiswa: v('beasiswa', 'tidak'),
    });
    const { data, setData, errors, processing } = form;
    const isi = (k) => (e) => setData(k, e.target.value);

    function kirim(e) {
        e.preventDefault();
        form.post(url.simpan_mhs, { preserveScroll: (p) => Object.keys(p.props.errors).length > 0 });
    }

    return (
        <form className="panel stack" id="form-data" onSubmit={kirim} noValidate>
            <div className="row-between">
                <h2 style={{ margin: 0 }}>{editMhs ? `Ubah Data Mahasiswa — ${editMhs.nim}` : 'Formulir Mahasiswa'}</h2>
                <span className="muted" style={{ fontSize: 13 }}>IPK &amp; data pribadi tidak ditampilkan di situs publik</span>
            </div>
            <fieldset className="group"><legend>Identitas</legend><div className="form-grid">
                <Field label="NIM *" error={errors.nim}><input className="input" type="text" value={data.nim} onChange={isi('nim')} placeholder="NIM" required maxLength={20} /></Field>
                <Field label="Nama lengkap *" error={errors.nama}><input className="input" type="text" value={data.nama} onChange={isi('nama')} placeholder="Nama" required maxLength={150} /></Field>
                <Field label="Jenis kelamin" error={errors.jenis_kelamin}>
                    <select className="input" value={data.jenis_kelamin} onChange={isi('jenis_kelamin')}><option value="">Pilih</option><option value="L">Laki-laki</option><option value="P">Perempuan</option></select>
                </Field>
                <Field label="Tempat lahir" error={errors.tempat_lahir}><input className="input" type="text" value={data.tempat_lahir} onChange={isi('tempat_lahir')} placeholder="Kota" /></Field>
                <Field label="Tanggal lahir" error={errors.tanggal_lahir}><input className="input" type="date" value={data.tanggal_lahir} onChange={isi('tanggal_lahir')} /></Field>
                <Field label="Email kampus" error={errors.email}><input className="input" type="email" value={data.email} onChange={isi('email')} placeholder="nim@students.del.ac.id" /></Field>
                <Field label="No. HP" error={errors.hp}><input className="input" type="tel" value={data.hp} onChange={isi('hp')} placeholder="08xx" /></Field>
                <Field label="Asal sekolah / kota" error={errors.asal_sekolah}><input className="input" type="text" value={data.asal_sekolah} onChange={isi('asal_sekolah')} placeholder="Nama SMA, kota" /></Field>
            </div></fieldset>
            <fieldset className="group"><legend>Akademik</legend><div className="form-grid">
                <Field label="Angkatan *" error={errors.angkatan}><input className="input" type="number" value={data.angkatan} onChange={isi('angkatan')} placeholder={String(tahunSekarang)} min={2000} max={2100} required /></Field>
                <Field label="Jalur masuk" error={errors.jalur_masuk}>
                    <select className="input" value={data.jalur_masuk} onChange={isi('jalur_masuk')}>
                        <option value="">Pilih</option>
                        {jalurPilihan.map((j) => <option key={j} value={j}>{j.charAt(0).toUpperCase() + j.slice(1)}</option>)}
                    </select>
                </Field>
                <Field label="Status *" error={errors.status}>
                    <select className="input" value={data.status} onChange={isi('status')}>
                        {statusPilihan.map((st) => <option key={st} value={st}>{st === 'do' ? 'DO' : teksStatus(st)}</option>)}
                    </select>
                    <span className="muted" style={{ fontSize: 12 }}>Lulus → data alumni dibuat otomatis.</span>
                </Field>
                <Field label="Semester berjalan" error={errors.semester}><input className="input" type="number" value={data.semester} onChange={isi('semester')} min={1} max={20} /></Field>
                <Field label="IPK" error={errors.ipk}><input className="input" type="number" value={data.ipk} onChange={isi('ipk')} step="0.01" min={0} max={4} placeholder="0.00–4.00" /></Field>
                <Field label="SKS lulus" error={errors.sks_lulus}><input className="input" type="number" value={data.sks_lulus} onChange={isi('sks_lulus')} min={0} max={400} /></Field>
                <Field label="Dosen wali *" error={errors.dosen_wali_id}>
                    <select className="input" value={data.dosen_wali_id} onChange={isi('dosen_wali_id')} required>
                        <option value="">Pilih dosen</option>
                        {daftarDosen.map((o) => <option key={o.id} value={o.id}>{o.nama}</option>)}
                    </select>
                </Field>
                <Field label="Peminatan" error={errors.peminatan_id}>
                    <select className="input" value={data.peminatan_id} onChange={isi('peminatan_id')}>
                        <option value="">Pilih peminatan</option>
                        {peminatan.map((p) => <option key={p.id} value={p.id}>{p.nama}</option>)}
                    </select>
                </Field>
                <Field label="Penerima beasiswa" error={errors.beasiswa}>
                    <select className="input" value={data.beasiswa} onChange={isi('beasiswa')}>
                        {BEASISWA.map(([kb, nb]) => <option key={kb} value={kb}>{nb}</option>)}
                    </select>
                </Field>
            </div></fieldset>
            <div className="form-actions">
                <Link className="btn btn-outline" href={url.dasar}>{editMhs ? 'Batal ubah' : 'Batal'}</Link>
                <button className="btn" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : editMhs ? 'Simpan Perubahan' : 'Simpan'}</button>
            </div>
        </form>
    );
}

function VerifikasiBarisPrestasi({ p }) {
    const [catatan, setCatatan] = useState('');
    function kirim(keputusan) {
        router.post(p.url_verifikasi, { keputusan, catatan }, { preserveScroll: true });
    }
    return (
        <tr id={`verif-${p.id}`}>
            <td colSpan={9} style={{ background: 'var(--surface-2,#f6f7f9)' }}>
                <form className="row" style={{ alignItems: 'flex-end' }} onSubmit={(e) => { e.preventDefault(); kirim('disetujui'); }}>
                    <span style={{ fontWeight: 700 }}>Validasi:</span>
                    <label className="field field-grow">Catatan (wajib bila ditolak)
                        <input className="input" type="text" maxLength={500} value={catatan} onChange={(e) => setCatatan(e.target.value)} placeholder="mis. Sertifikat tidak terbaca" />
                    </label>
                    <button className="btn" type="button" onClick={() => kirim('disetujui')}>Setujui</button>
                    <button className="btn btn-outline" type="button" onClick={() => kirim('ditolak')}>Tolak</button>
                </form>
            </td>
        </tr>
    );
}

/** Impor prestasi massal dari CSV / Excel (hanya admin: URL-nya tidak dikirim ke peran lain). */
function ImporPrestasi({ url, hasil, galat }) {
    const form = useForm({ berkas: null, setujui: true });

    function kirim(e) {
        e.preventDefault();
        form.post(url.impor_prestasi, { forceFormData: true, preserveScroll: true, onSuccess: () => form.reset('berkas') });
    }

    return (
        <details className="panel" id="impor-prestasi" open={Boolean(hasil || galat)}>
            <summary style={{ cursor: 'pointer', fontWeight: 700, color: 'var(--ink)' }}>Impor prestasi dari Excel / CSV</summary>
            <div className="stack" style={{ marginTop: 12 }}>
                <ol style={{ margin: 0, paddingLeft: 20, fontSize: 14 }}>
                    <li>Gunakan format rekap Kemahasiswaan (sheet <b>Data Prestasi</b>) atau <a href={url.templat_prestasi}>unduh templat</a>.
                        Kolom wajib: <code>Nama Kompetisi, Capaian, Tingkat, Tahun, NIM</code>.</li>
                    <li>Satu baris = satu mahasiswa. Baris dengan Catatan <i>"Anggota tim"</i> digabung ke prestasi baris di atasnya. Link pada kolom Bukti ikut tersimpan.</li>
                    <li>NIM harus sudah ada di Data Mahasiswa. Prestasi yang sudah tercatat dilewati, jadi file yang sama aman diimpor ulang.</li>
                </ol>
                <form className="row" style={{ alignItems: 'flex-end', flexWrap: 'wrap' }} onSubmit={kirim}>
                    <label className="field field-grow">File .xlsx / .csv (maks. 5 MB)
                        <input className="input" type="file" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required onChange={(e) => form.setData('berkas', e.target.files[0] ?? null)} />
                    </label>
                    <label className="row" style={{ gap: 6, fontSize: 14 }}>
                        <input type="checkbox" checked={form.data.setujui} onChange={(e) => form.setData('setujui', e.target.checked)} />
                        Langsung setujui (tampil di situs)
                    </label>
                    <button className="btn" type="submit" disabled={form.processing || !form.data.berkas}>{form.processing ? 'Mengimpor…' : 'Impor'}</button>
                </form>
                {galat && <p className="alert alert-error" role="alert" style={{ margin: 0 }}>{galat}</p>}
                {hasil && (
                    <>
                        <p className="alert alert-ok" role="status" style={{ margin: 0 }}>
                            Sheet <b>{hasil.sheet}</b>: <b>{hasil.berhasil}</b> baris berhasil ({hasil.prestasi} prestasi),{' '}
                            {hasil.dilewati.length} dilewati, {hasil.gagal.length} gagal.
                            {hasil.lewat_nama.length > 0 && ` ${hasil.lewat_nama.length} baris tanpa NIM dicocokkan lewat nama.`}
                        </p>
                        {[['gagal', 'Baris gagal (perbaiki lalu impor ulang)'], ['dilewati', 'Baris dilewati']].map(([jenis, judul]) => hasil[jenis].length > 0 && (
                            <Fragment key={jenis}>
                                <h3 style={{ fontSize: 15, margin: '8px 0 0' }}>{judul} ({hasil[jenis].length})</h3>
                                <div className="table-wrap"><table className="data">
                                    <thead><tr><th scope="col">Baris</th><th scope="col">Mahasiswa</th><th scope="col">Alasan</th></tr></thead>
                                    <tbody>{hasil[jenis].map((g, i) => <tr key={i}><td>{g.baris}</td><td>{g.mahasiswa}</td><td>{g.alasan}</td></tr>)}</tbody>
                                </table></div>
                            </Fragment>
                        ))}
                    </>
                )}
            </div>
        </details>
    );
}

function FormPrestasi({ editPrestasi, daftarDosen, hariIni, url }) {
    const pr = (k, d = '') => editPrestasi?.[k] ?? d;
    const form = useForm({
        id: editPrestasi?.id ?? '',
        nim_anggota: pr('nim_anggota'),
        nama_kegiatan: pr('nama_kegiatan'),
        penyelenggara: pr('penyelenggara'),
        tingkat: pr('tingkat', 'nasional'),
        kategori: pr('kategori'),
        peringkat: pr('peringkat'),
        tanggal: pr('tanggal'),
        pembimbing_id: editPrestasi?.pembimbing_id ? String(editPrestasi.pembimbing_id) : '',
        bukti: null,
        foto: null,
        hapus_foto: false,
        tautan_portofolio: pr('tautan_portofolio'),
    });
    const { data, setData, errors, processing } = form;
    const isi = (k) => (e) => setData(k, e.target.value);

    function kirim(e) {
        e.preventDefault();
        form.post(url.simpan_prestasi, { forceFormData: true, preserveScroll: (p) => Object.keys(p.props.errors).length > 0 });
    }

    return (
        <form className="panel stack" id="form-prestasi" onSubmit={kirim} noValidate>
            <div className="row-between">
                <h2 style={{ margin: 0 }}>{editPrestasi ? 'Ubah Prestasi' : 'Formulir Prestasi'}</h2>
                <span className="muted" style={{ fontSize: 13 }}>Disimpan berstatus <b>Menunggu</b>; tampil publik setelah disetujui</span>
            </div>
            <fieldset className="group"><legend>Data Prestasi</legend><div className="form-grid">
                <Field label="NIM mahasiswa / anggota tim *" error={errors.nim_anggota}><input className="input" type="text" value={data.nim_anggota} onChange={isi('nim_anggota')} placeholder="IF22001, IF22002" required list="daftar-nim" /></Field>
                <Field label="Nama kegiatan / lomba *" error={errors.nama_kegiatan}><input className="input" type="text" value={data.nama_kegiatan} onChange={isi('nama_kegiatan')} maxLength={255} required /></Field>
                <Field label="Penyelenggara" error={errors.penyelenggara}><input className="input" type="text" value={data.penyelenggara} onChange={isi('penyelenggara')} maxLength={190} /></Field>
                <Field label="Tingkat *" error={errors.tingkat}>
                    <select className="input" value={data.tingkat} onChange={isi('tingkat')} required>
                        {TINGKAT.map(([k, n]) => <option key={k} value={k}>{n}</option>)}
                    </select>
                </Field>
                <Field label="Kategori" error={errors.kategori}>
                    <select className="input" value={data.kategori} onChange={isi('kategori')}>
                        <option value="">–</option>
                        {KATEGORI_PRESTASI.map(([k, n]) => <option key={k} value={k}>{n}</option>)}
                    </select>
                </Field>
                <Field label="Peringkat / capaian *" error={errors.peringkat}><input className="input" type="text" value={data.peringkat} onChange={isi('peringkat')} placeholder="Juara 1" maxLength={100} required /></Field>
                <Field label="Tanggal" error={errors.tanggal}><input className="input" type="date" value={data.tanggal} onChange={isi('tanggal')} max={hariIni} /></Field>
                <Field label="Dosen pembimbing" error={errors.pembimbing_id}>
                    <select className="input" value={data.pembimbing_id} onChange={isi('pembimbing_id')}>
                        <option value="">Pilih dosen</option>
                        {daftarDosen.map((o) => <option key={o.id} value={o.id}>{o.nama}</option>)}
                    </select>
                </Field>
                <Field label={`Bukti (JPG/PNG ≤ 2 MB atau PDF ≤ 5 MB)${editPrestasi?.bukti_berkas_id ? '' : ' *'}`} error={errors.bukti}>
                    <InputBerkas jenis="bukti" onPilih={(f) => setData('bukti', f)} />
                    {editPrestasi?.bukti_berkas_id && <span className="muted" style={{ fontSize: 12 }}>Kosongkan bila tidak diganti</span>}
                </Field>
                <Field label="Foto dokumentasi untuk situs (JPG/PNG ≤ 2 MB)" error={errors.foto}>
                    <InputBerkas jenis="foto" onPilih={(f) => setData('foto', f)} />
                    <span className="muted" style={{ fontSize: 12 }}>Mis. foto saat menerima penghargaan. Tampil di halaman Mahasiswa setelah disetujui. Bukti/sertifikat tidak ditampilkan publik.</span>
                    {editPrestasi?.foto_url && (
                        <span className="row" style={{ gap: 8, alignItems: 'center', fontSize: 13 }}>
                            <img src={editPrestasi.foto_url} alt="Foto saat ini" style={{ width: 56, height: 56, objectFit: 'cover', borderRadius: 6 }} />
                            <label className="check"><input type="checkbox" checked={data.hapus_foto} onChange={(e) => setData('hapus_foto', e.target.checked)} /> Hapus foto</label>
                        </span>
                    )}
                </Field>
                <Field label="Tautan portofolio (opsional, pengganti bukti)" error={errors.tautan_portofolio}>
                    <input className="input" type="url" value={data.tautan_portofolio} onChange={isi('tautan_portofolio')} placeholder="https://" />
                </Field>
            </div></fieldset>
            <div className="form-actions">
                <Link className="btn btn-outline" href={`${url.dasar}?tab=prestasi`}>{editPrestasi ? 'Batal ubah' : 'Batal'}</Link>
                <button className="btn" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan'}</button>
            </div>
        </form>
    );
}

function FormTugasAkhir({ editTa, daftarDosen, url }) {
    const tv = (k, d = '') => editTa?.[k] ?? d;
    const form = useForm({
        id: editTa?.id ?? '',
        nim: tv('nim'),
        judul: tv('judul'),
        pembimbing1_id: editTa?.pembimbing1_id ? String(editTa.pembimbing1_id) : '',
        pembimbing2_id: editTa?.pembimbing2_id ? String(editTa.pembimbing2_id) : '',
        penguji_id: editTa?.penguji_id ? String(editTa.penguji_id) : '',
        tahap: tv('tahap', 'pengajuan_judul'),
        status: tv('status', 'berjalan'),
        tanggal_sidang: inputDatetime(editTa?.tanggal_sidang),
        nilai: tv('nilai'),
        naskah: null,
    });
    const { data, setData, errors, processing } = form;
    const isi = (k) => (e) => setData(k, e.target.value);

    function kirim(e) {
        e.preventDefault();
        form.post(url.simpan_ta, { forceFormData: true, preserveScroll: (p) => Object.keys(p.props.errors).length > 0 });
    }

    return (
        <form className="panel stack" id="form-ta" onSubmit={kirim} noValidate>
            <div className="row-between">
                <h2 style={{ margin: 0 }}>{editTa ? `Ubah Tugas Akhir — ${editTa.nim}` : 'Formulir Tugas Akhir'}</h2>
                <span className="muted" style={{ fontSize: 13 }}>Satu mahasiswa satu tugas akhir</span>
            </div>
            <fieldset className="group"><legend>Tugas Akhir</legend><div className="form-grid">
                <Field label="NIM mahasiswa *" error={errors.nim}><input className="input" type="text" value={data.nim} onChange={isi('nim')} placeholder="NIM" required list="daftar-nim" /></Field>
                <Field label="Judul *" error={errors.judul} lebar="1 / -1"><input className="input" type="text" value={data.judul} onChange={isi('judul')} maxLength={500} required /></Field>
                {[['pembimbing1_id', 'Pembimbing 1 *', true], ['pembimbing2_id', 'Pembimbing 2', false], ['penguji_id', 'Penguji', false]].map(([kd, lbl, wajib]) => (
                    <Field key={kd} label={lbl} error={errors[kd]}>
                        <select className="input" value={data[kd]} onChange={isi(kd)} required={wajib}>
                            <option value="">Pilih dosen</option>
                            {daftarDosen.map((o) => <option key={o.id} value={o.id}>{o.nama}</option>)}
                        </select>
                    </Field>
                ))}
                <Field label="Tahap *" error={errors.tahap}>
                    <select className="input" value={data.tahap} onChange={isi('tahap')} required>
                        {TAHAP_TA.map((k) => <option key={k} value={k}>{teksStatus(k)}</option>)}
                    </select>
                </Field>
                <Field label="Status *" error={errors.status}>
                    <select className="input" value={data.status} onChange={isi('status')} required>
                        {STATUS_TA.map(([k, n]) => <option key={k} value={k}>{n}</option>)}
                    </select>
                </Field>
                <Field label="Jadwal sidang" error={errors.tanggal_sidang}><input className="input" type="datetime-local" value={data.tanggal_sidang} onChange={isi('tanggal_sidang')} /></Field>
                <Field label="Nilai (0–100)" error={errors.nilai}><input className="input" type="number" value={data.nilai} onChange={isi('nilai')} min={0} max={100} step="0.01" /></Field>
                <Field label="Naskah final (PDF ≤ 5 MB)" error={errors.naskah}>
                    <InputBerkas jenis="dokumen" onPilih={(f) => setData('naskah', f)} />
                    {editTa?.naskah_berkas_id && <span className="muted" style={{ fontSize: 12 }}>Sudah ada naskah; kosongkan bila tidak diganti</span>}
                </Field>
            </div></fieldset>
            <div className="form-actions">
                <Link className="btn btn-outline" href={`${url.dasar}?tab=ta`}>{editTa ? 'Batal ubah' : 'Batal'}</Link>
                <button className="btn" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan'}</button>
            </div>
        </form>
    );
}

function FormKarya({ editKarya, daftarDosen, jenisKarya, url }) {
    const tv = (k, d = '') => editKarya?.[k] ?? d;
    const form = useForm({
        id: editKarya?.id ?? '',
        judul: tv('judul'),
        jenis: tv('jenis', 'aplikasi'),
        tahun: tv('tahun', String(new Date().getFullYear())),
        ringkasan: tv('ringkasan'),
        nim_anggota: tv('nim_anggota'),
        pembimbing_id: editKarya?.pembimbing_id ? String(editKarya.pembimbing_id) : '',
        tautan: tv('tautan'),
        tautan_repo: tv('tautan_repo'),
        status: tv('status', 'terbit'),
        gambar: null,
        hapus_gambar: false,
    });
    const { data, setData, errors, processing } = form;
    const isi = (k) => (e) => setData(k, e.target.value);

    function kirim(e) {
        e.preventDefault();
        form.transform((d) => ({ ...d, hapus_gambar: d.hapus_gambar ? 1 : 0 }));
        form.post(url.simpan_karya, { forceFormData: true, preserveScroll: (p) => Object.keys(p.props.errors).length > 0 });
    }

    return (
        <form className="panel stack" id="form-karya" onSubmit={kirim} noValidate>
            <div className="row-between">
                <h2 style={{ margin: 0 }}>{editKarya ? 'Ubah Karya Mahasiswa' : 'Tambah Karya Mahasiswa'}</h2>
                <a className="muted" href={url.karya_publik} target="_blank" rel="noopener" style={{ fontSize: 13 }}>Lihat di halaman Mahasiswa<span className="sr-only"> (membuka tab baru)</span></a>
            </div>
            <fieldset className="group"><legend>Karya / proyek</legend><div className="form-grid">
                <Field label="Judul karya *" error={errors.judul} lebar="1 / -1"><input className="input" value={data.judul} onChange={isi('judul')} maxLength={255} required /></Field>
                <Field label="Jenis *" error={errors.jenis}>
                    <select className="input" value={data.jenis} onChange={isi('jenis')}>{Object.entries(jenisKarya).map(([k, l]) => <option key={k} value={k}>{l}</option>)}</select>
                </Field>
                <Field label="Tahun *" error={errors.tahun}><input className="input" type="number" min={2000} max={new Date().getFullYear() + 1} value={data.tahun} onChange={isi('tahun')} required /></Field>
                <Field label="Ringkasan (tampil di kartu, maks. 500 karakter)" error={errors.ringkasan} lebar="1 / -1"><textarea className="input" rows={3} value={data.ringkasan} onChange={isi('ringkasan')} maxLength={500} /></Field>
                <Field label="NIM anggota tim (pisahkan dengan koma)" error={errors.nim_anggota} lebar="1 / -1"><input className="input" value={data.nim_anggota} onChange={isi('nim_anggota')} placeholder="11S21001, 11S21002" list="daftar-nim" /></Field>
                <Field label="Dosen pembimbing" error={errors.pembimbing_id}>
                    <select className="input" value={data.pembimbing_id} onChange={isi('pembimbing_id')}>
                        <option value="">Tidak ada</option>
                        {daftarDosen.map((o) => <option key={o.id} value={o.id}>{o.nama}</option>)}
                    </select>
                </Field>
                <Field label="Status *" error={errors.status}>
                    <select className="input" value={data.status} onChange={isi('status')}>
                        <option value="terbit">Terbit (tampil di situs)</option><option value="draf">Draf (disembunyikan)</option>
                    </select>
                </Field>
                <Field label="Tautan demo / video" error={errors.tautan}><input className="input" type="url" value={data.tautan} onChange={isi('tautan')} maxLength={500} placeholder="https://" /></Field>
                <Field label="Tautan repositori (GitHub, dll.)" error={errors.tautan_repo}><input className="input" type="url" value={data.tautan_repo} onChange={isi('tautan_repo')} maxLength={500} placeholder="https://github.com/…" /></Field>
                <Field label="Gambar / tangkapan layar (JPG/PNG ≤ 2 MB)" error={errors.gambar}>
                    <InputBerkas jenis="foto" onPilih={(f) => setData('gambar', f)} />
                    {editKarya?.gambar_url && <span className="muted" style={{ fontSize: 12 }}>Sudah ada gambar; kosongkan bila tidak diganti</span>}
                </Field>
                {editKarya?.gambar_url && (
                    <label className="check" style={{ alignSelf: 'center' }}><input type="checkbox" checked={data.hapus_gambar} onChange={(e) => setData('hapus_gambar', e.target.checked)} /> Hapus gambar saat ini</label>
                )}
            </div></fieldset>
            <div className="form-actions">
                <Link className="btn btn-outline" href={`${url.dasar}?tab=karya`}>{editKarya ? 'Batal ubah' : 'Batal'}</Link>
                <button className="btn" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan karya'}</button>
            </div>
        </form>
    );
}

const NON_FORM_ERRORS = new Set(['hapus', 'siakad', 'berkas', 'impor', 'keputusan', 'catatan']);
const PRESTASI_ERROR_FIELDS = new Set(['berkas_prestasi', 'nim_anggota', 'nama_kegiatan', 'penyelenggara', 'tingkat', 'kategori', 'peringkat', 'tanggal', 'pembimbing_id', 'bukti', 'foto', 'tautan_portofolio']);
const TA_ERROR_FIELDS = new Set(['judul', 'pembimbing1_id', 'pembimbing2_id', 'penguji_id', 'tahap', 'tanggal_sidang', 'nilai', 'naskah']);
const KARYA_ERROR_FIELDS = new Set(['jenis', 'tahun', 'ringkasan', 'nim_anggota', 'tautan', 'tautan_repo', 'gambar']);

function deteksiModeError(errors, tabAwal) {
    const kunci = Object.keys(errors ?? {}).filter((k) => !NON_FORM_ERRORS.has(k));
    if (kunci.length === 0) return null;
    if (tabAwal === 'karya' || kunci.some((k) => KARYA_ERROR_FIELDS.has(k))) return 'karya';
    if (kunci.some((k) => PRESTASI_ERROR_FIELDS.has(k))) return 'prestasi';
    if (kunci.some((k) => TA_ERROR_FIELDS.has(k))) return 'ta';
    if (tabAwal === 'prestasi' || tabAwal === 'ta') return tabAwal;
    return 'data';
}

export default function MahasiswaAdmin({
    kpi = {}, mahasiswa = [], prestasi = [], tugasAkhir = [], peminatan = [], daftarDosen = [], angkatan = [],
    filter = {}, paginasi = {}, editMhs = null, riwayatImpor = [], editPrestasi = null, filterTa = {}, editTa = null,
    modeTambah = null, daftarNim = [], statusPilihan = [], jalurPilihan = [], tabAwal = 'data', hariIni = '', url = {},
    karya = [], editKarya = null, jenisKarya = {},
}) {
    const { flash, errors } = usePage().props;
    const hasilImpor = flash?.impor_hasil;
    const modeCrud = editMhs
        ? 'data'
        : editPrestasi
            ? 'prestasi'
            : editTa
                ? 'ta'
                : editKarya
                    ? 'karya'
                    : modeTambah ?? deteksiModeError(errors, tabAwal);

    const [fm, setFm] = useState({
        q: filter.q ?? '', angkatan: filter.angkatan ? String(filter.angkatan) : '',
        status: filter.status ?? '', wali: filter.wali ? String(filter.wali) : '',
    });
    const adaFilterMhs = Boolean(filter.q || filter.angkatan || filter.status || filter.wali);

    const [ft, setFt] = useState({
        ta_q: filterTa.q ?? '', ta_angkatan: filterTa.angkatan ? String(filterTa.angkatan) : '',
        ta_tahap: filterTa.tahap ?? '', ta_status: filterTa.status ?? '',
    });
    const adaFilterTa = Boolean(filterTa.q || filterTa.angkatan || filterTa.status || filterTa.tahap);

    const [cariPrestasi, setCariPrestasi] = useState('');
    const prestasiTampil = useMemo(() => {
        const q = cariPrestasi.trim().toLowerCase();
        return q ? prestasi.filter((p) => `${p.nama_mahasiswa ?? ''} ${p.nama_kegiatan ?? ''}`.toLowerCase().includes(q)) : prestasi;
    }, [cariPrestasi, prestasi]);

    const [siakadProses, setSiakadProses] = useState(false);
    const formImpor = useForm({ berkas: null });

    function sinkronSiakad() {
        setSiakadProses(true);
        router.post(url.sinkron_siakad, {}, {
            preserveScroll: true,
            onFinish: () => setSiakadProses(false),
        });
    }

    function filterMhsSubmit(e) {
        e.preventDefault();
        const params = Object.fromEntries(Object.entries(fm).filter(([, v]) => v));
        router.get(url.dasar, params, { preserveState: true, preserveScroll: true });
    }

    function filterTaSubmit(e) {
        e.preventDefault();
        const params = { tab: 'ta', ...Object.fromEntries(Object.entries(ft).filter(([, v]) => v)) };
        router.get(url.dasar, params, { preserveState: true, preserveScroll: true });
    }

    function kirimImpor(e) {
        e.preventDefault();
        formImpor.post(url.impor, { forceFormData: true, preserveScroll: true });
    }

    const filterQuery = Object.fromEntries(Object.entries({ q: filter.q, angkatan: filter.angkatan, status: filter.status, wali: filter.wali }).filter(([, v]) => v));
    const urlHalaman = (h) => `${url.dasar}?${new URLSearchParams({ ...filterQuery, halaman: String(h) }).toString()}`;

    const tabs = [
        {
            kunci: 'data',
            judul: 'Data Mahasiswa',
            isi: (
                <>
                    <details className="panel" id="impor" open={Boolean(hasilImpor || errors.berkas || tabAwal === 'impor')}>
                        <summary style={{ cursor: 'pointer', fontWeight: 700, color: 'var(--ink)' }}>Impor mahasiswa dari CSV / Excel</summary>
                        <div className="stack" style={{ marginTop: 12 }}>
                            <ol style={{ margin: 0, paddingLeft: 20, fontSize: 14 }}>
                                <li><a href={url.templat}>Unduh templat</a> (kolom wajib: <code>nim, nama, angkatan</code>; opsional: <code>email, status, tahun_lulus</code>, dll.).</li>
                                <li>Isi di Excel, simpan sebagai <b>.xlsx</b> atau <b>CSV</b> (maks. 2.000 baris, 5 MB).</li>
                                <li>Unggah. Baris valid tersimpan sekaligus; NIM yang sudah ada dilewati; baris gagal ditampilkan beserta alasannya.</li>
                            </ol>
                            <form className="row" style={{ alignItems: 'flex-end' }} onSubmit={kirimImpor}>
                                <label className="field field-grow">File CSV / XLSX
                                    <input className="input" type="file" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required onChange={(e) => formImpor.setData('berkas', e.target.files[0] ?? null)} />
                                </label>
                                <button className="btn" type="submit" disabled={formImpor.processing}>{formImpor.processing ? 'Mengimpor…' : 'Impor'}</button>
                            </form>
                            {hasilImpor && [['gagal', 'Baris gagal'], ['dilewati', 'Baris dilewati (NIM sudah ada)']].map(([jenis, judulHasil]) => (
                                hasilImpor[jenis]?.length > 0 && (
                                    <Fragment key={jenis}>
                                        <h3 style={{ fontSize: 15, margin: '8px 0 0' }}>{judulHasil} ({hasilImpor[jenis].length})</h3>
                                        <div className="table-wrap"><table className="data">
                                            <thead><tr><th scope="col">Baris</th><th scope="col">NIM</th><th scope="col">Alasan</th></tr></thead>
                                            <tbody>{hasilImpor[jenis].map((g, idx) => <tr key={idx}><td>{g.lokasi ?? g.baris}</td><td>{g.nim}</td><td>{g.alasan}</td></tr>)}</tbody>
                                        </table></div>
                                    </Fragment>
                                )
                            ))}
                            {riwayatImpor.length > 0 && (
                                <>
                                    <h3 style={{ fontSize: 15, margin: '8px 0 0' }}>Riwayat impor</h3>
                                    <ul className="list-plain" style={{ fontSize: 14 }}>
                                        {riwayatImpor.map((l, idx) => (
                                            <li key={l.id ?? idx}>{tanggalJam(l.created_at)} · {l.nama_file} · {l.pengimpor} — <b>{l.berhasil}</b> berhasil, {l.dilewati} dilewati, {l.gagal} gagal</li>
                                        ))}
                                    </ul>
                                </>
                            )}
                        </div>
                    </details>

                    <section className="panel panel-flush">
                        <form className="table-toolbar" role="search" onSubmit={filterMhsSubmit}>
                            <label className="field-grow"><span className="sr-only">Cari</span><input className="input" type="search" value={fm.q} onChange={(e) => setFm({ ...fm, q: e.target.value })} placeholder="Cari NIM atau nama" /></label>
                            <label><span className="sr-only">Angkatan</span>
                                <select className="input" style={{ width: 'auto' }} value={fm.angkatan} onChange={(e) => setFm({ ...fm, angkatan: e.target.value })}>
                                    <option value="">Semua angkatan</option>
                                    {angkatan.map((a) => <option key={a} value={a}>{a}</option>)}
                                </select>
                            </label>
                            <label><span className="sr-only">Status</span>
                                <select className="input" style={{ width: 'auto' }} value={fm.status} onChange={(e) => setFm({ ...fm, status: e.target.value })}>
                                    <option value="">Semua status</option>
                                    {statusPilihan.map((st) => <option key={st} value={st}>{st === 'do' ? 'DO' : teksStatus(st)}</option>)}
                                </select>
                            </label>
                            <label><span className="sr-only">Dosen wali</span>
                                <select className="input" style={{ width: 'auto' }} value={fm.wali} onChange={(e) => setFm({ ...fm, wali: e.target.value })}>
                                    <option value="">Semua dosen wali</option>
                                    {daftarDosen.map((o) => <option key={o.id} value={o.id}>{o.nama}</option>)}
                                </select>
                            </label>
                            <button className="btn btn-outline" type="submit">Terapkan</button>
                            {adaFilterMhs && <Link className="btn btn-outline" href={url.dasar} onClick={() => setFm({ q: '', angkatan: '', status: '', wali: '' })}>Reset</Link>}
                        </form>
                        <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                            <table className="data" id="mhs-data" style={{ minWidth: 980 }}>
                                <thead><tr><th scope="col">NIM</th><th scope="col">Nama</th><th scope="col">Angkatan</th><th scope="col">Peminatan</th><th scope="col">Semester</th><th scope="col">IPK</th><th scope="col">SKS lulus</th><th scope="col">Dosen wali</th><th scope="col">Status</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                                <tbody>
                                    {mahasiswa.length > 0 ? mahasiswa.map((x) => (
                                        <tr key={x.id}>
                                            <td>{x.nim}</td><td>{x.nama}</td><td>{x.angkatan}</td><td>{x.peminatan ?? '–'}</td><td>{x.semester ?? '–'}</td>
                                            <td>{x.ipk !== null && x.ipk !== undefined ? angka(x.ipk, 2) : '–'}</td><td>{x.sks_lulus ?? '–'}</td><td>{x.dosen_wali ?? '–'}</td>
                                            <td><Badge nilai={x.status} /></td>
                                            <td><span className="nowrap">
                                                <Link href={x.url_edit} style={{ fontWeight: 700 }}>Edit</Link>
                                                {' · '}
                                                <TombolHapus
                                                    href={x.url_hapus}
                                                    konfirmasi={`Hapus data mahasiswa ${x.nim} ${x.nama}?`}
                                                    pesan="Tindakan ini tidak bisa dibatalkan."
                                                />
                                            </span></td>
                                        </tr>
                                    )) : (
                                        <Kosong kolom={10} kecil ikon={adaFilterMhs ? 'cari' : 'orang'} judul={adaFilterMhs ? 'Tidak ada mahasiswa yang cocok' : 'Belum ada data mahasiswa'} pesan={adaFilterMhs ? 'Ubah kata kunci atau filter.' : 'Tambahkan lewat tombol "+ Tambah Mahasiswa" di atas atau impor file CSV/Excel.'} />
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <div className="table-foot">
                            <span>{paginasi.total} data{paginasi.terakhir > 1 ? ` · halaman ${paginasi.halaman} dari ${paginasi.terakhir}` : ''}</span>
                            {paginasi.terakhir > 1 && (
                                <span className="pager">
                                    {paginasi.halaman > 1 && <Link className="btn btn-outline btn-sm" href={urlHalaman(paginasi.halaman - 1)} aria-label="Halaman sebelumnya">‹</Link>}
                                    {paginasi.halaman < paginasi.terakhir && <Link className="btn btn-outline btn-sm" href={urlHalaman(paginasi.halaman + 1)} aria-label="Halaman berikutnya">›</Link>}
                                </span>
                            )}
                        </div>
                    </section>
                </>
            ),
        },
        {
            kunci: 'prestasi',
            judul: 'Prestasi',
            isi: (
                <>
                    {url.impor_prestasi && <ImporPrestasi url={url} hasil={flash?.impor_prestasi} galat={errors.berkas_prestasi} />}
                    <section className="panel panel-flush">
                        <div className="table-toolbar">
                            <label className="field-grow"><span className="sr-only">Cari</span><input className="input" type="search" placeholder="Cari nama atau lomba" value={cariPrestasi} onChange={(e) => setCariPrestasi(e.target.value)} /></label>
                            <span className="muted" style={{ fontSize: 13 }}>{prestasi.filter((p) => p.status === 'menunggu').length} menunggu persetujuan</span>
                            <Link className="btn btn-sm" href={url.tambah_prestasi}>+ Tambah Prestasi</Link>
                        </div>
                        <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                            <table className="data" id="mhs-prestasi" style={{ minWidth: 1040 }}>
                                <thead><tr><th scope="col">Nama / tim</th><th scope="col">Kegiatan</th><th scope="col">Tingkat</th><th scope="col">Peringkat</th><th scope="col">Tahun</th><th scope="col">Pembimbing</th><th scope="col">Bukti</th><th scope="col">Status</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                                <tbody>
                                    {prestasiTampil.length > 0 ? prestasiTampil.map((x) => (
                                        <Fragment key={x.id}>
                                            <tr>
                                                <td>
                                                    <span className="row" style={{ flexWrap: 'nowrap', gap: 8 }}>
                                                        {x.foto_url && <img src={x.foto_url} alt="" width={40} height={40} style={{ width: 40, height: 40, objectFit: 'cover', borderRadius: 6 }} />}
                                                        <span>{x.nama_mahasiswa ?? '–'}</span>
                                                    </span>
                                                </td>
                                                <td>{x.nama_kegiatan}</td>
                                                <td>{teksStatus(x.tingkat)}</td>
                                                <td>{x.peringkat}</td>
                                                <td>{x.tahun}{x.keterangan_waktu && <><br /><span className="muted" style={{ fontSize: 12 }}>{x.keterangan_waktu}</span></>}</td>
                                                <td>{x.pembimbing ?? '–'}</td>
                                                <td>
                                                    {x.url_bukti ? <a href={x.url_bukti} target="_blank" rel="noopener">Lihat bukti<span className="sr-only"> (membuka tab baru)</span></a>
                                                        : x.tautan_portofolio ? <a href={x.tautan_portofolio} target="_blank" rel="noopener">Portofolio<span className="sr-only"> (membuka tab baru)</span></a>
                                                            : '–'}
                                                </td>
                                                <td>
                                                    <Badge nilai={x.status} />
                                                    {x.status === 'ditolak' && x.catatan_penolakan && <><br /><span className="muted" style={{ fontSize: 12 }}>{x.catatan_penolakan}</span></>}
                                                </td>
                                                <td><span className="nowrap">
                                                    <Link href={x.url_edit} style={{ fontWeight: 700 }}>Edit</Link>
                                                    {x.status === 'menunggu' && <> · <a href={`#verif-${x.id}`}>Validasi</a></>}
                                                    {' · '}
                                                    <TombolHapus href={x.url_hapus} konfirmasi={`Hapus prestasi "${x.nama_kegiatan}"?`} />
                                                </span></td>
                                            </tr>
                                            {x.status === 'menunggu' && <VerifikasiBarisPrestasi p={x} />}
                                        </Fragment>
                                    )) : (
                                        <Kosong kolom={9} kecil ikon={cariPrestasi ? 'cari' : 'inbox'} judul={cariPrestasi ? 'Prestasi tidak ditemukan' : 'Belum ada data prestasi'} pesan={cariPrestasi ? 'Ubah kata kunci pencarian.' : 'Catat prestasi lewat tombol "+ Tambah Prestasi" di atas. Prestasi baru menunggu persetujuan sebelum tampil di situs.'} />
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <div className="table-foot"><span>{prestasiTampil.length} data</span></div>
                    </section>
                </>
            ),
        },
        {
            kunci: 'ta',
            judul: 'Tugas Akhir / Skripsi',
            isi: (
                <>
                    <section className="panel panel-flush">
                        <form className="table-toolbar" role="search" onSubmit={filterTaSubmit}>
                            <label className="field-grow"><span className="sr-only">Cari</span><input className="input" type="search" value={ft.ta_q} onChange={(e) => setFt({ ...ft, ta_q: e.target.value })} placeholder="Cari NIM, nama, atau judul" /></label>
                            <label><span className="sr-only">Angkatan</span>
                                <select className="input" style={{ width: 'auto' }} value={ft.ta_angkatan} onChange={(e) => setFt({ ...ft, ta_angkatan: e.target.value })}>
                                    <option value="">Semua angkatan</option>
                                    {angkatan.map((a) => <option key={a} value={a}>{a}</option>)}
                                </select>
                            </label>
                            <label><span className="sr-only">Tahap</span>
                                <select className="input" style={{ width: 'auto' }} value={ft.ta_tahap} onChange={(e) => setFt({ ...ft, ta_tahap: e.target.value })}>
                                    <option value="">Semua tahap</option>
                                    {TAHAP_TA.map((k) => <option key={k} value={k}>{teksStatus(k)}</option>)}
                                </select>
                            </label>
                            <label><span className="sr-only">Status</span>
                                <select className="input" style={{ width: 'auto' }} value={ft.ta_status} onChange={(e) => setFt({ ...ft, ta_status: e.target.value })}>
                                    <option value="">Semua status</option>
                                    {STATUS_TA.map(([k, n]) => <option key={k} value={k}>{n}</option>)}
                                </select>
                            </label>
                            <button className="btn btn-outline" type="submit">Terapkan</button>
                            <Link className="btn btn-sm" href={url.tambah_ta}>+ Tambah Tugas Akhir</Link>
                        </form>
                        <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                            <table className="data" id="mhs-ta" style={{ minWidth: 1040 }}>
                                <thead><tr><th scope="col">NIM</th><th scope="col">Nama</th><th scope="col">Angkatan</th><th scope="col">Judul</th><th scope="col">Pembimbing 1</th><th scope="col">Pembimbing 2</th><th scope="col">Tahap</th><th scope="col">Jadwal sidang</th><th scope="col">Status</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                                <tbody>
                                    {tugasAkhir.length > 0 ? tugasAkhir.map((x) => (
                                        <tr key={x.id}>
                                            <td>{x.nim}</td><td>{x.nama}</td><td>{x.angkatan}</td>
                                            <td>{x.judul}{x.url_naskah && <> · <a href={x.url_naskah} target="_blank" rel="noopener">Naskah<span className="sr-only"> (membuka tab baru)</span></a></>}</td>
                                            <td>{x.pembimbing1}</td><td>{x.pembimbing2 ?? '–'}</td><td>{teksStatus(x.tahap)}</td>
                                            <td>{x.tanggal_sidang ? tanggalJam(x.tanggal_sidang) : '–'}</td>
                                            <td><Badge nilai={x.status} /></td>
                                            <td><span className="nowrap">
                                                <Link href={x.url_edit} style={{ fontWeight: 700 }}>Edit</Link>
                                                {' · '}
                                                <TombolHapus href={x.url_hapus} konfirmasi={`Hapus data tugas akhir ${x.nim}?`} />
                                            </span></td>
                                        </tr>
                                    )) : (
                                        <Kosong kolom={10} kecil ikon="dokumen" judul={adaFilterTa ? 'Tidak ada tugas akhir yang cocok' : 'Belum ada data tugas akhir'} pesan="Ubah kata kunci/filter, atau tambahkan lewat tombol '+ Tambah Tugas Akhir' di atas." />
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <div className="table-foot"><span>{tugasAkhir.length} data</span></div>
                    </section>
                </>
            ),
        },
        {
            kunci: 'karya',
            judul: `Karya Mahasiswa (${karya.length})`,
            isi: (
                <section className="panel panel-flush">
                    <div className="table-toolbar">
                        <span className="muted field-grow" style={{ fontSize: 13 }}>Karya berstatus Terbit tampil di bagian "Karya & Proyek Mahasiswa" pada halaman publik Mahasiswa (12 terbaru)</span>
                        <a className="btn btn-outline btn-sm" href={url.karya_publik} target="_blank" rel="noopener">Halaman publik<span className="sr-only"> (membuka tab baru)</span></a>
                        <Link className="btn btn-sm" href={url.tambah_karya}>+ Tambah Karya</Link>
                    </div>
                    <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                        <table className="data" id="mhs-karya" style={{ minWidth: 960 }}>
                            <thead><tr><th scope="col">Judul</th><th scope="col">Jenis</th><th scope="col">Tahun</th><th scope="col">Anggota</th><th scope="col">Pembimbing</th><th scope="col">Status</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                            <tbody>
                                {karya.length > 0 ? karya.map((k) => (
                                    <tr key={k.id}>
                                        <td><strong>{k.judul}</strong>{k.gambar_url && <span className="muted" style={{ fontSize: 12 }}> · ada gambar</span>}</td>
                                        <td>{jenisKarya[k.jenis] ?? k.jenis}</td><td>{k.tahun}</td>
                                        <td style={{ maxWidth: 260 }}>{k.nama_anggota ?? '–'}</td><td>{k.pembimbing ?? '–'}</td>
                                        <td><Badge nilai={k.status} /></td>
                                        <td><span className="nowrap">
                                            <Link href={k.url_edit} style={{ fontWeight: 700 }}>Edit</Link>
                                            {' · '}
                                            <TombolHapus href={k.url_hapus} konfirmasi={`Hapus karya "${k.judul}"?`} />
                                        </span></td>
                                    </tr>
                                )) : (
                                    <Kosong kolom={7} kecil ikon="dokumen" judul="Belum ada karya mahasiswa" pesan="Tambahkan lewat tombol '+ Tambah Karya' di atas." />
                                )}
                            </tbody>
                        </table>
                    </div>
                    <div className="table-foot"><span>{karya.length} data</span></div>
                </section>
            ),
        },
    ];

    const infoCrud = {
        data: {
            subjudul: editMhs ? `Ubah data mahasiswa ${editMhs.nim}` : 'Tambah data mahasiswa baru',
            kembaliLabel: 'Daftar Mahasiswa',
            kembaliHref: url.dasar,
        },
        prestasi: {
            subjudul: editPrestasi ? 'Ubah data prestasi mahasiswa' : 'Tambah data prestasi mahasiswa',
            kembaliLabel: 'Daftar Prestasi',
            kembaliHref: `${url.dasar}?tab=prestasi`,
        },
        ta: {
            subjudul: editTa ? `Ubah tugas akhir ${editTa.nim}` : 'Tambah data tugas akhir baru',
            kembaliLabel: 'Daftar Tugas Akhir',
            kembaliHref: `${url.dasar}?tab=ta`,
        },
        karya: {
            subjudul: editKarya ? `Ubah karya: ${editKarya.judul}` : 'Tambah karya mahasiswa baru',
            kembaliLabel: 'Daftar Karya',
            kembaliHref: `${url.dasar}?tab=karya`,
        },
    }[modeCrud];

    return (
        <LayoutAdmin
            judul="Data Mahasiswa"
            subjudul={infoCrud ? infoCrud.subjudul : 'Data mahasiswa, prestasi, tugas akhir, dan karya'}
            aksi={
                infoCrud ? (
                    <Link className="btn btn-outline" href={infoCrud.kembaliHref}>← Kembali ke {infoCrud.kembaliLabel}</Link>
                ) : (
                    <>
                        <button className="btn btn-outline" type="button" disabled={siakadProses} onClick={sinkronSiakad}>{siakadProses ? 'Menyinkronkan…' : 'Sinkron SIAKAD'}</button>
                        <a className="btn btn-outline" href="#impor">Impor CSV / Excel</a>
                        <a className="btn btn-outline" href={url.templat}>Templat CSV</a>
                        <Link className="btn" href={url.tambah_mhs}>+ Tambah Mahasiswa</Link>
                    </>
                )
            }
        >
            {modeCrud === 'data' && (
                <FormMahasiswa key={editMhs?.id ?? 'baru'} editMhs={editMhs} daftarDosen={daftarDosen} peminatan={peminatan} statusPilihan={statusPilihan} jalurPilihan={jalurPilihan} tahunSekarang={new Date().getFullYear()} url={url} />
            )}
            {modeCrud === 'prestasi' && (
                <FormPrestasi key={editPrestasi?.id ?? 'baru'} editPrestasi={editPrestasi} daftarDosen={daftarDosen} hariIni={hariIni} url={url} />
            )}
            {modeCrud === 'ta' && (
                <FormTugasAkhir key={editTa?.id ?? 'baru'} editTa={editTa} daftarDosen={daftarDosen} url={url} />
            )}
            {modeCrud === 'karya' && (
                <FormKarya key={editKarya?.id ?? 'baru'} editKarya={editKarya} daftarDosen={daftarDosen} jenisKarya={jenisKarya} url={url} />
            )}
            {!modeCrud && (
                <>
                    {errors.siakad && <p className="alert alert-error" role="alert">{errors.siakad}</p>}
                    <div className="grid-auto-sm">
                        <div className="kpi"><span className="l">Aktif</span><span className="n">{kpi.aktif}</span></div>
                        <div className="kpi"><span className="l">Cuti</span><span className="n">{kpi.cuti}</span></div>
                        <div className="kpi"><span className="l">Non-aktif</span><span className="n">{kpi.nonaktif}</span></div>
                        <div className="kpi"><span className="l">Sedang TA</span><span className="n">{kpi.ta}</span></div>
                        <div className="kpi"><span className="l">Prestasi tahun ini</span><span className="n">{kpi.prestasi}</span></div>
                    </div>
                    <Tabs id="mhs" label="Bagian data" tabs={tabs} awal={tabAwal === 'impor' ? 'data' : tabAwal} />
                </>
            )}
            <datalist id="daftar-nim">{daftarNim.map((n) => <option key={n.nim} value={n.nim}>{n.nama}</option>)}</datalist>
        </LayoutAdmin>
    );
}
