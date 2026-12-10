// UC-01 · Halaman publik Dokumen Mutu / SPMI (hanya status 'terbit' & is_publik = true).
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import Kosong from '../../Components/Kosong';
import { gayaHeroFoto } from '../../Components/PageHero';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { tanggalPanjang } from '../../lib/format';
import { useI18n } from '../../lib/i18n';

function ukuranTeks(byte) {
    if (!byte) return '';
    if (byte >= 1024 * 1024) return `${(byte / (1024 * 1024)).toFixed(1)} MB`;
    return `${Math.max(1, Math.round(byte / 1024))} KB`;
}

export default function DokumenMutuPublik({ dokumen = [], kategori = {}, filter = {}, urlDasar = '/dokumen-mutu' }) {
    const { t } = useI18n();
    const [q, setQ] = useState(filter.q ?? '');

    function saring(ubah) {
        const params = Object.fromEntries(
            Object.entries({ kategori: filter.kategori, q, ...ubah }).filter(([, v]) => v)
        );
        router.get(urlDasar, params, { preserveState: true, preserveScroll: true });
    }

    const adaFilter = Boolean(filter.kategori || filter.q);

    return (
        <LayoutPublik judul={t('Dokumen Mutu (SPMI)', 'Quality Assurance Documents')} deskripsi={t('Dokumen Sistem Penjaminan Mutu Internal Program Studi S1 Informatika', 'Internal Quality Assurance documents of the Informatics Study Program')}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('profil')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / {t('Dokumen Mutu', 'Quality Documents')}</div>
                    <h1>{t('Dokumen Penjaminan Mutu (SPMI)', 'Quality Assurance Documents (SPMI)')}</h1>
                    <p className="lead">{t('Kebijakan, manual, standar, SOP, formulir, panduan, dan laporan mutu Program Studi S1 Informatika.', 'Policies, manuals, standards, SOPs, forms, guidelines, and quality reports of the Informatics Study Program.')}</p>
                </div>
            </section>

            <div className="container section stack" style={{ gap: 24 }}>
                <form className="row" role="search" style={{ alignItems: 'flex-end' }} onSubmit={(e) => { e.preventDefault(); saring({ q }); }}>
                    <label className="field field-grow">
                        {t('Cari dokumen', 'Search documents')}
                        <input
                            className="input"
                            type="search"
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            placeholder={t('Judul atau nomor dokumen…', 'Title or document number…')}
                            maxLength={120}
                        />
                    </label>
                    <button className="btn btn-solid" type="submit">{t('Cari', 'Search')}</button>
                    {adaFilter && (
                        <Link className="btn btn-outline" href={urlDasar} onClick={() => setQ('')}>{t('Reset', 'Reset')}</Link>
                    )}
                </form>

                <div className="chips" role="group" aria-label={t('Filter kategori dokumen', 'Filter document category')}>
                    <button className="chip" type="button" aria-pressed={!filter.kategori} onClick={() => saring({ kategori: '' })}>
                        {t('Semua', 'All')}
                    </button>
                    {Object.entries(kategori).map(([kode, label]) => (
                        <button key={kode} className="chip" type="button" aria-pressed={filter.kategori === kode} onClick={() => saring({ kategori: kode })}>
                            {label}
                        </button>
                    ))}
                </div>

                {dokumen.length > 0 ? (
                    <div className="table-wrap">
                        <table className="data" style={{ minWidth: 720 }}>
                            <caption className="sr-only">{t('Daftar dokumen penjaminan mutu', 'Quality assurance document list')}</caption>
                            <thead>
                                <tr>
                                    <th scope="col">{t('Nomor Dokumen', 'Document No.')}</th>
                                    <th scope="col">{t('Judul', 'Title')}</th>
                                    <th scope="col">{t('Kategori', 'Category')}</th>
                                    <th scope="col">{t('Versi', 'Version')}</th>
                                    <th scope="col">{t('Tanggal Berlaku', 'Effective Date')}</th>
                                    <th scope="col">{t('Berkas', 'File')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {dokumen.map((d) => (
                                    <tr key={d.id}>
                                        <td className="mono">{d.nomor_dokumen}</td>
                                        <td><strong style={{ color: 'var(--ink)' }}>{d.judul}</strong></td>
                                        <td><span className="badge badge-info">{d.kategori_label}</span></td>
                                        <td className="mono">{d.versi}</td>
                                        <td>{tanggalPanjang(d.tanggal_berlaku)}</td>
                                        <td>
                                            <a className="btn btn-outline btn-sm" href={d.url_unduh} download>
                                                {t('Unduh PDF', 'Download PDF')}{d.ukuran_byte ? ` (${ukuranTeks(d.ukuran_byte)})` : ''}
                                            </a>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                ) : (
                    <Kosong
                        ikon={adaFilter ? 'cari' : 'dokumen'}
                        judul={adaFilter ? t('Dokumen tidak ditemukan', 'No documents found') : t('Belum ada dokumen mutu', 'No quality documents yet')}
                        pesan={adaFilter
                            ? t('Tidak ada dokumen yang cocok dengan filter atau kata kunci Anda.', 'No documents match your filter or search query.')
                            : t('Dokumen SPMI yang sudah diterbitkan akan tampil di sini.', 'Published quality assurance documents will appear here.')}
                    />
                )}
            </div>
        </LayoutPublik>
    );
}
