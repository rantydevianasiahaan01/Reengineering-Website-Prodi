// Halaman Login Admin (padanan auth/login.blade.php).
import { Link, useForm, usePage } from '@inertiajs/react';
import LayoutPublik from '../../Layouts/LayoutPublik';

export default function Login({ next = '', urlLoginStore }) {
    const { url } = usePage().props;
    const { data, setData, post, processing } = useForm({
        email: '',
        password: '',
        ingat: false,
        next: next ?? '',
    });

    function kirim(e) {
        e.preventDefault();
        post(urlLoginStore);
    }

    return (
        <LayoutPublik judul="Login Admin">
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
                        <form className="stack" onSubmit={kirim} noValidate>
                            <label className="field">Email kampus
                                <input className="input" type="email" name="email" value={data.email} onChange={(e) => setData('email', e.target.value)} placeholder="[nama]@del.ac.id" autoComplete="username" autoFocus required />
                            </label>
                            <label className="field">Kata sandi
                                <input className="input" type="password" name="password" value={data.password} onChange={(e) => setData('password', e.target.value)} autoComplete="current-password" required />
                            </label>
                            <div className="row-between" style={{ alignItems: 'center' }}>
                                <label className="check">
                                    <input type="checkbox" name="ingat" checked={data.ingat} onChange={(e) => setData('ingat', e.target.checked)} /> Ingat saya
                                </label>
                                <Link href={url.helpdesk}>Lupa kata sandi?</Link>
                            </div>
                            <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? 'Memproses…' : 'Masuk'}</button>
                        </form>
                        <p className="muted" style={{ fontSize: 14 }}>Belum punya akun? Hubungi <Link href={url.helpdesk}>helpdesk prodi</Link>.</p>
                    </div>
                </div>
            </section>
        </LayoutPublik>
    );
}
