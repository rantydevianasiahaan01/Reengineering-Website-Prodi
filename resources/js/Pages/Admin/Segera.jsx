// Halaman modul yang belum dikerjakan (padanan admin/segera.blade.php).
import LayoutAdmin from '../../Layouts/LayoutAdmin';

export default function Segera({ judul }) {
    return (
        <LayoutAdmin judul={judul} subjudul="Modul ini belum dikerjakan (lihat product backlog).">
            <section className="panel">
                <p>Halaman ini disiapkan sebagai penanda menu. Layarnya akan dibuat pada sprint berikutnya.</p>
            </section>
        </LayoutAdmin>
    );
}
