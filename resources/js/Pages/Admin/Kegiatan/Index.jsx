// PB-20/21/22 · Kegiatan, Pendaftar & Galeri (padanan admin/kegiatan.blade.php).
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import Badge from '../../../Components/Badge';
import Field from '../../../Components/Field';
import Kosong from '../../../Components/Kosong';
import Pager from '../../../Components/Pager';
import Tabs from '../../../Components/Tabs';
import TombolHapus from '../../../Components/TombolHapus';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import { inputDatetime, tanggalJam, teksStatus } from '../../../lib/format';
import InputBerkas from '../../../Components/InputBerkas';
import { periksaBerkas } from '../../../lib/berkas';

const STATUS = { draf: 'Draf', review: 'Review', terbit: 'Terbit', arsip: 'Arsip' };
const MODE = [['luring', 'Luring'], ['daring', 'Daring'], ['hibrida', 'Hibrida']];

function PanelAlurKegiatan({ editKeg, riwayat, hak }) {
    const [catatan, setCatatan] = useState('');

    function ubahStatus(aksi, konfirmasi = null) {
        if (konfirmasi && !window.confirm(konfirmasi)) return;
        router.post(editKeg.url_status, { aksi, ...(aksi === 'kembalikan' ? { catatan } : {}) }, { preserveScroll: true });
    }

    return (
        <section className="panel stack" aria-labelledby="judul-alur">
            <div className="row-between">
                <h2 id="judul-alur" style={{ margin: 0 }}>Status: <Badge nilai={editKeg.status} /></h2>
                {editKeg.status === 'terbit' && (
                    <a href={editKeg.url_publik} target="_blank" rel="noopener">
                        Lihat di situs<span className="sr-only"> (tab baru)</span>
                    </a>
                )}
            </div>
            {editKeg.status === 'draf' && editKeg.catatan_review && (
                <p className="alert alert-error" style={{ margin: 0 }}><b>Dikembalikan reviewer:</b> {editKeg.catatan_review}</p>
            )}
            <div className="row">
                {editKeg.status === 'draf' && hak.tulis && (
                    <button className="btn" type="button" onClick={() => ubahStatus('ajukan')}>Ajukan review</button>
                )}
                {editKeg.status === 'review' && hak.review && (
                    <>
                        <button className="btn" type="button" onClick={() => ubahStatus('terbitkan', 'Terbitkan kegiatan ini ke situs publik?')}>Terbitkan</button>
                        <form className="row" style={{ alignItems: 'flex-end' }} onSubmit={(e) => { e.preventDefault(); ubahStatus('kembalikan'); }}>
                            <label className="field">Catatan untuk penulis *
                                <input className="input" type="text" maxLength={500} required value={catatan} onChange={(e) => setCatatan(e.target.value)} placeholder="mis. Lengkapi nama pembicara" />
                            </label>
                            <button className="btn btn-outline" type="submit">Kembalikan ke Draf</button>
                        </form>
                    </>
                )}
                {editKeg.status === 'review' && !hak.review && (
                    <p className="muted" style={{ margin: 0 }}>Menunggu ditinjau reviewer. Isi kegiatan dikunci selama review.</p>
                )}
                {editKeg.status === 'terbit' && hak.admin && (
                    <button className="btn btn-outline" type="button" onClick={() => ubahStatus('arsipkan', 'Arsipkan kegiatan ini? Kegiatan tidak lagi tampil di situs.')}>Arsipkan</button>
                )}
                {editKeg.status === 'arsip' && hak.admin && (
                    <button className="btn btn-outline" type="button" onClick={() => ubahStatus('buka_draf')}>Buka kembali sebagai Draf</button>
                )}
                {hak.tulis && (hak.admin || editKeg.status === 'draf') && (
                    <TombolHapus href={editKeg.url_hapus} konfirmasi={`Hapus kegiatan "${editKeg.judul}"?`} />
                )}
            </div>
            <details>
                <summary style={{ cursor: 'pointer', fontWeight: 700 }}>Riwayat status ({riwayat.length})</summary>
                <ol className="list-plain" style={{ fontSize: 14, marginTop: 8 }}>
                    {riwayat.map((r, i) => (
                        <li key={r.id ?? i}>
                            {tanggalJam(r.waktu)} · <b>{r.oleh_nama}</b>: {r.dari_status ? `${STATUS[r.dari_status] ?? r.dari_status} → ` : ''}{STATUS[r.ke_status] ?? r.ke_status}
                            {r.catatan ? ` — “${r.catatan}”` : ''}
                        </li>
                    ))}
                </ol>
            </details>
        </section>
    );
}

