import { Link, useForm, usePage } from '@inertiajs/react';
import { gayaHeroFoto } from '../../Components/PageHero';
import LayoutPublik from '../../Layouts/LayoutPublik';

export default function SurveiPengguna({
    jenisInstansi = {},
    aspek = {},
    urlKirim = '/alumni/survei-pengguna',
    urlAlumni = '/alumni',
}) {
    const { flash = {}, errors: pageErrors = {} } = usePage().props;
    const semuaError = Object.values(pageErrors);
    const aspekEntri = Object.entries(aspek);

    const form = useForm({
        nama_instansi: '',
        jenis_instansi: '',
        nama_penilai: '',
        jabatan_penilai: '',
        email_penilai: '',
        nama_alumni: '',
        nilai: Object.fromEntries(aspekEntri.map(([k]) => [k, '4'])),
        saran: '',
    });

    function kirim(e) {
        e.preventDefault();
        form.post(urlKirim, { preserveScroll: true });
    }

    return (
        <LayoutPublik judul="Survei Pengguna Lulusan" deskripsi="Penilaian kepuasan pengguna lulusan Program Studi S1 Informatika">
            <section className="page-hero ph-foto" style={gayaHeroFoto('alumni')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">Beranda</Link> / <Link href={urlAlumni}>Alumni</Link> / Survei Pengguna</div>
                    <h1>Survei Pengguna Lulusan</h1>
                    <p className="lead">Evaluasi kinerja lulusan S1 Informatika oleh instansi atau perusahaan mitra.</p>
                </div>
            </section>
            <div className="container" style={{ paddingTop: 40, paddingBottom: 56, maxWidth: 820 }}>
                {flash?.ok && <div className="alert alert-ok" role="status" style={{ marginBottom: 16 }}>{flash.ok}</div>}
                {semuaError.length > 0 && (
                    <div className="alert alert-error" role="alert" style={{ marginBottom: 16 }}>
                        {semuaError.map((err, i) => <div key={i}>{err}</div>)}
                    </div>
                )}
                <form className="card stack" onSubmit={kirim} noValidate>
                    <fieldset className="group">
                        <legend>Identitas Pengguna &amp; Lulusan</legend>
                        <div className="form-grid">
                            <label className="field">Nama instansi / perusahaan *
                                <input className="input" type="text" name="nama_instansi" value={form.data.nama_instansi} onChange={(e) => form.setData('nama_instansi', e.target.value)} required />
                            </label>
                            <label className="field">Jenis instansi *
                                <select className="input" name="jenis_instansi" value={form.data.jenis_instansi} onChange={(e) => form.setData('jenis_instansi', e.target.value)} required>
                                    <option value="">Pilih jenis instansi</option>
                                    {Object.entries(jenisInstansi).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                                </select>
                            </label>
                            <label className="field">Nama penilai *
                                <input className="input" type="text" name="nama_penilai" value={form.data.nama_penilai} onChange={(e) => form.setData('nama_penilai', e.target.value)} required />
                            </label>
                            <label className="field">Jabatan penilai
                                <input className="input" type="text" name="jabatan_penilai" value={form.data.jabatan_penilai} onChange={(e) => form.setData('jabatan_penilai', e.target.value)} />
                            </label>
                            <label className="field">Email penilai *
                                <input className="input" type="email" name="email_penilai" value={form.data.email_penilai} onChange={(e) => form.setData('email_penilai', e.target.value)} required />
                            </label>
                            <label className="field">Nama lulusan yang dinilai *
                                <input className="input" type="text" name="nama_alumni" value={form.data.nama_alumni} onChange={(e) => form.setData('nama_alumni', e.target.value)} required />
                            </label>
                        </div>
                    </fieldset>
                    <fieldset className="group">
                        <legend>Penilaian Kompetensi Lulusan (Skala 1 = Kurang, 4 = Sangat Baik)</legend>
                        <div className="stack">
                            {aspekEntri.map(([k, label]) => (
                                <label key={k} className="field">{label} *
                                    <select className="input" name={`nilai[${k}]`} value={form.data.nilai[k] ?? '4'} onChange={(e) => form.setData('nilai', { ...form.data.nilai, [k]: e.target.value })}>
                                        <option value="4">4 — Sangat baik</option>
                                        <option value="3">3 — Baik</option>
                                        <option value="2">2 — Cukup</option>
                                        <option value="1">1 — Kurang</option>
                                    </select>
                                </label>
                            ))}
                        </div>
                    </fieldset>
                    <label className="field">Saran dan masukan untuk Program Studi
                        <textarea className="input" name="saran" rows={3} value={form.data.saran} onChange={(e) => form.setData('saran', e.target.value)} />
                    </label>
                    <div><button className="btn btn-solid" type="submit" disabled={form.processing}>{form.processing ? 'Mengirim…' : 'Kirim Penilaian'}</button></div>
                </form>
            </div>
        </LayoutPublik>
    );
}
