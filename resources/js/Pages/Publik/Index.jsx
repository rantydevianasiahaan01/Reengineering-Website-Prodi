// Beranda publik (padanan public/index.blade.php + beranda.js).
import { Link } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import Kosong from '../../Components/Kosong';
import LayoutPublik from '../../Layouts/LayoutPublik';
import { angka, inisial, namaDosen, tahun, tanggalPanjang } from '../../lib/format';
import { useI18n } from '../../lib/i18n';

// Carousel beranda (Figma "Publik / Beranda · Slide 1–8").
// Foto: public/assets/img/beranda/slide-<nama>.jpg (1200px) + slide-<nama>-640.jpg (ponsel), rasio 4:3.
// Untuk mengganti foto cukup timpa file dengan nama yang sama.
function buatSlides(statistik, urls, t) {
    const tracer = statistik.tracer !== undefined && statistik.tracer !== null
        ? t(`${statistik.tracer}% lulusan bekerja ≤ 6 bulan setelah lulus. `, `${statistik.tracer}% of graduates are employed within ≤ 6 months. `)
        : '';
    return [
        {
            eyebrow: t('Program Sarjana Informatika', 'Bachelor of Informatics Program'),
            utama: true,
            lead: t(
                'Menghasilkan sarjana komputer yang menguasai rekayasa perangkat lunak, kecerdasan buatan, dan keamanan sistem — siap berkarier di industri maupun melanjutkan riset.',
                'Producing computer science graduates who master software engineering, artificial intelligence, and system security — ready for industry careers and advanced research.'
            ),
            tombol: [[t('Lihat Kurikulum', 'View Curriculum'), urls.kurikulum ?? '/kurikulum'], [t('Info Pendaftaran', 'Admissions Info'), urls.pmb ?? '/pmb', true]],
            // Foto papan nama kampus berukuran kecil (691 px) → satu ukuran saja, bingkai 16:9 agar tulisan tidak terpotong
            foto: 'gerbang', tunggal: true, rasio: '16 / 9',
            alt: 'Papan nama Institut Teknologi Del dengan logo Del di gerbang kampus',
        },
        {
            eyebrow: t('Kampus Institut Teknologi Del', 'Institut Teknologi Del Campus'),
            judul: t('Belajar di Kampus Tepi Danau Toba', 'Study on the Shores of Lake Toba'),
            lead: t('Lingkungan kampus yang asri dan tenang untuk fokus belajar, berkarya, dan berinovasi.', 'A serene and green campus environment to focus on learning, creating, and innovating.'),
            tombol: [[t('Profil Prodi', 'Program Profile'), urls.profil ?? '/profil']],
            foto: 'kampus', alt: 'Monumen dan kolam air mancur di taman kampus Institut Teknologi Del',
        },
        {
            eyebrow: t('Fasilitas Kampus', 'Campus Facilities'),
            judul: t('Gedung Kuliah Berpanel Surya', 'Solar-Powered Lecture Buildings'),
            lead: t('Ruang kuliah dan laboratorium dengan pemandangan Danau Toba, mendukung kampus yang ramah lingkungan.', 'Lecture halls and laboratories overlooking Lake Toba, supporting an eco-friendly campus.'),
            tombol: [[t('Lihat Profil', 'View Profile'), urls.profil ?? '/profil']],
            foto: 'gedung', alt: 'Gedung kuliah beratap panel surya di depan lapangan rumput kampus',
        },
        {
            eyebrow: t('Ruang Terbuka', 'Open Spaces'),
            judul: t('Teater Terbuka untuk Berekspresi', 'Open Theater for Expression'),
            lead: t('Tempat diskusi, pentas seni, dan kegiatan mahasiswa di ruang terbuka kampus.', 'A space for discussions, art performances, and student activities in the open campus area.'),
            tombol: [[t('Lihat Kegiatan', 'View Events'), urls.kegiatan ?? '/kegiatan']],
            foto: 'teater', alt: 'Tribun melingkar teater terbuka kampus dengan pergola bata',
        },
        {
            eyebrow: t('Mahasiswa Informatika', 'Informatics Students'),
            judul: t('Satu Angkatan, Satu Semangat', 'One Cohort, One Spirit'),
            lead: t('Solid di kelas, di lab, dan di setiap proyek — itulah keluarga besar Informatika.', 'Solid in class, in the lab, and in every project — that is the Informatics family.'),
            tombol: [[t('Kenali Mahasiswa', 'Meet Our Students'), urls.mahasiswa ?? '/mahasiswa']],
            foto: 'angkatan', alt: 'Mahasiswa Informatika berjaket angkatan berdiri membelakangi kamera di tribun teater terbuka',
        },
        {
            eyebrow: t('Penerimaan Mahasiswa Baru', 'New Student Admissions'),
            judul: t('Bergabung Bersama Keluarga Besar IT Del', 'Join the IT Del Community'),
            lead: t('Kenali jalur pendaftaran, kurikulum, beasiswa, dan prospek karier lulusan.', 'Explore admission tracks, curriculum, scholarships, and graduate career prospects.'),
            tombol: [[t('Info PMB', 'Admissions Info'), urls.pmb ?? '/pmb']],
            foto: 'pmb', alt: 'Foto bersama sivitas akademika IT Del pada perayaan Dies Natalis di tepi Danau Toba',
        },
        {
            eyebrow: t('Kehidupan Kampus', 'Campus Life'),
            judul: t('Tumbuh Bersama, Berkarya Bersama', 'Grow Together, Create Together'),
            lead: t('Kegiatan himpunan, kompetisi, dan pengabdian yang membentuk karakter dan jejaring.', 'Student association activities, competitions, and community service that build character and networks.'),
            tombol: [[t('Lihat Kegiatan', 'View Events'), urls.kegiatan ?? '/kegiatan']],
            foto: 'kehidupan', alt: 'Mahasiswa berfoto bersama di bawah pohon dengan latar Danau Toba',
        },
        {
            eyebrow: t('Wisuda Informatika', 'Informatics Graduation'),
            judul: t('Siap Berkarier dan Berdampak', 'Ready to Build Careers and Impact'),
            lead: `${tracer}${t('Selamat kepada para wisudawan Informatika!', 'Congratulations to all Informatics graduates!')}`,
            tombol: [[t('Jejak Alumni', 'Alumni Stories'), urls.alumni ?? '/alumni']],
            foto: 'wisuda', alt: 'Wisudawan Informatika bertoga berfoto bersama di depan spanduk Informatics',
        },
    ];
}

