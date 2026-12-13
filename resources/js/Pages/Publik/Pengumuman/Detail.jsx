// PB-30 · Isi satu pengumuman (publik) + lampiran PDF bila ada.
// Tata letak mengikuti Figma "Publik / Detail Berita" (breadcrumb, badge + meta, judul 36px, isi, garis aksi),
// karena Figma tidak punya frame detail pengumuman tersendiri. Props tetap dari InformasiController::pengumumanLihat():
//   pengumuman { id, judul, penting, berlaku_sampai, terbit_pada, lampiran_url, url, isi }, urlDaftar
import { Link } from '@inertiajs/react';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { baris, gabung, tanggalPanjang } from '../../../lib/format';
import { useI18n } from '../../../lib/i18n';

export default function PengumumanDetail({ pengumuman: p, urlDaftar = '/pengumuman' }) {
    const { t } = useI18n();
    const meta = gabung([
        p.terbit_pada ? `${t('Diterbitkan', 'Published')} ${tanggalPanjang(p.terbit_pada)}` : null,
        p.berlaku_sampai ? `${t('berlaku sampai', 'valid until')} ${tanggalPanjang(p.berlaku_sampai)}` : null,
    ]);

    return (
        <LayoutPublik judul={p.judul} deskripsi={t('Pengumuman Program Studi S1 Informatika', 'Informatics Study Program Announcement')}>
            <article className="container section stack brt-detail">
                <div className="breadcrumb">
                    <Link href="/">{t('Beranda', 'Home')}</Link> / <Link href={urlDaftar}>{t('Pengumuman', 'Announcements')}</Link> / {t('Detail', 'Detail')}
                </div>

                <div className="row brt-meta">
                    {p.penting ? <span className="badge badge-warn">{t('PENTING', 'IMPORTANT')}</span> : <span className="badge badge-info">INFO</span>}
                    {meta && <span className="muted">{meta}</span>}
                </div>

                <h1 className="brt-detail-judul">{p.judul}</h1>

                <div className="brt-isi">
                    {baris(p.isi).map((x, i) => <p key={i}>{x}</p>)}
                </div>

                <div className="row-between brt-aksi">
                    <Link className="btn btn-outline" href={urlDaftar}>{t('← Semua pengumuman', '← All announcements')}</Link>
                    {p.lampiran_url && <a className="btn btn-solid" href={p.lampiran_url} download>{t('Unduh lampiran (PDF)', 'Download attachment (PDF)')}</a>}
                </div>
            </article>
        </LayoutPublik>
    );
}
