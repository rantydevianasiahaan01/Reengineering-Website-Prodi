// PB-32 · Unggah banyak file sekaligus (foto JPG/PNG ≤ 2 MB, dokumen PDF ≤ 5 MB).
// File dikirim satu per satu: tiap file punya progres sendiri, dan file yang gagal tidak menghentikan file lain.
import { router } from '@inertiajs/react';
import { useRef, useState } from 'react';
import Kosong from '../../../Components/Kosong';
import LayoutAdmin from '../../../Layouts/LayoutAdmin';
import { periksaBerkas, ukuranFile } from '../../../lib/berkas';
import { kirim, pesanGagal } from '../../../lib/kirim';
import { tanggalJam } from '../../../lib/format';

const jenisDari = (f) => (/\.(jpe?g|png)$/i.test(f.name) ? 'foto' : 'dokumen');
const LABEL = { siap: 'Siap', menunggu: 'Menunggu', proses: 'Mengunggah', berhasil: 'Berhasil', gagal: 'Gagal' };

function BarisFile({ f, hapus, sibuk }) {
    return (
        <li className={`unggah-item unggah-${f.status}`}>
            <span className="unggah-nama">
                <strong>{f.file.name}</strong>
                <span className="muted">{jenisDari(f.file) === 'foto' ? 'Foto' : 'PDF'} · {ukuranFile(f.file.size)}</span>
                {f.pesan && <span className="unggah-pesan" role={f.status === 'gagal' ? 'alert' : undefined}>{f.pesan}</span>}
                {f.url && <a href={f.url} target="_blank" rel="noopener">Lihat file<span className="sr-only"> {f.file.name} (membuka tab baru)</span></a>}
            </span>
            <span className="unggah-status">
                <span className={`badge ${f.status === 'berhasil' ? 'badge-ok' : f.status === 'gagal' ? 'badge-warn' : 'badge-outline'}`}>{LABEL[f.status]}</span>
                <progress max="100" value={f.progres} aria-label={`Progres ${f.file.name}`}>{f.progres}%</progress>
                <span className="mono" style={{ fontSize: 12, minWidth: 36, textAlign: 'right' }}>{f.progres}%</span>
                {!sibuk && f.status === 'siap' && <button type="button" className="link-danger" onClick={hapus}>Buang<span className="sr-only"> {f.file.name}</span></button>}
            </span>
        </li>
    );
}

