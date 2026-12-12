// Halaman Layanan Akademik (padanan public/layanan.blade.php).
import { Link, usePage } from '@inertiajs/react';
import { gayaHeroFoto } from '../../Components/PageHero';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { useI18n } from '../../lib/i18n';

const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
const SURAT = [
    ['Surat aktif kuliah', 'Untuk keperluan beasiswa, BPJS, dll.'],
    ['Surat rekomendasi', 'Untuk lomba, magang, atau studi lanjut.'],
    ['Surat izin riset', 'Untuk penelitian tugas akhir di instansi.'],
];
const UNDUHAN = ['Formulir cuti akademik', 'Formulir pindah kelas', 'Formulir pendaftaran seminar', 'Formulir pendaftaran sidang', 'Panduan akademik'];
const FAQ = [
    ['Kapan pengisian KRS dilakukan?', 'Pengisian KRS dilakukan sesuai Kalender Akademik, biasanya satu minggu sebelum perkuliahan dimulai.'],
    ['Bagaimana cara mengajukan surat aktif kuliah?', 'Isi formulir layanan surat; surat dapat diambil di sekretariat prodi dalam [x] hari kerja.'],
    ['Apa syarat mendaftar seminar proposal?', 'Telah menyelesaikan minimal [xxx] SKS dan mendapat persetujuan dosen pembimbing.'],
    ['Siapa yang dihubungi jika SIAKAD bermasalah?', 'Hubungi helpdesk akademik melalui formulir di bawah atau email [helpdesk]@del.ac.id.'],
];

