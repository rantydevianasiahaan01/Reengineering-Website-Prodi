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
    //   $semua            : semua dosen publik (untuk statistik, tidak terpengaruh filter)
    //   $filter           : ['q' => kata kunci, 'kk' => kode KK, 'jafung' => jabatan]  (PB-06)
    $dosen = collect($dosen ?? []);
    $semua = collect($semua ?? $dosen);
    $filter = ($filter ?? []) + ['q' => '', 'kk' => '', 'jafung' => ''];
    $adaFilter = filled($filter['q']) || filled($filter['kk']) || filled($filter['jafung']);
    $kelompokKeahlian = collect($kelompokKeahlian ?? []);
    $tendik = collect($tendik ?? []);
    $hitung = fn ($jab) => $semua->isEmpty() ? '–' : $semua->where('jabatan_fungsional', $jab)->count();
    $doktor = $semua->isEmpty() ? '–' : $semua->filter(fn ($d) => collect($d->pendidikan ?? [])->contains('jenjang', 'S3'))->count();
    $urlFilter = fn (array $ubah) => route('public.dosen', array_filter(array_merge($filter, $ubah), 'filled')) . '#daftar-dosen';
@endphp
<section class="page-hero">
@include('partials.hero-art', ['art' => 'dosen'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / Dosen</div>
<h1>Dosen &amp; Tenaga Pendidik</h1>
<p class="lead">Kenali dosen kami beserta kepakaran, riset, dan rekam jejak publikasinya.</p>
<div class="grid-auto-sm" style="margin-top:24px">
<div class="stat stat-dark"><div class="n">{{ $semua->isEmpty() ? '–' : $semua->where('status_kepegawaian', 'tetap')->count() }}</div><div class="l">Total dosen tetap</div></div>
<div class="stat stat-dark"><div class="n">{{ $hitung('Guru Besar') }}</div><div class="l">Guru Besar</div></div>
<div class="stat stat-dark"><div class="n">{{ $hitung('Lektor Kepala') }}</div><div class="l">Lektor Kepala</div></div>
<div class="stat stat-dark"><div class="n">{{ $hitung('Lektor') }}</div><div class="l">Lektor</div></div>
<div class="stat stat-dark"><div class="n">{{ $doktor }}</div><div class="l">Bergelar S3</div></div>
</div>
</div></section>
<div class="container section stack">
{{-- PB-06: pencarian & filter diproses di server (bisa dibagikan lewat URL, tetap jalan tanpa JavaScript) --}}
<form class="row" style="align-items:flex-end" method="get" action="{{ route('public.dosen') }}#daftar-dosen" role="search">
@if (filled($filter['kk']))<input type="hidden" name="kk" value="{{ $filter['kk'] }}">@endif
<label class="field field-grow">Cari dosen<input class="input" type="search" name="q" value="{{ $filter['q'] }}" placeholder="Nama, NIDN, atau bidang keahlian" maxlength="100"></label>
<label class="field">Jabatan fungsional<select class="input" name="jafung"><option value="">Semua</option>@foreach (['Guru Besar', 'Lektor Kepala', 'Lektor', 'Asisten Ahli', 'Tenaga Pengajar'] as $j)<option @selected($filter['jafung'] === $j)>{{ $j }}</option>@endforeach</select></label>
<button class="btn-solid" type="submit">Cari</button>
@if ($adaFilter)<a class="btn btn-outline" href="{{ route('public.dosen') }}#daftar-dosen">Reset</a>@endif
</form>
<nav class="chips" aria-label="Filter kelompok keahlian"><a class="chip" href="{{ $urlFilter(['kk' => '']) }}" @if (blank($filter['kk'])) aria-current="true" @endif>Semua</a>@foreach ($kelompokKeahlian as $kk)<a class="chip" href="{{ $urlFilter(['kk' => strtolower($kk->kode)]) }}" @if ($filter['kk'] === strtolower($kk->kode)) aria-current="true" @endif>{{ $kk->nama }}</a>@endforeach</nav>
@if ($adaFilter && $semua->isNotEmpty())<p class="muted" style="margin:0" aria-live="polite">{{ $dosen->count() }} dari {{ $semua->count() }} dosen ditemukan.</p>@endif
<div class="grid-4" id="daftar-dosen">
@forelse ($dosen as $d)
@php($jenjang = collect($d->pendidikan ?? [])->pluck('jenjang')->sort()->last())
<a class="card card-media card-link dsn-card" href="{{ route('public.dosen_profil', $d->id) }}" >
<span class="dsn-foto" aria-hidden="true">@if ($d->foto)<img src="{{ asset('storage/'.$d->foto) }}" alt="" loading="lazy">@endif<b>{{ Fmt::inisial($d->nama) }}</b></span>
<span class="body">@if ($d->kelompokKeahlian)<span class="eyebrow">{{ $d->kelompokKeahlian->nama }}</span>@endif<strong style="color:var(--ink)">{{ Fmt::namaDosen($d) }}</strong>
<span class="muted" style="font-size:15px">{{ collect([$d->jabatan_fungsional, $jenjang, $d->jabatan_struktural])->filter()->implode(' · ') }}</span>
<span style="font-size:14px">{{ $d->sinta_id ? 'SINTA ID '.$d->sinta_id : 'NIDN '.$d->nidn }}</span>
@if ($d->bidang_keahlian)<span style="font-size:14px">Keahlian: {{ $d->bidang_keahlian }}</span>@endif
<span class="more">Lihat profil →</span></span></a>
@empty
@if ($adaFilter && $semua->isNotEmpty())
@include('partials.kosong', ['judul' => 'Dosen tidak ditemukan', 'pesan' => 'Tidak ada dosen yang cocok dengan kata kunci atau filter yang dipilih.', 'ikon' => 'cari', 'aksi' => ['Tampilkan semua dosen', route('public.dosen')]])
@else
@include('partials.kosong', ['judul' => 'Belum ada data dosen', 'pesan' => 'Daftar dosen akan tampil di sini setelah diisi melalui panel admin.', 'ikon' => 'orang'])
@endif
@endforelse
</div>
<h2 style="font-size:24px;margin-top:24px">Tenaga Kependidikan &amp; Laboran</h2>
<div class="grid-4">
@forelse ($tendik as $t)<div class="card" style="gap:2px"><strong style="color:var(--ink)">{{ $t->nama }}</strong><span class="muted" style="font-size:14px">{{ $t->tugas }}</span></div>
@empty @include('partials.kosong', ['judul' => 'Belum ada data tenaga kependidikan', 'ikon' => 'orang', 'kecil' => true]) @endforelse
</div>
</div>
@endsection
