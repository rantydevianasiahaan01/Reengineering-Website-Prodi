// PB-30 · Isi satu pengumuman (publik) + lampiran PDF bila ada.
// Tata letak mengikuti Figma "Publik / Detail Berita" (breadcrumb, badge + meta, judul 36px, isi, garis aksi),
// karena Figma tidak punya frame detail pengumuman tersendiri. Props tetap dari InformasiController::pengumumanLihat():
//   pengumuman { id, judul, penting, berlaku_sampai, terbit_pada, lampiran_url, url, isi }, urlDaftar
import { Link } from '@inertiajs/react';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { baris, gabung, tanggalPanjang } from '../../../lib/format';

export default function PengumumanDetail({ pengumuman: p, urlDaftar = '/pengumuman' }) {
    const meta = gabung([
        p.terbit_pada ? `Diterbitkan ${tanggalPanjang(p.terbit_pada)}` : null,
        p.berlaku_sampai ? `berlaku sampai ${tanggalPanjang(p.berlaku_sampai)}` : null,
    ]);

    return (
        <LayoutPublik judul={p.judul} deskripsi="Pengumuman Program Studi S1 Informatika">
            <article className="container section stack brt-detail">
                <div className="breadcrumb">
                    <Link href="/">Beranda</Link> / <Link href={urlDaftar}>Pengumuman</Link> / Detail
                </div>

                <div className="row brt-meta">
                    {p.penting ? <span className="badge badge-warn">PENTING</span> : <span className="badge badge-info">INFO</span>}
                    {meta && <span className="muted">{meta}</span>}
                </div>

                <h1 className="brt-detail-judul">{p.judul}</h1>

                <div className="brt-isi">
                    {baris(p.isi).map((x, i) => <p key={i}>{x}</p>)}
                </div>

                <div className="row-between brt-aksi">
                    <Link className="btn btn-outline" href={urlDaftar}>← Semua pengumuman</Link>
                    {p.lampiran_url && <a className="btn btn-solid" href={p.lampiran_url} download>Unduh lampiran (PDF)</a>}
                </div>
            </article>
        </LayoutPublik>
    );
}
