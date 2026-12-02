@extends('layouts.public')
@section('title', $f['judul'])
@section('description', $f['ringkas'])
@section('content')
<section class="page-hero">
@include('partials.hero-art', ['art' => 'alumni'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / <a href="{{ route('public.formulir') }}">Formulir Layanan</a> / {{ $f['judul'] }}</div>
<h1>{{ $f['judul'] }}</h1>
<p class="lead">{{ $f['ringkas'] }}</p>
</div></section>
<div class="container stack" style="gap:32px;padding-top:32px;padding-bottom:56px">
<nav class="pill-nav" aria-label="Formulir lain">
@foreach (config('formulir') as $s => $lain)<a href="{{ route('public.formulir_isi', $s) }}"@if ($s === $slug) aria-current="page"@endif>{{ $lain['judul'] }}</a>@endforeach
</nav>
<form class="card frm" method="post" action="#" data-demo novalidate>
<div class="frm-head"><h2>{{ $f['judul_form'] }}</h2><span class="muted">Kolom bertanda * wajib diisi</span></div>
<p class="muted frm-desc">{{ $f['deskripsi'] }}</p>
<div class="frm-grid">
@foreach ($f['kolom'] as [$label, $name, $tipe, $wajib, $isi])
<label class="field @if ($tipe === 'textarea') frm-full @endif">{{ $label }}@if ($wajib) *@endif
@if ($tipe === 'select')<select class="input" name="{{ $name }}" @if ($wajib) required @endif>@foreach ($isi as $opsi)<option>{{ $opsi }}</option>@endforeach</select>
@elseif ($tipe === 'textarea')<textarea class="input" name="{{ $name }}" rows="5" placeholder="{{ $isi }}" @if ($wajib) required @endif></textarea>
@else<input class="input" type="{{ $tipe }}" name="{{ $name }}" placeholder="{{ $isi }}" @if ($wajib) required @endif>@endif
</label>
@endforeach
</div>
<div><button class="btn btn-solid" type="submit">{{ $f['tombol'] }}</button></div>
</form>
<div><a class="btn btn-outline" href="{{ route('public.formulir') }}">← Semua formulir</a></div>
</div>
@endsection
