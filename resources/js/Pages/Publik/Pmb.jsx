// Halaman Penerimaan Mahasiswa Baru (padanan public/pmb.blade.php).
import { Link, usePage } from '@inertiajs/react';
import { gayaHeroFoto } from '../../Components/PageHero';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { useI18n } from '../../lib/i18n';

const TAHAP = ['Pendaftaran', 'Seleksi berkas / ujian', 'Wawancara', 'Pengumuman', 'Daftar ulang'];

function TautanDaftarPmb({ spmbUrl, fallbackHref = '/formulir/minat-pmb', className, style, children }) {
    if (spmbUrl) {
        return (
            <a className={className} style={style} href={spmbUrl} target="_blank" rel="noopener noreferrer">
                {children}
                <span className="sr-only"> (membuka tab baru)</span>
            </a>
        );
    }
    return <Link className={className} style={style} href={fallbackHref}>{children}</Link>;
}

export default function Pmb() {
    const { site, url } = usePage().props;
    const { t } = useI18n();
    return (
        <LayoutPublik judul={t('Penerimaan Mahasiswa Baru', 'New Student Admissions')} deskripsi={t('Jalur masuk, jadwal seleksi, syarat, dan biaya pendaftaran Program Studi S1 Informatika', 'Admission tracks, selection schedule, requirements, and registration fees')}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('pmb')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / {t('Penerimaan Mahasiswa Baru', 'New Student Admissions')}</div>
                    <h1>{t('Penerimaan Mahasiswa Baru', 'New Student Admissions')}</h1>
                    <p className="lead">{t(`Bergabung bersama keluarga besar S1 Informatika ${site.universitas}. Pendaftaran jalur [nama jalur] dibuka [tanggal]–[tanggal].`, `Join the Informatics (B.Sc.) family at ${site.universitas}.`)}</p>
                    <div className="row" style={{ marginTop: 20 }}>
                        <TautanDaftarPmb className="btn btn-gold" spmbUrl={site.spmb_url}>{t('Daftar sekarang', 'Apply now')}</TautanDaftarPmb>
                        <a className="btn btn-ghost-light" href="#jadwal">{t('Lihat jadwal', 'View schedule')}</a>
                    </div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 48, paddingTop: 40, paddingBottom: 56 }}>
                <section>
                    <div className="section-head"><h2 style={{ fontSize: 26 }}>Jalur Masuk</h2><p className="muted">Pilih jalur yang sesuai dengan Anda.</p></div>
                    <div className="grid-3">
                        <div className="card"><h3 style={{ fontSize: 18 }}>Jalur Prestasi (PMDK)</h3><p>Seleksi berdasarkan nilai rapor dan prestasi akademik/non-akademik.</p><TautanDaftarPmb style={{ fontWeight: 700 }} spmbUrl={site.spmb_url}>Daftar jalur ini</TautanDaftarPmb></div>
                        <div className="card"><h3 style={{ fontSize: 18 }}>Ujian Saringan Masuk (USM)</h3><p>Tes potensi akademik dan wawancara di kampus atau secara daring.</p><TautanDaftarPmb style={{ fontWeight: 700 }} spmbUrl={site.spmb_url}>Daftar jalur ini</TautanDaftarPmb></div>
                        <div className="card"><h3 style={{ fontSize: 18 }}>Jalur Kerja Sama / Beasiswa</h3><p>Kerja sama dengan pemerintah daerah, industri, dan yayasan.</p><a href="#" style={{ fontWeight: 700 }}>Info beasiswa</a></div>
                    </div>
                </section>
                <section id="jadwal">
                    <h2 style={{ fontSize: 26, marginBottom: 18 }}>Jadwal Seleksi [Tahun]</h2>
                    <div className="table-wrap">
                        <table className="data" style={{ minWidth: 520 }}>
                            <thead><tr><th scope="col">Tahap</th><th scope="col">Jalur Prestasi</th><th scope="col">Jalur USM</th></tr></thead>
                            <tbody>
                                {TAHAP.map((t) => <tr key={t}><td>{t}</td><td>[tanggal]</td><td>[tanggal]</td></tr>)}
                            </tbody>
                        </table>
                    </div>
                </section>
                <section className="grid-2">
                    <div className="card"><h2 style={{ fontSize: 20 }}>Syarat Pendaftaran</h2><ul className="list-plain"><li>Lulusan SMA/SMK/MA (IPA atau sederajat)</li><li>Scan rapor semester 1–5</li><li>Pas foto dan kartu identitas</li><li>Sertifikat prestasi (jika ada)</li></ul></div>
                    <div className="card"><h2 style={{ fontSize: 20 }}>Biaya &amp; Beasiswa</h2><dl className="kv" style={{ fontSize: 15 }}><dt>Biaya pendaftaran</dt><dd>Rp[xxx.xxx]</dd><dt>Biaya kuliah per semester</dt><dd>Rp[x.xxx.xxx]</dd><dt>Beasiswa</dt><dd><a href="#">Lihat jenis beasiswa</a></dd></dl></div>
                </section>
                <p className="note">Pertanyaan seputar PMB? Lihat <Link href={`${url.layanan}#faq`}>FAQ</Link> atau hubungi <Link href={url.helpdesk}>helpdesk</Link>.</p>
            </div>
        </LayoutPublik>
    );
}
