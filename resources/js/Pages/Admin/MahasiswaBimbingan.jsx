// Daftar mahasiswa bimbingan untuk peran Dosen (hanya baca, tanpa ubah/hapus — REQ-FU-69..72).
import { router } from '@inertiajs/react';
import { useState } from 'react';
import Badge from '../../Components/Badge';
import Kosong from '../../Components/Kosong';
import LayoutAdmin from '../../Layouts/LayoutAdmin';

export default function MahasiswaBimbingan({ dosen = null, mahasiswa = [], filter = {}, urlDasar = '/admin/mahasiswa-bimbingan' }) {
    const [q, setQ] = useState(filter.q ?? '');

    function cari(e) {
        e.preventDefault();
        router.get(urlDasar, q.trim() ? { q: q.trim() } : {}, { preserveState: true, preserveScroll: true });
    }

    return (
        <LayoutAdmin
            judul="Mahasiswa Bimbingan"
            subjudul={dosen ? `Dosen wali: ${dosen.nama_lengkap}` : 'Daftar mahasiswa bimbingan akademik'}
        >
            {!dosen ? (
                <section className="panel">
                    <Kosong
                        ikon="orang"
                        judul="Akun Anda belum terhubung ke data dosen"
                        pesan="Hubungi Admin Prodi untuk menautkan akun ini ke data dosen."
                    />
                </section>
            ) : (
                <section className="panel panel-flush">
                    <form className="table-toolbar" role="search" onSubmit={cari}>
                        <label className="field-grow">
                            <span className="sr-only">Cari mahasiswa bimbingan</span>
                            <input
                                className="input"
                                type="search"
                                placeholder="Cari nama atau NIM mahasiswa"
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                            />
                        </label>
                        <button className="btn btn-sm" type="submit">Cari</button>
                        {filter.q && (
                            <button
                                className="btn btn-outline btn-sm"
                                type="button"
                                onClick={() => {
                                    setQ('');
                                    router.get(urlDasar, {}, { preserveState: true });
                                }}
                            >
                                Reset
                            </button>
                        )}
                    </form>
                    <div className="table-wrap" style={{ border: 'none', borderRadius: 0 }}>
                        <table className="data" id="mhs-bimbingan" style={{ minWidth: 680 }}>
                            <thead>
                                <tr>
                                    <th scope="col">NIM</th>
                                    <th scope="col">Nama</th>
                                    <th scope="col">Angkatan</th>
                                    <th scope="col">Peminatan</th>
                                    <th scope="col">Semester</th>
                                    <th scope="col">IPK</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                {mahasiswa.length > 0 ? mahasiswa.map((m) => (
                                    <tr key={m.id}>
                                        <td className="mono">{m.nim}</td>
                                        <td><strong style={{ color: 'var(--ink)' }}>{m.nama}</strong></td>
                                        <td>{m.angkatan}</td>
                                        <td>{m.peminatan ?? '–'}</td>
                                        <td>{m.semester ?? '–'}</td>
                                        <td className="mono">{m.ipk !== null && m.ipk !== undefined ? Number(m.ipk).toFixed(2) : '–'}</td>
                                        <td><Badge nilai={m.status} /></td>
                                    </tr>
                                )) : (
                                    <Kosong
                                        kolom={7}
                                        kecil
                                        ikon={filter.q ? 'cari' : 'orang'}
                                        judul={filter.q ? 'Mahasiswa bimbingan tidak ditemukan' : 'Belum ada mahasiswa bimbingan'}
                                        pesan={filter.q ? 'Coba kata kunci NIM atau nama lain.' : 'Belum ada mahasiswa yang ditetapkan dengan dosen wali ini.'}
                                    />
                                )}
                            </tbody>
                        </table>
                    </div>
                    <div className="table-foot"><span>{mahasiswa.length} mahasiswa bimbingan</span></div>
                </section>
            )}
        </LayoutAdmin>
    );
}
