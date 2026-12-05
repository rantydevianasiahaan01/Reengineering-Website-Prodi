// Halaman isi Formulir Layanan (padanan public/formulir-isi.blade.php).
// Figma: "Publik / Formulir <nama>" + state "· Validasi Gagal" + "Overlay / Dialog · ✓ ...".
// Validasi sementara dilakukan di browser karena formulir ini belum punya endpoint backend.
// TODO (backend - Niko/Edwin): sediakan POST /formulir/{slug}, lalu ganti bagian "TODO kirim" di bawah
// dengan useForm().post(...) dan kirim error validasi dari server (bentuk sama: { name: 'pesan' }).
import { Link } from '@inertiajs/react';
import { useState } from 'react';
import DialogSukses from '../../../Components/DialogSukses';
import { gayaHeroFoto } from '../../../Components/PageHero';
import LayoutPublik from '../../../Layouts/LayoutPublik';

// Teks dialog sukses per jenis formulir (dari frame overlay Figma). Bisa ditimpa lewat f.sukses di config/formulir.php.
const SUKSES = [
    ['helpdesk', 'Tiket helpdesk dibuat', 'Nomor tiket Anda #[xxxx]. Balasan akan dikirim ke email Anda.'],
    ['saran', 'Terima kasih atas masukan Anda', 'Saran/pengaduan Anda telah diterima dan akan ditindaklanjuti oleh prodi.'],
    ['surat', 'Pengajuan surat diterima', 'Surat dapat diambil di sekretariat prodi dalam [x] hari kerja. Notifikasi dikirim ke email Anda.'],
    ['kerja', 'Pengajuan kerja sama terkirim', 'Tim prodi akan menghubungi narahubung Anda dalam [x] hari kerja.'],
    ['alumni', 'Selamat bergabung!', 'Anda terdaftar di jaringan alumni Informatika. Info kegiatan dan lowongan akan dikirim ke email Anda.'],
    ['kegiatan', 'Pendaftaran berhasil', 'Konfirmasi dan detail kegiatan telah dikirim ke email Anda.'],
    ['pmb', 'Terima kasih!', 'Data minat PMB Anda diterima. Tim PMB akan menghubungi Anda melalui WhatsApp.'],
];

const POLA_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function nilaiAwal(kolom) {
    return Object.fromEntries(kolom.map(([, name, tipe, , isi]) => [name, tipe === 'select' ? (isi?.[0] ?? '') : '']));
}

export default function FormulirIsi({ slug, f, semua = [], urlDaftar = '/formulir' }) {
    const [data, setData] = useState(() => nilaiAwal(f.kolom));
    const [errors, setErrors] = useState({});
    const [dialog, setDialog] = useState(false);
    const [judulSukses, teksSukses] = f.sukses ?? SUKSES.find(([kunci]) => slug.includes(kunci))?.slice(1) ?? ['Data terkirim', 'Terima kasih, data Anda sudah kami terima.'];

    function periksa() {
        const err = {};
        f.kolom.forEach(([, name, tipe, wajib]) => {
            const v = String(data[name] ?? '').trim();
            if (wajib && !v) err[name] = 'Kolom ini wajib diisi.';
            else if (tipe === 'email' && v && !POLA_EMAIL.test(v)) err[name] = 'Format email tidak valid. Contoh: nama@del.ac.id';
        });
        return err;
    }

    function kirim(e) {
        e.preventDefault();
        const err = periksa();
        setErrors(err);
        if (Object.keys(err).length > 0) {
            document.getElementById(`f-${Object.keys(err)[0]}`)?.focus();
            return;
        }
        // TODO kirim: router.post(`/formulir/${slug}`, data, { onSuccess: () => ... }) setelah backend siap.
        setDialog(true);
        setData(nilaiAwal(f.kolom));
    }

    function ubah(name, v) {
        setData((d) => ({ ...d, [name]: v }));
        if (errors[name]) setErrors(({ [name]: _, ...sisa }) => sisa);
    }

    const adaError = Object.keys(errors).length > 0;

    return (
        <LayoutPublik judul={f.judul} deskripsi={f.ringkas}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('formulir')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">Beranda</Link> / <Link href={urlDaftar}>Formulir Layanan</Link> / {f.judul}</div>
                    <h1>{f.judul}</h1>
                    <p className="lead">{f.ringkas}</p>
                </div>
            </section>
            <div className="container stack" style={{ gap: 32, paddingTop: 32, paddingBottom: 56 }}>
                <nav className="pill-nav" aria-label="Formulir lain">
                    {semua.map((lain) => (
                        <Link key={lain.slug} href={lain.url} aria-current={lain.slug === slug ? 'page' : undefined}>{lain.judul}</Link>
                    ))}
                </nav>
                <form className="card frm" onSubmit={kirim} noValidate>
                    <div className="frm-head"><h2>{f.judul_form}</h2><span className="muted">Kolom bertanda * wajib diisi</span></div>
                    {adaError && (
                        <div className="alert alert-error ktk-alert" role="alert">
                            <b>Data belum tersimpan.</b>
                            <span>Lengkapi kolom bertanda merah, lalu simpan ulang.</span>
                        </div>
                    )}
                    <p className="muted frm-desc">{f.deskripsi}</p>
                    <div className="frm-grid">
                        {f.kolom.map(([label, name, tipe, wajib, isi]) => {
                            const err = errors[name];
                            const umum = {
                                id: `f-${name}`,
                                className: `input${err ? ' is-invalid' : ''}`,
                                name,
                                value: data[name] ?? '',
                                required: wajib,
                                'aria-invalid': err ? true : undefined,
                                'aria-describedby': err ? `e-${name}` : undefined,
                                onChange: (e) => ubah(name, e.target.value),
                            };
                            return (
                                <label key={name} className={`field ${tipe === 'textarea' ? 'frm-full' : ''}`}>
                                    {label}{wajib ? ' *' : ''}
                                    {tipe === 'select' ? (
                                        <select {...umum}>
                                            {isi.map((opsi) => <option key={opsi}>{opsi}</option>)}
                                        </select>
                                    ) : tipe === 'textarea' ? (
                                        <textarea {...umum} rows={5} placeholder={isi} />
                                    ) : (
                                        <input {...umum} type={tipe} placeholder={isi} />
                                    )}
                                    {err && <span id={`e-${name}`} className="field-error frm-error" role="alert">{err}</span>}
                                </label>
                            );
                        })}
                    </div>
                    <div><button className="btn btn-solid" type="submit">{f.tombol}</button></div>
                </form>
                <div><Link className="btn btn-outline" href={urlDaftar}>← Semua formulir</Link></div>
            </div>

            <DialogSukses buka={dialog} judul={judulSukses} onTutup={() => setDialog(false)}>{teksSukses}</DialogSukses>
        </LayoutPublik>
    );
}
