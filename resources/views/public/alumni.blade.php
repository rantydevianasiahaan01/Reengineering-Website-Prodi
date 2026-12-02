@extends('layouts.public')
@section('title', 'Alumni')
@section('description', 'Tracer study, kegiatan alumni, dan lowongan kerja')
@section('content')
@php
    use App\Support\Fmt;
    // Data dari database — dikirim controller (selama belum ada, tampil "kosong"):
    //   $tracer         : rekap tracer study terbaru, mis. ['periode' => '2026', 'responden' => 120, 'angkatan' => '2020–2022',
    //                     'masa_tunggu' => '3,2', 'sesuai' => 72, 'bekerja' => 90, 'kepuasan' => '3,6', 'laporan' => 'tracer/2026.pdf',
    //                     'bidang' => ['Software engineering' => 40, ...], 'instansi' => ['Perusahaan swasta nasional' => 35, ...]]
    //   $kegiatanAlumni : kegiatan_alumni (judul, jenis, tanggal, lokasi, foto, deskripsi)
    //   $cerita         : alumni tampil_cerita + relasi mahasiswa (testimoni, jabatan, instansi)
    //   $lowongan       : lowongan aktif (posisi, perusahaan, jenis, lokasi, tutup, tautan)
    $tracer = $tracer ?? null;
    $kegiatanAlumni = collect($kegiatanAlumni ?? [])->sortByDesc('tanggal');
    $cerita = collect($cerita ?? []);
    $lowongan = collect($lowongan ?? [])->sortBy('tutup');
