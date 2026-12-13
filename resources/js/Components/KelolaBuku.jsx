// PB-33 · Dosen mengelola buku miliknya (tambah, ubah, hapus) dari menu Profil Saya.
import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import Field from './Field';
import Kosong from './Kosong';
import TombolHapus from './TombolHapus';

const KOSONG = { id: '', judul: '', penerbit: '', tahun: '', isbn: '', tautan: '' };

export default function KelolaBuku({ buku = [], url }) {
    const form = useForm(KOSONG);
    const { data, setData, errors, processing } = form;
    const [bukaForm, setBukaForm] = useState(false);
    const isi = (k) => (e) => setData(k, e.target.value);
    const tampilForm = bukaForm || Object.keys(errors ?? {}).length > 0;

    function bukaTambah() {
        form.reset();
        form.clearErrors();
        setBukaForm(true);
    }

    function ubah(b) {
        form.clearErrors();
        setData({ id: b.id, judul: b.judul, penerbit: b.penerbit, tahun: String(b.tahun), isbn: b.isbn ?? '', tautan: b.tautan ?? '' });
        setBukaForm(true);
    }
    function batal() { form.reset(); form.clearErrors(); setBukaForm(false); }
    function kirim(e) {
        e.preventDefault();
        form.post(url, { preserveScroll: true, onSuccess: batal });
    }

    return (
        <section className="panel stack" id="buku" aria-labelledby="judul-buku">
            <div className="row-between">
                <div>
                    <h2 id="judul-buku" style={{ margin: 0 }}>Buku</h2>
                    <span className="muted" style={{ fontSize: 13 }}>Tampil di tab "Buku" pada profil publik Anda</span>
                </div>
                {tampilForm ? (
                    <button className="btn btn-outline btn-sm" type="button" onClick={batal}>← Kembali ke Daftar Buku</button>
                ) : (
                    <button className="btn btn-sm" type="button" onClick={bukaTambah}>+ Tambah Buku</button>
                )}
            </div>
            {tampilForm ? (
                <form id="form-buku" className="stack" onSubmit={kirim} noValidate>
                    <fieldset className="group"><legend>{data.id ? 'Ubah buku' : 'Tambah buku'}</legend><div className="form-grid">
                        <Field label="Judul buku *" error={errors.judul} lebar="1 / -1"><input className="input" value={data.judul} onChange={isi('judul')} maxLength={300} required aria-invalid={errors.judul ? true : undefined} /></Field>
                        <Field label="Penerbit *" error={errors.penerbit}><input className="input" value={data.penerbit} onChange={isi('penerbit')} maxLength={150} required aria-invalid={errors.penerbit ? true : undefined} /></Field>
                        <Field label="Tahun terbit *" error={errors.tahun}><input className="input" type="number" min="1900" max={new Date().getFullYear() + 1} value={data.tahun} onChange={isi('tahun')} required aria-invalid={errors.tahun ? true : undefined} /></Field>
                        <Field label="ISBN" error={errors.isbn}><input className="input mono" value={data.isbn} onChange={isi('isbn')} placeholder="978-602-..." maxLength={20} aria-invalid={errors.isbn ? true : undefined} /></Field>
                        <Field label="Tautan (opsional)" error={errors.tautan}><input className="input" type="url" value={data.tautan} onChange={isi('tautan')} placeholder="https://" maxLength={500} /></Field>
                    </div></fieldset>
                    <div className="form-actions">
                        <button className="btn btn-outline" type="button" onClick={batal}>{data.id ? 'Batal ubah' : 'Batal'}</button>
                        <button className="btn btn-solid" type="submit" disabled={processing}>{processing ? 'Menyimpan…' : data.id ? 'Simpan perubahan' : 'Tambah buku'}</button>
                    </div>
                </form>
            ) : (
                <div className="table-wrap"><table className="data" style={{ minWidth: 680 }}>
                    <caption className="sr-only">Daftar buku saya</caption>
                    <thead><tr><th scope="col">Judul</th><th scope="col">Penerbit</th><th scope="col">Tahun</th><th scope="col">ISBN</th><th scope="col"><span className="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        {buku.length > 0 ? buku.map((b) => (
                            <tr key={b.id}>
                                <td><strong>{b.judul}</strong></td><td>{b.penerbit}</td><td>{b.tahun}</td><td className="mono">{b.isbn || '–'}</td>
                                <td className="row" style={{ gap: 12, flexWrap: 'nowrap' }}>
                                    <button type="button" className="link-btn" onClick={() => ubah(b)}>Ubah<span className="sr-only"> {b.judul}</span></button>
                                    <TombolHapus href={`/admin/buku/${b.id}`} konfirmasi={`Hapus buku "${b.judul}"?`} />
                                </td>
                            </tr>
                        )) : <Kosong judul="Belum ada buku" pesan='Tambahkan buku yang pernah Anda tulis melalui tombol "+ Tambah Buku" di atas.' ikon="dokumen" kecil kolom={5} />}
                    </tbody>
                </table></div>
            )}
        </section>
    );
}
