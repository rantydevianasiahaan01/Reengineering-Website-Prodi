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

    // Data dari database — dikirim controller (selama belum ada, tampil "kosong"):
    //   $statistik         : ['akreditasi' => 'Unggul', 'dosen' => 20, 'doktor' => 5, 'mahasiswa' => 400, 'tracer' => 85]
    //   $kelompokKeahlian  : kelompok_keahlian (kode, nama, deskripsi, lab)
    //   $profil            : profil_prodi (visi)
    //   $dosen             : dosen (tampil_publik) — 4 pertama ditampilkan
    //   $penelitianTerbaru, $publikasiTerbaru, $pkmTerbaru : satu baris terbaru masing-masing (boleh null)
    //   $berita            : berita berstatus terbit (judul, slug, gambar, terbit_pada) — 3 terbaru
    //   $pengumuman        : pengumuman berstatus terbit (judul, lampiran, terbit_pada) — 5 terbaru
    $stat = $statistik ?? [];
    $kelompokKeahlian = collect($kelompokKeahlian ?? []);
    $profil = $profil ?? null;
    $dosen = collect($dosen ?? [])->take(4);
    $berita = collect($berita ?? [])->take(3);
    $pengumuman = collect($pengumuman ?? [])->take(5);
    $risetTerbaru = array_filter([
        ($penelitianTerbaru ?? null) ? ['Penelitian · '.\App\Support\Fmt::tahun($penelitianTerbaru->mulai), $penelitianTerbaru->judul] : null,
        ($publikasiTerbaru ?? null) ? [trim(($publikasiTerbaru->jenis ?? 'Publikasi').' · '.($publikasiTerbaru->indeks ?? $publikasiTerbaru->tahun)), $publikasiTerbaru->judul] : null,
        ($pkmTerbaru ?? null) ? ['Pengabdian · '.\App\Support\Fmt::tahun($pkmTerbaru->tanggal), $pkmTerbaru->judul] : null,
    ]);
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
        <div class="bd-stat"><div class="n">{{ $stat['akreditasi'] ?? '–' }}</div><div class="l">Peringkat akreditasi BAN-PT / LAM INFOKOM</div></div>
        <div class="bd-stat"><div class="n">{{ $stat['dosen'] ?? '–' }}</div><div class="l">Dosen tetap{{ isset($stat['doktor']) ? ', '.$stat['doktor'].' bergelar doktor' : '' }}</div></div>
        <div class="bd-stat"><div class="n">{{ $stat['mahasiswa'] ?? '–' }}</div><div class="l">Mahasiswa aktif</div></div>
        <div class="bd-stat"><div class="n">{{ isset($stat['tracer']) ? $stat['tracer'].'%' : '–' }}</div><div class="l">Lulusan bekerja ≤ 6 bulan (tracer study)</div></div>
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
        @forelse ($kelompokKeahlian as $kk)
        <article class="bd-card bd-kk">
            <img src="{{ asset('assets/img/beranda/peminatan-'.($loop->index % 4 + 1).'.png') }}" width="274" height="136" alt="" loading="lazy">
            <div class="body">
                <span class="bd-code">{{ $kk->kode }}</span>
                <h3>{{ $kk->nama }}</h3>
                @if ($kk->deskripsi)<p>{{ $kk->deskripsi }}</p>@endif
                @if ($kk->lab)<span class="bd-lab">Lab: {{ $kk->lab }}</span>@endif
            </div>
        </article>
        @empty
        @include('partials.kosong', ['judul' => 'Belum ada bidang peminatan', 'pesan' => 'Kelompok keahlian akan tampil di sini setelah diisi melalui panel admin.', 'ikon' => 'dokumen'])
        @endforelse
    </div>
</div></section>

{{-- ================= PROFIL LULUSAN ================= --}}
<section class="bd-band"><div class="container bd-split">
    <div class="bd-band-text">
        <span class="bd-eyebrow bd-eyebrow-gold">Visi · Misi · CPL</span>
        <h2>Profil Lulusan &amp; Capaian Pembelajaran</h2>
        <p>@if ($profil?->visi)Visi: {{ $profil->visi }} @endif Profil lulusan dan CPL disusun mengacu pada KKNI level 6 dan rekomendasi APTIKOM.</p>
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
        @forelse ($dosen as $d)
        <a class="bd-card bd-dosen" href="{{ route('public.dosen_profil', $d->id) }}">
            <span class="bd-avatar">{{ \App\Support\Fmt::inisial($d->nama) }}</span>
            <span class="info"><strong>{{ \App\Support\Fmt::namaDosen($d) }}</strong><span class="jab">{{ $d->jabatan_fungsional }}</span>@if ($d->bidang_keahlian)<span class="bid">{{ $d->bidang_keahlian }}</span>@endif</span>
        </a>
        @empty
        @include('partials.kosong', ['judul' => 'Belum ada data dosen', 'pesan' => 'Profil dosen akan tampil di sini setelah diisi melalui panel admin.', 'ikon' => 'orang'])
        @endforelse
    </div>
</div></section>

{{-- ================= PENELITIAN & KERJA SAMA ================= --}}
<section class="bd-section bd-pt0"><div class="container bd-split">
    <div class="bd-card bd-panel">
        <h2>Penelitian &amp; Pengabdian</h2>
        @forelse ($risetTerbaru as [$label, $judul])@if ($loop->first)<ul class="bd-list">@endif
            <li><span class="bd-code bd-code-muted">{{ $label }}</span><strong>{{ $judul }}</strong></li>
        @if ($loop->last)</ul>@endif
        @empty
        @include('partials.kosong', ['judul' => 'Belum ada data riset', 'pesan' => 'Penelitian, publikasi, dan pengabdian terbaru akan tampil di sini.', 'ikon' => 'dokumen', 'kecil' => true])
        @endforelse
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
            @forelse ($berita as $b)
            <a class="bd-card bd-news-card" href="{{ route('public.kegiatan') }}">
                @if ($b->gambar)<img src="{{ asset('storage/'.$b->gambar) }}" width="192" height="149" alt="" loading="lazy">
                @else<img src="{{ asset('assets/img/beranda/berita-'.($loop->index % 3 + 1).'.png') }}" width="192" height="149" alt="" loading="lazy">@endif
                <span class="body">
                    <span class="meta"><span>{{ \App\Support\Fmt::tanggal($b->terbit_pada) }}</span></span>
                    <strong>{{ $b->judul }}</strong>
                    <span class="more">Baca selengkapnya →</span>
                </span>
            </a>
            @empty
            @include('partials.kosong', ['judul' => 'Belum ada berita', 'ikon' => 'dokumen', 'kecil' => true])
            @endforelse
        </div>
    </div>
    <div>
        <div class="bd-head bd-head-tight"><h2>Pengumuman</h2><a class="bd-link" href="#">Semua pengumuman →</a></div>
        @forelse ($pengumuman as $p)@if ($loop->first)<ul class="bd-card bd-announce">@endif
            <li><a href="{{ $p->lampiran ? asset('storage/'.$p->lampiran) : '#' }}"><span class="bd-badge">INFO</span><span class="txt"><strong>{{ $p->judul }}</strong><span>{{ \App\Support\Fmt::tanggal($p->terbit_pada) }}</span></span><span class="arr" aria-hidden="true">→</span></a></li>
        @if ($loop->last)</ul>@endif
        @empty
        @include('partials.kosong', ['judul' => 'Belum ada pengumuman', 'ikon' => 'kalender', 'kecil' => true])
        @endforelse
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
