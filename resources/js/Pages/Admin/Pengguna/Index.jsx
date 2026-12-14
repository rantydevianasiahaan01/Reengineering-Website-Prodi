// OIDC Langkah E + REQ-FU-9..13 · Pengguna & Hak Akses (khusus Super Admin).
import { router, useForm } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import DialogKonfirmasi from '../../../Components/DialogKonfirmasi';
import Field from '../../../Components/Field';
import Kosong from '../../../Components/Kosong';
import Pager from '../../../Components/Pager';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';

const PER_HALAMAN = 15;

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
                judul={cabut ? `Cabut akses ${akun.nama}?` : `Aktifkan lagi akses ${akun.nama}?`}
                pesan={cabut ? 'Akun dinonaktifkan (tidak dihapus) dan langsung keluar dari panel admin. Bisa diaktifkan lagi.' : 'Akun bisa masuk lagi dengan kata sandi yang tersimpan.'}
                teksYa={proses ? 'Memproses…' : cabut ? 'Ya, cabut' : 'Ya, aktifkan'}
                gaya={cabut ? 'bahaya' : 'biasa'}
                onYa={proses ? undefined : kirim}
                onBatal={() => !proses && setBuka(false)}
            />
        </>
    );
}

function TombolResetSandi({ akun }) {
    const [buka, setBuka] = useState(false);
    const [proses, setProses] = useState(false);

    function kirim() {
        setProses(true);
        router.post(`/admin/pengguna/${akun.id}/reset-sandi`, {}, {
            preserveScroll: true, onFinish: () => { setProses(false); setBuka(false); },
        });
    }

    return (
        <>
            <button type="button" className="link-btn" onClick={() => setBuka(true)} disabled={proses}>
                Reset sandi<span className="sr-only"> {akun.nama}</span>
            </button>
            <DialogKonfirmasi
                buka={buka}
                judul={`Reset kata sandi ${akun.nama}?`}
                pesan="Sistem akan membuat kata sandi acak baru. Kata sandi lama tidak lagi berlaku."
                teksYa={proses ? 'Mereset…' : 'Ya, reset sandi'}
                gaya="biasa"
                onYa={proses ? undefined : kirim}
                onBatal={() => !proses && setBuka(false)}
            />
        </>
    );
}

