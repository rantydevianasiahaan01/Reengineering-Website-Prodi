// REQ-FU-144..148 · Halaman Kontak + formulir Kirim Pesan dengan validasi, perlindungan anti-spam, dan konfirmasi terkirim.
import { Link, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import DialogSukses from '../../Components/DialogSukses';
import Field from '../../Components/Field';
import PageHero from '../../Components/PageHero';
import LayoutPublik from '../../Layouts/LayoutPublik';

const KOSONG = { nama: '', email: '', subjek: '', pesan: '', verifikasi: '', website: '' };
const POLA_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function periksa(d) {
    const e = {};
    if (!d.nama.trim()) {
        e.nama = 'Nama wajib diisi.';
    }
    if (!d.email.trim()) {
        e.email = 'Email wajib diisi.';
    } else if (!POLA_EMAIL.test(d.email.trim())) {
        e.email = 'Format email tidak valid. Contoh: nama@email.com';
    }
    if (!d.subjek.trim()) {
        e.subjek = 'Subjek wajib diisi.';
    }
    if (!d.pesan.trim()) {
        e.pesan = 'Isi pesan wajib diisi.';
    } else if (d.pesan.trim().length < 20) {
        e.pesan = 'Isi pesan minimal 20 karakter.';
    }
    if (!d.verifikasi.trim()) {
        e.verifikasi = 'Jawaban verifikasi wajib diisi.';
    } else if (!/^\d+$/.test(d.verifikasi.trim())) {
        e.verifikasi = 'Jawaban verifikasi harus berupa angka.';
    }
    return e;
}

function IkonGembok() {
    return (
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
            <rect x="4" y="10" width="16" height="11" rx="2" /><path d="M8 10V7a4 4 0 0 1 8 0v3" />
        </svg>
    );
}

export default function Kontak({ info = {}, verifikasiSoal = '', urlKirim = '/kontak' }) {
    const { url = {}, flash = {} } = usePage().props;
    const form = useForm(KOSONG);
    const [galatLokal, setGalatLokal] = useState({});
    const [suksesBuka, setSuksesBuka] = useState(false);
    const [terkirim, setTerkirim] = useState(flash?.kontak_ok ?? null);

    useEffect(() => {
        if (flash?.kontak_ok) {
            setTerkirim(flash.kontak_ok);
            setSuksesBuka(true);
        }
    }, [flash?.kontak_ok]);

    const e = { ...form.errors, ...galatLokal };
    const adaError = Object.keys(e).length > 0;

    function ubah(k, nilai) {
        form.setData(k, nilai);
        if (galatLokal[k]) {
            setGalatLokal(({ [k]: _, ...sisa }) => sisa);
        }
        if (form.errors[k]) {
            form.clearErrors(k);
        }
    }

    function kirim(ev) {
        ev.preventDefault();
        const err = periksa(form.data);
        setGalatLokal(err);
        if (Object.keys(err).length > 0) {
            if (err.verifikasi) {
                form.setData('verifikasi', '');
            }
            document.getElementById(`k-${Object.keys(err)[0]}`)?.focus();
            return;
        }
        form.post(urlKirim, {
            preserveScroll: true,
            onSuccess: () => {
                setGalatLokal({});
                form.reset();
            },
            onError: () => {
                form.setData('verifikasi', '');
            },
        });
    }

    const kelas = (k) => `input${e[k] ? ' is-invalid' : ''}`;
    const aria = (k) => ({ id: `k-${k}`, 'aria-invalid': Boolean(e[k]) || undefined, 'aria-describedby': e[k] ? `err-${k}` : undefined });

    return (
        <LayoutPublik judul="Kontak" deskripsi="Hubungi Program Studi S1 Informatika Institut Teknologi Del">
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
                        {terkirim && !adaError && (
                            <div className="alert alert-ok ktk-alert" role="status">
                                <b>Pesan terkirim.</b>
                                <span>
                                    Terima kasih, {terkirim.nama}. Pesan Anda mengenai &ldquo;{terkirim.subjek}&rdquo; telah diterima dan akan ditindaklanjuti ke {terkirim.email}.
                                </span>
                            </div>
                        )}

                        <div className="row-between">
                            <h2 className="brt-h2-kecil" style={{ margin: 0 }}>Kirim Pesan</h2>
                            <span className="muted" style={{ fontSize: 13 }}>Kolom bertanda * wajib diisi</span>
                        </div>

                        {/* Honeypot anti-spam: disembunyikan dari pengguna manusia */}
                        <div style={{ position: 'absolute', left: '-9999px', width: 1, height: 1, overflow: 'hidden' }} aria-hidden="true">
                            <label htmlFor="k-website">Website</label>
                            <input
                                id="k-website"
                                type="text"
                                name="website"
                                tabIndex={-1}
                                autoComplete="off"
                                value={form.data.website}
                                onChange={(x) => form.setData('website', x.target.value)}
                            />
                        </div>

                        <div className="form-grid ktk-grid">
                            <Field label="Nama lengkap *" error={e.nama && <span id="err-nama">{e.nama}</span>}>
                                <input
                                    className={kelas('nama')}
                                    {...aria('nama')}
                                    type="text"
                                    name="nama"
                                    value={form.data.nama}
                                    placeholder="Nama lengkap Anda"
                                    maxLength={150}
                                    autoComplete="name"
                                    required
                                    onChange={(x) => ubah('nama', x.target.value)}
                                />
                            </Field>
                            <Field label="Email *" error={e.email && <span id="err-email">{e.email}</span>}>
                                <input
                                    className={kelas('email')}
                                    {...aria('email')}
                                    type="email"
                                    name="email"
                                    value={form.data.email}
                                    placeholder="nama@email.com"
                                    maxLength={190}
                                    autoComplete="email"
                                    required
                                    onChange={(x) => ubah('email', x.target.value)}
                                />
                            </Field>
                            <Field label="Subjek *" lebar="1 / -1" error={e.subjek && <span id="err-subjek">{e.subjek}</span>}>
                                <input
                                    className={kelas('subjek')}
                                    {...aria('subjek')}
                                    type="text"
                                    name="subjek"
                                    value={form.data.subjek}
                                    placeholder="Subjek pesan"
                                    maxLength={200}
                                    required
                                    onChange={(x) => ubah('subjek', x.target.value)}
                                />
                            </Field>
                            <Field label="Isi pesan *" lebar="1 / -1" error={e.pesan && <span id="err-pesan">{e.pesan}</span>}>
                                <textarea
                                    className={kelas('pesan')}
                                    {...aria('pesan')}
                                    name="pesan"
                                    rows={5}
                                    value={form.data.pesan}
                                    placeholder="Tulis pesan Anda (minimal 20 karakter)"
                                    minLength={20}
                                    maxLength={5000}
                                    required
                                    onChange={(x) => ubah('pesan', x.target.value)}
                                />
                            </Field>
                            <Field label={`Verifikasi anti-spam: ${verifikasiSoal} *`} error={e.verifikasi && <span id="err-verifikasi">{e.verifikasi}</span>}>
                                <input
                                    className={kelas('verifikasi')}
                                    {...aria('verifikasi')}
                                    type="text"
                                    inputMode="numeric"
                                    name="verifikasi"
                                    value={form.data.verifikasi}
                                    placeholder="Jawaban"
                                    maxLength={3}
                                    autoComplete="off"
                                    required
                                    onChange={(x) => ubah('verifikasi', x.target.value)}
                                />
                            </Field>
                        </div>

                        <p className="muted ktk-catatan">
                            <IkonGembok />
                            Dilindungi verifikasi anti-spam dan pembatasan 3 pesan per jam untuk setiap alamat IP.
                        </p>

                        <div className="row">
                            <button className="btn btn-solid" type="submit" disabled={form.processing}>
                                {form.processing ? 'Mengirim…' : 'Kirim pesan'}
                            </button>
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

            <DialogSukses buka={suksesBuka} judul="Pesan terkirim" onTutup={() => setSuksesBuka(false)}>
                {terkirim && (
                    <p style={{ margin: 0 }}>
                        Terima kasih, <strong>{terkirim.nama}</strong>. Pesan Anda dengan subjek{' '}
                        <strong>{terkirim.subjek}</strong> telah kami terima dan akan ditanggapi melalui email{' '}
                        <strong>{terkirim.email}</strong>.
                    </p>
                )}
            </DialogSukses>
        </LayoutPublik>
    );
}
