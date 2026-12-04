// PB-23/24/25 · Alumni, Tracer Study & Lowongan Kerja (padanan admin/alumni.blade.php).
import { Link, useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import Badge from '../../../Components/Badge';
import Field from '../../../Components/Field';
import Kosong from '../../../Components/Kosong';
import Tabs from '../../../Components/Tabs';
import TombolHapus from '../../../Components/TombolHapus';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import { angka, tanggal, tanggalJam, teksStatus } from '../../../lib/format';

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
                    Alumni mengisi di <a href={url.tracer_publik} target="_blank" rel="noopener">/alumni/tracer</a> saat status Aktif &amp; dalam tanggal buka–tutup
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
                    <input className="input" type="file" accept=".pdf,application/pdf" onChange={(e) => setData('laporan', e.target.files[0] ?? null)} />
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
                {periodeAktif
                    ? <Link className="btn btn-outline" href={`${url.dasar}?tab=tracer`}>Periode baru</Link>
                    : <button className="btn btn-outline" type="button" onClick={() => form.reset()}>Batal</button>}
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
                <Field label="Logo perusahaan (JPG/PNG ≤ 2 MB)" error={errors.logo}><input className="input" type="file" accept=".jpg,.jpeg,.png" onChange={(e) => setData('logo', e.target.files[0] ?? null)} /></Field>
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
                {editLoker
                    ? <Link className="btn btn-outline" href={`${url.dasar}?tab=loker`}>Batal</Link>
                    : <button className="btn btn-outline" type="button" onClick={() => form.reset()}>Batal</button>}
                <button className="btn" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan'}</button>
            </div>
        </form>
    );
}

