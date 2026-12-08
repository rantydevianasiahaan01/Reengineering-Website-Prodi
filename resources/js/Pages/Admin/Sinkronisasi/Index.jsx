// PB-31 · Pembaruan data SINTA & Scopus (Admin Prodi). Sumber SINTA: RuangAPI bila RUANGAPI_KEY diisi.
// Data diambil berdasarkan SINTA ID / Scopus ID yang tersimpan di Data Dosen. Bila gagal, data lama tetap dipakai.
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import Kosong from '../../../Components/Kosong';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import { angka, namaDosen, tanggalJam } from '../../../lib/format';

const GALAT = { id_tidak_valid: 'ID tidak valid', sumber_tidak_tersedia: 'Sumber tidak tersedia', lainnya: 'Lainnya' };

function StatusSumber({ log, pada }) {
    if (!log) return <span className="muted" style={{ fontSize: 12 }}>{pada ? `Diperbarui ${tanggalJam(pada)}` : 'Belum pernah'}</span>;
    return log.status === 'berhasil'
        ? <span className="badge badge-ok" title={tanggalJam(log.selesai_pada)}>Berhasil · {tanggalJam(log.selesai_pada)}</span>
        : <span className="badge badge-warn" title={log.pesan_error}>Gagal: {GALAT[log.jenis_galat] ?? 'Lainnya'}</span>;
}

