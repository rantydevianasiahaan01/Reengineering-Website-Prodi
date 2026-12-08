// Halaman Login Admin (padanan auth/login.blade.php) + tombol login dosen lewat SDI (OIDC).
// Figma: "Admin / Login", "· Sandi Salah", "· Akun Terkunci" — pesan gagal tampil DI DALAM kartu login,
// isian yang bermasalah diberi garis merah (.is-invalid). Pesan berasal dari LoginController (errors.email / errors.password).
import { Link, useForm, usePage } from '@inertiajs/react';
import LayoutPublik from '../../Layouts/LayoutPublik';

// Pesan dari LoginController::store() yang berupa kegagalan masuk (bukan validasi kolom).
function jenisGagal(pesan) {
    if (!pesan) return null;
    if (pesan.startsWith('Terlalu banyak percobaan')) return 'terkunci';
    if (pesan.startsWith('Email atau kata sandi salah')) return 'salah';
    if (pesan.startsWith('Akun ini belum memiliki akses')) return 'akses';
    return null;   // selain itu = pesan validasi kolom email (wajib diisi / format)
}

const JUDUL = {
    terkunci: 'Akun dikunci sementara.',
    salah: 'Email atau kata sandi salah.',
    akses: 'Akun belum punya akses panel admin.',
};

export default function Login({ next = '', urlLoginStore }) {
    const { url, flash } = usePage().props;
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
        ingat: false,
        next: next ?? '',
    });

    const gagal = jenisGagal(errors.email);
    const errEmail = gagal ? null : errors.email;
    const errPass = errors.password;

    function kirim(e) {
        e.preventDefault();
        post(urlLoginStore, { onFinish: () => setData('password', '') });
    }

    return (
        <LayoutPublik judul="Login Admin" pesan={false}>
            <section className="section">
                <div className="container login-split">
                    <div className="stack login-intro">
                        <span className="eyebrow">Panel admin prodi</span>
                        <h1>Masuk ke Panel Admin</h1>
                        <p className="lead">Kelola profil prodi, data dosen, mahasiswa, riset, kegiatan, alumni, dan berita dari satu tempat.</p>
                        <ul className="list-plain login-poin">
                            <li>✓ Data akreditasi selalu mutakhir</li>
                            <li>✓ Konten tampil otomatis di situs publik</li>
                            <li>✓ Hak akses sesuai peran</li>
                        </ul>
                    </div>
                    <div className="card login-card">
                        <div>
                            <h2>Login Admin</h2>
                            <p className="muted" style={{ marginTop: 8 }}>Gunakan akun email kampus Anda.</p>
                        </div>
                        {flash?.ok && !gagal && <p className="alert alert-ok" role="status" style={{ margin: 0 }}>{flash.ok}</p>}
                        {flash?.oidc_galat && (
                            <p className="alert alert-error" role="alert" style={{ margin: 0 }}>{flash.oidc_galat}</p>
                        )}
                        {gagal && (
                            <div id="login-err" className="alert alert-error" role="alert" style={{ margin: 0, display: 'flex', flexDirection: 'column', gap: 2 }}>
                                <b>{JUDUL[gagal]}</b>
                                <span>
                                    {gagal === 'salah' && 'Periksa kembali lalu coba lagi.'}
                                    {gagal === 'terkunci' && `${errors.email} Atau atur ulang kata sandi melalui helpdesk prodi.`}
                                    {gagal === 'akses' && errors.email}
                                </span>
                            </div>
                        )}
                        <form className="stack" onSubmit={kirim} noValidate>
                            <label className="field">Email kampus
                                <input className={`input${errEmail ? ' is-invalid' : ''}`} type="email" name="email" value={data.email}
                                    onChange={(e) => setData('email', e.target.value)} placeholder="[nama]@del.ac.id" autoComplete="username" autoFocus required
                                    aria-invalid={errEmail ? true : undefined} aria-describedby={errEmail ? 'login-email-err' : gagal ? 'login-err' : undefined} />
                                {errEmail && <span id="login-email-err" className="field-error frm-error">{errEmail}</span>}
                            </label>
                            <label className="field">Kata sandi
                                <input className={`input${errPass || gagal === 'salah' ? ' is-invalid' : ''}`} type="password" name="password" value={data.password}
                                    onChange={(e) => setData('password', e.target.value)} autoComplete="current-password" required
                                    aria-invalid={errPass || gagal === 'salah' ? true : undefined} aria-describedby={errPass ? 'login-pass-err' : undefined} />
                                {errPass && <span id="login-pass-err" className="field-error frm-error">{errPass}</span>}
                            </label>
                            <div className="row-between" style={{ alignItems: 'center' }}>
                                <label className="check">
                                    <input type="checkbox" name="ingat" checked={data.ingat} onChange={(e) => setData('ingat', e.target.checked)} /> Ingat saya
                                </label>
                                <Link href={url.helpdesk}>Lupa kata sandi?</Link>
                            </div>
                            <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? 'Memproses…' : 'Masuk'}</button>
                        </form>
                        {/* OIDC · login DOSEN lewat SDI. <a> biasa (bukan <Link>) karena tujuannya domain lain. */}
                        {url.login_oidc && (
                            <div className="stack login-oidc" style={{ gap: 8 }}>
                                <p className="muted" style={{ margin: 0, textAlign: 'center', fontSize: 14 }}>atau</p>
                                <a className="btn btn-outline" href={url.login_oidc}>Masuk sebagai Dosen (Akun SDI)</a>
                                <p className="muted" style={{ margin: 0, fontSize: 13 }}>Khusus dosen Informatika, memakai akun SDI IT Del.</p>
                            </div>
                        )}
                        <p className="muted" style={{ fontSize: 14 }}>Belum punya akun? Hubungi <Link href={url.helpdesk}>helpdesk prodi</Link>.</p>
                    </div>
                </div>
            </section>
        </LayoutPublik>
    );
}
