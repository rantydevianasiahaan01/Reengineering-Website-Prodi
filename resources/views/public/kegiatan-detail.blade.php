@extends('layouts.public')
@section('title', $kegiatan->judul)
@section('description', \Illuminate\Support\Str::limit(strip_tags($kegiatan->deskripsi ?? 'Detail kegiatan Program Studi S1 Informatika'), 155))
@section('content')
@php
    use App\Support\Fmt;
    // PB-20/21/22 · $kegiatan dari v_kegiatan_publik (hanya status terbit), $fotoKegiatan dari album terbit
    $daftar = session('pendaftaran');
@endphp
<section class="page-hero">
@include('partials.hero-art', ['art' => 'kalender'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / <a href="{{ route('public.kegiatan') }}">Kegiatan</a> / Detail</div>
<span class="eyebrow">{{ $kegiatan->kategori_label }}</span>
<h1>{{ $kegiatan->judul }}</h1>
<p class="lead">{{ collect([Fmt::tanggal($kegiatan->mulai), $kegiatan->lokasi_tautan, $kegiatan->kuota ? $kegiatan->kuota.' peserta' : null])->filter()->implode(' · ') }}</p>
<div class="row" style="margin-top:20px">@if ($kegiatan->bisa_daftar && ! $daftar)<a class="btn btn-gold" href="#daftar">Daftar kegiatan</a>@endif<a class="btn btn-ghost-light" href="{{ route('public.kegiatan') }}">Semua kegiatan</a></div>
</div></section>
<div class="container stack" style="gap:48px;padding-top:40px;padding-bottom:56px">
<section class="keg-split">
<div class="stack">
@if ($kegiatan->poster)<img src="{{ asset('storage/'.$kegiatan->poster) }}" alt="Poster {{ $kegiatan->judul }}" style="width:100%;max-height:420px;object-fit:contain;border-radius:8px">@endif
<h2 style="font-size:30px">Tentang Kegiatan</h2>
@if ($kegiatan->deskripsi)@foreach (preg_split('/\r?\n\s*\r?\n/', $kegiatan->deskripsi) as $p)<p style="font-size:17px;line-height:1.7">{{ $p }}</p>@endforeach
@else @include('partials.kosong', ['judul' => 'Deskripsi belum diisi', 'ikon' => 'dokumen', 'kecil' => true]) @endif</div>
<aside class="card" style="gap:14px"><h2 style="font-size:20px">Informasi</h2>
<dl class="kv" style="font-size:15px"><dt>Tanggal</dt><dd>{{ Fmt::tanggal($kegiatan->mulai) }}</dd><dt>Waktu</dt><dd>{{ Fmt::tanggal($kegiatan->mulai, 'H.i') }}@if ($kegiatan->selesai)–{{ Fmt::tanggal($kegiatan->selesai, 'H.i') }}@endif WIB</dd>@if ($kegiatan->mode)<dt>Mode</dt><dd>{{ ucfirst($kegiatan->mode) }}</dd>@endif @if ($kegiatan->lokasi_tautan)<dt>Tempat</dt><dd>{{ $kegiatan->lokasi_tautan }}</dd>@endif @if ($kegiatan->pembicara)<dt>Pembicara</dt><dd>{{ $kegiatan->pembicara }}</dd>@endif @if ($kegiatan->penyelenggara)<dt>Penyelenggara</dt><dd>{{ $kegiatan->penyelenggara }}</dd>@endif @if ($kegiatan->kuota)<dt>Sisa kuota</dt><dd>{{ $kegiatan->sisa_kuota }} dari {{ $kegiatan->kuota }}</dd>@endif @if ($kegiatan->e_sertifikat)<dt>Sertifikat</dt><dd>E-sertifikat untuk peserta hadir</dd>@endif</dl>
@if ($kegiatan->tautan_rekaman)<a href="{{ $kegiatan->tautan_rekaman }}" target="_blank" rel="noopener" style="font-weight:700">Tonton rekaman<span class="sr-only"> (tab baru)</span></a>@endif
</aside>
</section>

{{-- PB-21 · Pendaftaran online --}}
<section id="daftar" class="card stack" style="max-width:720px" aria-labelledby="judul-daftar">
<h2 id="judul-daftar" style="font-size:24px;margin:0">Pendaftaran</h2>
@if ($daftar)
<div class="alert alert-ok" role="status" style="margin:0"><b>Pendaftaran berhasil!</b> Terima kasih, {{ $daftar['nama'] }}.<br>Kode pendaftaran Anda: <b style="font-size:20px;letter-spacing:.5px">{{ $daftar['kode'] }}</b><br><span style="font-size:14px">Simpan kode ini untuk konfirmasi kehadiran{{ $kegiatan->e_sertifikat ? ' dan pengecekan e-sertifikat' : '' }}.</span></div>
@elseif ($kegiatan->bisa_daftar)
@if ($errors->any())<div class="alert alert-error" role="alert" style="margin:0">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
<form class="stack" method="post" action="{{ route('public.kegiatan_daftar', $kegiatan->id) }}" novalidate>@csrf
<div class="form-grid">
<label class="field">Nama lengkap *<input class="input" type="text" name="nama" value="{{ old('nama') }}" maxlength="150" required autocomplete="name" @error('nama') aria-invalid="true" @enderror></label>
<label class="field">Email *<input class="input" type="email" name="email" value="{{ old('email') }}" maxlength="190" required autocomplete="email" @error('email') aria-invalid="true" @enderror></label>
<label class="field">NIM / instansi<input class="input" type="text" name="nim_instansi" value="{{ old('nim_instansi') }}" maxlength="150"></label>
<label class="field">No. HP<input class="input" type="tel" name="hp" value="{{ old('hp') }}" maxlength="24" autocomplete="tel" @error('hp') aria-invalid="true" @enderror></label>
</div>
<label class="check"><input type="checkbox" name="setuju" value="1" required @checked(old('setuju'))> Saya setuju data ini dipakai panitia untuk keperluan kegiatan. *</label>
<div><button class="btn btn-solid" type="submit">Kirim pendaftaran</button></div>
</form>
@else
<p class="muted" style="margin:0">{{ $kegiatan->alasan_tutup ?? 'Kegiatan ini tidak membuka pendaftaran online.' }}</p>
@endif
</section>

<section><h2 style="font-size:30px;margin-bottom:18px">Dokumentasi</h2>
<div class="grid-3">
@forelse ($fotoKegiatan as $f)<figure style="margin:0"><img src="{{ asset('storage/'.$f->file) }}" alt="{{ $f->alt_text }}" loading="lazy" style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:4px">@if ($f->keterangan)<figcaption class="muted" style="font-size:13px;margin-top:4px">{{ $f->keterangan }}</figcaption>@endif</figure>
@empty @include('partials.kosong', ['judul' => 'Belum ada foto dokumentasi', 'ikon' => 'inbox', 'kecil' => true]) @endforelse
</div></section>
</div>
@endsection
