// UC-10 · Halaman publik cek & unduh e-sertifikat kegiatan berdasarkan kode pendaftaran.
import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { gayaHeroFoto } from '../../../Components/PageHero';
import LayoutPublik from '../../../Layouts/LayoutPublik';
import { useI18n } from '../../../lib/i18n';

export default function KegiatanSertifikat({ kodeAwal = '', urlUnduh = '/kegiatan/sertifikat/unduh', urlKegiatan = '/kegiatan' }) {
    const { errors } = usePage().props;
    const { t } = useI18n();
    const [kode, setKode] = useState(kodeAwal);

    return (
        <LayoutPublik judul={t('Unduh E-Sertifikat', 'Download E-Certificate')} deskripsi={t('Cek dan unduh e-sertifikat peserta kegiatan Program Studi S1 Informatika', 'Check and download event participation e-certificates')}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('kegiatan')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / <Link href={urlKegiatan}>{t('Kegiatan', 'Events')}</Link> / {t('E-Sertifikat', 'E-Certificate')}</div>
                    <h1>{t('Unduh E-Sertifikat Kegiatan', 'Download Event E-Certificate')}</h1>
                    <p className="lead">{t('Masukkan kode pendaftaran Anda untuk mengunduh e-sertifikat PDF setelah kehadiran diverifikasi panitia.', 'Enter your registration code to download your PDF e-certificate after attendance is verified.')}</p>
                </div>
            </section>
            <div className="container section" style={{ maxWidth: 640 }}>
                <form className="card stack" method="GET" action={urlUnduh}>
                    <h2 style={{ margin: 0, fontSize: 22 }}>{t('Cek Kode Pendaftaran', 'Check Registration Code')}</h2>
                    {errors?.kode && (
                        <div className="alert alert-error" role="alert" style={{ margin: 0 }}>
                            {errors.kode}
                        </div>
                    )}
                    <label className="field">
                        {t('Kode pendaftaran *', 'Registration code *')}
                        <input
                            className="input"
                            type="text"
                            name="kode"
                            value={kode}
                            onChange={(e) => setKode(e.target.value)}
                            placeholder="REG-261210-00001"
                            maxLength={40}
                            required
                            aria-invalid={Boolean(errors?.kode)}
                        />
                    </label>
                    <div className="row">
                        <button className="btn btn-solid" type="submit">{t('Unduh', 'Download')}</button>
                        <Link className="btn btn-outline" href={urlKegiatan}>{t('← Kembali ke kegiatan', '← Back to events')}</Link>
                    </div>
                </form>
            </div>
        </LayoutPublik>
    );
}
