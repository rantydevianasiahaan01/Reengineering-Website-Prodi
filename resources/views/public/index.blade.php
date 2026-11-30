@extends('layouts.public')
@section('title', 'Beranda')
@section('description', 'Website resmi Program Studi S1 Informatika')
@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/beranda.css') }}">
<script src="{{ asset('assets/js/beranda.js') }}" defer></script>
@endpush
@section('content')
@php
    // Slide hero (Sprint 3 — desain Figma). Slide 1 sesuai desain; slide 2–8 masih placeholder,
    // ganti isinya (atau kurangi jumlahnya) sesuai konten resmi. Indikator mengikuti jumlah slide.
    $slides = [
        [
            'eyebrow' => 'Program Sarjana · Terakreditasi [Peringkat]',
            'judul'   => 'Program Studi <span class="bd-c-blue">S1</span><br><span class="bd-grad-text">Informatika</span>',
            'lead'    => 'Menghasilkan sarjana komputer yang menguasai rekayasa perangkat lunak, kecerdasan buatan, dan keamanan sistem — siap berkarier di industri maupun melanjutkan riset.',
        ],
    ];
    for ($i = 2; $i <= 8; $i++) {
        $slides[] = [
            'eyebrow' => "Sorotan · [Kategori {$i}]",
            'judul'   => "<span class=\"bd-grad-text\">[Judul slide {$i}]</span>",
            'lead'    => "[Deskripsi singkat slide {$i} — misalnya info PMB, prestasi mahasiswa, atau agenda prodi.]",
        ];
    }

    $peminatan = [
        ['KK-01', 'AI &amp; Sains Data', 'Machine learning, NLP, computer vision, analitik big data.', 'Lab: [Lab AI]'],
        ['KK-02', 'Rekayasa Perangkat Lunak', 'Arsitektur software, DevOps, pengujian, pengembangan web &amp; mobile.', 'Lab: [Lab RPL]'],
        ['KK-03', 'Jaringan &amp; Keamanan', 'Keamanan sistem, forensik digital, cloud, dan jaringan.', 'Lab: [Lab Jarkom]'],
        ['KK-04', 'Sistem Cerdas &amp; IoT', 'Embedded system, robotika, dan Internet of Things.', 'Lab: [Lab IoT]'],
    ];
    $dosen = [
        ['D1', 'Lektor Kepala', 'AI &amp; Sains Data'],
        ['D2', 'Lektor', 'Rekayasa Perangkat Lunak'],
        ['D3', 'Lektor', 'Jaringan &amp; Keamanan'],
        ['D4', 'Asisten Ahli', 'Sistem Cerdas &amp; IoT'],
    ];
    $berita = [
        ['Prestasi', '[Mahasiswa juara kompetisi nasional]'],
        ['Kegiatan', '[Kuliah tamu bersama praktisi]'],
        ['Akreditasi', '[Visitasi akreditasi prodi]'],
    ];
    $pengumuman = [
        ['KRS', 'Batas pengisian KRS semester [Ganjil/Genap]'],
        ['SIDANG', 'Jadwal sidang skripsi periode [bulan]'],
        ['BEASISWA', 'Pendaftaran beasiswa [nama beasiswa]'],
        ['UJIAN', 'Jadwal UAS dan ketentuan ujian'],
        ['MBKM', 'Program magang bersertifikat batch [x]'],
    ];
@endphp

