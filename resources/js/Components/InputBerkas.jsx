// PB-28 · Input file yang dipakai ulang di semua formulir unggah.
// - membatasi pilihan file (accept) sesuai jenis: foto (JPG/PNG ≤ 2 MB), dokumen (PDF ≤ 5 MB), bukti (keduanya)
// - langsung menolak file yang salah format / terlalu besar dengan pesan yang jelas
// - menampilkan pesan error dari server (prop `error`) bila ada
import { useState } from 'react';
import { ATURAN_BERKAS, periksaBerkas, ukuranFile } from '../lib/berkas';

export default function InputBerkas({ jenis = 'dokumen', onPilih, error, className = 'input', ...lain }) {
    const [pesan, setPesan] = useState(null);
    const [terpilih, setTerpilih] = useState(null);
    const aturan = ATURAN_BERKAS[jenis];

    const ubah = (e) => {
        const f = e.target.files?.[0] ?? null;
        const salah = periksaBerkas(f, jenis);
        if (salah) {
            e.target.value = '';      // kosongkan pilihan agar file salah tidak ikut terkirim
            setPesan(salah);
            setTerpilih(null);
            onPilih?.(null);
            return;
        }
        setPesan(null);
        setTerpilih(f);
        onPilih?.(f);
    };

    const tampil = pesan || error;
    return (
        <>
            <input {...lain} className={className} type="file" accept={aturan?.accept} onChange={ubah} aria-invalid={tampil ? true : undefined} />
            {terpilih && !tampil && <span className="muted" style={{ fontSize: 12 }}>{terpilih.name} · {ukuranFile(terpilih.size)}</span>}
            {!terpilih && !tampil && aturan && <span className="muted" style={{ fontSize: 12 }}>Format {aturan.label}, maks. {jenis === 'bukti' ? '2 MB (foto) / 5 MB (PDF)' : `${aturan.maksMb} MB`}.</span>}
            {tampil && <span className="field-error" role="alert" style={{ color: 'var(--danger, #b42318)', fontSize: 13 }}>{tampil}</span>}
        </>
    );
}