export default function AlumniAdmin({
    kpi = {}, alumni = [], kegiatanAlumni = [], tracer = [], lowongan = [], tahunLulus = [],
    periodeAktif = null, rekap = null, rekapGaji = {}, responTerbaru = [], lokerStatus = null, editLoker = null,
    statusKerja = {}, gajiPilihan = {}, pertanyaanBawaanCount = 4, jenisLoker = {}, sumberLoker = {},
    tabAwal = 'data', tahunSekarang = new Date().getFullYear(), url = {},
}) {
    const [cariAlumni, setCariAlumni] = useState('');
    const [cariKeg, setCariKeg] = useState('');
    const [cariLoker, setCariLoker] = useState('');

    const alumniTampil = useMemo(() => {
        const q = cariAlumni.trim().toLowerCase();
        return q ? alumni.filter((a) => `${a.nim ?? ''} ${a.nama ?? ''} ${a.instansi ?? ''}`.toLowerCase().includes(q)) : alumni;
    }, [cariAlumni, alumni]);

    const kegTampil = useMemo(() => {
        const q = cariKeg.trim().toLowerCase();
        return q ? kegiatanAlumni.filter((k) => String(k.judul ?? '').toLowerCase().includes(q)) : kegiatanAlumni;
    }, [cariKeg, kegiatanAlumni]);

    const lokerTampil = useMemo(() => {
        const q = cariLoker.trim().toLowerCase();
        return q ? lowongan.filter((l) => `${l.posisi ?? ''} ${l.perusahaan ?? ''}`.toLowerCase().includes(q)) : lowongan;
    }, [cariLoker, lowongan]);

    function demoSubmit(e) {
        e.preventDefault();
        window.alert('Prototipe: data belum disimpan. Hubungkan formulir ini ke backend/API.');
    }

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
                            <label><span className="sr-only">Tahun lulus</span><select className="input" style={{ width: 'auto' }}><option>Semua tahun lulus</option>{tahunLulus.map((t) => <option key={t}>{t}</option>)}</select></label>
                            <label><span className="sr-only">Status kerja</span><select className="input" style={{ width: 'auto' }}><option>Semua</option><option>Bekerja</option><option>Wirausaha</option><option>Studi lanjut</option><option>Mencari kerja</option></select></label>
                            <label><span className="sr-only">Tracer</span><select className="input" style={{ width: 'auto' }}><option>Semua</option><option>Sudah isi</option><option>Belum isi</option></select></label>
                        </div>
                        <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                            <table className="data" id="alm-data" style={{ minWidth: 980 }}>
                                <thead><tr><th scope="col">NIM</th><th scope="col">Nama</th><th scope="col">Tahun lulus</th><th scope="col">IPK</th><th scope="col">Tempat kerja</th><th scope="col">Jabatan</th><th scope="col">Masa tunggu</th><th scope="col">Status</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                                <tbody>
                                    {alumniTampil.length > 0 ? alumniTampil.map((x) => (
                                        <tr key={x.id}>
                                            <td>{x.nim}</td><td>{x.nama}</td><td>{x.tahun_lulus}</td>
                                            <td>{x.ipk_akhir !== null && x.ipk_akhir !== undefined ? angka(x.ipk_akhir, 2) : '–'}</td>
                                            <td>{x.instansi ?? '–'}</td><td>{x.jabatan ?? '–'}</td>
                                            <td>{x.masa_tunggu_bulan !== null && x.masa_tunggu_bulan !== undefined ? `${x.masa_tunggu_bulan} bulan` : '–'}</td>
                                            <td><Badge nilai={x.status_tracer} /></td>
                                            <td><span className="nowrap"><a href="#form-data" style={{ fontWeight: 700 }}>Edit</a></span></td>
                                        </tr>
                                    )) : <Kosong kolom={9} kecil ikon="orang" judul="Belum ada data alumni" pesan="Alumni otomatis tercatat saat status mahasiswa diubah menjadi Lulus." />}
                                </tbody>
                            </table>
                        </div>
                        <div className="table-foot"><span>{alumniTampil.length} data</span></div>
                    </section>
                    <form className="panel stack" id="form-data" onSubmit={demoSubmit}>
                        <div className="row-between"><h2 style={{ margin: 0 }}>Formulir Alumni</h2><span className="muted" style={{ fontSize: 13 }}>Data kontak hanya untuk internal prodi</span></div>
                        <fieldset className="group"><legend>Data Lulusan</legend><div className="form-grid">
                            <label className="field">NIM *<input className="input" type="text" placeholder="NIM" /></label>
                            <label className="field">Nama *<input className="input" type="text" placeholder="Nama" /></label>
                            <label className="field">Tahun lulus *<input className="input" type="number" placeholder="20xx" /></label>
                            <label className="field">Tanggal yudisium<input className="input" type="date" /></label>
                            <label className="field">IPK akhir<input className="input" type="text" placeholder="x,xx" /></label>
                            <label className="field">Judul skripsi<input className="input" type="text" placeholder="Judul" /></label>
                            <label className="field">Email pribadi<input className="input" type="email" placeholder="email" /></label>
                            <label className="field">No. HP / WhatsApp<input className="input" type="tel" placeholder="08xx" /></label>
                            <label className="field">LinkedIn<input className="input" type="url" placeholder="https://linkedin.com/in/…" /></label>
                        </div></fieldset>
                        <fieldset className="group"><legend>Karier Saat Ini</legend><div className="form-grid">
                            <label className="field">Status<select className="input"><option>Bekerja</option><option>Wirausaha</option><option>Studi lanjut</option><option>Mencari kerja</option></select></label>
                            <label className="field">Nama instansi / perusahaan<input className="input" type="text" placeholder="Nama" /></label>
                            <label className="field">Jenis instansi<select className="input"><option>Swasta nasional</option><option>Multinasional</option><option>Pemerintah / BUMN</option><option>Startup</option><option>Pendidikan</option></select></label>
                            <label className="field">Jabatan<input className="input" type="text" placeholder="Jabatan" /></label>
                            <label className="field">Kesesuaian bidang<select className="input"><option>Sangat sesuai</option><option>Sesuai</option><option>Kurang sesuai</option><option>Tidak sesuai</option></select></label>
                            <label className="field">Masa tunggu kerja pertama (bulan)<input className="input" type="number" placeholder="x" /></label>
                            <label className="field">Kota<input className="input" type="text" placeholder="Kota" /></label>
                            <label className="field">Tampilkan di Cerita Alumni<select className="input"><option>Tidak</option><option>Ya</option></select></label>
                        </div></fieldset>
                        <label className="field">Catatan / testimoni alumni<textarea className="input" rows={4} /></label>
                        <div className="form-actions"><button className="btn btn-outline" type="reset">Batal</button><button className="btn" type="submit">Simpan</button></div>
                    </form>
                </>
            ),
        },
        {
            kunci: 'keg',
            judul: 'Kegiatan Alumni',
            isi: (
                <>
                    <section className="panel panel-flush">
                        <div className="table-toolbar">
                            <label className="field-grow"><span className="sr-only">Cari</span><input className="input" type="search" placeholder="Cari judul kegiatan" value={cariKeg} onChange={(e) => setCariKeg(e.target.value)} /></label>
                            <label><span className="sr-only">Jenis</span><select className="input" style={{ width: 'auto' }}><option>Semua jenis</option><option>Reuni</option><option>Alumni mengajar</option><option>Mentoring karier</option><option>Webinar</option><option>Donasi / beasiswa</option></select></label>
                        </div>
                        <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                            <table className="data" id="alm-keg" style={{ minWidth: 980 }}>
                                <thead><tr><th scope="col">Judul</th><th scope="col">Jenis</th><th scope="col">Tanggal</th><th scope="col">Lokasi</th><th scope="col">Alumni terlibat</th><th scope="col">Peserta</th><th scope="col">Dokumentasi</th><th scope="col">Status</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                                <tbody>
                                    {kegTampil.length > 0 ? kegTampil.map((x) => (
                                        <tr key={x.id}>
                                            <td>{x.judul}</td><td>{teksStatus(x.jenis)}</td><td>{tanggal(x.tanggal)}</td><td>{x.lokasi_tautan ?? '–'}</td>
                                            <td>{x.alumni_terlibat} alumni</td><td>{x.jumlah_peserta ?? '–'}</td><td>{x.foto} foto</td>
                                            <td><Badge nilai={x.status} /></td><td><span className="nowrap"><a href="#form-keg" style={{ fontWeight: 700 }}>Edit</a></span></td>
                                        </tr>
                                    )) : <Kosong kolom={9} kecil ikon="kalender" judul="Belum ada kegiatan alumni" pesan="Reuni, alumni mengajar, dan kegiatan lain akan muncul di sini." />}
                                </tbody>
                            </table>
                        </div>
                        <div className="table-foot"><span>{kegTampil.length} data</span></div>
                    </section>
                    <form className="panel stack" id="form-keg" onSubmit={demoSubmit}>
                        <div className="row-between"><h2 style={{ margin: 0 }}>Formulir Kegiatan Alumni</h2><span className="muted" style={{ fontSize: 13 }}>Tampil di bagian Kegiatan Alumni pada halaman publik</span></div>
                        <fieldset className="group"><legend>Kegiatan</legend><div className="form-grid">
                            <label className="field">Judul *<input className="input" type="text" placeholder="Judul" /></label>
                            <label className="field">Jenis *<select className="input"><option>Reuni</option><option>Alumni mengajar</option><option>Mentoring karier</option><option>Webinar</option><option>Donasi / beasiswa</option><option>Lainnya</option></select></label>
                            <label className="field">Tanggal *<input className="input" type="date" /></label>
                            <label className="field">Lokasi / tautan<input className="input" type="text" placeholder="Lokasi" /></label>
                            <label className="field">Alumni terlibat<input className="input" type="text" placeholder="Cari & pilih alumni" /></label>
                            <label className="field">Jumlah peserta<input className="input" type="number" placeholder="xx" /></label>
                            <label className="field">Foto dokumentasi<input className="input" type="file" accept="image/*" /></label>
                        </div></fieldset>
                        <label className="field">Deskripsi kegiatan<textarea className="input" rows={4} /></label>
                        <div className="form-actions"><button className="btn btn-outline" type="reset">Batal</button><button className="btn" type="submit">Simpan</button></div>
                    </form>
                </>
            ),
        },
        {
            kunci: 'tracer',
            judul: 'Tracer Study',
            isi: (
                <>
                    <section className="panel panel-flush">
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
                                    )) : <Kosong kolom={8} kecil ikon="dokumen" judul="Belum ada periode tracer study" pesan="Buat periode baru melalui formulir di bawah." />}
                                </tbody>
                            </table>
                        </div>
                        <div className="table-foot"><span>{tracer.length} periode</span></div>
                    </section>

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
            ),
        },
        {
            kunci: 'loker',
            judul: 'Lowongan Kerja',
            isi: (
                <>
                    <section className="panel panel-flush">
                        <div className="table-toolbar">
                            <label className="field-grow"><span className="sr-only">Cari</span><input className="input" type="search" placeholder="Cari posisi atau perusahaan" value={cariLoker} onChange={(e) => setCariLoker(e.target.value)} /></label>
                            <nav className="chips" aria-label="Saring status lowongan">
                                <Link className="chip" href={`${url.dasar}?tab=loker`} aria-current={!lokerStatus ? 'true' : undefined}>Semua</Link>
                                <Link className="chip" href={`${url.dasar}?tab=loker&loker_status=tayang`} aria-current={lokerStatus === 'tayang' ? 'true' : undefined}>Tayang</Link>
                                <Link className="chip" href={`${url.dasar}?tab=loker&loker_status=arsip`} aria-current={lokerStatus === 'arsip' ? 'true' : undefined}>Arsip</Link>
                            </nav>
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
                                    )) : <Kosong kolom={9} kecil ikon="inbox" judul={lokerStatus ? `Tidak ada lowongan berstatus ${lokerStatus}` : 'Belum ada lowongan'} pesan="Lowongan kerja dan magang akan muncul di sini." />}
                                </tbody>
                            </table>
                        </div>
                        <div className="table-foot"><span>{lokerTampil.length} data</span></div>
                    </section>
                    <FormLowongan key={editLoker?.id ?? 'baru'} editLoker={editLoker} jenisLoker={jenisLoker} sumberLoker={sumberLoker} url={url} />
                </>
            ),
        },
    ];

    return (
        <LayoutAdmin
            judul="Alumni & Tracer Study"
            subjudul="Data lulusan otomatis berpindah dari Data Mahasiswa saat status “Lulus”"
            aksi={
                <>
                    <a className="btn btn-outline" href="#">Kirim undangan tracer</a>
                    <a className="btn btn-outline" href="#">Ekspor laporan</a>
                </>
            }
        >
            <div className="grid-auto-sm">
                <div className="kpi"><span className="l">Alumni terdata</span><span className="n">{angka(kpi.alumni)}</span></div>
                <div className="kpi"><span className="l">Respons tracer</span><span className="n">{angka(kpi.respons)}</span></div>
                <div className="kpi"><span className="l">Masa tunggu rata-rata</span><span className="n">{kpi.masa_tunggu ? `${angka(kpi.masa_tunggu, 1)} bln` : '–'}</span></div>
                <div className="kpi"><span className="l">Sesuai bidang</span><span className="n">{kpi.sesuai ? `${kpi.sesuai}%` : '–'}</span></div>
                <div className="kpi"><span className="l">Lowongan tayang</span><span className="n">{kpi.lowongan}</span></div>
            </div>
            <Tabs id="alm" label="Bagian data" tabs={tabs} awal={tabAwal} />
        </LayoutAdmin>
    );
}