{{-- ================= HERO + CAROUSEL ================= --}}
<section class="bd-hero" aria-roledescription="carousel" aria-label="Sorotan program studi" data-carousel>
<div class="container">
    <div class="bd-slides">
        @foreach ($slides as $n => $s)
        <div class="bd-slide" role="group" aria-roledescription="slide" aria-label="{{ $n + 1 }} dari {{ count($slides) }}" @if ($n > 0) hidden @endif>
            <div class="bd-hero-text">
                <span class="bd-eyebrow">{{ $s['eyebrow'] }}</span>
                @if ($n === 0)<h1>{!! $s['judul'] !!}</h1>@else<h2 class="bd-hero-title">{!! $s['judul'] !!}</h2>@endif
                <p class="bd-lead">{{ $s['lead'] }}</p>
                <span class="bd-term" aria-hidden="true"><span class="bd-term-prompt">$</span> ./mulai --jalur=informatika<span class="bd-term-cursor"></span></span>
                <div class="row">
                    <a class="bd-btn bd-btn-grad" href="{{ route('public.kurikulum') }}">Lihat Kurikulum</a>
                    <a class="bd-btn bd-btn-outline" href="{{ route('public.pmb') }}">Info Pendaftaran</a>
                </div>
            </div>
            <div class="bd-hero-art">
                <img src="{{ asset('assets/img/beranda/hero-ilustrasi.png') }}" width="500" height="370" alt="" @if ($n > 0) loading="lazy" @endif>
            </div>
        </div>
        @endforeach
    </div>

    <div class="bd-carousel-bar">
        <button class="bd-round" type="button" data-carousel-prev aria-label="Slide sebelumnya">‹</button>
        <div class="bd-dots">
            @foreach ($slides as $n => $s)
            <button type="button" data-carousel-dot="{{ $n }}" aria-label="Ke slide {{ $n + 1 }}" @if ($n === 0) aria-current="true" @endif></button>
            @endforeach
        </div>
        <button class="bd-round" type="button" data-carousel-next aria-label="Slide berikutnya">›</button>
        <button class="bd-round bd-pause" type="button" data-carousel-toggle aria-label="Jeda putar otomatis" aria-pressed="false">
            <svg viewBox="0 0 12 12" aria-hidden="true"><rect x="2" y="1.5" width="3" height="9" rx=".5"/><rect x="7" y="1.5" width="3" height="9" rx=".5"/></svg>
        </button>
    </div>

    <nav class="bd-quick" aria-label="Akses cepat">
        <a href="{{ route('public.kalender') }}"><span class="bd-quick-ic" aria-hidden="true">📅</span>Kalender Akademik</a>
        <a href="{{ route('public.pmb') }}"><span class="bd-quick-ic" aria-hidden="true">🎓</span>Info Penerimaan Mahasiswa Baru</a>
        <a href="{{ route('public.kurikulum') }}"><span class="bd-quick-ic" aria-hidden="true">📚</span>Kurikulum &amp; RPS</a>
        <a href="{{ route('public.profil') }}"><span class="bd-quick-ic" aria-hidden="true">🧭</span>Profil &amp; Visi Misi</a>
    </nav>
</div>
</section>

{{-- ================= STATISTIK ================= --}}
<section class="bd-stats" aria-label="Angka program studi"><div class="container">
    <div class="grid-4">
        <div class="bd-stat"><div class="n">[Unggul]</div><div class="l">Peringkat akreditasi BAN-PT / LAM INFOKOM</div></div>
        <div class="bd-stat"><div class="n">[xx]</div><div class="l">Dosen tetap, [x] bergelar doktor</div></div>
        <div class="bd-stat"><div class="n">[xxx]</div><div class="l">Mahasiswa aktif</div></div>
        <div class="bd-stat"><div class="n">[xx]%</div><div class="l">Lulusan bekerja ≤ 6 bulan (tracer study)</div></div>
    </div>
</div></section>