export default function Layanan() {
    const { url } = usePage().props;
    const { t } = useI18n();
    return (
        <LayoutPublik judul={t('Layanan Akademik', 'Academic Services')} deskripsi={t('KRS, jadwal kuliah, tugas akhir, kerja praktik, surat, dosen wali, beasiswa, dan unduhan formulir', 'Course registration, class schedules, thesis, internships, letters, advisors, scholarships, and form downloads')}>
            <section className="page-hero ph-foto" style={gayaHeroFoto('layanan')}>
                <div className="container">
                    <div className="breadcrumb"><Link href="/">{t('Beranda', 'Home')}</Link> / {t('Layanan Akademik', 'Academic Services')}</div>
                    <h1>{t('Layanan Akademik', 'Academic Services')}</h1>
                    <p className="lead">{t('Semua layanan untuk mahasiswa aktif: KRS, jadwal kuliah, tugas akhir, kerja praktik, surat, beasiswa, dan unduhan formulir.', 'All services for active students: course registration, class schedules, thesis, internships, letters, scholarships, and form downloads.')}</p>
                    <div className="row" style={{ marginTop: 20 }}>
                        <a className="btn btn-gold" href="#faq">FAQ</a>
                        <Link className="btn btn-ghost-light" href={url.helpdesk}>{t('Helpdesk akademik', 'Academic helpdesk')}</Link>
                    </div>
                </div>
            </section>
            <div className="container stack" style={{ gap: 44, paddingTop: 28, paddingBottom: 56 }}>
                <nav className="pill-nav pill-nav-sm" aria-label={t('Bagian halaman', 'Page sections')}>
                    <a href="#krs">KRS</a><a href="#jadwal">{t('Jadwal Kuliah', 'Class Schedule')}</a><a href="#ta">{t('Tugas Akhir', 'Thesis')}</a><a href="#kp">{t('KP & MBKM', 'Internship & MBKM')}</a><a href="#surat">{t('Layanan Surat', 'Letter Services')}</a><a href="#wali">{t('Dosen Wali', 'Advisor')}</a><a href="#beasiswa">{t('Beasiswa', 'Scholarships')}</a><a href="#unduhan">{t('Unduhan', 'Downloads')}</a><a href="#faq">FAQ</a>
                </nav>

                <section id="krs">
                    <div className="section-head"><h2 style={{ fontSize: 26 }}>Kartu Rencana Studi (KRS)</h2><p className="muted">Batas pengisian KRS semester [Ganjil/Genap]: [tanggal].</p></div>
                    <div className="grid-3">
                        <div className="card"><h3 style={{ fontSize: 17 }}>1. Konsultasi dosen wali</h3><p className="muted">Diskusikan rencana studi dengan dosen wali Anda.</p></div>
                        <div className="card"><h3 style={{ fontSize: 17 }}>2. Isi KRS di SIAKAD</h3><p className="muted">Pilih mata kuliah sesuai kurikulum dan prasyarat.</p></div>
                        <div className="card"><h3 style={{ fontSize: 17 }}>3. Persetujuan</h3><p className="muted">Dosen wali menyetujui KRS; cetak bukti KRS.</p></div>
                    </div>
                </section>

                <section id="jadwal">
                    <h2 style={{ fontSize: 26, marginBottom: 18 }}>Jadwal Kuliah Semester [Ganjil/Genap]</h2>
                    <div className="table-wrap">
                        <table className="data" style={{ minWidth: 680 }}>
                            <thead><tr><th scope="col">Hari</th><th scope="col">Waktu</th><th scope="col">Mata kuliah</th><th scope="col">Kelas</th><th scope="col">Ruang</th><th scope="col">Dosen</th></tr></thead>
                            <tbody>
                                {HARI.map((h) => <tr key={h}><td>{h}</td><td>[08.00–10.00]</td><td>[Mata kuliah]</td><td>[IF-xx]</td><td>[Ruang]</td><td>[Nama dosen]</td></tr>)}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="ta">
                    <div className="section-head"><h2 style={{ fontSize: 26 }}>Tugas Akhir / Skripsi</h2><p className="muted">Alur, template, pendaftaran seminar dan sidang.</p></div>
                    <div className="grid-4">
                        <div className="card"><h3 style={{ fontSize: 17 }}>Pengajuan judul</h3><p className="muted">Ajukan topik dan calon pembimbing.</p></div>
                        <div className="card"><h3 style={{ fontSize: 17 }}>Seminar proposal</h3><p className="muted">Jadwal seminar periode [bulan].</p></div>
                        <div className="card"><h3 style={{ fontSize: 17 }}>Penelitian &amp; bimbingan</h3><p className="muted">Minimal [x] kali bimbingan tercatat.</p></div>
                        <div className="card"><h3 style={{ fontSize: 17 }}>Sidang akhir</h3><p className="muted">Jadwal sidang skripsi periode [bulan].</p></div>
                    </div>
                    <div className="row" style={{ marginTop: 16 }}>
                        <a className="btn btn-solid btn-sm" href="#">Unduh panduan skripsi (PDF)</a>
                        <a className="btn btn-outline btn-sm" href="#">Unduh template skripsi (DOCX)</a>
                    </div>
                </section>

                <section id="kp">
                    <div className="section-head"><h2 style={{ fontSize: 26 }}>Kerja Praktik &amp; MBKM</h2><p className="muted">Syarat, mitra, dan konversi SKS.</p></div>
                    <div className="grid-2">
                        <div className="card"><h3 style={{ fontSize: 17 }}>Kerja Praktik</h3><p className="muted">Minimal [xx] SKS lulus; durasi [x] bulan di mitra industri.</p></div>
                        <div className="card"><h3 style={{ fontSize: 17 }}>MBKM</h3><p className="muted">Program magang bersertifikat batch [x]; konversi hingga 20 SKS.</p></div>
                    </div>
                </section>

                <section id="surat">
                    <h2 style={{ fontSize: 26, marginBottom: 18 }}>Layanan Surat</h2>
                    <div className="grid-3">
                        {SURAT.map(([j, k]) => (
                            <div key={j} className="card"><h3 style={{ fontSize: 17 }}>{j}</h3><p className="muted">{k}</p><Link href="/formulir/layanan-surat" style={{ fontWeight: 700 }}>Ajukan surat</Link></div>
                        ))}
                    </div>
                </section>

                <section id="wali">
                    <div className="section-head"><h2 style={{ fontSize: 26 }}>Dosen Wali</h2><p className="muted">Cari dosen pembimbing akademik berdasarkan angkatan.</p></div>
                    <div className="table-wrap">
                        <table className="data" style={{ minWidth: 560 }}>
                            <thead><tr><th scope="col">Angkatan</th><th scope="col">Kelas</th><th scope="col">Dosen wali</th><th scope="col">Kontak</th></tr></thead>
                            <tbody>
                                {Array.from({ length: 4 }, (_, i) => <tr key={i}><td>[20xx]</td><td>[IF-x]</td><td>[Nama dosen]</td><td>[email]@del.ac.id</td></tr>)}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="beasiswa">
                    <div className="section-head"><h2 style={{ fontSize: 26 }}>Beasiswa</h2><p className="muted">Info beasiswa internal dan eksternal.</p></div>
                    <div className="grid-3">
                        <div className="card"><h3 style={{ fontSize: 17 }}>Beasiswa Yayasan Del</h3><p className="muted">Untuk mahasiswa berprestasi dan kurang mampu.</p></div>
                        <div className="card"><h3 style={{ fontSize: 17 }}>KIP Kuliah</h3><p className="muted">Bantuan biaya pendidikan dari pemerintah.</p></div>
                        <div className="card"><h3 style={{ fontSize: 17 }}>Beasiswa mitra industri</h3><p className="muted">Beasiswa ikatan dinas dari mitra.</p></div>
                    </div>
                </section>

                <section id="unduhan">
                    <div className="row-between section-head">
                        <h2 style={{ fontSize: 26, margin: 0 }}>Unduhan Formulir</h2>
                        <Link href={url.dokumen_mutu ?? '/dokumen-mutu'} style={{ fontWeight: 700 }}>Dokumen Mutu (SPMI) →</Link>
                    </div>
                    <div className="table-wrap">
                        <table className="data" style={{ minWidth: 560 }}>
                            <thead><tr><th scope="col">Dokumen</th><th scope="col">Format</th><th scope="col">Diperbarui</th><th scope="col">Unduh</th></tr></thead>
                            <tbody>
                                {UNDUHAN.map((dok) => <tr key={dok}><td>{dok}</td><td>PDF</td><td>Terbaru</td><td><Link href={url.dokumen_mutu ?? '/dokumen-mutu'} style={{ fontWeight: 700 }}>Buka Dokumen Mutu</Link></td></tr>)}
                            </tbody>
                        </table>
                    </div>
                </section>

                <section id="faq">
                    <h2 style={{ fontSize: 26, marginBottom: 18 }}>Pertanyaan yang Sering Diajukan (FAQ)</h2>
                    <div className="stack" style={{ gap: 12 }}>
                        {FAQ.map(([t, j]) => <div key={t} className="card faq"><h3>{t}</h3><p className="muted">{j}</p></div>)}
                    </div>
                    <p className="note" style={{ marginTop: 16 }}>Tidak menemukan jawaban? <Link href={url.helpdesk}>Hubungi helpdesk akademik</Link>.</p>
                </section>
            </div>
        </LayoutPublik>
    );
}