export default function PenggunaIndex({ daftar = [], peranPilihan = { admin: 'Admin Prodi', editor: 'Editor' }, akunBaru = null, url = {} }) {
    const form = useForm({ nama: '', email: '', peran: 'admin' });
    const editForm = useForm({ nama: '', peran: 'admin' });
    const [modeTambah, setModeTambah] = useState(false);
    const [editAkun, setEditAkun] = useState(null);
    const [cari, setCari] = useState('');
    const [halaman, setHalaman] = useState(1);

    const tampil = useMemo(() => {
        const q = cari.trim().toLowerCase();
        return q ? daftar.filter((a) => `${a.nama} ${a.email} ${a.peran_label}`.toLowerCase().includes(q)) : daftar;
    }, [cari, daftar]);

    useEffect(() => {
        setHalaman(1);
    }, [cari, daftar.length]);

    const total = tampil.length;
    const terakhir = Math.max(1, Math.ceil(total / PER_HALAMAN));
    const halAktif = Math.min(halaman, terakhir);
    const offset = (halAktif - 1) * PER_HALAMAN;
    const baris = tampil.slice(offset, offset + PER_HALAMAN);
    const paginasi = {
        total,
        halaman: halAktif,
        terakhir,
        dari: total > 0 ? offset + 1 : 0,
        sampai: total > 0 ? Math.min(total, offset + PER_HALAMAN) : 0,
    };

    function batalTambah() {
        form.reset();
        form.clearErrors();
        setModeTambah(false);
    }

    function mulaiEdit(a) {
        setModeTambah(false);
        setEditAkun(a);
        editForm.setData({ nama: a.nama, peran: a.peran });
        editForm.clearErrors();
    }

    function kirimTambah(e) {
        e.preventDefault();
        form.post(url.simpan, { preserveScroll: true, onSuccess: batalTambah });
    }

    function kirimEdit(e) {
        e.preventDefault();
        if (!editAkun) return;
        editForm.post(`/admin/pengguna/${editAkun.id}`, {
            preserveScroll: true,
            onSuccess: () => setEditAkun(null),
        });
    }

    const modeForm = modeTambah || Boolean(editAkun);

    return (
        <LayoutAdmin
            judul="Pengguna & Hak Akses"
            subjudul={modeTambah ? 'Tambah akun internal baru' : editAkun ? `Ubah akun ${editAkun.email}` : 'Kelola akun Admin Prodi dan Editor. Hanya Super Admin yang dapat menambah, mengubah peran, mereset sandi, atau mencabut akses.'}
            aksi={
                modeForm ? (
                    <button className="btn btn-outline" type="button" onClick={() => { batalTambah(); setEditAkun(null); }}>← Kembali ke Daftar Pengguna</button>
                ) : (
                    <button className="btn" type="button" onClick={() => { form.reset(); form.clearErrors(); setModeTambah(true); }}>+ Tambah Pengguna</button>
                )
            }
        >
            {modeTambah ? (
                <form className="panel stack" onSubmit={kirimTambah} noValidate>
                    <h2 style={{ margin: 0 }}>Tambah Pengguna Internal</h2>
                    <p className="muted" style={{ margin: 0, fontSize: 14 }}>Pengguna internal masuk dengan email &amp; kata sandi lokal. Kata sandi sementara dibuat otomatis.</p>
                    <div className="form-grid">
                        <Field label="Nama lengkap *" error={form.errors.nama}><input className="input" value={form.data.nama} onChange={(e) => form.setData('nama', e.target.value)} maxLength={150} /></Field>
                        <Field label="Email *" error={form.errors.email}><input className="input" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} placeholder="[nama]@del.ac.id" maxLength={255} /></Field>
                        <Field label="Peran *" error={form.errors.peran}>
                            <select className="input" value={form.data.peran} onChange={(e) => form.setData('peran', e.target.value)}>
                                {Object.entries(peranPilihan).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                            </select>
                        </Field>
                    </div>
                    <div className="form-actions">
                        <button className="btn btn-outline" type="button" onClick={batalTambah}>Batal</button>
                        <button className="btn btn-solid" type="submit" disabled={form.processing}>{form.processing ? 'Menyimpan…' : 'Simpan pengguna'}</button>
                    </div>
                </form>
            ) : editAkun ? (
                <form className="panel stack" onSubmit={kirimEdit} noValidate>
                    <h2 style={{ margin: 0 }}>Ubah Pengguna &amp; Peran</h2>
                    <p className="muted" style={{ margin: 0, fontSize: 14 }}>Email akun: <strong>{editAkun.email}</strong></p>
                    <div className="form-grid">
                        <Field label="Nama lengkap *" error={editForm.errors.nama}><input className="input" value={editForm.data.nama} onChange={(e) => editForm.setData('nama', e.target.value)} maxLength={150} /></Field>
                        <Field label="Peran *" error={editForm.errors.peran}>
                            <select className="input" value={editForm.data.peran} onChange={(e) => editForm.setData('peran', e.target.value)}>
                                {Object.entries(peranPilihan).map(([k, l]) => <option key={k} value={k}>{l}</option>)}
                            </select>
                        </Field>
                    </div>
                    <div className="form-actions">
                        <button className="btn btn-outline" type="button" onClick={() => setEditAkun(null)}>Batal</button>
                        <button className="btn btn-solid" type="submit" disabled={editForm.processing}>{editForm.processing ? 'Menyimpan…' : 'Simpan perubahan'}</button>
                    </div>
                </form>
            ) : (
                <>
                    {akunBaru && (
                        <section className="panel stack" role="status" style={{ borderColor: 'var(--ok)' }}>
                            <h2 style={{ margin: 0 }}>{akunBaru.judul ?? 'Akun dibuat'}</h2>
                            <p style={{ margin: 0 }}>Email: <strong>{akunBaru.email}</strong> · Kata sandi sementara: <strong className="mono">{akunBaru.sandi}</strong></p>
                            <p className="muted" style={{ margin: 0, fontSize: 13 }}>Catat dan sampaikan secara langsung sekarang. Kata sandi ini tidak ditampilkan lagi setelah halaman dimuat ulang.</p>
                        </section>
                    )}

                    <section className="panel panel-flush">
                        <div className="table-toolbar">
                            <label className="field-grow">
                                <span className="sr-only">Cari pengguna</span>
                                <input className="input" type="search" placeholder="Cari nama, email, atau peran..." value={cari} onChange={(e) => setCari(e.target.value)} />
                            </label>
                        </div>
                        <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}><table className="data" style={{ minWidth: 760 }}>
                            <caption className="sr-only">Daftar akun internal</caption>
                            <thead><tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">Peran</th><th scope="col">Status</th><th scope="col">Login terakhir</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                            <tbody>
                                {baris.length > 0 ? baris.map((a) => (
                                    <tr key={a.id}>
                                        <td><strong>{a.nama}</strong>{a.saya && <span className="muted"> (Anda)</span>}</td>
                                        <td>{a.email}</td>
                                        <td>{a.peran_label}</td>
                                        <td>{a.aktif ? <span className="badge badge-ok">Aktif</span> : <span className="badge badge-outline">Dicabut</span>}</td>
                                        <td>{tanggal(a.terakhir_login)}</td>
                                        <td>
                                            {a.peran !== 'super_admin' && !a.saya ? (
                                                <span className="nowrap">
                                                    <button type="button" className="link-btn" onClick={() => mulaiEdit(a)}>Edit</button>
                                                    {' · '}
                                                    <TombolResetSandi akun={a} />
                                                    {' · '}
                                                    <TombolStatus akun={a} />
                                                </span>
                                            ) : <span className="muted" style={{ fontSize: 13 }}>—</span>}
                                        </td>
                                    </tr>
                                )) : <Kosong judul="Belum ada akun" pesan='Tambahkan pengguna melalui tombol "+ Tambah Pengguna" di atas.' kecil kolom={6} />}
                            </tbody>
                        </table></div>
                        <Pager paginasi={paginasi} satuan="pengguna" keHalaman={setHalaman} />
                    </section>
                </>
            )}
        </LayoutAdmin>
    );
}
