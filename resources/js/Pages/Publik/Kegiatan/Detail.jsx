// PB-20/21/22 · Detail kegiatan + pendaftaran online (padanan public/kegiatan-detail.blade.php).
import { Link, useForm, usePage } from '@inertiajs/react';
import { gayaHeroFoto } from '../../../Components/PageHero';
import Kosong from '../../../Components/Kosong';
import { useEffect, useState } from 'react';
import DialogSukses from '../../../Components/DialogSukses';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { gabung, jam, potong, tanggalPanjang, teksStatus } from '../../../lib/format';
import { useI18n } from '../../../lib/i18n';

export default function KegiatanDetail({ kegiatan, fotoKegiatan = [], urlDaftar, urlSemua = '/kegiatan', urlSertifikat = '/kegiatan/sertifikat' }) {
    const { flash, errors: pageErrors } = usePage().props;
    const { t } = useI18n();
    const daftar = flash?.pendaftaran;
    // Figma: "Overlay / Dialog · ✓ Pendaftaran berhasil". Kode pendaftaran juga tetap ditampilkan di kartu Pendaftaran.
    const [dialog, setDialog] = useState(false);
    useEffect(() => { if (daftar) setDialog(true); }, [daftar]);
    const form = useForm({
        nama: '',
        email: '',
        nim_instansi: '',
        hp: '',
        setuju: false,
    });
    const semuaError = Object.values(pageErrors ?? {});

    function kirim(e) {
        e.preventDefault();
        form.post(urlDaftar, { preserveScroll: true });
    }

    const deskripsiBersih = String(kegiatan.deskripsi ?? '').replace(/<[^>]*>/g, '');

    return (
        <LayoutPublik judul={kegiatan.judul} deskripsi={potong(deskripsiBersih || t('Detail kegiatan Program Studi S1 Informatika', 'Event details of the Informatics Study Program'), 155)}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('kegiatan')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / <Link href={urlSemua}>{t('Kegiatan', 'Events')}</Link> / {t('Detail', 'Detail')}</div>
                    <span className="eyebrow">{kegiatan.kategori_label}</span>
                    <h1>{kegiatan.judul}</h1>
                    <p className="lead">{gabung([tanggalPanjang(kegiatan.mulai), kegiatan.lokasi_tautan, kegiatan.kuota ? `${kegiatan.kuota} ${t('peserta', 'participants')}` : null])}</p>
                    <div className="row" style={{ marginTop: 20 }}>
                        {kegiatan.bisa_daftar && !daftar && <a className="btn btn-gold" href="#daftar">{t('Daftar kegiatan', 'Register')}</a>}
                        {kegiatan.e_sertifikat && <Link className="btn btn-ghost-light" href={urlSertifikat}>{t('Unduh E-Sertifikat', 'Download E-Certificate')}</Link>}
                        <Link className="btn btn-ghost-light" href={urlSemua}>{t('Semua kegiatan', 'All events')}</Link>
                    </div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section className="keg-split">
                    <div className="stack">
                        {kegiatan.poster && (
                            <img src={`/storage/${kegiatan.poster}`} alt={`Poster ${kegiatan.judul}`} style={{ width: '100%', maxHeight: 420, objectFit: 'contain', borderRadius: 8 }} />
                        )}
                        <h2 style={{ fontSize: 30 }}>Tentang Kegiatan</h2>
                        {kegiatan.deskripsi ? (
                            kegiatan.deskripsi.split(/\r?\n\s*\r?\n/).map((p, i) => <p key={i} style={{ fontSize: 17, lineHeight: 1.7 }}>{p}</p>)
                        ) : <Kosong judul="Deskripsi belum diisi" ikon="dokumen" kecil />}
                    </div>
                    <aside className="card" style={{ gap: 14 }}>
                        <h2 style={{ fontSize: 20 }}>Informasi</h2>
                        <dl className="kv" style={{ fontSize: 15 }}>
                            <dt>Tanggal</dt><dd>{tanggalPanjang(kegiatan.mulai)}</dd>
                            <dt>Waktu</dt><dd>{jam(kegiatan.mulai)}{kegiatan.selesai ? `–${jam(kegiatan.selesai)}` : ''} WIB</dd>
                            {kegiatan.mode && <><dt>Mode</dt><dd>{teksStatus(kegiatan.mode)}</dd></>}
                            {kegiatan.lokasi_tautan && <><dt>Tempat</dt><dd>{kegiatan.lokasi_tautan}</dd></>}
                            {kegiatan.pembicara && <><dt>Pembicara</dt><dd>{kegiatan.pembicara}</dd></>}
                            {kegiatan.penyelenggara && <><dt>Penyelenggara</dt><dd>{kegiatan.penyelenggara}</dd></>}
                            {kegiatan.kuota && <><dt>Sisa kuota</dt><dd>{kegiatan.sisa_kuota} dari {kegiatan.kuota}</dd></>}
                            {kegiatan.e_sertifikat && <><dt>Sertifikat</dt><dd>E-sertifikat untuk peserta hadir</dd></>}
                        </dl>
                        {kegiatan.tautan_rekaman && (
                            <a href={kegiatan.tautan_rekaman} target="_blank" rel="noopener" style={{ fontWeight: 700 }}>
                                Tonton rekaman<span className="sr-only"> (tab baru)</span>
                            </a>
                        )}
                    </aside>
                </section>

                {/* PB-21 · Pendaftaran online */}
                <section id="daftar" className="card stack" style={{ maxWidth: 720 }} aria-labelledby="judul-daftar">
                    <h2 id="judul-daftar" style={{ fontSize: 24, margin: 0 }}>Pendaftaran</h2>
                    {daftar ? (
                        <div className="alert alert-ok" role="status" style={{ margin: 0 }}>
                            <b>Pendaftaran berhasil!</b> Terima kasih, {daftar.nama}.<br />
                            Kode pendaftaran Anda: <b style={{ fontSize: 20, letterSpacing: '0.5px' }}>{daftar.kode}</b><br />
                            <span style={{ fontSize: 14 }}>Simpan kode ini untuk konfirmasi kehadiran{kegiatan.e_sertifikat ? ' dan pengecekan e-sertifikat' : ''}.</span>
                        </div>
                    ) : kegiatan.bisa_daftar ? (
                        <>
                            {semuaError.length > 0 && (
                                <div className="alert alert-error" role="alert" style={{ margin: 0 }}>
                                    {semuaError.map((err, i) => <div key={i}>{err}</div>)}
                                </div>
                            )}
                            <form className="stack" onSubmit={kirim} noValidate>
                                <div className="form-grid">
                                    <label className="field">Nama lengkap *
                                        <input className="input" type="text" name="nama" value={form.data.nama} onChange={(e) => form.setData('nama', e.target.value)} maxLength={150} required autoComplete="name" aria-invalid={Boolean(form.errors.nama)} />
                                    </label>
                                    <label className="field">Email *
                                        <input className="input" type="email" name="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} maxLength={190} required autoComplete="email" aria-invalid={Boolean(form.errors.email)} />
                                    </label>
                                    <label className="field">NIM / instansi
                                        <input className="input" type="text" name="nim_instansi" value={form.data.nim_instansi} onChange={(e) => form.setData('nim_instansi', e.target.value)} maxLength={150} />
                                    </label>
                                    <label className="field">No. HP
                                        <input className="input" type="tel" name="hp" value={form.data.hp} onChange={(e) => form.setData('hp', e.target.value)} maxLength={24} autoComplete="tel" aria-invalid={Boolean(form.errors.hp)} />
                                    </label>
                                </div>
                                <label className="check">
                                    <input type="checkbox" name="setuju" checked={form.data.setuju} onChange={(e) => form.setData('setuju', e.target.checked)} required />
                                    {' '}Saya setuju data ini dipakai panitia untuk keperluan kegiatan. *
                                </label>
                                <div><button className="btn btn-solid" type="submit" disabled={form.processing}>{form.processing ? 'Mengirim…' : 'Kirim pendaftaran'}</button></div>
                            </form>
                        </>
                    ) : (
                        <p className="muted" style={{ margin: 0 }}>{kegiatan.alasan_tutup ?? 'Kegiatan ini tidak membuka pendaftaran online.'}</p>
                    )}
                </section>

                <section>
                    <h2 style={{ fontSize: 30, marginBottom: 18 }}>Dokumentasi</h2>
                    <div className="grid-3">
                        {fotoKegiatan.length > 0 ? fotoKegiatan.map((f, i) => (
                            <figure key={i} style={{ margin: 0 }}>
                                <img src={`/storage/${f.file}`} alt={f.alt_text} loading="lazy" style={{ width: '100%', aspectRatio: '4/3', objectFit: 'cover', borderRadius: 4 }} />
                                {f.keterangan && <figcaption className="muted" style={{ fontSize: 13, marginTop: 4 }}>{f.keterangan}</figcaption>}
                            </figure>
                        )) : <Kosong judul="Belum ada foto dokumentasi" ikon="inbox" kecil />}
                    </div>
                </section>
            </div>
            <DialogSukses buka={dialog} judul="Pendaftaran berhasil" teksSelesai="Lihat kode" onTutup={() => setDialog(false)}
                onSelesai={() => { setDialog(false); document.getElementById('daftar')?.scrollIntoView({ behavior: 'smooth' }); }}>
                {/* Teks Figma menyebut email konfirmasi; backend belum mengirim email, jadi tampilkan kode saja. */}
                Terima kasih{daftar?.nama ? `, ${daftar.nama}` : ''}. Kode pendaftaran Anda: <b>{daftar?.kode}</b>. Simpan kode ini untuk konfirmasi kehadiran.
            </DialogSukses>
        </LayoutPublik>
    );
}