{{-- ================= LAYANAN AKADEMIK ================= --}}
<section class="bd-section"><div class="container">
    <div class="bd-head"><div><h2>Layanan Akademik Cepat</h2><p>Semua yang mahasiswa aktif butuhkan, satu klik.</p></div></div>
    <div class="grid-4">
        <a class="bd-card bd-service" href="{{ route('public.kalender') }}"><strong>Kalender Akademik</strong><span>Jadwal KRS, UTS, UAS, dan wisuda semester ini.</span></a>
        <a class="bd-card bd-service" href="{{ route('public.layanan') }}#jadwal"><strong>Jadwal Kuliah</strong><span>Jadwal per kelas, ruang, dan dosen pengampu.</span></a>
        <a class="bd-card bd-service" href="{{ route('public.layanan') }}#ta"><strong>Tugas Akhir / Skripsi</strong><span>Alur, template, pendaftaran seminar &amp; sidang.</span></a>
        <a class="bd-card bd-service" href="{{ route('public.layanan') }}#kp"><strong>Kerja Praktik &amp; MBKM</strong><span>Syarat, mitra, dan konversi SKS.</span></a>
        <a class="bd-card bd-service" href="{{ route('public.layanan') }}#surat"><strong>Layanan Surat</strong><span>Surat aktif kuliah, rekomendasi, izin riset.</span></a>
        <a class="bd-card bd-service" href="{{ route('public.layanan') }}#unduhan"><strong>Unduhan Formulir</strong><span>Formulir dan panduan akademik terbaru.</span></a>
        <a class="bd-card bd-service" href="{{ route('public.layanan') }}#wali"><strong>Dosen Wali</strong><span>Cari dosen pembimbing akademik Anda.</span></a>
        <a class="bd-card bd-service" href="{{ route('public.layanan') }}#beasiswa"><strong>Beasiswa</strong><span>Info beasiswa internal dan eksternal.</span></a>
    </div>
</div></section>

{{-- ================= BIDANG PEMINATAN ================= --}}
<section class="bd-section bd-pt0"><div class="container">
    <div class="bd-head"><div><h2>Bidang Peminatan</h2><p>Kelompok keahlian dan mata kuliah pilihan.</p></div><a class="bd-link" href="{{ route('public.kurikulum') }}">Struktur kurikulum &amp; RPS →</a></div>
    <div class="grid-4">
        @foreach ($peminatan as $i => [$kode, $judul, $isi, $lab])
        <article class="bd-card bd-kk">
            <img src="{{ asset('assets/img/beranda/peminatan-'.($i + 1).'.png') }}" width="274" height="136" alt="" loading="lazy">
            <div class="body">
                <span class="bd-code">{{ $kode }}</span>
                <h3>{!! $judul !!}</h3>
                <p>{!! $isi !!}</p>
                <span class="bd-lab">{{ $lab }}</span>
            </div>
        </article>
        @endforeach
    </div>
</div></section>

{{-- ================= PROFIL LULUSAN ================= --}}
<section class="bd-band"><div class="container bd-split">
    <div class="bd-band-text">
        <span class="bd-eyebrow bd-eyebrow-gold">Visi · Misi · CPL</span>
        <h2>Profil Lulusan &amp; Capaian Pembelajaran</h2>
        <p>Visi: [Tuliskan visi prodi sesuai dokumen resmi]. Profil lulusan dan CPL disusun mengacu pada KKNI level 6 dan rekomendasi APTIKOM.</p>
        <a class="bd-link bd-link-light" href="{{ route('public.profil') }}">Baca visi, misi &amp; tujuan lengkap →</a>
    </div>
    <div class="bd-glass-grid">
        <div class="bd-glass"><strong>Software Engineer</strong><span>Merancang dan membangun aplikasi berkualitas dalam tim.</span></div>
        <div class="bd-glass"><strong>Data Scientist / AI Engineer</strong><span>Mengolah data dan membangun model cerdas.</span></div>
        <div class="bd-glass"><strong>Network &amp; Security Engineer</strong><span>Mengamankan dan mengelola infrastruktur TI.</span></div>
        <div class="bd-glass"><strong>Akademisi &amp; Peneliti</strong><span>Siap melanjutkan studi S2 dan riset informatika.</span></div>
    </div>
</div></section>

{{-- ================= DOSEN ================= --}}
<section class="bd-section"><div class="container">
    <div class="bd-head"><div><h2>Dosen &amp; Kepakaran</h2><p>Profil terhubung ke SINTA, Google Scholar, dan ORCID.</p></div><a class="bd-link" href="{{ route('public.dosen') }}">Semua dosen →</a></div>
    <div class="grid-4">
        @foreach ($dosen as $i => [$kode, $jabatan, $bidang])
        <a class="bd-card bd-dosen" href="{{ route('public.dosen_detail') }}">
            <span class="bd-avatar">{{ $kode }}</span>
            <span class="info"><strong>[Nama Dosen {{ $i + 1 }}, gelar]</strong><span class="jab">{{ $jabatan }}</span><span class="bid">{!! $bidang !!}</span></span>
        </a>
        @endforeach
    </div>
