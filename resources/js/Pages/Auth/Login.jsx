// Halaman Login Admin (padanan auth/login.blade.php) + tombol login dosen lewat SDI (OIDC).
// Figma: "Admin / Login", "· Sandi Salah", "· Akun Terkunci" — pesan gagal tampil DI DALAM kartu login,
// isian yang bermasalah diberi garis merah (.is-invalid). Pesan berasal dari LoginController (errors.email / errors.password).
import { Link, useForm, usePage } from '@inertiajs/react';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { useI18n } from '../../lib/i18n';

// Pesan dari LoginController::store() yang berupa kegagalan masuk (bukan validasi kolom).
function jenisGagal(pesan) {
    if (!pesan) return null;
    if (pesan.startsWith('Terlalu banyak percobaan')) return 'terkunci';
    if (pesan.startsWith('Email atau kata sandi salah')) return 'salah';
    if (pesan.startsWith('Akun Anda tidak aktif')) return 'nonaktif';
    if (pesan.startsWith('Akun ini belum memiliki akses')) return 'akses';
    return null;   // selain itu = pesan validasi kolom email (wajib diisi / format)
}

export default function Login({ next = '', urlLoginStore }) {
    const { url, flash } = usePage().props;
    const { t } = useI18n();
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
        ingat: false,
        next: next ?? '',
    });

    const JUDUL = {
        terkunci: t('Akun dikunci sementara.', 'Account temporarily locked.'),
        salah: t('Email atau kata sandi salah.', 'Incorrect email or password.'),
        nonaktif: t('Akun tidak aktif.', 'Inactive account.'),
        akses: t('Akun belum punya akses panel admin.', 'Account does not have admin panel access.'),
    };

    const gagal = jenisGagal(errors.email);
    const errEmail = gagal ? null : errors.email;
    const errPass = errors.password;

    function kirim(e) {
        e.preventDefault();
        post(urlLoginStore, { onFinish: () => setData('password', '') });
    }

    return (
        <LayoutPublik judul={t('Login Admin', 'Admin Login')} pesan={false}>
            <section className="section">
                <div className="container" style={{ display: 'flex', justifyContent: 'center' }}>
                    <div className="card login-card" style={{ width: '100%', maxWidth: 460 }}>
                        <div>
                            <h2>{t('Login Admin', 'Admin Login')}</h2>
                            <p className="muted" style={{ marginTop: 8 }}>{t('Gunakan akun email kampus Anda.', 'Use your campus email account.')}</p>
                        </div>
                        {flash?.ok && !gagal && <p className="alert alert-ok" role="status" style={{ margin: 0 }}>{flash.ok}</p>}
                        {flash?.oidc_galat && (
                            <p className="alert alert-error" role="alert" style={{ margin: 0 }}>{flash.oidc_galat}</p>
                        )}
                        {gagal && (
                            <div id="login-err" className="alert alert-error" role="alert" style={{ margin: 0, display: 'flex', flexDirection: 'column', gap: 2 }}>
                                <b>{JUDUL[gagal]}</b>
                                <span>
                                    {gagal === 'salah' && t('Periksa kembali lalu coba lagi.', 'Please check and try again.')}
                                    {gagal === 'terkunci' && `${errors.email} ${t('Atau atur ulang kata sandi melalui helpdesk prodi.', 'Or reset your password via the program helpdesk.')}`}
                                    {(gagal === 'akses' || gagal === 'nonaktif') && errors.email}
                                </span>
                            </div>
                        )}
                        <form className="stack" onSubmit={kirim} noValidate>
                            <label className="field">{t('Email kampus', 'Campus email')}
                                <input className={`input${errEmail ? ' is-invalid' : ''}`} type="email" name="email" value={data.email}
                                    onChange={(e) => setData('email', e.target.value)} placeholder="[nama]@del.ac.id" autoComplete="username" autoFocus required
                                    aria-invalid={errEmail ? true : undefined} aria-describedby={errEmail ? 'login-email-err' : gagal ? 'login-err' : undefined} />
                                {errEmail && <span id="login-email-err" className="field-error frm-error">{errEmail}</span>}
                            </label>
                            <label className="field">{t('Kata sandi', 'Password')}
                                <input className={`input${errPass || gagal === 'salah' ? ' is-invalid' : ''}`} type="password" name="password" value={data.password}
                                    onChange={(e) => setData('password', e.target.value)} autoComplete="current-password" required
                                    aria-invalid={errPass || gagal === 'salah' ? true : undefined} aria-describedby={errPass ? 'login-pass-err' : undefined} />
                                {errPass && <span id="login-pass-err" className="field-error frm-error">{errPass}</span>}
                            </label>
                            <div className="row-between" style={{ alignItems: 'center' }}>
                                <label className="check">
                                    <input type="checkbox" name="ingat" checked={data.ingat} onChange={(e) => setData('ingat', e.target.checked)} /> {t('Ingat saya', 'Remember me')}
                                </label>
                                <Link href={url.helpdesk}>{t('Lupa kata sandi?', 'Forgot password?')}</Link>
                            </div>
                            <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? t('Memproses…', 'Signing in…') : t('Masuk', 'Sign In')}</button>
                        </form>
                        {/* OIDC · login DOSEN lewat SDI. <a> biasa (bukan <Link>) karena tujuannya domain lain. */}
                        {url.login_oidc && (
                            <div className="stack login-oidc" style={{ gap: 8 }}>
                                <p className="muted" style={{ margin: 0, textAlign: 'center', fontSize: 14 }}>{t('atau', 'or')}</p>
                                <a className="btn btn-outline" href={url.login_oidc}>{t('Masuk sebagai Dosen (Akun SDI)', 'Sign in as Lecturer (SDI Account)')}</a>
                                <p className="muted" style={{ margin: 0, fontSize: 13 }}>{t('Khusus dosen Informatika, memakai akun SDI IT Del.', 'For Informatics lecturers, using your IT Del SDI account.')}</p>
                            </div>
                        )}
                        <p className="muted" style={{ fontSize: 14 }}>{t('Belum punya akun? Hubungi', 'Don’t have an account? Contact')} <Link href={url.helpdesk}>{t('helpdesk prodi', 'program helpdesk')}</Link>.</p>
                    </div>
                </div>
            </section>
        </LayoutPublik>
    );
}
