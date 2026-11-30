@extends('layouts.public')
@section('title', 'Formulir Layanan')
@section('description', 'Formulir layanan publik Program Studi S1 Informatika')
@section('content')
<section class="page-hero">
@include('partials.hero-art', ['art' => 'alumni'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / Formulir Layanan</div>
<h1>Formulir Layanan</h1>
<p class="lead">Pilih layanan yang Anda butuhkan. Setiap formulir dibuka di halaman tersendiri.</p>
</div></section>
<div class="container stack" style="gap:40px;padding-top:40px;padding-bottom:56px">
<section>
<div class="section-head"><h2 style="font-size:26px">Pilih formulir</h2><p class="muted">Klik salah satu kartu untuk membuka formulirnya.</p></div>
<div class="grid-4">
@foreach (config('formulir') as $slug => $f)
<a class="card card-link frm-card" href="{{ route('public.formulir_isi', $slug) }}"><span class="num-badge">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><h3>{{ $f['judul'] }}</h3><span class="muted">{{ $f['ringkas'] }}</span><span class="more">Isi formulir →</span></a>
@endforeach
</div>
</section>
<p class="note">Butuh bantuan memilih? Hubungi <a href="{{ route('public.formulir_isi', 'helpdesk') }}">helpdesk akademik</a>.</p>
</div>
@endsection
