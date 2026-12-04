// Halaman /dosen/detail (padanan public/dosen-detail.blade.php ketika belum ada data dosen).
import { Link } from '@inertiajs/react';
import Kosong from '../../../Components/Kosong';
import LayoutPublik from '../../../Layouts/LayoutPublik';

export default function DosenDetail({ urlDaftar = '/dosen' }) {
    return (
        <LayoutPublik judul="Profil Dosen" deskripsi="Profil, pendidikan, pengajaran, penelitian, dan publikasi dosen">
            <div className="container section">
                <div className="breadcrumb muted" style={{ marginBottom: 16 }}>
                    <Link href={urlDaftar}>Dosen</Link> / Profil dosen
                </div>
                <Kosong
                    judul="Profil dosen belum tersedia"
                    pesan="Data dosen akan tampil di sini setelah diisi melalui panel admin."
                    ikon="orang"
                    aksi={{ teks: '← Kembali ke daftar dosen', href: urlDaftar }}
                />
            </div>
        </LayoutPublik>
    );
}