@endphp
<section class="page-hero">
@include('partials.hero-art', ['art' => 'alumni'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / Alumni</div>
<h1>Alumni Informatika</h1>
<p class="lead">Jejak lulusan, kegiatan ikatan alumni, peluang karier, dan hasil tracer study.</p>
<div class="row" style="margin-top:20px">@if ($tracerAktif ?? false)<a class="btn btn-gold" href="{{ route('public.tracer') }}">Isi Tracer Study</a>@endif<a class="btn btn-ghost-light" href="{{ route('public.formulir_isi', 'jaringan-alumni') }}">Gabung Jaringan Alumni</a></div>
</div></section>
<div class="container stack" style="gap:48px;padding-top:40px;padding-bottom:56px">
<section class="stack">
@if (!$tracer)
<h2 style="font-size:26px">Hasil Tracer Study</h2>
@include('partials.kosong', ['judul' => 'Hasil tracer study belum tersedia', 'pesan' => 'Rekap tracer study akan tampil di sini setelah periode survei ditutup.', 'ikon' => 'dokumen'])
@else
<div><h2 style="font-size:26px">Hasil Tracer Study {{ $tracer['periode'] ?? '' }}</h2><p class="muted">Responden: {{ $tracer['responden'] ?? '–' }} lulusan{{ isset($tracer['angkatan']) ? ' angkatan '.$tracer['angkatan'] : '' }}.</p></div>
<div class="grid-auto-sm"><div class="stat" style="background:var(--surface)"><div class="n">{{ isset($tracer['masa_tunggu']) ? $tracer['masa_tunggu'].' bln' : '–' }}</div><div class="l">Rata-rata masa tunggu kerja pertama</div></div><div class="stat" style="background:var(--surface)"><div class="n">{{ isset($tracer['sesuai']) ? $tracer['sesuai'].'%' : '–' }}</div><div class="l">Bekerja sesuai bidang informatika</div></div><div class="stat" style="background:var(--surface)"><div class="n">{{ isset($tracer['bekerja']) ? $tracer['bekerja'].'%' : '–' }}</div><div class="l">Bekerja / wirausaha / studi lanjut</div></div><div class="stat" style="background:var(--surface)"><div class="n">{{ isset($tracer['kepuasan']) ? $tracer['kepuasan'].'/4' : '–' }}</div><div class="l">Kepuasan pengguna lulusan</div></div></div>
<div class="grid-2">
@foreach (['bidang' => 'Status lulusan saat ini', 'instansi' => 'Jenis instansi tempat bekerja'] as $kunci => $judul)
<div class="card"><h3 style="font-size:17px">{{ $judul }}</h3>
@forelse ($tracer[$kunci] ?? [] as $label => $persen)@if ($loop->first)<ul class="list-plain">@endif<li class="row-between" style="align-items:baseline"><span>{{ $label }}</span><span class="mono">{{ $persen }}%</span></li>@if ($loop->last)</ul>@endif
@empty @include('partials.kosong', ['judul' => 'Belum ada data', 'ikon' => 'dokumen', 'kecil' => true]) @endforelse
</div>
@endforeach
</div>
@isset($tracer['laporan'])<a href="{{ asset('storage/'.$tracer['laporan']) }}" style="font-weight:700">Unduh laporan tracer study lengkap (PDF)</a>@endisset
@endif
</section>
<section><h2 style="font-size:26px;margin-bottom:18px">Kegiatan Alumni</h2>
<div class="grid-4">
@forelse ($kegiatanAlumni as $k)
<div class="card card-media">@if ($k->foto)<img src="{{ asset('storage/'.$k->foto) }}" alt="" loading="lazy" style="width:100%;height:140px;object-fit:cover">@else<span class="ph" style="min-height:140px">[Foto kegiatan]</span>@endif<div class="body"><span class="eyebrow" style="font-size:12px">{{ $k->jenis }}</span><strong style="color:var(--ink)">{{ $k->judul }}</strong>@if ($k->deskripsi)<span style="font-size:14px">{{ \Illuminate\Support\Str::limit($k->deskripsi, 100) }}</span>@endif<span class="muted" style="font-size:13px">{{ collect([Fmt::tanggal($k->tanggal), $k->lokasi])->filter()->implode(' · ') }}</span></div></div>
@empty
@include('partials.kosong', ['judul' => 'Belum ada kegiatan alumni', 'ikon' => 'kalender'])
@endforelse
</div></section>
<section><h2 style="font-size:26px;margin-bottom:18px">Cerita Alumni</h2>
<div class="grid-3">
@forelse ($cerita as $c)
<figure class="card" style="margin:0"><blockquote style="margin:0;font-size:16px;color:var(--ink)">“{{ $c->testimoni }}”</blockquote><figcaption class="row" style="flex-wrap:nowrap"><span class="avatar">{{ Fmt::inisial($c->mahasiswa?->nama) }}</span><span class="stack" style="gap:0"><strong style="color:var(--ink)">{{ $c->mahasiswa?->nama }}@if ($c->mahasiswa?->angkatan), angkatan {{ $c->mahasiswa->angkatan }}@endif</strong><span class="muted" style="font-size:14px">{{ collect([$c->jabatan, $c->instansi])->filter()->implode(' di ') }}</span></span></figcaption></figure>
@empty
@include('partials.kosong', ['judul' => 'Belum ada cerita alumni', 'ikon' => 'orang'])
@endforelse
</div></section>
<section><h2 style="font-size:26px;margin-bottom:18px">Lowongan Kerja &amp; Magang</h2>
@forelse ($lowongan as $l)@if ($loop->first)<div class="card" style="padding-top:4px;padding-bottom:4px"><ul class="list-plain">@endif
<li class="row-between" style="align-items:center"><span class="stack" style="gap:2px"><strong style="color:var(--ink)">{{ $l->posisi }}</strong><span class="muted" style="font-size:14px">{{ collect([$l->perusahaan, $l->lokasi, 'Tutup '.Fmt::tanggal($l->tutup)])->filter()->implode(' · ') }}</span></span><span class="row"><span class="badge badge-outline">{{ $l->jenis }}</span><a href="{{ $l->tautan }}" target="_blank" rel="noopener" style="font-weight:700;font-size:14px">Lamar<span class="sr-only"> {{ $l->posisi }} (tab baru)</span></a></span></li>
@if ($loop->last)</ul></div>@endif
@empty
@include('partials.kosong', ['judul' => 'Belum ada lowongan', 'ikon' => 'inbox'])
@endforelse
</section>
</div>
@endsection
