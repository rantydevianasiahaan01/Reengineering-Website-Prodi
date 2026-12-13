// Dialog konfirmasi (Figma: "Overlay / Konfirmasi · Hapus ... ?"), pengganti window.confirm.
// Memakai <dialog> bawaan browser: fokus terkunci di dialog, Esc = Batal, klik area luar = Batal.
// <DialogKonfirmasi buka={x} judul="Hapus berita ini?" pesan="..." teksYa="Ya, hapus" onYa={...} onBatal={...} />
import { useEffect, useId, useRef } from 'react';
import '../../css/dialog-konfirmasi.css';

export default function DialogKonfirmasi({ buka, judul, pesan, teksYa = 'Ya, hapus', gaya = 'bahaya', onYa, onBatal }) {
    const ref = useRef(null);
    const id = useId();
    const idJudul = `${id}-judul`;
    const idPesan = `${id}-pesan`;

    useEffect(() => {
        const d = ref.current;
        if (!d) return;
        if (buka && !d.open) d.showModal?.();
        if (!buka && d.open) d.close();
    }, [buka]);

    return (
        <dialog
            ref={ref}
            className="dkf"
            aria-labelledby={idJudul}
            aria-describedby={pesan ? idPesan : undefined}
            onCancel={(e) => { e.preventDefault(); onBatal?.(); }}
            onClick={(e) => { if (e.target === e.currentTarget) onBatal?.(); }}
        >
            <div className="dkf-isi">
                <div className="dkf-kepala">
                    <span className={`dkf-ikon ${gaya === 'bahaya' ? '' : 'biasa'}`} aria-hidden="true">!</span>
                    <h2 id={idJudul} className="dkf-judul">{judul}</h2>
                </div>
                {pesan && <p id={idPesan} className="dkf-pesan">{pesan}</p>}
                <div className="dkf-aksi">
                    <button type="button" className="dkf-btn" onClick={onBatal} autoFocus>Batal</button>
                    <button type="button" className={`dkf-btn ${gaya === 'bahaya' ? 'bahaya' : 'utama'}`} onClick={onYa}>{teksYa}</button>
                </div>
            </div>
        </dialog>
    );
}