</div></section>

{{-- ================= PENELITIAN & KERJA SAMA ================= --}}
<section class="bd-section bd-pt0"><div class="container bd-split">
    <div class="bd-card bd-panel">
        <h2>Penelitian &amp; Pengabdian</h2>
        <ul class="bd-list">
            <li><span class="bd-code bd-code-muted">Hibah · [Tahun]</span><strong>[Judul penelitian unggulan dosen dan mahasiswa]</strong></li>
            <li><span class="bd-code bd-code-muted">Jurnal · SINTA [x]</span><strong>[Judul publikasi terbaru]</strong></li>
            <li><span class="bd-code bd-code-muted">Pengabdian</span><strong>[Kegiatan pengabdian kepada masyarakat]</strong></li>
        </ul>
        <a class="bd-link" href="{{ route('public.riset') }}">Semua penelitian →</a>
    </div>
    <div class="bd-card bd-panel">
        <h2>Kerja Sama &amp; Mitra Industri</h2>
        <p class="bd-panel-sub">Mitra magang, MBKM, sertifikasi, dan riset bersama.</p>
        <div class="bd-logos">
            @for ($i = 0; $i < 6; $i++)<span>[Logo mitra]</span>@endfor
        </div>
        <a class="bd-link" href="{{ route('public.formulir_isi', 'kerja-sama') }}">Ajukan kerja sama →</a>
    </div>
</div></section>

{{-- ================= BERITA & PENGUMUMAN ================= --}}
<section class="bd-section bd-ruled"><div class="container bd-split">
    <div>
        <div class="bd-head bd-head-tight"><h2>Berita Prodi</h2><a class="bd-link" href="{{ route('public.kegiatan') }}">Semua berita →</a></div>
        <div class="bd-news">
            @foreach ($berita as $i => [$tag, $judul])
            <a class="bd-card bd-news-card" href="{{ route('public.kegiatan') }}">
                <img src="{{ asset('assets/img/beranda/berita-'.($i + 1).'.png') }}" width="192" height="149" alt="[Foto kegiatan]" loading="lazy">
                <span class="body">
                    <span class="meta"><span class="bd-tag">{{ $tag }}</span><span>[Tanggal]</span></span>
                    <strong>{{ $judul }}</strong>
                    <span class="more">Baca selengkapnya →</span>
                </span>
            </a>
            @endforeach
        </div>
    </div>
    <div>
        <div class="bd-head bd-head-tight"><h2>Pengumuman</h2><a class="bd-link" href="#">Semua pengumuman →</a></div>
        <ul class="bd-card bd-announce">
            @foreach ($pengumuman as [$kat, $judul])
            <li><a href="#"><span class="bd-badge">{{ $kat }}</span><span class="txt"><strong>{{ $judul }}</strong><span>[Tanggal]</span></span><span class="arr" aria-hidden="true">→</span></a></li>
            @endforeach
        </ul>
    </div>
</div></section>

{{-- ================= PENJAMINAN MUTU ================= --}}
<section class="bd-section"><div class="container">
    <div class="bd-mutu">
        <div><h2>Penjaminan Mutu &amp; Transparansi</h2><p>Sertifikat akreditasi, dokumen SPMI, survei kepuasan, dan tracer study tersedia untuk publik.</p></div>
        <div class="bd-mutu-actions">
            <a class="bd-btn bd-btn-outline" href="{{ route('public.profil') }}#akreditasi">Sertifikat Akreditasi</a>
            <a class="bd-btn bd-btn-outline" href="{{ route('public.alumni') }}">Tracer Study</a>
            <a class="bd-btn bd-btn-outline" href="#">Dokumen SPMI</a>
        </div>
    </div>
</div></section>
@endsection
