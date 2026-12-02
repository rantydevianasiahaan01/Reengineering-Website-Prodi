@extends('layouts.public')
@section('title', ($kegiatan ?? null) ? $kegiatan->judul : 'Detail Kegiatan')
@section('description', 'Detail kegiatan Program Studi S1 Informatika')
@section('content')
@php
    use App\Support\Fmt;
    // $kegiatan : satu baris kegiatan + relasi album.foto (dikirim controller). Selama null, tampil kosong.
    $kegiatan = $kegiatan ?? null;
    $fotoKegiatan = collect($kegiatan?->album?->foto ?? []);
@endphp
<section class="page-hero">
@include('partials.hero-art', ['art' => 'kalender'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / <a href="{{ route('public.kegiatan') }}">Kegiatan</a> / Detail</div>
<h1>{{ $kegiatan?->judul ?? 'Detail Kegiatan' }}</h1>
@if ($kegiatan)<p class="lead">{{ collect([Fmt::tanggal($kegiatan->mulai), $kegiatan->lokasi_tautan, $kegiatan->kuota ? $kegiatan->kuota.' peserta' : null])->filter()->implode(' · ') }}</p>@endif
<div class="row" style="margin-top:20px">@if ($kegiatan?->buka_pendaftaran)<a class="btn btn-gold" href="{{ route('public.formulir_isi', 'daftar-kegiatan') }}">Daftar kegiatan</a>@endif<a class="btn btn-ghost-light" href="{{ route('public.kegiatan') }}">Semua kegiatan</a></div>
</div></section>
<div class="container stack" style="gap:48px;padding-top:40px;padding-bottom:56px">
@if (!$kegiatan)
@include('partials.kosong', ['judul' => 'Data kegiatan belum tersedia', 'pesan' => 'Detail kegiatan akan tampil di sini setelah diisi melalui panel admin.', 'ikon' => 'kalender', 'aksi' => ['← Kembali ke daftar kegiatan', route('public.kegiatan')]])
@else
<section class="keg-split">
<div class="stack"><h2 style="font-size:30px">Tentang Kegiatan</h2>
@if ($kegiatan->deskripsi)@foreach (preg_split('/\r?\n\s*\r?\n/', $kegiatan->deskripsi) as $p)<p style="font-size:17px;line-height:1.7">{{ $p }}</p>@endforeach
@else @include('partials.kosong', ['judul' => 'Deskripsi belum diisi', 'ikon' => 'dokumen', 'kecil' => true]) @endif</div>
<aside class="card" style="gap:14px"><h2 style="font-size:20px">Informasi</h2>
<dl class="kv" style="font-size:15px"><dt>Tanggal</dt><dd>{{ Fmt::tanggal($kegiatan->mulai) }}</dd><dt>Waktu</dt><dd>{{ Fmt::tanggal($kegiatan->mulai, 'H.i') }}@if ($kegiatan->selesai)–{{ Fmt::tanggal($kegiatan->selesai, 'H.i') }}@endif WIB</dd>@if ($kegiatan->lokasi_tautan)<dt>Tempat</dt><dd>{{ $kegiatan->lokasi_tautan }}</dd>@endif @if ($kegiatan->pembicara)<dt>Pembicara</dt><dd>{{ $kegiatan->pembicara }}</dd>@endif @if ($kegiatan->kuota)<dt>Kuota</dt><dd>{{ $kegiatan->kuota }} peserta</dd>@endif</dl>
@if ($kegiatan->buka_pendaftaran)<a class="btn btn-solid" href="{{ route('public.formulir_isi', 'daftar-kegiatan') }}">Daftar sekarang</a>@endif</aside>
</section>
<section><h2 style="font-size:30px;margin-bottom:18px">Dokumentasi</h2>
<div class="grid-3">
@forelse ($fotoKegiatan as $f)<img src="{{ asset('storage/'.$f->file) }}" alt="{{ $f->alt_text }}" loading="lazy" style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:4px">
@empty @include('partials.kosong', ['judul' => 'Belum ada foto dokumentasi', 'ikon' => 'inbox', 'kecil' => true]) @endforelse
</div></section>
@endif
</div>
@endsection
