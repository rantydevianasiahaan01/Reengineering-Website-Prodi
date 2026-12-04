// Halaman isi Formulir Layanan (padanan public/formulir-isi.blade.php).
import { Link } from '@inertiajs/react';
import HeroArt from '../../../Components/HeroArt';
import LayoutPublik from '../../../Layouts/LayoutPublik';

export default function FormulirIsi({ slug, f, semua = [], urlDaftar = '/formulir' }) {
    function kirimDemo(e) {
        e.preventDefault();
        window.alert('Prototipe: data belum disimpan. Hubungkan formulir ini ke backend/API.');
    }

    return (
        <LayoutPublik judul={f.judul} deskripsi={f.ringkas}>
            <section className="page-hero">
                <HeroArt art="alumni" />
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
                <form className="card frm" onSubmit={kirimDemo} noValidate>
                    <div className="frm-head"><h2>{f.judul_form}</h2><span className="muted">Kolom bertanda * wajib diisi</span></div>
                    <p className="muted frm-desc">{f.deskripsi}</p>
                    <div className="frm-grid">
                        {f.kolom.map(([label, name, tipe, wajib, isi]) => (
                            <label key={name} className={`field ${tipe === 'textarea' ? 'frm-full' : ''}`}>
                                {label}{wajib ? ' *' : ''}
                                {tipe === 'select' ? (
                                    <select className="input" name={name} required={wajib}>
                                        {isi.map((opsi) => <option key={opsi}>{opsi}</option>)}
                                    </select>
                                ) : tipe === 'textarea' ? (
                                    <textarea className="input" name={name} rows={5} placeholder={isi} required={wajib} />
                                ) : (
                                    <input className="input" type={tipe} name={name} placeholder={isi} required={wajib} />
                                )}
                            </label>
                        ))}
                    </div>
                    <div><button className="btn btn-solid" type="submit">{f.tombol}</button></div>
                </form>
                <div><Link className="btn btn-outline" href={urlDaftar}>← Semua formulir</Link></div>
            </div>
        </LayoutPublik>
    );
}
