// Pesan sukses (flash "ok") & daftar error validasi — padanan partials/flash.blade.php.
// Pesan sukses tampil sebagai notifikasi kecil di kanan atas (Figma: "Overlay / Notifikasi · ..."),
// hilang sendiri setelah 5 detik atau saat tombol × ditekan. Error validasi tetap tampil sebagai alert.
import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import '../../css/notifikasi.css';

const DURASI = 5000;

export default function Pesan() {
    const { flash, errors } = usePage().props;
    const daftarError = Object.values(errors ?? {});
    const [tampil, setTampil] = useState(Boolean(flash?.ok));

    useEffect(() => {
        if (!flash?.ok) return undefined;
        setTampil(true);
        const t = setTimeout(() => setTampil(false), DURASI);
        return () => clearTimeout(t);
    }, [flash?.ok, flash]);

    return (
        <>
            {flash?.ok && tampil && (
                <div className="ntf-wadah" role="status" aria-live="polite">
                    <div className="ntf">
                        <span className="ntf-ikon" aria-hidden="true">✓</span>
                        <span className="ntf-isi">
                            <span className="ntf-judul">{flash.ok}</span>
                        </span>
                        <button type="button" className="ntf-tutup" aria-label="Tutup notifikasi" onClick={() => setTampil(false)}>×</button>
                    </div>
                </div>
            )}
            {daftarError.length > 0 && (
                <div className="flash-stack" role="alert">
                    {daftarError.map((e, i) => <p key={i} className="alert alert-error">{e}</p>)}
                </div>
            )}
        </>
    );
}
