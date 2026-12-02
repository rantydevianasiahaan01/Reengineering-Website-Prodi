// Tombol hapus dengan konfirmasi — padanan form data-confirm + @method('DELETE').
import { router } from '@inertiajs/react';

export default function TombolHapus({ href, konfirmasi, children = 'Hapus' }) {
    function hapus() {
        if (window.confirm(konfirmasi)) {
            router.delete(href, { preserveScroll: true });
        }
    }
    return <button type="button" className="link-danger" onClick={hapus}>{children}</button>;
}
