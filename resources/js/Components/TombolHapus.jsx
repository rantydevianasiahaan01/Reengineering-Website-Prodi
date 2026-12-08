// Tombol hapus dengan konfirmasi — padanan form data-confirm + @method('DELETE').
// Konfirmasi memakai DialogKonfirmasi (desain Figma) sebagai pengganti window.confirm.
// Pemakaian tetap sama: <TombolHapus href="/admin/berita/5" konfirmasi='Hapus berita "X"?' />
// Opsional: pesan="..." (teks penjelas) dan teksYa="Ya, hapus".
import { router } from '@inertiajs/react';
import { useState } from 'react';
import DialogKonfirmasi from './DialogKonfirmasi';

export default function TombolHapus({ href, konfirmasi, pesan = 'Data yang dihapus tidak dapat dikembalikan dari halaman ini.', teksYa = 'Ya, hapus', children = 'Hapus' }) {
    const [buka, setBuka] = useState(false);
    const [proses, setProses] = useState(false);

    function hapus() {
        setProses(true);
        router.delete(href, { preserveScroll: true, onFinish: () => { setProses(false); setBuka(false); } });
    }

    return (
        <>
            <button type="button" className="link-danger" onClick={() => setBuka(true)} disabled={proses}>{children}</button>
            <DialogKonfirmasi
                buka={buka}
                judul={konfirmasi}
                pesan={pesan}
                teksYa={proses ? 'Menghapus…' : teksYa}
                onYa={proses ? undefined : hapus}
                onBatal={() => !proses && setBuka(false)}
            />
        </>
    );
}
