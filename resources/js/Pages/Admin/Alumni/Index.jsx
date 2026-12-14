// PB-23/24/25 · Alumni, Tracer Study & Lowongan Kerja (padanan admin/alumni.blade.php).
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import Badge from '../../../Components/Badge';
import Field from '../../../Components/Field';
import Kosong from '../../../Components/Kosong';
import Pager from '../../../Components/Pager';
import Tabs from '../../../Components/Tabs';
import TombolHapus from '../../../Components/TombolHapus';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import { angka, tanggal, tanggalJam, teksStatus } from '../../../lib/format';
import InputBerkas from '../../../Components/InputBerkas';

const PENGINGAT = [['mingguan', 'Mingguan'], ['dua_mingguan', 'Dua mingguan'], ['tidak', 'Tidak']];
const STATUS_TRACER = [
    ['draf', 'Draf (belum dibuka)'],
    ['aktif', 'Aktif (bisa diisi)'],
    ['selesai', 'Selesai (ditutup)'],
    ['diterbitkan', 'Diterbitkan (rekap tampil publik)'],
];

function FormTracer({ periodeAktif, pertanyaanBawaanCount, tahunSekarang, url }) {
    const tv = (k, d = '') => periodeAktif?.[k] ?? d;
    const form = useForm({
        id: periodeAktif?.id ?? '',
        nama: tv('nama'),
        tahun_lulus_dari: tv('tahun_lulus_dari', String(tahunSekarang - 2)),
        tahun_lulus_sampai: tv('tahun_lulus_sampai', String(tahunSekarang - 1)),
        tanggal_buka: tv('tanggal_buka'),
        tanggal_tutup: tv('tanggal_tutup'),
        status: tv('status', 'draf'),
        tautan_kuesioner: tv('tautan_kuesioner'),
        pengingat: tv('pengingat', 'tidak'),
        laporan: null,
        pesan_undangan: tv('pesan_undangan'),
    });
    const { data, setData, errors, processing } = form;
    const isi = (k) => (e) => setData(k, e.target.value);

    function kirim(e) {
        e.preventDefault();
        form.post(url.simpan_tracer, { forceFormData: true, preserveScroll: (p) => Object.keys(p.props.errors).length > 0 });
    }

    return (
        <form className="panel stack" id="form-tracer" onSubmit={kirim} noValidate>
            <div className="row-between">
                <h2 style={{ margin: 0 }}>{periodeAktif ? `Ubah Periode — ${periodeAktif.nama}` : 'Periode Tracer Study Baru'}</h2>
                <span className="muted" style={{ fontSize: 13 }}>
                    Alumni mengisi di <a href={url.tracer_publik} target="_blank" rel="noopener">/alumni/tracer<span className="sr-only"> (membuka tab baru)</span></a> saat status Aktif &amp; dalam tanggal buka–tutup
                </span>
            </div>
            <fieldset className="group"><legend>Periode Survei</legend><div className="form-grid">
                <Field label="Nama periode *" error={errors.nama}><input className="input" type="text" value={data.nama} onChange={isi('nama')} placeholder={`Tracer Study ${tahunSekarang}`} maxLength={150} required /></Field>
                <Field label="Lulusan tahun (dari) *" error={errors.tahun_lulus_dari}><input className="input" type="number" value={data.tahun_lulus_dari} onChange={isi('tahun_lulus_dari')} min={2000} max={2100} required /></Field>
                <Field label="Lulusan tahun (sampai) *" error={errors.tahun_lulus_sampai}><input className="input" type="number" value={data.tahun_lulus_sampai} onChange={isi('tahun_lulus_sampai')} min={2000} max={2100} required /></Field>
                <Field label="Tanggal buka *" error={errors.tanggal_buka}><input className="input" type="date" value={data.tanggal_buka} onChange={isi('tanggal_buka')} required /></Field>
                <Field label="Tanggal tutup *" error={errors.tanggal_tutup}><input className="input" type="date" value={data.tanggal_tutup} onChange={isi('tanggal_tutup')} required /></Field>
                <Field label="Status *" error={errors.status}>
                    <select className="input" value={data.status} onChange={isi('status')} required>
                        {STATUS_TRACER.map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                    </select>
                </Field>
                <Field label="Tautan kuesioner luar (kosongkan = pakai formulir bawaan)" error={errors.tautan_kuesioner}><input className="input" type="url" value={data.tautan_kuesioner} onChange={isi('tautan_kuesioner')} placeholder="https://" /></Field>
                <Field label="Kirim pengingat" error={errors.pengingat}>
                    <select className="input" value={data.pengingat} onChange={isi('pengingat')}>
                        {PENGINGAT.map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                    </select>
                </Field>
                <Field label="Laporan akhir (PDF ≤ 5 MB, tampil publik)" error={errors.laporan}>
                    <InputBerkas jenis="dokumen" onPilih={(f) => setData('laporan', f)} />
                    {periodeAktif?.laporan_berkas_id && <span className="muted" style={{ fontSize: 12 }}>Sudah ada laporan; kosongkan bila tidak diganti</span>}
                </Field>
            </div></fieldset>
            <Field label="Pesan undangan untuk alumni" error={errors.pesan_undangan}><textarea className="input" rows={3} maxLength={3000} value={data.pesan_undangan} onChange={isi('pesan_undangan')} /></Field>
            {!periodeAktif && (
                <p className="muted" style={{ margin: 0, fontSize: 13 }}>
                    Formulir bawaan berisi: status kerja, masa tunggu, kesesuaian bidang, rentang gaji, dan {pertanyaanBawaanCount} pertanyaan tambahan.
                </p>
            )}
            <div className="form-actions">
                <Link className="btn btn-outline" href={`${url.dasar}?tab=tracer`}>{periodeAktif ? 'Batal ubah' : 'Batal'}</Link>
                <button className="btn" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan'}</button>
            </div>
        </form>
    );
}

function FormLowongan({ editLoker, jenisLoker, sumberLoker, url }) {
    const lv = (k, d = '') => editLoker?.[k] ?? d;
    const form = useForm({
        id: editLoker?.id ?? '',
        posisi: lv('posisi'),
        perusahaan: lv('perusahaan'),
        logo: null,
        jenis: lv('jenis', 'penuh_waktu'),
        lokasi: lv('lokasi'),
        tanggal_tutup: lv('tanggal_tutup'),
        tautan_lamaran: lv('tautan_lamaran'),
        sumber: lv('sumber', 'admin'),
        deskripsi: lv('deskripsi'),
    });
    const { data, setData, errors, processing } = form;
    const isi = (k) => (e) => setData(k, e.target.value);

    function kirim(e) {
        e.preventDefault();
        form.post(url.simpan_lowongan, { forceFormData: true, preserveScroll: (p) => Object.keys(p.props.errors).length > 0 });
    }

    return (
        <form className="panel stack" id="form-loker" onSubmit={kirim} noValidate>
            <div className="row-between">
                <h2 style={{ margin: 0 }}>{editLoker ? 'Ubah Lowongan' : 'Formulir Lowongan'}</h2>
                <span className="muted" style={{ fontSize: 13 }}>Otomatis diarsipkan setelah tanggal tutup</span>
            </div>
            <fieldset className="group"><legend>Lowongan</legend><div className="form-grid">
                <Field label="Posisi *" error={errors.posisi}><input className="input" type="text" value={data.posisi} onChange={isi('posisi')} maxLength={190} required /></Field>
                <Field label="Perusahaan *" error={errors.perusahaan}><input className="input" type="text" value={data.perusahaan} onChange={isi('perusahaan')} maxLength={190} required /></Field>
                <Field label="Logo perusahaan (JPG/PNG ≤ 2 MB)" error={errors.logo}><InputBerkas jenis="foto" onPilih={(f) => setData('logo', f)} /></Field>
                <Field label="Jenis *" error={errors.jenis}>
                    <select className="input" value={data.jenis} onChange={isi('jenis')} required>
                        {Object.entries(jenisLoker).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                    </select>
                </Field>
                <Field label="Lokasi" error={errors.lokasi}><input className="input" type="text" value={data.lokasi} onChange={isi('lokasi')} placeholder="Kota / Remote" maxLength={150} /></Field>
                <Field label="Tanggal tutup *" error={errors.tanggal_tutup}><input className="input" type="date" value={data.tanggal_tutup} onChange={isi('tanggal_tutup')} required /></Field>
                <Field label="Tautan lamaran *" error={errors.tautan_lamaran}><input className="input" type="url" value={data.tautan_lamaran} onChange={isi('tautan_lamaran')} placeholder="https://" maxLength={500} required /></Field>
                <Field label="Diajukan oleh *" error={errors.sumber}>
                    <select className="input" value={data.sumber} onChange={isi('sumber')} required>
                        {Object.entries(sumberLoker).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                    </select>
                </Field>
            </div></fieldset>
            <Field label="Deskripsi & persyaratan" error={errors.deskripsi}><textarea className="input" rows={4} maxLength={5000} value={data.deskripsi} onChange={isi('deskripsi')} /></Field>
            <div className="form-actions">
                <Link className="btn btn-outline" href={`${url.dasar}?tab=loker`}>{editLoker ? 'Batal ubah' : 'Batal'}</Link>
                <button className="btn" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan'}</button>
            </div>
        </form>
    );
}

function FormDataAlumni({ editAlumni, statusKerja, kesesuaianPilihan, jenisInstansiPilihan, url }) {
    const v = (k, d = '') => editAlumni?.[k] ?? d;
    const form = useForm({
        id: editAlumni?.id ?? '',
        tanggal_yudisium: v('tanggal_yudisium'),
        judul_skripsi: v('judul_skripsi'),
        email_pribadi: v('email_pribadi'),
        hp: v('hp'),
        linkedin: v('linkedin'),
        status_kerja: v('status_kerja'),
        instansi: v('instansi'),
        jenis_instansi: v('jenis_instansi'),
        jabatan: v('jabatan'),
        kesesuaian_bidang: v('kesesuaian_bidang'),
        masa_tunggu_bulan: v('masa_tunggu_bulan'),
        kota: v('kota'),
        tampil_cerita: Boolean(editAlumni?.tampil_cerita),
        testimoni: v('testimoni'),
        kirim_undangan: false,
    });

    function kirim(e, denganUndangan = false) {
        e.preventDefault();
        if (!editAlumni) return;
        form.transform((data) => ({ ...data, kirim_undangan: denganUndangan }));
        form.post(url.simpan_alumni, { preserveScroll: true });
    }

    return (
        <form className="panel stack" id="form-data" onSubmit={(e) => kirim(e, false)}>
            <div className="row-between">
                <h2 style={{ margin: 0 }}>{editAlumni ? `Edit Alumni — ${editAlumni.nim} ${editAlumni.nama}` : 'Formulir Alumni'}</h2>
                <span className="muted" style={{ fontSize: 13 }}>Data kontak hanya untuk internal prodi</span>
            </div>
            {!editAlumni ? (
                <p className="muted" style={{ margin: 0 }}>Pilih salah satu baris alumni lalu klik <b>Edit</b> pada tabel di atas untuk memperbarui profil karier, kontak, atau mengirim undangan tracer.</p>
            ) : (
                <>
                    <fieldset className="group"><legend>Data Lulusan</legend><div className="form-grid">
                        <Field label="NIM" error={form.errors.id}><input className="input" type="text" value={editAlumni.nim} disabled /></Field>
                        <Field label="Nama"><input className="input" type="text" value={editAlumni.nama} disabled /></Field>
                        <Field label="Tahun lulus"><input className="input" type="number" value={editAlumni.tahun_lulus} disabled /></Field>
                        <Field label="Tanggal yudisium" error={form.errors.tanggal_yudisium}><input className="input" type="date" value={form.data.tanggal_yudisium} onChange={(e) => form.setData('tanggal_yudisium', e.target.value)} /></Field>
                        <Field label="IPK akhir"><input className="input" type="text" value={editAlumni.ipk_akhir ?? ''} disabled /></Field>
                        <Field label="Judul skripsi" error={form.errors.judul_skripsi}><input className="input" type="text" value={form.data.judul_skripsi} onChange={(e) => form.setData('judul_skripsi', e.target.value)} placeholder="Judul" /></Field>
                        <Field label="Email pribadi" error={form.errors.email_pribadi}><input className="input" type="email" value={form.data.email_pribadi} onChange={(e) => form.setData('email_pribadi', e.target.value)} placeholder="email@domain.com" /></Field>
                        <Field label="No. HP / WhatsApp" error={form.errors.hp}><input className="input" type="tel" value={form.data.hp} onChange={(e) => form.setData('hp', e.target.value)} placeholder="08xx" /></Field>
                        <Field label="LinkedIn" error={form.errors.linkedin}><input className="input" type="url" value={form.data.linkedin} onChange={(e) => form.setData('linkedin', e.target.value)} placeholder="https://linkedin.com/in/…" /></Field>
                    </div></fieldset>
                    <fieldset className="group"><legend>Karier Saat Ini</legend><div className="form-grid">
                        <Field label="Status" error={form.errors.status_kerja}><select className="input" value={form.data.status_kerja} onChange={(e) => form.setData('status_kerja', e.target.value)}>
                            <option value="">– Pilih –</option>
                            {Object.entries(statusKerja).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                        </select></Field>
                        <Field label="Nama instansi / perusahaan" error={form.errors.instansi}><input className="input" type="text" value={form.data.instansi} onChange={(e) => form.setData('instansi', e.target.value)} placeholder="Nama" /></Field>
                        <Field label="Jenis instansi" error={form.errors.jenis_instansi}><select className="input" value={form.data.jenis_instansi} onChange={(e) => form.setData('jenis_instansi', e.target.value)}>
                            <option value="">– Pilih –</option>
                            {Object.entries(jenisInstansiPilihan).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                        </select></Field>
                        <Field label="Jabatan" error={form.errors.jabatan}><input className="input" type="text" value={form.data.jabatan} onChange={(e) => form.setData('jabatan', e.target.value)} placeholder="Jabatan" /></Field>
                        <Field label="Kesesuaian bidang" error={form.errors.kesesuaian_bidang}><select className="input" value={form.data.kesesuaian_bidang} onChange={(e) => form.setData('kesesuaian_bidang', e.target.value)}>
                            <option value="">– Pilih –</option>
                            {Object.entries(kesesuaianPilihan).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                        </select></Field>
                        <Field label="Masa tunggu kerja pertama (bulan)" error={form.errors.masa_tunggu_bulan}><input className="input" type="number" min={0} max={120} value={form.data.masa_tunggu_bulan} onChange={(e) => form.setData('masa_tunggu_bulan', e.target.value)} placeholder="x" /></Field>
                        <Field label="Kota" error={form.errors.kota}><input className="input" type="text" value={form.data.kota} onChange={(e) => form.setData('kota', e.target.value)} placeholder="Kota" /></Field>
                        <Field label="Tampilkan di Cerita Alumni" error={form.errors.tampil_cerita}><select className="input" value={form.data.tampil_cerita ? '1' : '0'} onChange={(e) => form.setData('tampil_cerita', e.target.value === '1')}><option value="0">Tidak</option><option value="1">Ya</option></select></Field>
                    </div></fieldset>
                    <Field label="Catatan / testimoni alumni" error={form.errors.testimoni}><textarea className="input" rows={4} value={form.data.testimoni} onChange={(e) => form.setData('testimoni', e.target.value)} /></Field>
                    <div className="form-actions">
                        <Link className="btn btn-outline" href={`${url.dasar}?tab=data`}>Batal</Link>
                        <button className="btn btn-outline" type="button" onClick={(e) => kirim(e, true)} disabled={form.processing}>Simpan &amp; Kirim Undangan Tracer</button>
                        <button className="btn" type="submit" disabled={form.processing}>Simpan</button>
                    </div>
                </>
            )}
        </form>
    );
}

function FormKegiatanAlumni({ editKegiatan, jenisKegiatanAlumni, url }) {
    const kv = (k, d = '') => editKegiatan?.[k] ?? d;
    const form = useForm({
        id: editKegiatan?.id ?? '',
        judul: kv('judul'),
        jenis: kv('jenis', 'reuni'),
        tanggal: kv('tanggal'),
        lokasi_tautan: kv('lokasi_tautan'),
        jumlah_peserta: kv('jumlah_peserta'),
        deskripsi: kv('deskripsi'),
        status: kv('status', 'terbit'),
    });

    return (
        <form className="panel stack" id="form-keg" onSubmit={(e) => { e.preventDefault(); form.post(url.simpan_kegiatan, { preserveScroll: true }); }}>
            <div className="row-between">
                <h2 style={{ margin: 0 }}>{editKegiatan ? `Edit Kegiatan: ${editKegiatan.judul}` : 'Formulir Kegiatan Alumni'}</h2>
                <span className="muted" style={{ fontSize: 13 }}>Tampil di bagian Kegiatan Alumni pada halaman publik bila status Terbit</span>
            </div>
            <fieldset className="group"><legend>Kegiatan</legend><div className="form-grid">
                <Field label="Judul *" error={form.errors.judul}><input className="input" type="text" value={form.data.judul} onChange={(e) => form.setData('judul', e.target.value)} placeholder="Judul" required /></Field>
                <Field label="Jenis *" error={form.errors.jenis}><select className="input" value={form.data.jenis} onChange={(e) => form.setData('jenis', e.target.value)}>
                    {Object.entries(jenisKegiatanAlumni).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                </select></Field>
                <Field label="Tanggal *" error={form.errors.tanggal}><input className="input" type="date" value={form.data.tanggal} onChange={(e) => form.setData('tanggal', e.target.value)} required /></Field>
                <Field label="Lokasi / tautan" error={form.errors.lokasi_tautan}><input className="input" type="text" value={form.data.lokasi_tautan} onChange={(e) => form.setData('lokasi_tautan', e.target.value)} placeholder="Lokasi atau tautan" /></Field>
                <Field label="Jumlah peserta" error={form.errors.jumlah_peserta}><input className="input" type="number" min={0} value={form.data.jumlah_peserta} onChange={(e) => form.setData('jumlah_peserta', e.target.value)} placeholder="xx" /></Field>
                <Field label="Status *" error={form.errors.status}><select className="input" value={form.data.status} onChange={(e) => form.setData('status', e.target.value)}><option value="draf">Draf</option><option value="terbit">Terbit</option></select></Field>
            </div></fieldset>
            <Field label="Deskripsi kegiatan" error={form.errors.deskripsi}><textarea className="input" rows={4} value={form.data.deskripsi} onChange={(e) => form.setData('deskripsi', e.target.value)} /></Field>
            <div className="form-actions">
                <Link className="btn btn-outline" href={`${url.dasar}?tab=keg`}>Batal</Link>
                <button className="btn" type="submit" disabled={form.processing}>Simpan</button>
            </div>
        </form>
    );
}

const NON_FORM_ERRORS = new Set(['undangan', 'berkas_lulus', 'berkas', 'impor_tracer', 'hapus']);
const LOKER_ERROR_FIELDS = new Set(['posisi', 'perusahaan', 'tautan_lamaran']);
const TRACER_ERROR_FIELDS = new Set(['tahun_lulus_dari', 'tahun_lulus_sampai', 'tanggal_buka', 'tanggal_tutup']);
const KEG_ALUMNI_ERROR_FIELDS = new Set(['judul', 'tanggal', 'jenis']);

function deteksiModeErrorAlumni(errors, tabAwal) {
    const kunci = Object.keys(errors ?? {}).filter((k) => !NON_FORM_ERRORS.has(k));
    if (kunci.length === 0) return null;
    if (kunci.some((k) => LOKER_ERROR_FIELDS.has(k))) return 'loker';
    if (kunci.some((k) => TRACER_ERROR_FIELDS.has(k))) return 'tracer';
    if (kunci.some((k) => KEG_ALUMNI_ERROR_FIELDS.has(k))) return 'keg';
    if (['data', 'keg', 'tracer', 'loker'].includes(tabAwal)) return tabAwal;
    return 'data';
}

export default function AlumniAdmin({
    kpi = {}, alumni = [], kegiatanAlumni = [], tracer = [], lowongan = [], tahunLulus = [],
    periodeAktif = null, rekap = null, rekapGaji = {}, responTerbaru = [], lokerStatus = null,
    editAlumni = null, editKegiatan = null, editLoker = null, modeTambah = null,
    statusKerja = {}, kesesuaianPilihan = {}, jenisInstansiPilihan = {}, jenisKegiatanAlumni = {},
    gajiPilihan = {}, pertanyaanBawaanCount = 4, jenisLoker = {}, sumberLoker = {},
    tabAwal = 'data', tahunSekarang = new Date().getFullYear(), url = {},
}) {
    const { flash = {}, errors = {} } = usePage().props;
    const modeCrud = editAlumni
        ? 'data'
        : editKegiatan
            ? 'keg'
            : periodeAktif
                ? 'tracer'
                : editLoker
                    ? 'loker'
                    : modeTambah ?? deteksiModeErrorAlumni(errors, tabAwal);
    const [cariAlumni, setCariAlumni] = useState('');
    const [tahunFilter, setTahunFilter] = useState('');
    const [statusFilter, setStatusFilter] = useState('');
    const [tracerFilter, setTracerFilter] = useState('');
    const [halamanAlumni, setHalamanAlumni] = useState(1);
    const [cariKeg, setCariKeg] = useState('');
    const [jenisKegFilter, setJenisKegFilter] = useState('');
    const [cariLoker, setCariLoker] = useState('');

    const imporLulusForm = useForm({ berkas: null });
    const imporTracerForm = useForm({ berkas: null });

    const alumniTampil = useMemo(() => {
        const q = cariAlumni.trim().toLowerCase();
        return alumni.filter((a) => {
            if (q && !`${a.nim ?? ''} ${a.nama ?? ''} ${a.instansi ?? ''}`.toLowerCase().includes(q)) return false;
            if (tahunFilter && String(a.tahun_lulus) !== tahunFilter) return false;
            if (statusFilter && a.status_kerja !== statusFilter) return false;
            if (tracerFilter && a.status_tracer !== tracerFilter) return false;
            return true;
        });
    }, [cariAlumni, tahunFilter, statusFilter, tracerFilter, alumni]);

    useEffect(() => {
        setHalamanAlumni(1);
    }, [cariAlumni, tahunFilter, statusFilter, tracerFilter, alumni.length]);

    const perHalaman = 15;
    const totalAlumni = alumniTampil.length;
    const terakhirAlumni = Math.max(1, Math.ceil(totalAlumni / perHalaman));
    const halAlumniAktif = Math.min(halamanAlumni, terakhirAlumni);
    const offsetAlumni = (halAlumniAktif - 1) * perHalaman;
    const alumniBaris = alumniTampil.slice(offsetAlumni, offsetAlumni + perHalaman);
    const paginasiAlumni = {
        total: totalAlumni,
        halaman: halAlumniAktif,
        terakhir: terakhirAlumni,
        dari: totalAlumni > 0 ? offsetAlumni + 1 : 0,
        sampai: totalAlumni > 0 ? Math.min(totalAlumni, offsetAlumni + perHalaman) : 0,
    };

    const kegTampil = useMemo(() => {
        const q = cariKeg.trim().toLowerCase();
        return kegiatanAlumni.filter((k) => {
            if (q && !String(k.judul ?? '').toLowerCase().includes(q)) return false;
            if (jenisKegFilter && k.jenis !== jenisKegFilter) return false;
            return true;
        });
    }, [cariKeg, jenisKegFilter, kegiatanAlumni]);

    const lokerTampil = useMemo(() => {
        const q = cariLoker.trim().toLowerCase();
        return q ? lowongan.filter((l) => `${l.posisi ?? ''} ${l.perusahaan ?? ''}`.toLowerCase().includes(q)) : lowongan;
    }, [cariLoker, lowongan]);

    const nRekap = Math.max(1, Number(rekap?.jumlah_responden ?? 0));

    const tabs = [
        {
            kunci: 'data',
            judul: 'Data Alumni',
            isi: (
                <>
                    <section className="panel panel-flush">
                        <div className="table-toolbar">
                            <label className="field-grow"><span className="sr-only">Cari</span><input className="input" type="search" placeholder="Cari nama, NIM, atau perusahaan" value={cariAlumni} onChange={(e) => setCariAlumni(e.target.value)} /></label>
                            <label><span className="sr-only">Tahun lulus</span><select className="input" style={{ width: 'auto' }} value={tahunFilter} onChange={(e) => setTahunFilter(e.target.value)}><option value="">Semua tahun lulus</option>{tahunLulus.map((t) => <option key={t} value={String(t)}>{t}</option>)}</select></label>
                            <label><span className="sr-only">Status kerja</span><select className="input" style={{ width: 'auto' }} value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)}><option value="">Semua</option>{Object.entries(statusKerja).map(([k, l]) => <option key={k} value={k}>{l}</option>)}</select></label>
                            <label><span className="sr-only">Tracer</span><select className="input" style={{ width: 'auto' }} value={tracerFilter} onChange={(e) => setTracerFilter(e.target.value)}><option value="">Semua</option><option value="sudah_isi">Sudah isi</option><option value="belum_isi">Belum isi</option></select></label>
                        </div>
                        <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                            <table className="data" id="alm-data" style={{ minWidth: 980 }}>
                                <thead><tr><th scope="col">NIM</th><th scope="col">Nama</th><th scope="col">Tahun lulus</th><th scope="col">IPK</th><th scope="col">Tempat kerja</th><th scope="col">Jabatan</th><th scope="col">Masa tunggu</th><th scope="col">Status</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                                <tbody>
                                    {alumniBaris.length > 0 ? alumniBaris.map((x) => (
                                        <tr key={x.id}>
                                            <td>{x.nim}</td><td>{x.nama}</td><td>{x.tahun_lulus}</td>
                                            <td>{x.ipk_akhir !== null && x.ipk_akhir !== undefined ? angka(x.ipk_akhir, 2) : '–'}</td>
                                            <td>{x.instansi ?? '–'}</td><td>{x.jabatan ?? '–'}</td>
                                            <td>{x.masa_tunggu_bulan !== null && x.masa_tunggu_bulan !== undefined ? `${x.masa_tunggu_bulan} bulan` : '–'}</td>
                                            <td><Badge nilai={x.status_tracer} /></td>
                                            <td><span className="nowrap"><Link href={x.url_edit} style={{ fontWeight: 700 }}>Edit</Link></span></td>
                                        </tr>
                                    )) : <Kosong kolom={9} kecil ikon="orang" judul="Belum ada data alumni" pesan="Alumni otomatis tercatat saat status mahasiswa diubah menjadi Lulus." />}
                                </tbody>
                            </table>
                        </div>
                        <Pager paginasi={paginasiAlumni} satuan="alumni" keHalaman={setHalamanAlumni} />
                    </section>
                    <section className="panel stack" id="impor-kelulusan">
                        <div className="row-between">
                            <h2 style={{ margin: 0 }}>Impor CSV / Excel Kelulusan</h2>
                            <a className="btn btn-outline" href={url.templat_kelulusan}>Unduh templat kelulusan (.csv)</a>
                        </div>
                        <form className="row" style={{ alignItems: 'end', gap: 12 }} onSubmit={(e) => { e.preventDefault(); imporLulusForm.post(url.impor_kelulusan, { forceFormData: true, preserveScroll: true }); }}>
                            <Field label="Berkas kelulusan (CSV / XLSX)" error={imporLulusForm.errors.berkas || errors.berkas_lulus} style={{ flex: 1 }}>
                                <input className="input" type="file" name="berkas_kelulusan" accept=".csv,.txt,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required onChange={(e) => imporLulusForm.setData('berkas', e.target.files[0] ?? null)} />
                            </Field>
                            <button className="btn" type="submit" disabled={imporLulusForm.processing}>Impor Kelulusan</button>
                        </form>
                        {flash?.impor_kelulusan_hasil && (
                            <div className="card stack">
                                <p style={{ margin: 0 }}><b>{flash.impor_kelulusan_hasil.berhasil}</b> baris berhasil diproses, <b>{flash.impor_kelulusan_hasil.gagal?.length ?? 0}</b> baris gagal.</p>
                                {flash.impor_kelulusan_hasil.gagal?.length > 0 && (
                                    <ul className="list-plain" style={{ fontSize: 13 }}>
                                        {flash.impor_kelulusan_hasil.gagal.map((g, idx) => <li key={idx}>Baris {g.baris} ({g.nim}): {g.alasan}</li>)}
                                    </ul>
                                )}
                            </div>
                        )}
                    </section>
                </>
            ),
        },
        {
            kunci: 'keg',
            judul: 'Kegiatan Alumni',
            isi: (
                <section className="panel panel-flush">
                    <div className="table-toolbar">
                        <label className="field-grow"><span className="sr-only">Cari</span><input className="input" type="search" placeholder="Cari judul kegiatan" value={cariKeg} onChange={(e) => setCariKeg(e.target.value)} /></label>
                        <label><span className="sr-only">Jenis</span><select className="input" style={{ width: 'auto' }} value={jenisKegFilter} onChange={(e) => setJenisKegFilter(e.target.value)}><option value="">Semua jenis</option>{Object.entries(jenisKegiatanAlumni).map(([k, l]) => <option key={k} value={k}>{l}</option>)}</select></label>
                        <Link className="btn btn-sm" href={url.tambah_kegiatan}>+ Tambah Kegiatan Alumni</Link>
                    </div>
                    <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                        <table className="data" id="alm-keg" style={{ minWidth: 980 }}>
                            <thead><tr><th scope="col">Judul</th><th scope="col">Jenis</th><th scope="col">Tanggal</th><th scope="col">Lokasi</th><th scope="col">Alumni terlibat</th><th scope="col">Peserta</th><th scope="col">Dokumentasi</th><th scope="col">Status</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                            <tbody>
                                {kegTampil.length > 0 ? kegTampil.map((x) => (
                                    <tr key={x.id}>
                                        <td>{x.judul}</td><td>{teksStatus(x.jenis)}</td><td>{tanggal(x.tanggal)}</td><td>{x.lokasi_tautan ?? '–'}</td>
                                        <td>{x.alumni_terlibat} alumni</td><td>{x.jumlah_peserta ?? '–'}</td><td>{x.foto} foto</td>
                                        <td><Badge nilai={x.status} /></td><td><span className="nowrap"><Link href={x.url_edit} style={{ fontWeight: 700 }}>Edit</Link>{' · '}<TombolHapus href={x.url_hapus} konfirmasi={`Hapus kegiatan "${x.judul}"?`} /></span></td>
                                    </tr>
                                )) : <Kosong kolom={9} kecil ikon="kalender" judul="Belum ada kegiatan alumni" pesan='Tambahkan kegiatan melalui tombol "+ Tambah Kegiatan Alumni" di atas.' />}
                            </tbody>
                        </table>
                    </div>
                    <div className="table-foot"><span>{kegTampil.length} data</span></div>
                </section>
            ),
        },
        {
            kunci: 'tracer',
            judul: 'Tracer Study',
            isi: (
                <>
                    <section className="panel panel-flush">
                        <div className="table-toolbar">
                            <span className="muted field-grow" style={{ fontSize: 13 }}>Kelola periode tracer study dan rekap hasil survei alumni</span>
                            <Link className="btn btn-sm" href={url.tambah_tracer}>+ Buat Periode Tracer</Link>
                        </div>
                        <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                            <table className="data" id="alm-tracer" style={{ minWidth: 980 }}>
                                <caption className="sr-only">Periode tracer study</caption>
                                <thead><tr><th scope="col">Periode</th><th scope="col">Lulusan sasaran</th><th scope="col">Buka – tutup</th><th scope="col">Sasaran</th><th scope="col">Responden</th><th scope="col">Tingkat respons</th><th scope="col">Status</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                                <tbody>
                                    {tracer.length > 0 ? tracer.map((x) => (
                                        <tr key={x.periode_id} aria-current={periodeAktif?.id === x.periode_id ? 'true' : undefined} style={periodeAktif?.id === x.periode_id ? { background: 'var(--surface-2,#f6f7f9)' } : undefined}>
                                            <td>{x.periode}</td>
                                            <td>{x.tahun_lulus_dari}–{x.tahun_lulus_sampai}</td>
                                            <td>{tanggal(x.tanggal_buka)} – {tanggal(x.tanggal_tutup)}</td>
                                            <td>{x.jumlah_sasaran}</td>
                                            <td>{x.jumlah_responden}</td>
                                            <td>{x.jumlah_sasaran ? `${Math.round((100 * x.jumlah_responden) / x.jumlah_sasaran)}%` : '–'}</td>
                                            <td><Badge nilai={x.status} /></td>
                                            <td><span className="nowrap">
                                                <Link href={x.url_rekap} style={{ fontWeight: 700 }}>Rekap &amp; edit</Link>
                                                {x.jumlah_responden > 0
                                                    ? <> · <a href={x.url_ekspor}>Ekspor CSV</a></>
                                                    : <> · <TombolHapus href={x.url_hapus} konfirmasi={`Hapus periode "${x.periode}"?`} /></>}
                                            </span></td>
                                        </tr>
                                    )) : <Kosong kolom={8} kecil ikon="dokumen" judul="Belum ada periode tracer study" pesan='Buat periode baru melalui tombol "+ Buat Periode Tracer" di atas.' />}
                                </tbody>
                            </table>
                        </div>
                        <div className="table-foot"><span>{tracer.length} periode</span></div>
                    </section>

                    <section className="panel stack" id="impor-tracer">
                        <h2 style={{ margin: 0 }}>Impor Hasil Tracer (Excel / CSV)</h2>
                        <form className="row" style={{ alignItems: 'end', gap: 12 }} onSubmit={(e) => { e.preventDefault(); imporTracerForm.post(url.impor_tracer, { forceFormData: true, preserveScroll: true }); }}>
                            <Field label="Berkas hasil tracer BPK (Excel .xlsx / CSV)" error={imporTracerForm.errors.berkas || errors.impor_tracer} style={{ flex: 1 }}>
                                <input className="input" type="file" name="berkas_tracer" accept=".csv,.txt,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required onChange={(e) => imporTracerForm.setData('berkas', e.target.files[0] ?? null)} />
                            </Field>
                            <button className="btn" type="submit" disabled={imporTracerForm.processing}>Impor Hasil Tracer</button>
                        </form>
                    </section>
                </>
            ),
        },
        {
            kunci: 'loker',
            judul: 'Lowongan Kerja',
            isi: (
                <section className="panel panel-flush">
                    <div className="table-toolbar">
                        <label className="field-grow"><span className="sr-only">Cari</span><input className="input" type="search" placeholder="Cari posisi atau perusahaan" value={cariLoker} onChange={(e) => setCariLoker(e.target.value)} /></label>
                        <nav className="chips" aria-label="Saring status lowongan">
                            <Link className="chip" href={`${url.dasar}?tab=loker`} aria-current={!lokerStatus ? 'true' : undefined}>Semua</Link>
                            <Link className="chip" href={`${url.dasar}?tab=loker&loker_status=tayang`} aria-current={lokerStatus === 'tayang' ? 'true' : undefined}>Tayang</Link>
                            <Link className="chip" href={`${url.dasar}?tab=loker&loker_status=arsip`} aria-current={lokerStatus === 'arsip' ? 'true' : undefined}>Arsip</Link>
                        </nav>
                        <Link className="btn btn-sm" href={url.tambah_loker}>+ Tambah Lowongan</Link>
                    </div>
                    <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                        <table className="data" id="alm-loker" style={{ minWidth: 980 }}>
                            <thead><tr><th scope="col">Posisi</th><th scope="col">Perusahaan</th><th scope="col">Jenis</th><th scope="col">Lokasi</th><th scope="col">Tutup</th><th scope="col">Sumber</th><th scope="col">Klik lamar</th><th scope="col">Status</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                            <tbody>
                                {lokerTampil.length > 0 ? lokerTampil.map((x) => (
                                    <tr key={x.id}>
                                        <td>{x.posisi}</td><td>{x.perusahaan}</td>
                                        <td>{jenisLoker[x.jenis] ?? x.jenis}</td>
                                        <td>{x.lokasi ?? '–'}</td><td>{tanggal(x.tanggal_tutup)}</td>
                                        <td>{sumberLoker[x.sumber] ?? x.sumber}</td>
                                        <td>{x.jumlah_klik}</td><td><Badge nilai={x.status} /></td>
                                        <td><span className="nowrap">
                                            <Link href={x.url_edit} style={{ fontWeight: 700 }}>Edit</Link>
                                            {' · '}
                                            <TombolHapus href={x.url_hapus} konfirmasi={`Hapus lowongan "${x.posisi}"?`} />
                                        </span></td>
                                    </tr>
                                )) : <Kosong kolom={9} kecil ikon="inbox" judul={lokerStatus ? `Tidak ada lowongan berstatus ${lokerStatus}` : 'Belum ada lowongan'} pesan='Tambahkan lowongan melalui tombol "+ Tambah Lowongan" di atas.' />}
                            </tbody>
                        </table>
                    </div>
                    <div className="table-foot"><span>{lokerTampil.length} data</span></div>
                </section>
            ),
        },
    ];

    const infoCrud = {
        data: {
            subjudul: editAlumni ? `Ubah profil alumni ${editAlumni.nim} ${editAlumni.nama}` : 'Ubah data alumni',
            kembaliLabel: 'Daftar Alumni',
            kembaliHref: `${url.dasar}?tab=data`,
        },
        keg: {
            subjudul: editKegiatan ? `Ubah kegiatan alumni: ${editKegiatan.judul}` : 'Tambah kegiatan alumni baru',
            kembaliLabel: 'Daftar Kegiatan Alumni',
            kembaliHref: `${url.dasar}?tab=keg`,
        },
        tracer: {
            subjudul: periodeAktif ? `Rekap & kelola periode: ${periodeAktif.nama}` : 'Buat periode tracer study baru',
            kembaliLabel: 'Daftar Tracer Study',
            kembaliHref: `${url.dasar}?tab=tracer`,
        },
        loker: {
            subjudul: editLoker ? `Ubah lowongan: ${editLoker.posisi}` : 'Tambah lowongan kerja baru',
            kembaliLabel: 'Daftar Lowongan',
            kembaliHref: `${url.dasar}?tab=loker`,
        },
    }[modeCrud];

    return (
        <LayoutAdmin
            judul="Alumni & Tracer Study"
            subjudul={infoCrud ? infoCrud.subjudul : 'Data lulusan otomatis berpindah dari Data Mahasiswa saat status “Lulus”'}
            aksi={
                infoCrud ? (
                    <Link className="btn btn-outline" href={infoCrud.kembaliHref}>← Kembali ke {infoCrud.kembaliLabel}</Link>
                ) : (
                    <>
                        <button className="btn btn-outline" type="button" onClick={() => router.post(url.kirim_undangan, {}, { preserveScroll: true })}>Kirim undangan tracer</button>
                        {tracer[0]?.url_ekspor && <a className="btn btn-outline" href={rekap?.url_ekspor ?? tracer[0].url_ekspor}>Ekspor laporan</a>}
                    </>
                )
            }
        >
            {modeCrud === 'data' ? (
                <FormDataAlumni key={editAlumni?.id ?? 'none'} editAlumni={editAlumni} statusKerja={statusKerja} kesesuaianPilihan={kesesuaianPilihan} jenisInstansiPilihan={jenisInstansiPilihan} url={url} />
            ) : modeCrud === 'keg' ? (
                <FormKegiatanAlumni key={editKegiatan?.id ?? 'baru'} editKegiatan={editKegiatan} jenisKegiatanAlumni={jenisKegiatanAlumni} url={url} />
            ) : modeCrud === 'tracer' ? (
                <>
                    {periodeAktif && rekap && (
                        <section className="panel stack" id="rekap-tracer">
                            <div className="row-between">
                                <h2 style={{ margin: 0 }}>Rekap — {rekap.periode}</h2>
                                {rekap.jumlah_responden > 0 && <a className="btn btn-outline" href={rekap.url_ekspor}>Ekspor rekap jawaban (CSV)</a>}
                            </div>
                            <div className="grid-auto-sm">
                                <div className="kpi"><span className="l">Responden</span><span className="n">{rekap.jumlah_responden} / {rekap.jumlah_sasaran}</span></div>
                                <div className="kpi"><span className="l">Rata-rata masa tunggu</span><span className="n">{rekap.rata_masa_tunggu_bulan !== null ? `${String(rekap.rata_masa_tunggu_bulan).replace('.', ',')} bln` : '–'}</span></div>
                                <div className="kpi"><span className="l">Sesuai bidang</span><span className="n">{rekap.jumlah_responden ? `${Math.round((100 * rekap.sesuai_bidang) / nRekap)}%` : '–'}</span></div>
                                <div className="kpi"><span className="l">Tunggu ≤ 6 bulan</span><span className="n">{rekap.jumlah_responden ? `${Math.round((100 * rekap.tunggu_maks_6_bulan) / nRekap)}%` : '–'}</span></div>
                            </div>
                            <div className="grid-2">
                                <div className="card">
                                    <h3 style={{ fontSize: 16, margin: 0 }}>Status kerja</h3>
                                    <ul className="list-plain">
                                        {Object.entries(statusKerja).map(([k, l]) => (
                                            <li key={k} className="row-between">
                                                <span>{l}</span>
                                                <b>{rekap[k]} ({rekap.jumlah_responden ? Math.round((100 * rekap[k]) / nRekap) : 0}%)</b>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                                <div className="card">
                                    <h3 style={{ fontSize: 16, margin: 0 }}>Rentang gaji (agregat)</h3>
                                    <ul className="list-plain">
                                        {Object.entries(gajiPilihan).map(([k, l]) => (
                                            <li key={k} className="row-between"><span>{l}</span><b>{rekapGaji[k] ?? 0}</b></li>
                                        ))}
                                    </ul>
                                </div>
                            </div>
                            {responTerbaru.length > 0 && (
                                <details>
                                    <summary style={{ cursor: 'pointer', fontWeight: 700 }}>10 jawaban terbaru</summary>
                                    <ul className="list-plain" style={{ fontSize: 14 }}>
                                        {responTerbaru.map((r, i) => (
                                            <li key={i}>{tanggalJam(r.diisi_pada)} · {r.nim} {r.nama} (lulus {r.tahun_lulus}) — {statusKerja[r.status_kerja] ?? '–'}</li>
                                        ))}
                                    </ul>
                                </details>
                            )}
                        </section>
                    )}
                    <FormTracer key={periodeAktif?.id ?? 'baru'} periodeAktif={periodeAktif} pertanyaanBawaanCount={pertanyaanBawaanCount} tahunSekarang={tahunSekarang} url={url} />
                </>
            ) : modeCrud === 'loker' ? (
                <FormLowongan key={editLoker?.id ?? 'baru'} editLoker={editLoker} jenisLoker={jenisLoker} sumberLoker={sumberLoker} url={url} />
            ) : (
                <>
                    {errors?.undangan && <div className="alert alert-error" role="alert" style={{ marginBottom: 16 }}>{errors.undangan}</div>}
                    <div className="grid-auto-sm">
                        <div className="kpi"><span className="l">Alumni terdata</span><span className="n">{angka(kpi.alumni)}</span></div>
                        <div className="kpi"><span className="l">Respons tracer</span><span className="n">{angka(kpi.respons)}</span></div>
                        <div className="kpi"><span className="l">Masa tunggu rata-rata</span><span className="n">{kpi.masa_tunggu ? `${angka(kpi.masa_tunggu, 1)} bln` : '–'}</span></div>
                        <div className="kpi"><span className="l">Sesuai bidang</span><span className="n">{kpi.sesuai ? `${kpi.sesuai}%` : '–'}</span></div>
                        <div className="kpi"><span className="l">Lowongan tayang</span><span className="n">{kpi.lowongan}</span></div>
                    </div>
                    <Tabs id="alm" label="Bagian data" tabs={tabs} awal={tabAwal} />
                </>
            )}
        </LayoutAdmin>
    );
}
