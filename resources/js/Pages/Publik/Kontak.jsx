// Kontak + formulir Kirim Pesan (Figma: "Publik / Kontak" dan "Kontak · Validasi Gagal", desktop & mobile,
// + "Overlay / Dialog · ✓ Pesan terkirim").
// Info kontak dari tabel pengaturan_situs (PublikInformasiController::kontak()); baris yang kosong di database
// tidak ditampilkan. Formulir divalidasi di browser dengan pesan persis seperti di Figma.
// Catatan: database belum punya tabel / jenis pengajuan untuk pesan Kontak, jadi pesan belum disimpan.
// TODO (backend - Niko/Edwin): tentukan tempat simpan pesan Kontak, buat POST /kontak, lalu ganti bagian "TODO kirim"
// dengan router.post() dan tampilkan kembali <DialogSukses> "Pesan terkirim" (desain Figma) saat berhasil.
import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Field from '../../Components/Field';
import PageHero from '../../Components/PageHero';
import LayoutPublik from '../../Layouts/LayoutPublik';

const KOSONG = { nama: '', email: '', subjek: '', pesan: '', verifikasi: '' };
const SOAL = 'berapa 3 + 4?'; // sesuai Figma
const JAWABAN = 7;
const PENGIRIMAN_AKTIF = false; // TODO backend: ubah ke true setelah POST /kontak + penyimpanan siap
const POLA_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function periksa(d) {
    const e = {};
    if (!d.nama.trim()) e.nama = 'Nama wajib diisi.';
    if (!d.email.trim()) e.email = 'Email wajib diisi.';
    else if (!POLA_EMAIL.test(d.email.trim())) e.email = 'Format email tidak valid. Contoh: nama@email.com';
    if (!d.subjek.trim()) e.subjek = 'Subjek wajib diisi.';
    if (!d.pesan.trim()) e.pesan = 'Isi pesan wajib diisi.';
    else if (d.pesan.trim().length < 20) e.pesan = 'Isi pesan minimal 20 karakter.';
    if (!d.verifikasi.trim()) e.verifikasi = 'Jawaban verifikasi wajib diisi.';
    else if (Number(d.verifikasi.trim()) !== JAWABAN) e.verifikasi = 'Jawaban verifikasi salah.';
    return e;
}

function IkonGembok() {
    return (
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            <rect x="4" y="10" width="16" height="11" rx="2" /><path d="M8 10V7a4 4 0 0 1 8 0v3" />
        </svg>
    );
}

