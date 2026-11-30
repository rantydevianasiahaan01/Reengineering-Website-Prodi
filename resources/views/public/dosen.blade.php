@extends('layouts.public')
@section('title', 'Direktori Dosen')
@section('description', 'Daftar dosen Program Studi S1 Informatika beserta kepakarannya')
@section('content')
<section class="page-hero">
@include('partials.hero-art', ['art' => 'dosen'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / Dosen</div>
<h1>Dosen &amp; Tenaga Pendidik</h1>
<p class="lead">Kenali dosen kami beserta kepakaran, riset, dan rekam jejak publikasinya.</p>
<div class="grid-auto-sm" style="margin-top:24px"><div class="stat stat-dark"><div class="n">[xx]</div><div class="l">Total dosen tetap</div></div><div class="stat stat-dark"><div class="n">[x]</div><div class="l">Guru Besar</div></div><div class="stat stat-dark"><div class="n">[x]</div><div class="l">Lektor Kepala</div></div><div class="stat stat-dark"><div class="n">[xx]</div><div class="l">Lektor</div></div><div class="stat stat-dark"><div class="n">[xx]</div><div class="l">Bergelar S3</div></div></div>
</div></section>
<div class="container section stack">
<div class="row" style="align-items:flex-end">
<label class="field field-grow">Cari dosen<input class="input" type="search" placeholder="Nama, NIDN, atau bidang keahlian" data-search="daftar-dosen"></label>
<label class="field">Jabatan fungsional<select class="input"><option>Semua</option><option>Guru Besar</option><option>Lektor Kepala</option><option>Lektor</option><option>Asisten Ahli</option></select></label>
</div>
<div class="chips" role="group" aria-label="Filter kelompok keahlian" data-filter="kk"><button class="chip" type="button" data-value="semua" aria-pressed="true">Semua</button><button class="chip" type="button" data-value="ai" aria-pressed="false">AI &amp; Sains Data</button><button class="chip" type="button" data-value="rpl" aria-pressed="false">Rekayasa Perangkat Lunak</button><button class="chip" type="button" data-value="jarkom" aria-pressed="false">Jaringan &amp; Keamanan</button><button class="chip" type="button" data-value="iot" aria-pressed="false">Sistem Cerdas &amp; IoT</button></div>
<div class="grid-4" id="daftar-dosen" data-filter-items="kk">
@forelse (config('dosen.daftar') as [$slug, $inisial, $kk, $kkLabel, $nama, $jabatan, $id, $keahlian])
<a class="card card-media card-link dsn-card" href="{{ $slug ? route('public.dosen_profil', $slug) : route('public.dosen_detail') }}" data-cat="{{ $kk }}">
<span class="dsn-foto" aria-hidden="true"><b>{{ $inisial }}</b></span>
<span class="body"><span class="eyebrow">{{ $kkLabel }}</span><strong style="color:var(--ink)">{{ $nama }}</strong>
<span class="muted" style="font-size:15px">{{ $jabatan }}</span><span style="font-size:14px">{{ $id }}</span><span style="font-size:14px">Keahlian: {{ $keahlian }}</span>
<span class="more">Lihat profil →</span></span></a>
@empty
@include('partials.kosong', ['judul' => 'Belum ada data dosen', 'pesan' => 'Daftar dosen akan tampil di sini setelah diisi melalui panel admin.', 'ikon' => 'orang'])
@endforelse
</div>
<h2 style="font-size:24px;margin-top:24px">Tenaga Kependidikan &amp; Laboran</h2>
<div class="grid-4"><div class="card" style="gap:2px"><strong style="color:var(--ink)">[Nama Tendik]</strong><span class="muted" style="font-size:14px">Administrasi Akademik</span></div><div class="card" style="gap:2px"><strong style="color:var(--ink)">[Nama Tendik]</strong><span class="muted" style="font-size:14px">Administrasi Keuangan</span></div><div class="card" style="gap:2px"><strong style="color:var(--ink)">[Nama Laboran]</strong><span class="muted" style="font-size:14px">Laboran Lab Pemrograman</span></div><div class="card" style="gap:2px"><strong style="color:var(--ink)">[Nama Laboran]</strong><span class="muted" style="font-size:14px">Laboran Lab Jaringan</span></div></div>
</div>
@endsection
