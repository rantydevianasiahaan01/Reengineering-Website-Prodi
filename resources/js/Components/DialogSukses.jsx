// Dialog konfirmasi berhasil (Figma: "Overlay / Dialog · ✓ ..."). Memakai <dialog> bawaan browser
// sehingga fokus terkunci di dalam dialog dan tombol Esc menutupnya.
// <DialogSukses buka={ok} judul="Pesan terkirim" onTutup={() => setOk(false)}>Teks…</DialogSukses>
import { useEffect, useRef } from 'react';

export default function DialogSukses({ buka, judul, children, onTutup, teksSelesai = 'Selesai', onSelesai }) {
    const ref = useRef(null);

    useEffect(() => {
        const d = ref.current;
        if (!d) return;
        if (buka && !d.open) d.showModal?.();
        if (!buka && d.open) d.close();
    }, [buka]);

    return (
        <dialog
            ref={ref}
            className="dlg"
            aria-labelledby="dlg-judul"
            onClose={onTutup}
            onClick={(e) => { if (e.target === e.currentTarget) onTutup?.(); }}
        >
            <div className="dlg-isi">
                <h2 id="dlg-judul" className="dlg-judul">✓ {judul}</h2>
                <div className="dlg-teks">{children}</div>
                <div className="dlg-aksi">
                    <button className="btn btn-outline" type="button" onClick={onTutup}>Tutup</button>
                    <button className="btn btn-solid" type="button" onClick={onSelesai ?? onTutup}>{teksSelesai}</button>
                </div>
            </div>
        </dialog>
    );
}