// Ikon garis untuk akses cepat (menggantikan emoji, sesuai Figma).
const IKON_CEPAT = {
    kalender: <><rect x="3.5" y="5" width="17" height="15" rx="2" /><path d="M3.5 10h17M8 3v4M16 3v4" /></>,
    toga: <><path d="M2.5 9.5 12 5l9.5 4.5L12 14z" /><path d="M6.5 11.5V16c1.6 1.4 3.4 2 5.5 2s3.9-.6 5.5-2v-4.5M21.5 9.5V14" /></>,
    buku: <><path d="M12 6.5C10 5 7.5 4.5 3.5 4.5v14c4 0 6.5.5 8.5 2 2-1.5 4.5-2 8.5-2v-14c-4 0-6.5.5-8.5 2z" /><path d="M12 6.5v14" /></>,
    kompas: <><circle cx="12" cy="12" r="8.5" /><path d="m15.5 8.5-2 5-5 2 2-5z" /></>,
};
function IkonCepat({ nama }) {
    return (
        <span className="bd-quick-ic" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round">{IKON_CEPAT[nama]}</svg>
        </span>
    );
}

export default function Beranda({
    statistik = {},
    kelompokKeahlian = [],
    profil = null,
    dosen = [],
    penelitianTerbaru = null,
    publikasiTerbaru = null,
    pkmTerbaru = null,
    kegiatan = [],
    berita = [],
    pengumuman = [],
    kepakaran = { total_dosen: 0, per_kk: [] },
    ringkasan = { mahasiswa_aktif: 0, alumni: 0 },
    mitra = [],
    urls = {},
}) {
    const { isEn, t, namaKk } = useI18n();
    const SLIDES = buatSlides(statistik, urls, t);
    const [aktif, setAktif] = useState(0);
    // Putar otomatis berhenti saat kursor/fokus ada di carousel, dan mati total bila pengguna memilih "kurangi animasi".
    const [kurangiGerak] = useState(() => (typeof window !== 'undefined' && window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) || false);
    const [hover, setHover] = useState(false);
    const heroRef = useRef(null);

    useEffect(() => {
        if (SLIDES.length < 2 || kurangiGerak || hover) return undefined;
        const t = setInterval(() => setAktif((c) => (c + 1) % SLIDES.length), 6000);
        return () => clearInterval(t);
    }, [kurangiGerak, hover, SLIDES.length]);

    // Parallax: saat halaman digulir, foto & teks hero bergerak dengan kecepatan berbeda.
    // Nilai --plx (0 = hero di atas layar, 1 = hero sudah lewat) dipakai di tema-publik.css.
    useEffect(() => {
        const el = heroRef.current;
        if (!el || kurangiGerak) return undefined;
        let bingkai = 0;
        const hitung = () => {
            bingkai = 0;
            const r = el.getBoundingClientRect();
            const p = Math.min(1, Math.max(0, -r.top / Math.max(1, r.height)));
            el.style.setProperty('--plx', p.toFixed(3));
        };
        const saatGulir = () => { if (!bingkai) bingkai = requestAnimationFrame(hitung); };
        hitung();
        window.addEventListener('scroll', saatGulir, { passive: true });
        window.addEventListener('resize', saatGulir);
        return () => {
            window.removeEventListener('scroll', saatGulir);
            window.removeEventListener('resize', saatGulir);
            if (bingkai) cancelAnimationFrame(bingkai);
        };
    }, [kurangiGerak]);

    const geser = (i) => setAktif((i + SLIDES.length) % SLIDES.length);

    const risetTerbaru = [
        penelitianTerbaru ? [`Penelitian · ${tahun(penelitianTerbaru.mulai) || '–'}`, penelitianTerbaru.judul] : null,
        publikasiTerbaru ? [`${publikasiTerbaru.jenis ?? 'Publikasi'} · ${publikasiTerbaru.indeks ?? publikasiTerbaru.tahun}`.trim(), publikasiTerbaru.judul] : null,
        pkmTerbaru ? [`Pengabdian · ${tahun(pkmTerbaru.tanggal) || '–'}`, pkmTerbaru.judul] : null,
    ].filter(Boolean);

    const dosenTampil = dosen.slice(0, 4);
    const beritaTampil = berita.slice(0, 3);
    const pengumumanTampil = pengumuman.slice(0, 5);

    return (
        <LayoutPublik judul={t('Beranda', 'Home')} deskripsi={t('Website resmi Program Studi S1 Informatika', 'Official website of the Bachelor of Informatics Study Program')}>
            {/* HERO + CAROUSEL */}
            <section
                ref={heroRef}
                className="bd-hero"
                aria-roledescription="carousel"
                aria-label="Sorotan program studi"
                onMouseEnter={() => setHover(true)}
                onMouseLeave={() => setHover(false)}
                onFocusCapture={() => setHover(true)}
                onBlurCapture={() => setHover(false)}
            >
                <div className="container">
                    <div className="bd-slides">
                        {SLIDES.map((s, n) => (
                            <div key={n} className="bd-slide" role="group" aria-roledescription="slide" aria-label={`${n + 1} dari ${SLIDES.length}`} hidden={n !== aktif}>
                                <div className="bd-hero-text">
                                    <span className="bd-eyebrow">{s.eyebrow}</span>
                                    {s.utama ? (
                                        isEn ? (
                                            <h1><span className="bd-c-blue">Bachelor</span> of<br /><span className="bd-grad-text">Informatics</span></h1>
                                        ) : (
                                            <h1>Program Studi <span className="bd-c-blue">S1</span><br /><span className="bd-grad-text">Informatika</span></h1>
                                        )
                                    ) : (
                                        <h2 className="bd-hero-title">{s.judul}</h2>
                                    )}
                                    <p className="bd-lead">{s.lead}</p>
                                    <div className="row">
                                        {s.tombol.map(([teks, href, garis]) => (
                                            <Link key={teks} className={`bd-btn ${garis ? 'bd-btn-outline' : 'bd-btn-grad'}`} href={href}>{teks}</Link>
                                        ))}
                                    </div>
                                </div>
                                <div className="bd-hero-art bd-hero-foto">
                                    {/* Panah ‹ › ada di sisi kiri-kanan foto dan muncul saat kursor di atas foto (lihat tema-publik.css) */}
                                    <div className="bd-foto-bingkai" style={s.rasio ? { aspectRatio: s.rasio } : undefined}>
                                        <img
                                            src={`/assets/img/beranda/slide-${s.foto}.jpg`}
                                            srcSet={s.tunggal ? undefined : `/assets/img/beranda/slide-${s.foto}-640.jpg 640w, /assets/img/beranda/slide-${s.foto}.jpg 1200w`}
                                            sizes={s.tunggal ? undefined : '(min-width: 900px) 520px, 92vw'}
                                            width={s.tunggal ? 514 : 1200} height={s.tunggal ? 289 : 900} alt={s.alt}
                                            loading={Math.abs(n - aktif) > 1 ? 'lazy' : undefined}
                                        />
                                        {SLIDES.length > 1 && (
                                            <>
                                                <button className="bd-panah bd-panah-kiri" type="button" aria-label="Slide sebelumnya" onClick={() => geser(aktif - 1)}>
                                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14.5 6-6 6 6 6" /></svg>
                                                </button>
                                                <button className="bd-panah bd-panah-kanan" type="button" aria-label="Slide berikutnya" onClick={() => geser(aktif + 1)}>
                                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9.5 6 6 6-6 6" /></svg>
                                                </button>
                                            </>
                                        )}
                                    </div>
                                    <div className="bd-carousel-bar bd-carousel-under-foto">
                                        <div className="bd-dots">
                                            {SLIDES.map((_, idx) => (
                                                <button key={idx} type="button" aria-label={`Ke slide ${idx + 1}`} aria-current={idx === aktif ? 'true' : undefined} onClick={() => geser(idx)} />
                                            ))}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>

                    <nav className="bd-quick" aria-label={t('Akses cepat', 'Quick access')}>
                        <Link href={urls.kalender ?? '/kalender'}><IkonCepat nama="kalender" />{t('Kalender Akademik', 'Academic Calendar')}</Link>
                        <Link href={urls.pmb ?? '/pmb'}><IkonCepat nama="toga" />{t('Info Penerimaan Mahasiswa Baru', 'New Student Admissions')}</Link>
                        <Link href={urls.kurikulum ?? '/kurikulum'}><IkonCepat nama="buku" />{t('Kurikulum & RPS', 'Curriculum & Syllabus')}</Link>
                        <Link href={urls.profil ?? '/profil'}><IkonCepat nama="kompas" />{t('Profil & Visi Misi', 'Profile & Vision Mission')}</Link>
                    </nav>
                </div>
            </section>

            {/* STATISTIK */}
            <section className="bd-stats" aria-label={t('Angka program studi', 'Study program figures')}>
                <div className="container">
                    <div className="grid-4">
                        <div className="bd-stat"><div className="n">{statistik.akreditasi ?? '–'}</div><div className="l">{t('Peringkat akreditasi BAN-PT / LAM INFOKOM', 'BAN-PT / LAM INFOKOM Accreditation')}</div></div>
                        <div className="bd-stat"><div className="n">{statistik.dosen ?? '–'}</div><div className="l">{t('Dosen tetap', 'Permanent lecturers')}{statistik.doktor !== undefined ? t(`, ${statistik.doktor} bergelar doktor`, `, ${statistik.doktor} holding a doctorate`) : ''}</div></div>
                        <div className="bd-stat"><div className="n">{statistik.mahasiswa ?? '–'}</div><div className="l">{t('Mahasiswa aktif', 'Active students')}</div></div>
                        <div className="bd-stat"><div className="n">{statistik.tracer !== undefined && statistik.tracer !== null ? `${statistik.tracer}%` : '–'}</div><div className="l">{t('Lulusan bekerja ≤ 6 bulan (tracer study)', 'Graduates employed ≤ 6 months (tracer study)')}</div></div>
                    </div>
                </div>
            </section>

            {/* PB-35 · STATISTIK KEPAKARAN DOSEN & ALUMNI (dihitung otomatis dari database, tanpa data pribadi) */}
            <section className="bd-section bd-statistik" aria-labelledby="judul-statistik">
                <div className="container">
                    <div className="bd-head"><div><h2 id="judul-statistik">{t('Statistik Kepakaran & Lulusan', 'Expertise & Graduate Statistics')}</h2><p>{t('Diperbarui otomatis dari data prodi.', 'Automatically updated from study program records.')}</p></div></div>
                    <div className="bd-split">
                        <div className="bd-card bd-panel">
                            <h3 style={{ margin: 0 }}>{t('Dosen per Kelompok Keahlian', 'Lecturers by Expertise Group')}</h3>
                            {kepakaran.per_kk.length > 0 && kepakaran.total_dosen > 0 ? (
                                <ul className="bd-bar-list">
                                    {kepakaran.per_kk.map((k) => {
                                        const labelKk = namaKk(k.kode, k.nama);
                                        return (
                                            <li key={k.nama}>
                                                <span className="bd-bar-label"><span>{k.kode && <span className="bd-code">{k.kode}</span>} {labelKk}</span><strong>{k.jumlah} {t('dosen', k.jumlah === 1 ? 'lecturer' : 'lecturers')}</strong></span>
                                                <span className="bd-bar" role="img" aria-label={`${labelKk}: ${k.jumlah} ${t('dari', 'of')} ${kepakaran.total_dosen} ${t('dosen', 'lecturers')} (${k.persen}%)`}>
                                                    <span style={{ width: `${Math.max(k.persen, k.jumlah ? 3 : 0)}%` }} />
                                                </span>
                                            </li>
                                        );
                                    })}
                                </ul>
                            ) : <Kosong judul={t('Belum ada data kepakaran', 'No expertise data yet')} pesan={t('Statistik tampil setelah dosen dikelompokkan ke kelompok keahlian.', 'Statistics appear after lecturers are assigned to expertise groups.')} ikon="orang" kecil />}
                            <span className="muted" style={{ fontSize: 13 }}>{t(`Total ${kepakaran.total_dosen} dosen yang ditampilkan di situs.`, `Total ${kepakaran.total_dosen} lecturers displayed on the site.`)}</span>
                        </div>
                        <div className="grid-2 bd-ringkas">
                            <div className="bd-stat"><div className="n">{angka(ringkasan.mahasiswa_aktif)}</div><div className="l">{t('Mahasiswa aktif', 'Active students')}</div></div>
                            <div className="bd-stat"><div className="n">{angka(ringkasan.alumni)}</div><div className="l">{t('Alumni (lulusan)', 'Alumni (graduates)')}</div></div>
                            <Link className="bd-link" href={urls.mahasiswa ?? '/mahasiswa'}>{t('Statistik mahasiswa per angkatan →', 'Student statistics by cohort →')}</Link>
                            <Link className="bd-link" href={urls.alumni ?? '/alumni'}>{t('Tracer study alumni →', 'Alumni tracer study →')}</Link>
                        </div>
                    </div>
                </div>
            </section>

            {/* LAYANAN AKADEMIK */}
            <section className="bd-section">
                <div className="container">
                    <div className="bd-head"><div><h2>{t('Layanan Akademik Cepat', 'Quick Academic Services')}</h2><p>{t('Semua yang mahasiswa aktif butuhkan, satu klik.', 'Everything active students need, one click away.')}</p></div></div>
                    <div className="grid-4">
                        <Link className="bd-card bd-service" href={urls.kalender ?? '/kalender'}><strong>{t('Kalender Akademik', 'Academic Calendar')}</strong><span>{t('Jadwal KRS, UTS, UAS, dan wisuda semester ini.', 'Course registration, midterms, finals, and graduation schedule.')}</span></Link>
                        <Link className="bd-card bd-service" href={`${urls.layanan ?? '/layanan'}#jadwal`}><strong>{t('Jadwal Kuliah', 'Class Schedule')}</strong><span>{t('Jadwal per kelas, ruang, dan dosen pengampu.', 'Schedule by class, room, and lecturer.')}</span></Link>
                        <Link className="bd-card bd-service" href={`${urls.layanan ?? '/layanan'}#ta`}><strong>{t('Tugas Akhir / Skripsi', 'Final Project / Thesis')}</strong><span>{t('Alur, template, pendaftaran seminar & sidang.', 'Workflow, templates, seminar & defense registration.')}</span></Link>
                        <Link className="bd-card bd-service" href={`${urls.layanan ?? '/layanan'}#kp`}><strong>{t('Kerja Praktik & MBKM', 'Internship & MBKM')}</strong><span>{t('Syarat, mitra, dan konversi SKS.', 'Requirements, partners, and credit conversion.')}</span></Link>
                        <Link className="bd-card bd-service" href={`${urls.layanan ?? '/layanan'}#surat`}><strong>{t('Layanan Surat', 'Letter Services')}</strong><span>{t('Surat aktif kuliah, rekomendasi, izin riset.', 'Enrollment certificates, recommendation letters, research permits.')}</span></Link>
                        <Link className="bd-card bd-service" href={`${urls.layanan ?? '/layanan'}#unduhan`}><strong>{t('Unduhan Formulir', 'Form Downloads')}</strong><span>{t('Formulir dan panduan akademik terbaru.', 'Latest academic forms and guidelines.')}</span></Link>
                        <Link className="bd-card bd-service" href={`${urls.layanan ?? '/layanan'}#wali`}><strong>{t('Dosen Wali', 'Academic Advisor')}</strong><span>{t('Cari dosen pembimbing akademik Anda.', 'Find your academic advisor.')}</span></Link>
                        <Link className="bd-card bd-service" href={`${urls.layanan ?? '/layanan'}#beasiswa`}><strong>{t('Beasiswa', 'Scholarships')}</strong><span>{t('Info beasiswa internal dan eksternal.', 'Internal and external scholarship information.')}</span></Link>
                    </div>
                </div>
            </section>

            {/* BIDANG PEMINATAN */}
            <section className="bd-section bd-pt0">
                <div className="container">
                    <div className="bd-head">
                        <div><h2>{t('Bidang Peminatan', 'Specializations')}</h2><p>{t('Kelompok keahlian dan mata kuliah pilihan.', 'Expertise groups and elective courses.')}</p></div>
                        <Link className="bd-link" href={urls.kurikulum ?? '/kurikulum'}>{t('Struktur kurikulum & RPS →', 'Curriculum structure & syllabus →')}</Link>
                    </div>
                    <div className="grid-4">
                        {kelompokKeahlian.length > 0 ? kelompokKeahlian.map((kk, i) => (
                            <article key={kk.kode ?? i} className="bd-card bd-kk">
                                <img src={`/assets/img/beranda/peminatan-${(i % 4) + 1}.png`} width="274" height="136" alt="" loading="lazy" />
                                <div className="body">
                                    <span className="bd-code">{kk.kode}</span>
                                    <h3>{namaKk(kk.kode, kk.nama)}</h3>
                                    {kk.deskripsi && <p>{kk.deskripsi}</p>}
                                    {kk.lab && <span className="bd-lab">Lab: {kk.lab}</span>}
                                </div>
                            </article>
                        )) : <Kosong judul={t('Belum ada bidang peminatan', 'No specializations yet')} pesan={t('Kelompok keahlian akan tampil di sini setelah diisi melalui panel admin.', 'Expertise groups will appear here once added in the admin panel.')} ikon="dokumen" />}
                    </div>
                </div>
            </section>

            {/* PROFIL LULUSAN */}
            <section className="bd-band">
                <div className="container bd-split">
                    <div className="bd-band-text">
                        <span className="bd-eyebrow bd-eyebrow-gold">{t('Visi · Misi · CPL', 'Vision · Mission · Outcomes')}</span>
                        <h2>{t('Profil Lulusan & Capaian Pembelajaran', 'Graduate Profiles & Learning Outcomes')}</h2>
                        <p>{profil?.visi ? `${t('Visi', 'Vision')}: ${profil.visi} ` : ''}{t('Profil lulusan dan CPL disusun mengacu pada KKNI level 6 dan rekomendasi APTIKOM.', 'Graduate profiles and learning outcomes are aligned with KKNI Level 6 and APTIKOM recommendations.')}</p>
                        <Link className="bd-link bd-link-light" href={urls.profil ?? '/profil'}>{t('Baca visi, misi & tujuan lengkap →', 'Read full vision, mission & objectives →')}</Link>
                    </div>
                    <div className="bd-glass-grid">
                        <div className="bd-glass"><strong>Software Engineer</strong><span>{t('Merancang dan membangun aplikasi berkualitas dalam tim.', 'Designing and building quality software applications in teams.')}</span></div>
                        <div className="bd-glass"><strong>Data Scientist / AI Engineer</strong><span>{t('Mengolah data dan membangun model cerdas.', 'Processing data and building intelligent models.')}</span></div>
                        <div className="bd-glass"><strong>Network &amp; Security Engineer</strong><span>{t('Mengamankan dan mengelola infrastruktur TI.', 'Securing and managing IT infrastructure.')}</span></div>
                        <div className="bd-glass"><strong>{t('Akademisi & Peneliti', 'Academic & Researcher')}</strong><span>{t('Siap melanjutkan studi S2 dan riset informatika.', 'Ready for graduate studies and informatics research.')}</span></div>
                    </div>
                </div>
            </section>

            {/* DOSEN */}
            <section className="bd-section">
                <div className="container">
                    <div className="bd-head">
                        <div><h2>{t('Dosen Unggulan & Kepakaran', 'Featured Lecturers & Expertise')}</h2><p>{t('Profil terhubung ke SINTA, Google Scholar, dan ORCID.', 'Profiles linked to SINTA, Google Scholar, and ORCID.')}</p></div>
                        <Link className="bd-link" href={urls.dosen ?? '/dosen'}>{t('Semua dosen →', 'All lecturers →')}</Link>
                    </div>
                    <div className="grid-4">
                        {dosenTampil.length > 0 ? dosenTampil.map((d) => (
                            <Link key={d.id} className="bd-card bd-dosen" href={`/dosen/${d.id}`}>
                                <span className="bd-avatar">{inisial(d.nama)}</span>
                                <span className="info">
                                    <strong>{namaDosen(d)}</strong>
                                    <span className="jab">{d.jabatan_fungsional}</span>
                                    {d.bidang_keahlian && <span className="bid">{d.bidang_keahlian}</span>}
                                </span>
                            </Link>
                        )) : <Kosong judul={t('Belum ada data dosen', 'No lecturer data yet')} pesan={t('Profil dosen akan tampil di sini setelah diisi melalui panel admin.', 'Lecturer profiles will appear here once added in the admin panel.')} ikon="orang" />}
                    </div>
                </div>
            </section>

            {/* AGENDA KEGIATAN BERANDA */}
            {kegiatan.length > 0 && (
                <section className="bd-section bd-pt0" id="agenda-beranda">
                    <div className="container">
                        <div className="bd-head">
                            <div><h2>{t('Agenda Kegiatan', 'Upcoming Events')}</h2><p>{t('Seminar, workshop, dan kegiatan akademik pilihan program studi.', 'Featured seminars, workshops, and academic events.')}</p></div>
                            <Link className="bd-link" href={urls.kegiatan ?? '/kegiatan'}>{t('Semua kegiatan →', 'All events →')}</Link>
                        </div>
                        <div className="grid-4">
                            {kegiatan.map((k) => (
                                <Link key={k.id} className="bd-card bd-panel" href={`/kegiatan/${k.id}`}>
                                    <span className="bd-code bd-code-muted">{k.kategori}</span>
                                    <strong style={{ color: 'var(--ink)', fontSize: 16 }}>{k.judul}</strong>
                                    <span className="muted" style={{ fontSize: 13 }}>{tanggalPanjang(k.mulai)}{k.lokasi_tautan ? ` · ${k.lokasi_tautan}` : ''}</span>
                                    <span className="more">{t('Lihat detail →', 'View details →')}</span>
                                </Link>
                            ))}
                        </div>
                    </div>
                </section>
            )}

            {/* PENELITIAN & KERJA SAMA */}
            <section className="bd-section bd-pt0">
                <div className="container bd-split">
                    <div className="bd-card bd-panel">
                        <h2>{t('Penelitian & Pengabdian', 'Research & Community Service')}</h2>
                        {risetTerbaru.length > 0 ? (
                            <ul className="bd-list">
                                {risetTerbaru.map(([label, judul], i) => (
                                    <li key={i}><span className="bd-code bd-code-muted">{label}</span><strong>{judul}</strong></li>
                                ))}
                            </ul>
                        ) : <Kosong judul={t('Belum ada data riset', 'No research data yet')} pesan={t('Penelitian, publikasi, dan pengabdian terbaru akan tampil di sini.', 'Latest research, publications, and community service will appear here.')} ikon="dokumen" kecil />}
                        <Link className="bd-link" href={urls.riset ?? '/riset'}>{t('Semua penelitian →', 'All research →')}</Link>
                    </div>
                    <div className="bd-card bd-panel">
                        <h2>{t('Kerja Sama & Mitra Industri', 'Partnerships & Industry')}</h2>
                        <p className="bd-panel-sub">{t('Mitra magang, MBKM, sertifikasi, dan riset bersama.', 'Internship, MBKM, certification, and joint research partners.')}</p>
                        {mitra.length > 0 ? (
                            <ul className="bd-logos bd-mitra" aria-label={t('Sebagian mitra program studi', 'Some of our partners')}>
                                {mitra.map((m) => (
                                    <li key={m.id}>{m.logo_url ? <img src={m.logo_url} alt={m.nama} loading="lazy" /> : <span>{m.nama}</span>}</li>
                                ))}
                            </ul>
                        ) : <Kosong judul={t('Belum ada data mitra', 'No partners yet')} pesan={t('Mitra kerja sama program studi akan tampil di sini.', 'Partners of the study program will appear here.')} ikon="dokumen" kecil />}
                        <div className="row" style={{ gap: 18, flexWrap: 'wrap' }}>
                            {mitra.length > 0 && <Link className="bd-link" href={urls.mitra ?? '/profil#mitra'}>{t('Semua mitra →', 'All partners →')}</Link>}
                            <Link className="bd-link" href={urls.kerjaSama ?? '/formulir/kerja-sama'}>{t('Ajukan kerja sama →', 'Propose partnership →')}</Link>
                        </div>
                    </div>
                </div>
            </section>

            {/* BERITA & PENGUMUMAN */}
            <section className="bd-section bd-ruled">
                <div className="container bd-split">
                    <div>
                        <div className="bd-head bd-head-tight"><h2>{t('Berita Prodi', 'Program News')}</h2><Link className="bd-link" href={urls.berita ?? '/berita'}>{t('Semua berita →', 'All news →')}</Link></div>
                        <div className="bd-news">
                            {beritaTampil.length > 0 ? beritaTampil.map((b, i) => (
                                <Link key={b.id ?? i} className="bd-card bd-news-card" href={b.url}>
                                    <img src={b.gambar_url ?? `/assets/img/beranda/berita-${(i % 3) + 1}.png`} width="192" height="149" alt="" loading="lazy" />
                                    <span className="body">
                                        <span className="meta"><span>{b.kategori}</span><span>{tanggalPanjang(b.terbit_pada)}</span></span>
                                        <strong>{b.judul}</strong>
                                        <span className="more">{t('Baca selengkapnya →', 'Read more →')}</span>
                                    </span>
                                </Link>
                            )) : <Kosong judul={t('Belum ada berita', 'No news yet')} ikon="dokumen" kecil />}
                        </div>
                    </div>
                    <div>
                        <div className="bd-head bd-head-tight"><h2>{t('Pengumuman', 'Announcements')}</h2><Link className="bd-link" href={urls.pengumuman ?? '/pengumuman'}>{t('Semua pengumuman →', 'All announcements →')}</Link></div>
                        {pengumumanTampil.length > 0 ? (
                            <ul className="bd-card bd-announce">
                                {pengumumanTampil.map((p, i) => (
                                    <li key={p.id ?? i}>
                                        <Link href={p.url}>
                                            <span className="bd-badge">{p.penting ? t('PENTING', 'IMPORTANT') : 'INFO'}</span>
                                            <span className="txt"><strong>{p.judul}</strong><span>{tanggalPanjang(p.terbit_pada)}</span></span>
                                            <span className="arr" aria-hidden="true">→</span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        ) : <Kosong judul={t('Belum ada pengumuman', 'No announcements yet')} ikon="kalender" kecil />}
                    </div>
                </div>
            </section>

            {/* PENJAMINAN MUTU */}
            <section className="bd-section">
                <div className="container">
                    <div className="bd-mutu">
                        <div>
                            <h2>{t('Penjaminan Mutu & Transparansi', 'Quality Assurance & Transparency')}</h2>
                            <p>{t('Sertifikat akreditasi, dokumen SPMI, survei kepuasan, dan tracer study tersedia untuk publik.', 'Accreditation certificates, internal quality assurance documents, satisfaction surveys, and tracer studies are publicly available.')}</p>
                        </div>
                        <div className="bd-mutu-actions">
                            <Link className="bd-btn bd-btn-outline" href={`${urls.profil ?? '/profil'}#akreditasi`}>{t('Sertifikat Akreditasi', 'Accreditation Certificate')}</Link>
                            <Link className="bd-btn bd-btn-outline" href={urls.alumni ?? '/alumni'}>{t('Tracer Study', 'Tracer Study')}</Link>
                            <Link className="bd-btn bd-btn-outline" href={urls.dokumenMutu ?? '/dokumen-mutu'}>{t('Dokumen SPMI', 'QA Documents')}</Link>
                        </div>
                    </div>
                </div>
            </section>
        </LayoutPublik>
    );
}
