@extends('layouts.public')
@section('title', 'Kegiatan &amp; Agenda')
@section('description', 'Agenda dan dokumentasi kegiatan Program Studi S1 Informatika')
@section('content')
@php
    use App\Support\Fmt;
    // Data dari database — dikirim controller (selama belum ada, tampil "kosong"):
    //   $agenda   : kegiatan terbit yang akan datang (judul, kategori, mulai, selesai, lokasi_tautan, pembicara, buka_pendaftaran)
    //   $kegiatan : kegiatan terbit yang sudah terlaksana (judul, kategori, mulai, jumlah_hadir, poster)
    //   $foto     : foto galeri (file, alt_text)
    $agenda = collect($agenda ?? [])->sortBy('mulai');
    $kegiatan = collect($kegiatan ?? [])->sortByDesc('mulai');
    $foto = collect($foto ?? []);
    $slugKat = fn ($k) => \Illuminate\Support\Str::slug($k);
@endphp
<section class="page-hero">
@include('partials.hero-art', ['art' => 'orang'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / Kegiatan</div>
<h1>Kegiatan &amp; Agenda Prodi</h1>
<p class="lead">Seminar, kuliah tamu, workshop, kompetisi, pengabdian, dan kegiatan akademik lainnya.</p>
</div></section>
<div class="container stack" style="gap:48px;padding-top:40px;padding-bottom:56px">
<section><h2 style="font-size:26px;margin-bottom:18px">Agenda Mendatang</h2><div class="stack" style="gap:12px">
@forelse ($agenda as $a)
<div class="card agenda"><div class="date-block"><b>{{ Fmt::tanggal($a->mulai, 'd') }}</b><span>{{ Fmt::tanggal($a->mulai, 'M') }}</span></div><div class="info"><span class="eyebrow" style="font-size:12px">{{ $a->kategori }}</span><strong style="color:var(--ink);font-size:17px">{{ $a->judul }}</strong><span class="muted" style="font-size:14px">{{ collect([Fmt::tanggal($a->mulai, 'H.i').($a->selesai ? '–'.Fmt::tanggal($a->selesai, 'H.i') : ''), $a->lokasi_tautan, $a->pembicara ? 'Pembicara: '.$a->pembicara : null])->filter()->implode(' · ') }}</span></div>@if ($a->buka_pendaftaran)<a class="btn btn-dark btn-sm" href="{{ route('public.kegiatan_lihat', $a->id) }}#daftar">Daftar<span class="sr-only"> {{ $a->judul }}</span></a>@else<a class="btn btn-outline btn-sm" href="{{ route('public.kegiatan_lihat', $a->id) }}">Detail<span class="sr-only"> {{ $a->judul }}</span></a>@endif</div>
@empty
@include('partials.kosong', ['judul' => 'Belum ada agenda mendatang', 'ikon' => 'kalender', 'kecil' => true])
@endforelse
</div></section>
<section><div class="row-between section-head"><h2 style="font-size:26px">Kegiatan Terlaksana</h2>
@if ($kegiatan->isNotEmpty())<div class="chips" role="group" aria-label="Filter kategori kegiatan" data-filter="cat"><button class="chip" type="button" data-value="semua" aria-pressed="true">Semua</button>@foreach ($kegiatan->pluck('kategori')->unique() as $k)<button class="chip" type="button" data-value="{{ $slugKat($k) }}" aria-pressed="false">{{ $k }}</button>@endforeach</div>@endif
</div>
<div class="grid-auto" data-filter-items="cat">
@forelse ($kegiatan as $k)
<a class="card card-media card-link" href="{{ route('public.kegiatan_lihat', $k->id) }}" data-cat="{{ $slugKat($k->kategori) }}">@if ($k->poster)<img src="{{ asset('storage/'.$k->poster) }}" alt="" loading="lazy" style="width:100%;height:150px;object-fit:cover">@else<span class="ph" style="min-height:150px" aria-hidden="true"></span>@endif<span class="body"><span class="eyebrow" style="font-size:12px">{{ $k->kategori }}</span><strong style="color:var(--ink)">{{ $k->judul }}</strong><span class="muted" style="font-size:13px">{{ Fmt::tanggal($k->mulai) }}@if ($k->jumlah_hadir) · {{ $k->jumlah_hadir }} peserta @endif</span></span></a>
@empty
@include('partials.kosong', ['judul' => 'Belum ada kegiatan', 'pesan' => 'Kegiatan yang sudah terlaksana akan tampil di sini setelah diisi melalui panel admin.', 'ikon' => 'kalender'])
@endforelse
</div></section>
<section><h2 style="font-size:26px;margin-bottom:18px">Galeri Dokumentasi</h2>
<div class="grid-auto-sm">
@forelse ($foto as $f)<figure style="margin:0"><img src="{{ asset('storage/'.$f->file) }}" alt="{{ $f->alt_text }}" loading="lazy" style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:8px">@if ($f->keterangan)<figcaption class="muted" style="font-size:13px;margin-top:4px">{{ $f->keterangan }}</figcaption>@endif</figure>
@empty @include('partials.kosong', ['judul' => 'Belum ada foto dokumentasi', 'ikon' => 'inbox', 'kecil' => true]) @endforelse
</div></section>
</div>
@endsection