export default function Kontak({ info = {} }) {
    const { url = {} } = usePage().props; // url.helpdesk, url.saran, url.pmb sudah dibagikan HandleInertiaRequests
    const [belumAktif, setBelumAktif] = useState(false);
    const [data, setDataState] = useState(KOSONG);
    const [e, setErrors] = useState({});
    const adaError = Object.keys(e).length > 0;

    // Antarmuka mirip useForm() supaya mudah diganti ke Inertia saat backend siap.
    const form = {
        data,
        processing: false,
        setData: (k, v) => {
            setDataState((d) => ({ ...d, [k]: v }));
            if (e[k]) setErrors(({ [k]: _, ...sisa }) => sisa);
        },
    };

    function kirim(ev) {
        ev.preventDefault();
        const err = periksa(data);
        setErrors(err);
        if (Object.keys(err).length > 0) {
            setDataState((d) => ({ ...d, verifikasi: err.verifikasi ? '' : d.verifikasi }));
            document.getElementById(`k-${Object.keys(err)[0]}`)?.focus();
            return;
        }
        // TODO kirim: router.post('/kontak', data, ...) setelah tim backend menyiapkan penyimpanan pesan.
        // Sampai saat itu pesan TIDAK disimpan, jadi pengunjung diberi tahu jujur dan diarahkan ke kanal lain.
        setBelumAktif(true);
    }

    const kelas = (k) => `input${e[k] ? ' is-invalid' : ''}`;
    const aria = (k) => ({ id: `k-${k}`, 'aria-invalid': Boolean(e[k]) || undefined, 'aria-describedby': e[k] ? `err-${k}` : undefined });

    return (
        <LayoutPublik judul="Kontak" deskripsi="Hubungi Program Studi S1 Informatika Institut Teknologi Del">
            {/* TODO: simpan foto latar di public/assets/img/hero/kontak.jpg (ekspor dari Figma) */}
            <PageHero
                judul="Kontak"
                lead="Hubungi Program Studi S1 Informatika. Pesan Anda akan dibalas melalui email dalam 2 hari kerja."
                foto="/assets/img/hero/kontak.jpg"
            />

            <div className="container section stack brt-wadah">
                <div className="split ktk-split">
                    <form id="form-kontak" className="panel stack ktk-form" onSubmit={kirim} noValidate>
                        {adaError && (
                            <div className="alert alert-error ktk-alert" role="alert">
                                <b>Pesan belum terkirim.</b>
                                <span>Perbaiki isian bertanda merah di bawah, lalu kirim ulang.</span>
                            </div>
                        )}
                        <div className="row-between">
                            <h2 className="brt-h2-kecil" style={{ margin: 0 }}>Kirim Pesan</h2>
                            <span className="muted" style={{ fontSize: 13 }}>Kolom bertanda * wajib diisi</span>
                        </div>

                        <div className="form-grid ktk-grid">
                            <Field label="Nama lengkap *" error={e.nama && <span id="err-nama">{e.nama}</span>}>
                                <input className={kelas('nama')} {...aria('nama')} type="text" name="nama" value={form.data.nama} placeholder="[Nama]"
                                    maxLength={150} autoComplete="name" required onChange={(x) => form.setData('nama', x.target.value)} />
                            </Field>
                            <Field label="Email *" error={e.email && <span id="err-email">{e.email}</span>}>
                                <input className={kelas('email')} {...aria('email')} type="email" name="email" value={form.data.email} placeholder="nama@email.com"
                                    maxLength={190} autoComplete="email" required onChange={(x) => form.setData('email', x.target.value)} />
                            </Field>
                            <Field label="Subjek *" lebar="1 / -1" error={e.subjek && <span id="err-subjek">{e.subjek}</span>}>
                                <input className={kelas('subjek')} {...aria('subjek')} type="text" name="subjek" value={form.data.subjek} placeholder="[Subjek pesan]"
                                    maxLength={200} required onChange={(x) => form.setData('subjek', x.target.value)} />
                            </Field>
                            <Field label="Isi pesan *" lebar="1 / -1" error={e.pesan && <span id="err-pesan">{e.pesan}</span>}>
                                <textarea className={kelas('pesan')} {...aria('pesan')} name="pesan" rows={5} value={form.data.pesan} placeholder="[Tulis pesan Anda]"
                                    minLength={20} maxLength={5000} required onChange={(x) => form.setData('pesan', x.target.value)} />
                            </Field>
                            <Field label={`Verifikasi anti-spam: ${SOAL} *`} error={e.verifikasi && <span id="err-verifikasi">{e.verifikasi}</span>}>
                                <input className={kelas('verifikasi')} {...aria('verifikasi')} type="text" inputMode="numeric" name="verifikasi" value={form.data.verifikasi}
                                    placeholder="Jawaban" maxLength={3} autoComplete="off" required onChange={(x) => form.setData('verifikasi', x.target.value)} />
                            </Field>
                        </div>

                        {/* Catatan Figma ini baru benar setelah backend memasang throttle:3,60 pada POST /kontak. */}
                        {PENGIRIMAN_AKTIF && (
                            <p className="muted ktk-catatan"><IkonGembok />Dilindungi verifikasi anti-spam dan pembatasan 3 pesan per jam untuk setiap alamat IP.</p>
                        )}
                        {belumAktif && (
                            <div className="alert alert-info ktk-alert" role="status">
                                <b>Pengiriman pesan lewat formulir ini belum aktif.</b>
                                <span>
                                    Pesan Anda belum terkirim. Untuk sementara hubungi kami
                                    {info.email ? <> melalui <a href={`mailto:${info.email}`}>{info.email}</a> atau</> : null}
                                    {' '}melalui <Link href={url.helpdesk}>Helpdesk akademik</Link>.
                                </span>
                            </div>
                        )}
                        <div className="row">
                            <button className="btn btn-solid" type="submit" disabled={form.processing}>{form.processing ? 'Mengirim…' : 'Kirim pesan'}</button>
                        </div>
                    </form>

                    <aside className="stack ktk-aside" aria-label="Informasi kontak">
                        <div className="card stack" style={{ gap: 10 }}>
                            <h2 className="ktk-h-kartu">Informasi Kontak</h2>
                            <dl className="kv ktk-kv">
                                {info.alamat && <><dt>Alamat</dt><dd>{info.alamat}</dd></>}
                                {info.email && <><dt>Email</dt><dd><a href={`mailto:${info.email}`}>{info.email}</a></dd></>}
                                {info.telepon && <><dt>Telepon</dt><dd><a href={`tel:${info.telepon.replace(/[^+\d]/g, '')}`}>{info.telepon}</a></dd></>}
                                {info.jam_layanan && <><dt>Jam layanan</dt><dd>{info.jam_layanan}</dd></>}
                            </dl>
                            {!info.alamat && !info.email && !info.telepon && !info.jam_layanan && (
                                <span className="muted" style={{ fontSize: 14 }}>Informasi kontak belum diatur di Pengaturan Situs.</span>
                            )}
                        </div>
                        {/* Placeholder [Peta lokasi kampus] sesuai Figma. TODO: ganti dengan <iframe> Google Maps bila sudah ada URL embed. */}
                        <span className="ph ktk-peta" aria-hidden="true" />
                        <div className="card stack ktk-tautan" style={{ gap: 8 }}>
                            <strong>Kebutuhan khusus?</strong>
                            <Link href={url.helpdesk}>Helpdesk akademik →</Link>
                            <Link href={url.saran}>Saran &amp; pengaduan →</Link>
                            <Link href={url.pmb ?? '/pmb'}>Informasi PMB →</Link>
                        </div>
                    </aside>
                </div>
            </div>

        </LayoutPublik>
    );
}
