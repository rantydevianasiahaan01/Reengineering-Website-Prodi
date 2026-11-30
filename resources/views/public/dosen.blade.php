@extends('layouts.public')
@section('title', 'Direktori Dosen')
@section('description', 'Daftar dosen Program Studi S1 Informatika beserta kepakarannya')
@section('content')
@php
    use App\Support\Fmt;
    // Data dari database — dikirim controller (selama belum ada, tampil "kosong"):
    //   $dosen            : dosen (tampil_publik) + relasi kelompokKeahlian, pendidikan
    //   $kelompokKeahlian : kelompok_keahlian (kode, nama) untuk tombol filter
    //   $tendik           : tenaga kependidikan & laboran (nama, tugas) — belum ada tabelnya
    $dosen = collect($dosen ?? []);
    $kelompokKeahlian = collect($kelompokKeahlian ?? []);
    $tendik = collect($tendik ?? []);
    $hitung = fn ($jab) => $dosen->isEmpty() ? '–' : $dosen->where('jabatan_fungsional', $jab)->count();
    $doktor = $dosen->isEmpty() ? '–' : $dosen->filter(fn ($d) => collect($d->pendidikan ?? [])->contains('jenjang', 'S3'))->count();
@endphp
<section class="page-hero">
@include('partials.hero-art', ['art' => 'dosen'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / Dosen</div>
<h1>Dosen &amp; Tenaga Pendidik</h1>
<p class="lead">Kenali dosen kami beserta kepakaran, riset, dan rekam jejak publikasinya.</p>
<div class="grid-auto-sm" style="margin-top:24px">
<div class="stat stat-dark"><div class="n">{{ $dosen->isEmpty() ? '–' : $dosen->where('status_kepegawaian', 'tetap')->count() }}</div><div class="l">Total dosen tetap</div></div>
<div class="stat stat-dark"><div class="n">{{ $hitung('Guru Besar') }}</div><div class="l">Guru Besar</div></div>
<div class="stat stat-dark"><div class="n">{{ $hitung('Lektor Kepala') }}</div><div class="l">Lektor Kepala</div></div>
<div class="stat stat-dark"><div class="n">{{ $hitung('Lektor') }}</div><div class="l">Lektor</div></div>
<div class="stat stat-dark"><div class="n">{{ $doktor }}</div><div class="l">Bergelar S3</div></div>
</div>
</div></section>
<div class="container section stack">
<div class="row" style="align-items:flex-end">
<label class="field field-grow">Cari dosen<input class="input" type="search" placeholder="Nama, NIDN, atau bidang keahlian" data-search="daftar-dosen"></label>
<label class="field">Jabatan fungsional<select class="input"><option>Semua</option><option>Guru Besar</option><option>Lektor Kepala</option><option>Lektor</option><option>Asisten Ahli</option></select></label>
</div>
<div class="chips" role="group" aria-label="Filter kelompok keahlian" data-filter="kk"><button class="chip" type="button" data-value="semua" aria-pressed="true">Semua</button>@foreach ($kelompokKeahlian as $kk)<button class="chip" type="button" data-value="{{ strtolower($kk->kode) }}" aria-pressed="false">{{ $kk->nama }}</button>@endforeach</div>
<div class="grid-4" id="daftar-dosen" data-filter-items="kk">
@forelse ($dosen as $d)
@php($jenjang = collect($d->pendidikan ?? [])->pluck('jenjang')->sort()->last())
<a class="card card-media card-link dsn-card" href="{{ route('public.dosen_profil', $d->id) }}" data-cat="{{ strtolower($d->kelompokKeahlian?->kode ?? '') }}">
<span class="dsn-foto" aria-hidden="true">@if ($d->foto)<img src="{{ asset('storage/'.$d->foto) }}" alt="" loading="lazy">@endif<b>{{ Fmt::inisial($d->nama) }}</b></span>
<span class="body">@if ($d->kelompokKeahlian)<span class="eyebrow">{{ $d->kelompokKeahlian->nama }}</span>@endif<strong style="color:var(--ink)">{{ Fmt::namaDosen($d) }}</strong>
<span class="muted" style="font-size:15px">{{ collect([$d->jabatan_fungsional, $jenjang, $d->jabatan_struktural])->filter()->implode(' · ') }}</span>
<span style="font-size:14px">{{ $d->sinta_id ? 'SINTA ID '.$d->sinta_id : 'NIDN '.$d->nidn }}</span>
@if ($d->bidang_keahlian)<span style="font-size:14px">Keahlian: {{ $d->bidang_keahlian }}</span>@endif
<span class="more">Lihat profil →</span></span></a>
@empty
@include('partials.kosong', ['judul' => 'Belum ada data dosen', 'pesan' => 'Daftar dosen akan tampil di sini setelah diisi melalui panel admin.', 'ikon' => 'orang'])
@endforelse
</div>
<h2 style="font-size:24px;margin-top:24px">Tenaga Kependidikan &amp; Laboran</h2>
<div class="grid-4">
@forelse ($tendik as $t)<div class="card" style="gap:2px"><strong style="color:var(--ink)">{{ $t->nama }}</strong><span class="muted" style="font-size:14px">{{ $t->tugas }}</span></div>
@empty @include('partials.kosong', ['judul' => 'Belum ada data tenaga kependidikan', 'ikon' => 'orang', 'kecil' => true]) @endforelse
</div>
</div>
@endsection
