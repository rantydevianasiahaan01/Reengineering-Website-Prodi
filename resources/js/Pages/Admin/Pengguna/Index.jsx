// OIDC Langkah E · Pengguna & Hak Akses (khusus Super Admin).
// Menambah admin = akun LOKAL (email + kata sandi sementara). Mencabut = menonaktifkan, bisa diaktifkan lagi.
// Akun dosen (lokal maupun SDI) tidak dikelola di sini.
import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import DialogKonfirmasi from '../../../Components/DialogKonfirmasi';
import Field from '../../../Components/Field';
import Kosong from '../../../Components/Kosong';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';

function tanggal(t) {
    return t ? new Date(t).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }) : 'Belum pernah';
}

function TombolStatus({ akun }) {
    const [buka, setBuka] = useState(false);
    const [proses, setProses] = useState(false);
    const cabut = akun.aktif;

    function kirim() {
        setProses(true);
        router.post(`/admin/pengguna/${akun.id}/status`, { aktif: cabut ? 0 : 1 }, {
            preserveScroll: true, onFinish: () => { setProses(false); setBuka(false); },
        });
    }

    return (
        <>
            <button type="button" className={cabut ? 'link-danger' : 'link-btn'} onClick={() => setBuka(true)} disabled={proses}>
                {cabut ? 'Cabut akses' : 'Aktifkan lagi'}<span className="sr-only"> {akun.nama}</span>
            </button>
            <DialogKonfirmasi
                buka={buka}
                judul={cabut ? `Cabut akses admin ${akun.nama}?` : `Aktifkan lagi akses admin ${akun.nama}?`}
                pesan={cabut ? 'Akun dinonaktifkan (tidak dihapus) dan langsung keluar dari panel admin. Bisa diaktifkan lagi.' : 'Akun bisa masuk lagi dengan kata sandi lamanya.'}
                teksYa={proses ? 'Memproses…' : cabut ? 'Ya, cabut' : 'Ya, aktifkan'}
                gaya={cabut ? 'bahaya' : 'biasa'}
                onYa={proses ? undefined : kirim}
                onBatal={() => !proses && setBuka(false)}
            />
        </>
    );
}

export default function PenggunaIndex({ daftar = [], akunBaru = null, url = {} }) {
    const form = useForm({ nama: '', email: '' });
    const { data, setData, errors, processing } = form;
    const [modeForm, setModeForm] = useState(false);

    function batal() {
        form.reset();
        form.clearErrors();
        setModeForm(false);
    }

    function kirim(e) {
        e.preventDefault();
        form.post(url.simpan, { preserveScroll: true, onSuccess: batal });
    }

    return (
        <LayoutAdmin
            judul="Pengguna & Hak Akses"
            subjudul={modeForm ? 'Tambah akun admin prodi baru' : 'Kelola akun admin prodi. Hanya super admin yang dapat menambah atau mencabut admin.'}
            aksi={
                modeForm ? (
                    <button className="btn btn-outline" type="button" onClick={batal}>← Kembali ke Daftar Pengguna</button>
                ) : (
                    <button className="btn" type="button" onClick={() => { form.reset(); form.clearErrors(); setModeForm(true); }}>+ Tambah Admin</button>
                )
            }
        >
            {modeForm ? (
                <form className="panel stack" onSubmit={kirim} noValidate>
                    <h2 style={{ margin: 0 }}>Tambah Admin</h2>
                    <p className="muted" style={{ margin: 0, fontSize: 14 }}>Admin masuk dengan email &amp; kata sandi (bukan lewat SDI). Kata sandi sementara dibuat otomatis.</p>
                    <div className="form-grid">
                        <Field label="Nama lengkap *" error={errors.nama}><input className="input" value={data.nama} onChange={(e) => setData('nama', e.target.value)} maxLength={150} /></Field>
                        <Field label="Email *" error={errors.email}><input className="input" type="email" value={data.email} onChange={(e) => setData('email', e.target.value)} placeholder="[nama]@del.ac.id" maxLength={255} /></Field>
                    </div>
                    <div className="form-actions">
                        <button className="btn btn-outline" type="button" onClick={batal}>Batal</button>
                        <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : 'Tambah admin'}</button>
                    </div>
                </form>
            ) : (
                <>
                    {akunBaru && (
                        <section className="panel stack" role="status" style={{ borderColor: 'var(--ok)' }}>
                            <h2 style={{ margin: 0 }}>Akun admin dibuat</h2>
                            <p style={{ margin: 0 }}>Email: <strong>{akunBaru.email}</strong> · Kata sandi sementara: <strong className="mono">{akunBaru.sandi}</strong></p>
                            <p className="muted" style={{ margin: 0, fontSize: 13 }}>Catat dan sampaikan secara langsung sekarang. Kata sandi ini tidak ditampilkan lagi setelah halaman dimuat ulang.</p>
                        </section>
                    )}

                    <section className="panel panel-flush">
                        <div className="table-wrap" style={{ border: 'none' }}><table className="data" style={{ minWidth: 680 }}>
                            <caption className="sr-only">Daftar akun admin</caption>
                            <thead><tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Peran</th><th scope="col">Status</th><th scope="col">Login terakhir</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                            <tbody>
                                {daftar.length > 0 ? daftar.map((a) => (
                                    <tr key={a.id}>
                                        <td><strong>{a.nama}</strong>{a.saya && <span className="muted"> (Anda)</span>}</td>
                                        <td>{a.email}</td>
                                        <td>{a.peran_label}</td>
                                        <td>{a.aktif ? <span className="badge badge-ok">Aktif</span> : <span className="badge badge-outline">Dicabut</span>}</td>
                                        <td>{tanggal(a.terakhir_login)}</td>
                                        <td>{a.peran === 'admin' && !a.saya ? <TombolStatus akun={a} /> : <span className="muted" style={{ fontSize: 13 }}>—</span>}</td>
                                    </tr>
                                )) : <Kosong judul="Belum ada akun admin" pesan='Tambahkan admin melalui tombol "+ Tambah Admin" di atas.' kecil kolom={6} />}
                            </tbody>
                        </table></div>
                    </section>
                </>
            )}
        </LayoutAdmin>
    );
}