export default function UnggahIndex({ riwayat = [], aturan = { maks_file: 50 }, url = {} }) {
    const [daftar, setDaftar] = useState([]);   // { kunci, file, status, progres, pesan, url }
    const [publik, setPublik] = useState(false);
    const [sibuk, setSibuk] = useState(false);
    const [ringkasan, setRingkasan] = useState(null);
    const [seret, setSeret] = useState(false);
    const input = useRef(null);

    const ubahFile = (kunci, ubah) => setDaftar((d) => d.map((x) => (x.kunci === kunci ? { ...x, ...ubah } : x)));

    function tambah(files) {
        setRingkasan(null);
        const baru = Array.from(files).map((file, i) => {
            const salah = periksaBerkas(file, 'bukti');   // JPG/PNG ≤ 2 MB atau PDF ≤ 5 MB (sama dengan server)
            return { kunci: `${Date.now()}-${i}-${file.name}`, file, status: 'siap', progres: 0, pesan: salah, url: null };
        });
        setDaftar((d) => [...d.filter((x) => x.status === 'siap'), ...baru].slice(0, aturan.maks_file));
        if (input.current) input.current.value = '';
    }

    async function unggah() {
        const antre = daftar.filter((x) => x.status === 'siap');
        if (antre.length === 0) return;
        setSibuk(true);
        setRingkasan(null);

        // 1) buat batch; server memeriksa nama & ukuran tiap file
        const b = await kirim(url.batch, { publik, file: antre.map((x) => ({ nama: x.file.name, ukuran: x.file.size, mime: x.file.type })) });
        if (!b.ok) {
            setRingkasan({ error: pesanGagal(b) });
            setSibuk(false);
            return;
        }
        const { batch_id: batchId, item } = b.data;

        // 2) kirim file satu per satu; kegagalan satu file tidak menghentikan proses
        for (let i = 0; i < antre.length; i++) {
            const f = antre[i];
            const it = item[i];
            if (it.status === 'gagal') {
                ubahFile(f.kunci, { status: 'gagal', pesan: it.pesan, progres: 0 });
                continue;
            }
            ubahFile(f.kunci, { status: 'proses', pesan: null });
            const fd = new FormData();
            fd.append('file', f.file);
            const r = await kirim(`${url.item}/${it.id}`, fd, { onProgres: (p) => ubahFile(f.kunci, { progres: p }) });
            ubahFile(f.kunci, r.ok
                ? { status: 'berhasil', progres: 100, url: r.data?.url }
                : { status: 'gagal', pesan: pesanGagal(r) });
        }

        // 3) tutup batch -> ringkasan
        const s = await kirim(`${url.selesai}/${batchId}/selesai`, {});
        setRingkasan(s.ok ? s.data : { error: pesanGagal(s) });
        setSibuk(false);
        router.reload({ only: ['riwayat'] });
    }

    const siap = daftar.filter((x) => x.status === 'siap');
    const berhasil = daftar.filter((x) => x.status === 'berhasil');
    const gagal = daftar.filter((x) => x.status === 'gagal');
    const totalProgres = daftar.length ? Math.round(daftar.reduce((t, x) => t + (x.status === 'gagal' ? 100 : x.progres), 0) / daftar.length) : 0;

    return (
        <LayoutAdmin judul="Unggah Banyak File" subjudul={`Foto JPG/PNG maks. ${aturan.foto_mb ?? 2} MB · PDF maks. ${aturan.dokumen_mb ?? 5} MB · hingga ${aturan.maks_file} file sekaligus`}>
            <section className="panel stack">
                <label
                    className={`unggah-zona ${seret ? 'aktif' : ''}`}
                    onDragOver={(e) => { e.preventDefault(); setSeret(true); }}
                    onDragLeave={() => setSeret(false)}
                    onDrop={(e) => { e.preventDefault(); setSeret(false); if (!sibuk) tambah(e.dataTransfer.files); }}
                >
                    <strong>Seret file ke sini atau klik untuk memilih</strong>
                    <span className="muted">Bisa memilih banyak file sekaligus (Ctrl/Shift + klik)</span>
                    <input ref={input} type="file" multiple accept=".jpg,.jpeg,.png,.pdf" disabled={sibuk}
                        onChange={(e) => tambah(e.target.files)} className="sr-only" />
                </label>
                <label className="check"><input type="checkbox" checked={publik} disabled={sibuk} onChange={(e) => setPublik(e.target.checked)} /> PDF boleh diakses publik (tanpa login). Foto selalu publik.</label>

                {daftar.length > 0 && (
                    <>
                        <div className="row-between">
                            <span aria-live="polite">
                                {daftar.length} file · <strong style={{ color: 'var(--ok)' }}>{berhasil.length} berhasil</strong> · <strong style={{ color: 'var(--danger)' }}>{gagal.length} gagal</strong>
                                {sibuk && ` · ${totalProgres}%`}
                            </span>
                            <div className="row">
                                {!sibuk && <button type="button" className="btn btn-outline" onClick={() => { setDaftar([]); setRingkasan(null); }}>Kosongkan daftar</button>}
                                <button type="button" className="btn btn-solid" disabled={sibuk || siap.length === 0} onClick={unggah}>
                                    {sibuk ? 'Mengunggah…' : `Unggah ${siap.length} file`}
                                </button>
                            </div>
                        </div>
                        {sibuk && <progress className="unggah-total" max="100" value={totalProgres} aria-label="Progres keseluruhan">{totalProgres}%</progress>}
                        <ul className="unggah-daftar">
                            {daftar.map((f) => <BarisFile key={f.kunci} f={f} sibuk={sibuk} hapus={() => setDaftar((d) => d.filter((x) => x.kunci !== f.kunci))} />)}
                        </ul>
                    </>
                )}
                {ringkasan && (ringkasan.error
                    ? <p className="alert alert-error" role="alert">{ringkasan.error}</p>
                    : <p className={`alert ${ringkasan.gagal ? 'alert-warn' : 'alert-ok'}`} role="status">
                        Selesai: {ringkasan.berhasil} file berhasil, {ringkasan.gagal} gagal.{ringkasan.gagal ? ' Lihat alasan pada tiap file yang gagal.' : ''}
                    </p>)}
            </section>

            <section className="panel stack">
                <h2 style={{ margin: 0 }}>Riwayat Unggah</h2>
                {riwayat.length === 0 ? <Kosong judul="Belum ada riwayat unggah" ikon="inbox" kecil /> : riwayat.map((b) => (
                    <details key={b.id} className="unggah-riwayat">
                        <summary>
                            <strong>{tanggalJam(b.created_at)}</strong> · {b.oleh} · {b.total} file ·{' '}
                            <span style={{ color: 'var(--ok)' }}>{b.berhasil} berhasil</span> · <span style={{ color: 'var(--danger)' }}>{b.gagal} gagal</span>
                            {!b.selesai_pada && <span className="muted"> (belum selesai)</span>}
                        </summary>
                        <ul className="list-plain" style={{ marginTop: 8 }}>
                            {b.item.map((i) => (
                                <li key={i.id}>
                                    <span>{i.url ? <a href={i.url} target="_blank" rel="noopener">{i.nama_asli}<span className="sr-only"> (membuka tab baru)</span></a> : i.nama_asli}
                                        {i.pesan_error && <span className="muted" style={{ fontSize: 13 }}> — {i.pesan_error}</span>}</span>
                                    <span className={`badge ${i.status === 'berhasil' ? 'badge-ok' : i.status === 'gagal' ? 'badge-warn' : 'badge-outline'}`}>{LABEL[i.status] ?? i.status}</span>
                                </li>
                            ))}
                        </ul>
                    </details>
                ))}
            </section>
        </LayoutAdmin>
    );
}
