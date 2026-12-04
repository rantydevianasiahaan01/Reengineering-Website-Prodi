// Pesan sukses (flash "ok") & daftar error validasi — padanan partials/flash.blade.php.
import { usePage } from '@inertiajs/react';

export default function Pesan() {
    const { flash, errors } = usePage().props;
    const daftarError = Object.values(errors ?? {});
    if (!flash?.ok && daftarError.length === 0) return null;
    return (
        <div className="flash-stack" role="status">
            {flash?.ok && <p className="alert alert-ok">{flash.ok}</p>}
            {daftarError.map((e, i) => <p key={i} className="alert alert-error">{e}</p>)}
        </div>
    );
}