function FormKegiatan({ editKeg, hak, daftarDosen, kategoriPilihan, sasaranPilihan, url }) {
    const bolehUbah = hak.tulis && (!editKeg || !hak.editor || editKeg.status === 'draf');
    const sasaranAwal = editKeg?.sasaran ? String(editKeg.sasaran).replace(/[{}]/g, '').split(',').filter(Boolean) : [];
    const kv = (k, d = '') => editKeg?.[k] ?? d;

    const [lokasiHibrida, tautanHibrida] = useMemo(() => {
        if (editKeg?.mode === 'hibrida' && editKeg?.lokasi_tautan?.includes(' | ')) {
            const [l, t] = editKeg.lokasi_tautan.split(' | ', 2);
            return [l ?? '', t ?? ''];
        }
        return ['', ''];
    }, [editKeg]);
    const [lokasiBagian, setLokasiBagian] = useState(lokasiHibrida);
    const [tautanBagian, setTautanBagian] = useState(tautanHibrida);

    const form = useForm({
        id: editKeg?.id ?? '',
        judul: kv('judul'),
        kategori: kv('kategori', 'seminar'),
        mode: kv('mode'),
        mulai: inputDatetime(editKeg?.mulai),
        selesai: inputDatetime(editKeg?.selesai),
        lokasi_tautan: kv('lokasi_tautan'),
        penyelenggara: kv('penyelenggara'),
        penanggung_jawab_id: editKeg?.penanggung_jawab_id ? String(editKeg.penanggung_jawab_id) : '',
        pembicara: kv('pembicara'),
        mitra: kv('mitra'),
        sasaran: sasaranAwal,
        deskripsi: kv('deskripsi'),
        poster: null,
        tautan_rekaman: kv('tautan_rekaman'),
        jumlah_hadir: editKeg?.jumlah_hadir !== null && editKeg?.jumlah_hadir !== undefined ? String(editKeg.jumlah_hadir) : '',
        buka_pendaftaran: Boolean(editKeg?.buka_pendaftaran),
        kuota: editKeg?.kuota ? String(editKeg.kuota) : '',
        batas_pendaftaran: inputDatetime(editKeg?.batas_pendaftaran),
        e_sertifikat: Boolean(editKeg?.e_sertifikat),
        tampil_beranda: Boolean(editKeg?.tampil_beranda),
    });
    const { data, setData, errors, processing } = form;
    const isi = (k) => (e) => setData(k, e.target.value);

    function ubahMode(e) {
        const modeBaru = e.target.value;
        setData('mode', modeBaru);
        if (modeBaru !== 'hibrida') {
            setLokasiBagian('');
            setTautanBagian('');
        }
    }

    function ubahHibrida(l, t) {
        setLokasiBagian(l);
        setTautanBagian(t);
        const gabungan = [l.trim(), t.trim()].filter(Boolean).join(' | ');
        setData('lokasi_tautan', gabungan);
    }

    function toggleSasaran(k) {
        setData('sasaran', data.sasaran.includes(k) ? data.sasaran.filter((x) => x !== k) : [...data.sasaran, k]);
    }

    function kirim(e) {
        e.preventDefault();
        form.post(url.simpan_kegiatan, { forceFormData: true, preserveScroll: (p) => Object.keys(p.props.errors).length > 0 });
    }

    return (
        <form className="panel stack" id="form-keg" onSubmit={kirim} noValidate>
            <div className="row-between">
                <h2 style={{ margin: 0 }}>{editKeg ? `Kegiatan: ${editKeg.judul}` : 'Kegiatan Baru'}</h2>
                <span className="muted" style={{ fontSize: 13 }}>{editKeg ? '' : 'Tersimpan sebagai Draf'}</span>
            </div>
            <fieldset className="group" disabled={!bolehUbah}>
                <legend>Informasi kegiatan</legend>
                <div className="form-grid">
                    <Field label="Judul *" error={errors.judul} lebar="1 / -1"><input className="input" type="text" value={data.judul} onChange={isi('judul')} maxLength={255} required /></Field>
                    <Field label="Kategori *" error={errors.kategori}>
                        <select className="input" value={data.kategori} onChange={isi('kategori')} required>
                            {Object.entries(kategoriPilihan).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                        </select>
                    </Field>
                    <Field label="Mode" error={errors.mode}>
                        <select className="input" name="mode" value={data.mode} onChange={ubahMode}>
                            <option value="">–</option>
                            {MODE.map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                        </select>
                    </Field>
                    <Field label="Mulai *" error={errors.mulai}><input className="input" type="datetime-local" value={data.mulai} onChange={isi('mulai')} required /></Field>
                    <Field label="Selesai" error={errors.selesai}><input className="input" type="datetime-local" value={data.selesai} onChange={isi('selesai')} /></Field>
                    {data.mode === 'daring' ? (
                        <Field label="Tautan daring" error={errors.lokasi_tautan}>
                            <input className="input" type="url" name="lokasi_tautan" value={data.lokasi_tautan} onChange={isi('lokasi_tautan')} maxLength={255} placeholder="https://zoom.us/j/..." />
                        </Field>
                    ) : data.mode === 'luring' ? (
                        <Field label="Lokasi luring" error={errors.lokasi_tautan}>
                            <input className="input" type="text" name="lokasi_tautan" value={data.lokasi_tautan} onChange={isi('lokasi_tautan')} maxLength={255} placeholder="Ruang GD 515 / Auditorium" />
                        </Field>
                    ) : data.mode === 'hibrida' ? (
                        <>
                            <Field label="Lokasi luring" error={errors.lokasi_tautan}>
                                <input className="input" type="text" name="lokasi_luring" value={lokasiBagian} onChange={(e) => ubahHibrida(e.target.value, tautanBagian)} maxLength={120} placeholder="Ruang GD 515 / Auditorium" />
                            </Field>
                            <Field label="Tautan daring" error={errors.lokasi_tautan}>
                                <input className="input" type="url" name="tautan_daring" value={tautanBagian} onChange={(e) => ubahHibrida(lokasiBagian, e.target.value)} maxLength={120} placeholder="https://zoom.us/j/..." />
                            </Field>
                        </>
                    ) : (
                        <Field label="Lokasi / tautan" error={errors.lokasi_tautan}>
                            <input className="input" type="text" name="lokasi_tautan" value={data.lokasi_tautan} onChange={isi('lokasi_tautan')} maxLength={255} />
                        </Field>
                    )}
                    <Field label="Penyelenggara" error={errors.penyelenggara}><input className="input" type="text" value={data.penyelenggara} onChange={isi('penyelenggara')} maxLength={190} /></Field>
                    <Field label="Penanggung jawab" error={errors.penanggung_jawab_id}>
                        <select className="input" value={data.penanggung_jawab_id} onChange={isi('penanggung_jawab_id')}>
                            <option value="">–</option>
                            {daftarDosen.map((o) => <option key={o.id} value={o.id}>{o.nama}</option>)}
                        </select>
                    </Field>
                    <Field label="Pembicara" error={errors.pembicara}><input className="input" type="text" value={data.pembicara} onChange={isi('pembicara')} maxLength={255} /></Field>
                    <Field label="Mitra" error={errors.mitra}><input className="input" type="text" value={data.mitra} onChange={isi('mitra')} maxLength={255} /></Field>
                    <fieldset className="field" style={{ border: 0, padding: 0, margin: 0 }}>
                        <legend style={{ fontWeight: 600 }}>Sasaran peserta</legend>
                        <span className="row">
                            {Object.entries(sasaranPilihan).map(([k, l]) => (
                                <label key={k} className="check">
                                    <input type="checkbox" checked={data.sasaran.includes(k)} onChange={() => toggleSasaran(k)} /> {l}
                                </label>
                            ))}
                        </span>
                    </fieldset>
                    <Field label="Deskripsi" error={errors.deskripsi} lebar="1 / -1"><textarea className="input" rows={5} maxLength={10000} value={data.deskripsi} onChange={isi('deskripsi')} /></Field>
                    <Field label="Poster (JPG/PNG ≤ 2 MB)" error={errors.poster}><InputBerkas jenis="foto" onPilih={(f) => setData('poster', f)} /></Field>
                    <Field label="Tautan rekaman" error={errors.tautan_rekaman}><input className="input" type="url" value={data.tautan_rekaman} onChange={isi('tautan_rekaman')} placeholder="https://" /></Field>
                    <Field label="Jumlah hadir (setelah acara)" error={errors.jumlah_hadir}><input className="input" type="number" min={0} value={data.jumlah_hadir} onChange={isi('jumlah_hadir')} /></Field>
                </div>
            </fieldset>
            <fieldset className="group" disabled={!bolehUbah}>
                <legend>Pendaftaran online (PB-21)</legend>
                <div className="form-grid">
                    <label className="check"><input type="checkbox" checked={data.buka_pendaftaran} onChange={(e) => setData('buka_pendaftaran', e.target.checked)} /> Buka pendaftaran di situs</label>
                    <Field label="Kuota (kosong = tanpa batas)" error={errors.kuota}><input className="input" type="number" min={1} value={data.kuota} onChange={isi('kuota')} /></Field>
                    <Field label="Batas pendaftaran (kosong = sampai acara mulai)" error={errors.batas_pendaftaran}><input className="input" type="datetime-local" value={data.batas_pendaftaran} onChange={isi('batas_pendaftaran')} /></Field>
                    <label className="check"><input type="checkbox" checked={data.e_sertifikat} onChange={(e) => setData('e_sertifikat', e.target.checked)} /> E-sertifikat untuk peserta hadir</label>
                    <label className="check"><input type="checkbox" checked={data.tampil_beranda} onChange={(e) => setData('tampil_beranda', e.target.checked)} /> Tampilkan di beranda</label>
                </div>
            </fieldset>
            {bolehUbah ? (
                <div className="form-actions">
                    <Link className="btn btn-outline" href={url.dasar}>{editKeg ? 'Tutup' : 'Batal'}</Link>
                    <button className="btn" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : editKeg ? 'Simpan perubahan' : 'Simpan sebagai Draf'}</button>
                </div>
            ) : editKeg ? <p className="muted" style={{ margin: 0 }}>Isi kegiatan tidak dapat diubah pada status ini.</p> : null}
        </form>
    );
}

function KartuFoto({ f }) {
    const form = useForm({
        alt_text: f.alt_text ?? '',
        keterangan: f.keterangan ?? '',
        urutan: f.urutan ?? 0,
    });
    function simpan(e) {
        e.preventDefault();
        form.post(f.url_ubah, { preserveScroll: true });
    }
    return (
        <div className="card" style={{ gap: 8, padding: 10 }}>
            <img src={f.url_gambar} alt={f.alt_text} loading="lazy" style={{ width: '100%', aspectRatio: '4/3', objectFit: 'cover', borderRadius: 6 }} />
            <form className="stack" style={{ gap: 6 }} onSubmit={simpan}>
                <label className="field" style={{ fontSize: 13 }}>Teks alternatif *
                    <input className="input" type="text" maxLength={255} required value={form.data.alt_text} onChange={(e) => form.setData('alt_text', e.target.value)} />
                </label>
                <label className="field" style={{ fontSize: 13 }}>Keterangan
                    <input className="input" type="text" maxLength={500} value={form.data.keterangan} onChange={(e) => form.setData('keterangan', e.target.value)} />
                </label>
                <button className="btn btn-outline" type="submit" disabled={form.processing}>Simpan</button>
            </form>
            <TombolHapus href={f.url_hapus} konfirmasi="Hapus foto ini?">Hapus foto</TombolHapus>
        </div>
    );
}

function FormGaleri({ albumAktif, daftarKegiatan, maksFoto, url }) {
    const form = useForm({
        album_id: albumAktif?.id ?? '',
        nama: albumAktif?.nama ?? '',
        kegiatan_id: albumAktif?.kegiatan_id ? String(albumAktif.kegiatan_id) : '',
        alt_text_umum: albumAktif?.alt_text_umum ?? '',
        keterangan_umum: '',
        kredit: albumAktif?.kredit ?? '',
        status: albumAktif?.status ?? 'terbit',
        tampil_beranda: Boolean(albumAktif?.tampil_beranda),
        foto: [],
    });
    const { data, setData, errors, processing } = form;
    const isi = (k) => (e) => setData(k, e.target.value);
    const [fotoDitolak, setFotoDitolak] = useState([]);

    // foto dokumentasi: JPG/PNG <= 5 MB (sama dengan server); file yang salah langsung disisihkan
    function pilihFoto(e) {
        const semua = e.target.files ? Array.from(e.target.files) : [];
        setFotoDitolak(semua.map((f) => periksaBerkas(f, 'dokumentasi')).filter(Boolean));
        setData('foto', semua.filter((f) => !periksaBerkas(f, 'dokumentasi')));
    }

    function kirim(e) {
        e.preventDefault();
        form.post(url.simpan_album, { forceFormData: true, preserveScroll: (p) => Object.keys(p.props.errors).length > 0 });
    }

    return (
        <form className="panel stack" id="form-galeri" onSubmit={kirim} noValidate>
            <div className="row-between">
                <h2 style={{ margin: 0 }}>{albumAktif ? `Tambah foto ke “${albumAktif.nama}”` : 'Album Baru'}</h2>
                <span className="muted" style={{ fontSize: 13 }}>JPG/PNG ≤ 2 MB per foto · maks. {maksFoto} foto sekali unggah</span>
            </div>
            <div className="form-grid">
                <Field label={`Nama album${albumAktif ? '' : ' *'}`} error={errors.nama}>
                    <input className="input" type="text" maxLength={190} required={!albumAktif} value={data.nama} onChange={isi('nama')} />
                </Field>
                <Field label="Kaitkan dengan kegiatan" error={errors.kegiatan_id}>
                    <select className="input" value={data.kegiatan_id} onChange={isi('kegiatan_id')}>
                        <option value="">–</option>
                        {daftarKegiatan.map((o) => <option key={o.id} value={o.id}>{o.judul}</option>)}
                    </select>
                </Field>
                <Field label={`Deskripsi gambar untuk pembaca layar${albumAktif ? '' : ' *'}`} error={errors.alt_text_umum} lebar="1 / -1">
                    <input className="input" type="text" maxLength={255} placeholder="mis. Peserta workshop AI di Auditorium IT Del" value={data.alt_text_umum} onChange={isi('alt_text_umum')} />
                </Field>
                <Field label="Keterangan untuk foto baru" error={errors.keterangan_umum}>
                    <input className="input" type="text" maxLength={500} value={data.keterangan_umum} onChange={isi('keterangan_umum')} />
                </Field>
                <Field label="Kredit foto" error={errors.kredit}>
                    <input className="input" type="text" maxLength={150} value={data.kredit} onChange={isi('kredit')} />
                </Field>
                <Field label="Status" error={errors.status}>
                    <select className="input" value={data.status} onChange={isi('status')}>
                        <option value="terbit">Terbit (tampil di situs)</option>
                        <option value="draf">Draf</option>
                    </select>
                </Field>
                <label className="check">
                    <input type="checkbox" checked={data.tampil_beranda} onChange={(e) => setData('tampil_beranda', e.target.checked)} />
                    {' '}Tampilkan di beranda
                </label>
                <Field label={`Foto${albumAktif ? '' : ' *'} (JPG/PNG ≤ 5 MB per foto, boleh pilih beberapa)`} error={errors.foto} lebar="1 / -1">
                    <input className="input" type="file" accept=".jpg,.jpeg,.png" multiple onChange={pilihFoto} />
                    {fotoDitolak.length > 0 && (
                        <ul className="field-error" role="alert" style={{ margin: '4px 0 0', paddingLeft: 18, color: 'var(--danger, #b42318)', fontSize: 13 }}>
                            {fotoDitolak.map((p) => <li key={p}>{p}</li>)}
                        </ul>
                    )}
                </Field>
            </div>
            <div className="form-actions">
                <Link className="btn btn-outline" href={`${url.dasar}?tab=galeri`}>{albumAktif ? 'Selesai / Kembali' : 'Batal'}</Link>
                <button className="btn" type="submit" disabled={processing}>{processing ? 'Mengunggah…' : albumAktif ? 'Simpan & unggah' : 'Buat album'}</button>
            </div>
        </form>
    );
}

const NON_FORM_ERRORS = new Set(['hapus', 'aksi', 'catatan']);
const GALERI_ERROR_FIELDS = new Set(['nama', 'alt_text_umum', 'foto', 'kredit']);

function deteksiModeErrorKegiatan(errors) {
    const kunci = Object.keys(errors ?? {}).filter((k) => !NON_FORM_ERRORS.has(k));
    if (kunci.length === 0) return null;
    if (kunci.some((k) => GALERI_ERROR_FIELDS.has(k))) return 'galeri';
    return 'keg';
}

export default function KegiatanAdmin({
    kpi = {}, kegiatan = [], peserta = [], album = [], daftarKegiatan = [], daftarDosen = [], hak = {},
    filterStatus = null, editKeg = null, riwayat = [], pesertaKeg = null, albumAktif = null, fotoAlbum = [],
    modeTambah = null, kategoriPilihan = {}, sasaranPilihan = {}, maksFoto = 20, tabAwal = 'keg', tahunSekarang = new Date().getFullYear(), url = {},
}) {
    const { errors } = usePage().props;
    const [cariKeg, setCariKeg] = useState('');
    const [halamanKeg, setHalamanKeg] = useState(1);
    const [pilihKegPeserta, setPilihKegPeserta] = useState(pesertaKeg ? String(pesertaKeg) : '');
    const modeCrud = editKeg ? 'keg' : albumAktif ? 'galeri' : modeTambah ?? deteksiModeErrorKegiatan(errors);

    const kegiatanTampil = useMemo(() => {
        const q = cariKeg.trim().toLowerCase();
        return q ? kegiatan.filter((k) => `${k.judul ?? ''} ${k.pembuat ?? ''}`.toLowerCase().includes(q)) : kegiatan;
    }, [cariKeg, kegiatan]);

    useEffect(() => {
        setHalamanKeg(1);
    }, [cariKeg, filterStatus, kegiatan.length]);

    const perHalaman = 15;
    const totalKeg = kegiatanTampil.length;
    const terakhirKeg = Math.max(1, Math.ceil(totalKeg / perHalaman));
    const halKegAktif = Math.min(halamanKeg, terakhirKeg);
    const offsetKeg = (halKegAktif - 1) * perHalaman;
    const kegiatanBaris = kegiatanTampil.slice(offsetKeg, offsetKeg + perHalaman);
    const paginasiKeg = {
        total: totalKeg,
        halaman: halKegAktif,
        terakhir: terakhirKeg,
        dari: totalKeg > 0 ? offsetKeg + 1 : 0,
        sampai: totalKeg > 0 ? Math.min(totalKeg, offsetKeg + perHalaman) : 0,
    };

    function saringPeserta(e) {
        e.preventDefault();
        const params = { tab: 'daftar', ...(pilihKegPeserta ? { peserta_kegiatan: pilihKegPeserta } : {}) };
        router.get(url.dasar, params, { preserveState: true, preserveScroll: true });
    }

    const tabs = [
        {
            kunci: 'keg',
            judul: 'Kegiatan',
            isi: (
                <section className="panel panel-flush">
                    <div className="table-toolbar">
                        <label className="field-grow"><span className="sr-only">Cari</span><input className="input" type="search" placeholder="Cari judul" value={cariKeg} onChange={(e) => setCariKeg(e.target.value)} /></label>
                        <nav className="chips" aria-label="Saring status">
                            <Link className="chip" href={`${url.dasar}?status=`} aria-current={!filterStatus ? 'true' : undefined}>Semua</Link>
                            {Object.entries(STATUS).map(([sk, sl]) => (
                                <Link key={sk} className="chip" href={`${url.dasar}?status=${sk}`} aria-current={filterStatus === sk ? 'true' : undefined}>{sl}</Link>
                            ))}
                        </nav>
                    </div>
                    <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                        <table className="data" id="keg-tabel" style={{ minWidth: 960 }}>
                            <thead><tr><th scope="col">Judul</th><th scope="col">Kategori</th><th scope="col">Waktu</th><th scope="col">Pembuat</th><th scope="col">Pendaftar</th><th scope="col">Foto</th><th scope="col">Status</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                            <tbody>
                                {kegiatanBaris.length > 0 ? kegiatanBaris.map((x) => (
                                    <tr key={x.id}>
                                        <td>
                                            {x.judul}
                                            {x.status === 'draf' && x.catatan_review && (
                                                <><br /><span style={{ fontSize: 12, color: 'var(--danger,#b42318)' }}><b>Catatan reviewer:</b> {x.catatan_review}</span></>
                                            )}
                                        </td>
                                        <td>{kategoriPilihan[x.kategori] ?? teksStatus(x.kategori)}</td>
                                        <td>{tanggalJam(x.mulai)}</td>
                                        <td>{x.pembuat}</td>
                                        <td>
                                            {x.peserta > 0
                                                ? <Link href={x.url_peserta}>{x.peserta}{x.kuota ? ` / ${x.kuota}` : ''}</Link>
                                                : <>0{x.kuota ? ` / ${x.kuota}` : ''}</>}
                                        </td>
                                        <td>{x.foto}</td>
                                        <td><Badge nilai={x.status} /></td>
                                        <td><Link href={x.url_edit} style={{ fontWeight: 700 }}>{x.status === 'review' && hak.review ? 'Tinjau' : 'Buka'}</Link></td>
                                    </tr>
                                )) : (
                                    <Kosong
                                        kolom={8}
                                        kecil
                                        ikon="kalender"
                                        judul={filterStatus ? `Tidak ada kegiatan berstatus ${STATUS[filterStatus]}` : 'Belum ada kegiatan'}
                                        pesan={hak.tulis ? 'Buat kegiatan melalui tombol "+ Tambah Kegiatan" di atas.' : 'Kegiatan yang diajukan editor akan muncul di sini.'}
                                    />
                                )}
                            </tbody>
                        </table>
                    </div>
                    <Pager paginasi={paginasiKeg} satuan="kegiatan" keHalaman={setHalamanKeg} />
                </section>
            ),
        },
        {
            kunci: 'daftar',
            judul: 'Pendaftar',
            isi: (
                <section className="panel panel-flush">
                    <form className="table-toolbar" onSubmit={saringPeserta}>
                        <label className="field-grow"><span className="sr-only">Kegiatan</span>
                            <select className="input" value={pilihKegPeserta} onChange={(e) => setPilihKegPeserta(e.target.value)}>
                                <option value="">Semua kegiatan</option>
                                {daftarKegiatan.map((o) => <option key={o.id} value={o.id}>{o.judul}</option>)}
                            </select>
                        </label>
                        <button className="btn btn-outline" type="submit">Tampilkan</button>
                        {url.ekspor_peserta && <a className="btn btn-outline" href={url.ekspor_peserta}>Unduh CSV</a>}
                    </form>
                    <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                        <table className="data" style={{ minWidth: 980 }}>
                            <thead><tr><th scope="col">Kode</th><th scope="col">Nama</th><th scope="col">NIM / instansi</th><th scope="col">Email</th><th scope="col">Kegiatan</th><th scope="col">Waktu daftar</th><th scope="col">Status</th><th scope="col">Hadir</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                            <tbody>
                                {peserta.length > 0 ? peserta.map((p) => (
                                    <tr key={p.id}>
                                        <td>{p.kode_pendaftaran}</td><td>{p.nama}</td><td>{p.nim_instansi ?? '–'}</td><td>{p.email}</td><td>{p.kegiatan}</td>
                                        <td>{tanggalJam(p.waktu_daftar)}</td><td><Badge nilai={p.status} /></td>
                                        <td>{p.hadir ? 'Ya' : '–'}{p.nomor_sertifikat && <><br /><span className="muted" style={{ fontSize: 12 }}>{p.nomor_sertifikat}</span></>}</td>
                                        <td>
                                            {hak.tulis && p.status !== 'batal' && (
                                                <button
                                                    className="link"
                                                    type="button"
                                                    style={{ background: 'none', border: 0, color: 'var(--link,#1d4ed8)', fontWeight: 700, cursor: 'pointer' }}
                                                    onClick={() => router.post(p.url_ubah, { aksi: p.hadir ? 'tidak_hadir' : 'hadir' }, { preserveScroll: true })}
                                                >
                                                    {p.hadir ? 'Tandai tidak hadir' : 'Tandai hadir'}
                                                </button>
                                            )}
                                        </td>
                                    </tr>
                                )) : <Kosong kolom={9} kecil ikon="orang" judul="Belum ada pendaftar" pesan="Pendaftar dari formulir di halaman kegiatan publik akan muncul di sini." />}
                            </tbody>
                        </table>
                    </div>
                    <div className="table-foot"><span>{peserta.length} pendaftar</span></div>
                </section>
            ),
        },
        {
            kunci: 'galeri',
            judul: 'Galeri',
            isi: (
                <section className="panel panel-flush">
                    <div className="table-toolbar">
                        <span className="muted field-grow" style={{ fontSize: 13 }}>Kelola album dan dokumentasi foto kegiatan</span>
                        <Link className="btn btn-sm" href={url.tambah_album}>+ Buat Album</Link>
                    </div>
                    <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                        <table className="data" style={{ minWidth: 820 }}>
                            <thead><tr><th scope="col">Album</th><th scope="col">Kegiatan</th><th scope="col">Foto</th><th scope="col">Pengunggah</th><th scope="col">Status</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                            <tbody>
                                {album.length > 0 ? album.map((a) => (
                                    <tr key={a.id} aria-current={albumAktif?.id === a.id ? 'true' : undefined} style={albumAktif?.id === a.id ? { background: 'var(--surface-2,#f6f7f9)' } : undefined}>
                                        <td>{a.nama}</td><td>{a.kegiatan ?? '–'}</td><td>{a.jumlah_foto}</td><td>{a.pengunggah}</td><td><Badge nilai={a.status} /></td>
                                        <td><span className="nowrap">
                                            <Link href={a.url_kelola} style={{ fontWeight: 700 }}>Kelola foto</Link>
                                            {' · '}
                                            <TombolHapus href={a.url_hapus} konfirmasi={`Hapus album "${a.nama}" beserta ${a.jumlah_foto} foto?`} />
                                        </span></td>
                                    </tr>
                                )) : <Kosong kolom={6} kecil ikon="inbox" judul="Belum ada album" pesan='Buat album dan unggah foto melalui tombol "+ Buat Album" di atas.' />}
                            </tbody>
                        </table>
                    </div>
                </section>
            ),
        },
    ];

    return (
        <LayoutAdmin
            judul="Kegiatan"
            subjudul={modeCrud === 'galeri' ? (albumAktif ? `Kelola album “${albumAktif.nama}”` : 'Buat album galeri baru') : modeCrud === 'keg' ? (editKeg ? `Kelola kegiatan: ${editKeg.judul}` : 'Tambah kegiatan baru') : 'Alur: Draf → Review → Terbit. Hanya kegiatan Terbit yang tampil di situs.'}
            aksi={
                modeCrud ? (
                    <Link className="btn btn-outline" href={modeCrud === 'galeri' ? `${url.dasar}?tab=galeri` : url.dasar}>
                        ← Kembali ke {modeCrud === 'galeri' ? 'Daftar Galeri' : 'Daftar Kegiatan'}
                    </Link>
                ) : (hak.tulis ? (
                    <Link className="btn" href={url.tambah_kegiatan}>+ Tambah Kegiatan</Link>
                ) : null)
            }
        >
            {modeCrud === 'keg' ? (
                <>
                    {editKeg && <PanelAlurKegiatan key={`alur-${editKeg.id}`} editKeg={editKeg} riwayat={riwayat} hak={hak} />}
                    {(hak.tulis || editKeg) && (
                        <FormKegiatan key={editKeg?.id ?? 'baru'} editKeg={editKeg} hak={hak} daftarDosen={daftarDosen} kategoriPilihan={kategoriPilihan} sasaranPilihan={sasaranPilihan} url={url} />
                    )}
                </>
            ) : modeCrud === 'galeri' ? (
                <>
                    {albumAktif && (
                        <section className="panel stack" id="album-foto">
                            <h2 style={{ margin: 0 }}>Foto di album “{albumAktif.nama}” ({fotoAlbum.length})</h2>
                            <div className="grid-auto-sm">
                                {fotoAlbum.length > 0 ? fotoAlbum.map((f) => <KartuFoto key={f.id} f={f} />) : <p className="muted">Album ini belum berisi foto.</p>}
                            </div>
                        </section>
                    )}
                    <FormGaleri key={albumAktif?.id ?? 'baru'} albumAktif={albumAktif} daftarKegiatan={daftarKegiatan} maksFoto={maksFoto} url={url} />
                </>
            ) : (
                <>
                    <div className="grid-auto-sm">
                        <div className="kpi"><span className="l">Kegiatan {tahunSekarang}</span><span className="n">{kpi.tahun_ini}</span></div>
                        <div className="kpi"><span className="l">Akan datang</span><span className="n">{kpi.mendatang}</span></div>
                        <div className="kpi"><span className="l">Menunggu review</span><span className="n">{kpi.review}</span></div>
                        <div className="kpi"><span className="l">Pendaftar</span><span className="n">{kpi.peserta}</span></div>
                        <div className="kpi"><span className="l">Foto galeri</span><span className="n">{kpi.foto}</span></div>
                    </div>
                    <Tabs id="keg" label="Bagian kegiatan" tabs={tabs} awal={tabAwal} />
                </>
            )}
        </LayoutAdmin>
    );
}
