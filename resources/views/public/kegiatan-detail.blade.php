@extends('layouts.public')
@section('title', '[Seminar nasional informatika]')
@section('description', 'Detail kegiatan Program Studi S1 Informatika')
@section('content')
<section class="page-hero">
@include('partials.hero-art', ['art' => 'kalender'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / <a href="{{ route('public.kegiatan') }}">Kegiatan</a> / Detail</div>
<h1>[Seminar nasional informatika]</h1>
<p class="lead">[Tanggal] · [Tempat] · [xx] peserta</p>
<div class="row" style="margin-top:20px"><a class="btn btn-gold" href="{{ route('public.formulir_isi', 'daftar-kegiatan') }}">Daftar kegiatan</a><a class="btn btn-ghost-light" href="{{ route('public.kegiatan') }}">Semua kegiatan</a></div>
</div></section>
<div class="container stack" style="gap:48px;padding-top:40px;padding-bottom:56px">
<section class="keg-split">
<div class="stack"><h2 style="font-size:30px">Tentang Kegiatan</h2>
<p style="font-size:17px;line-height:1.7">[Deskripsi kegiatan: latar belakang, tujuan, dan sasaran peserta. Konten diisi oleh admin melalui panel Kegiatan.]</p>
<p style="font-size:17px;line-height:1.7">[Rangkuman materi dan hasil kegiatan.]</p></div>
<aside class="card" style="gap:14px"><h2 style="font-size:20px">Informasi</h2>
<dl class="kv" style="font-size:15px"><dt>Tanggal</dt><dd>[tanggal]</dd><dt>Waktu</dt><dd>[08.00–12.00] WIB</dd><dt>Tempat</dt><dd>[Auditorium IT Del]</dd><dt>Pembicara</dt><dd>[Nama pembicara]</dd><dt>Kuota</dt><dd>[xx] peserta</dd><dt>Biaya</dt><dd>Gratis</dd></dl>
<a class="btn btn-solid" href="{{ route('public.formulir_isi', 'daftar-kegiatan') }}">Daftar sekarang</a></aside>
</section>
<section><h2 style="font-size:30px;margin-bottom:18px">Dokumentasi</h2>
<div class="grid-3">@for ($i = 1; $i <= 3; $i++)<span class="ph ph-ilus ph-besar">[Foto dokumentasi {{ $i }}]</span>@endfor</div>
</section>
</div>
@endsection