export default function SinkronisasiIndex({ dosen = [], riwayat = [], scopusSiap = false, ruangapi = {}, url = {} }) {
    const scopusLewatRuangapi = !scopusSiap && ruangapi.siap;   // statistik Scopus ikut dari RuangAPI
    const [proses, setProses] = useState(null);   // kunci tombol yang sedang berjalan

    function jalankan(dosenId, sumber) {
        const kunci = `${dosenId ?? 'semua'}-${sumber}`;
        router.post(url.jalankan, { dosen_id: dosenId, sumber }, {
            preserveScroll: true,
            onStart: () => setProses(kunci),
            onFinish: () => setProses(null),
        });
    }
    const sibuk = proses !== null;
    const tombol = (dosenId, sumber, teks, kelas = 'btn btn-outline btn-sm', mati = false) => {
        const kunci = `${dosenId ?? 'semua'}-${sumber}`;
        return (
            <button type="button" className={kelas} disabled={sibuk || mati} aria-busy={proses === kunci} onClick={() => jalankan(dosenId, sumber)}>
                {proses === kunci ? 'Memperbarui…' : teks}
            </button>
        );
    };

    return (
        <LayoutAdmin judul="Pembaruan SINTA & Scopus" subjudul="Ambil skor dan publikasi terbaru berdasarkan ID yang tersimpan di Data Dosen"
            aksi={tombol(null, 'semua', 'Perbarui semua dosen', 'btn btn-solid')}>
            {ruangapi.siap && (
                <p className="alert alert-ok" role="note">
                    Data SINTA diambil lewat <strong>RuangAPI</strong> (1 permintaan berbayar per dosen): skor SINTA, statistik
                    Google Scholar{scopusLewatRuangapi ? ' & Scopus' : ''}, dan publikasi terbaru.
                    {ruangapi.massalBerikutnya && new Date(ruangapi.massalBerikutnya) > new Date()
                        ? <> "Perbarui semua dosen" bisa dijalankan lagi pada <strong>{tanggalJam(ruangapi.massalBerikutnya)}</strong>; tombol per dosen tetap bisa dipakai.</>
                        : ' "Perbarui semua dosen" dibatasi agar kuota hemat.'}
                </p>
            )}
            {!scopusSiap && !ruangapi.siap && (
                <p className="alert alert-warn" role="note">
                    Pembaruan <strong>Scopus</strong> memerlukan kunci API Elsevier. Isi <code>SCOPUS_API_KEY</code> di file <code>.env</code>{' '}
                    (daftar gratis di dev.elsevier.com). Pembaruan SINTA tetap bisa dijalankan.
                </p>
            )}
            <section className="panel panel-flush">
                <div className="table-wrap" style={{ border: 'none' }}><table className="data" style={{ minWidth: 1180 }}>
                    <caption className="sr-only">Metrik SINTA dan Scopus per dosen</caption>
                    <thead><tr>
                        <th scope="col">Dosen</th><th scope="col">SINTA ID</th><th scope="col">Skor SINTA (3 thn)</th><th scope="col">Status SINTA</th>
                        <th scope="col">Scopus ID</th><th scope="col">h-index · dok · sitasi</th><th scope="col">Status Scopus</th><th scope="col"><span className="sr-only">Aksi</span></th>
                    </tr></thead>
                    <tbody>
                        {dosen.length > 0 ? dosen.map((d) => (
                            <tr key={d.id}>
                                <td><strong>{namaDosen(d)}</strong></td>
                                <td className="mono">{d.sinta_id || <span className="muted">–</span>}</td>
                                <td>{d.sinta_skor !== null ? `${angka(d.sinta_skor)} (${angka(d.sinta_skor_3)})` : '–'}</td>
                                <td><StatusSumber log={d.terakhir?.sinta} pada={d.sinta_pada} /></td>
                                <td className="mono">{d.scopus_id || <span className="muted">–</span>}</td>
                                <td>{d.scopus_h !== null ? `${d.scopus_h} · ${angka(d.scopus_dokumen)} · ${angka(d.scopus_sitasi)}` : '–'}</td>
                                <td><StatusSumber log={d.terakhir?.scopus} pada={d.scopus_pada} /></td>
                                <td className="row" style={{ gap: 6, flexWrap: 'nowrap' }}>
                                    {tombol(d.id, 'sinta', 'SINTA', 'btn btn-outline btn-sm', !d.sinta_id)}
                                    {!scopusLewatRuangapi && tombol(d.id, 'scopus', 'Scopus', 'btn btn-outline btn-sm', !d.scopus_id)}
                                </td>
                            </tr>
                        )) : <Kosong judul="Belum ada dosen aktif" kolom={8} kecil ikon="orang" />}
                    </tbody>
                </table></div>
            </section>
            <p className="muted" style={{ fontSize: 13, margin: 0 }}>
                Tombol nonaktif = ID belum diisi. Lengkapi SINTA ID / Scopus ID di <Link href={url.dosen}>Data Dosen</Link>.
                {ruangapi.siap ? 'Publikasi terbaru dari SINTA (tab Google Scholar) otomatis masuk ke rekam jejak dosen (sumber: SINTA).' : 'Publikasi dari Scopus otomatis masuk ke rekam jejak dosen (sumber: Scopus).'}
            </p>

            <section className="panel stack">
                <h2 style={{ margin: 0 }}>Riwayat Pembaruan</h2>
                <div className="table-wrap"><table className="data" style={{ minWidth: 820 }}>
                    <caption className="sr-only">Riwayat pembaruan terakhir</caption>
                    <thead><tr><th scope="col">Waktu</th><th scope="col">Dosen</th><th scope="col">Sumber</th><th scope="col">Hasil</th><th scope="col">Publikasi baru / diperbarui</th><th scope="col">Oleh</th></tr></thead>
                    <tbody>
                        {riwayat.length > 0 ? riwayat.map((r) => (
                            <tr key={r.id}>
                                <td>{tanggalJam(r.selesai_pada)}</td><td>{r.dosen}</td><td>{r.sumber.toUpperCase()}</td>
                                <td>{r.status === 'berhasil' ? <span className="badge badge-ok">Berhasil</span>
                                    : <><span className="badge badge-warn">Gagal</span> <span style={{ fontSize: 13 }}>{r.pesan_error}</span></>}</td>
                                <td>{r.publikasi_baru} / {r.publikasi_diperbarui}</td><td>{r.oleh ?? '–'}</td>
                            </tr>
                        )) : <Kosong judul="Belum ada riwayat pembaruan" kolom={6} kecil ikon="kalender" />}
                    </tbody>
                </table></div>
            </section>
        </LayoutAdmin>
    );
}
