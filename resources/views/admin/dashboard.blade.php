@extends('layouts.admin')
@section('title', 'Dashboard')
@section('description', 'Panel admin website prodi')
@section('content')
@use('App\Support\Label')
<div class="admin-top">
<div class="title"><button class="nav-toggle" type="button" data-nav-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu admin"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
<div><h1>Dashboard</h1><span class="muted" style="font-size:14px">Selamat datang, {{ auth()->user()->name }} · Peran: {{ auth()->user()->peranLabel() }}</span></div></div>
<div class="row"><label style="min-width:min(100%,280px)"><span class="sr-only">Cari data</span><input class="input" type="search" placeholder="Cari dosen, mahasiswa, kegiatan…"></label></div>
</div>

<div class="grid-auto-sm">
<a class="kpi" href="{{ route('admin.dosen') }}"><span class="l">Dosen tetap</span><span class="n">{{ $kpi['dosen_tetap'] }}</span><span class="more">Kelola →</span></a>
<a class="kpi" href="{{ route('admin.mahasiswa') }}"><span class="l">Mahasiswa aktif</span><span class="n">{{ Label::angka($kpi['mhs_aktif']) }}</span><span class="more">Kelola →</span></a>
<a class="kpi" href="{{ route('admin.riset') }}"><span class="l">Penelitian tahun ini</span><span class="n">{{ $kpi['penelitian'] }}</span><span class="more">Kelola →</span></a>
<a class="kpi" href="{{ route('admin.riset') }}"><span class="l">Publikasi tahun ini</span><span class="n">{{ $kpi['publikasi'] }}</span><span class="more">Kelola →</span></a>
<a class="kpi" href="{{ route('admin.kegiatan') }}"><span class="l">Kegiatan bulan ini</span><span class="n">{{ $kpi['kegiatan_bulan'] }}</span><span class="more">Kelola →</span></a>
<a class="kpi" href="{{ route('admin.alumni') }}"><span class="l">Alumni terdata</span><span class="n">{{ Label::angka($kpi['alumni']) }}</span><span class="more">Kelola →</span></a>
</div>

<div class="split">
<section class="panel"><h2>Perlu Tindakan</h2>
@if ($tindakan->isEmpty())
@include('partials.kosong', ['kecil' => true, 'judul' => 'Tidak ada yang perlu ditindaklanjuti', 'pesan' => 'Pengajuan, review, dan pengingat baru akan muncul di sini.'])
@else
<ul class="list-plain">
@foreach ($tindakan as [$label, $kelas, $jumlah, $teks, $url])
<li class="row-between" style="align-items:center;flex-wrap:nowrap"><span class="row" style="flex-wrap:nowrap;gap:10px"><span class="badge {{ $kelas }}">{{ $label }}</span><span style="font-size:14px">{{ $jumlah }} {{ $teks }}</span></span><a href="{{ $url }}" style="font-weight:700;font-size:14px">Buka</a></li>
@endforeach
</ul>
@endif
</section>

<section class="panel"><h2>Kelengkapan Data Akreditasi</h2>
<ul class="list-plain">
@foreach ($kelengkapan as $k)
<li class="row-between" style="align-items:baseline"><span style="font-size:14px">{{ $k->nama }}</span>@if ($k->total > 0)<strong class="mono" style="color:var(--ink)">{{ Label::angka($k->persen_lengkap) }}%</strong>@else<span class="muted" style="font-size:13px">Belum ada data</span>@endif</li>
@endforeach
</ul>
</section>
</div>

<div class="split">
<section class="panel"><h2>Aktivitas Terbaru</h2>
@if ($aktivitas->isEmpty())
@include('partials.kosong', ['kecil' => true, 'judul' => 'Belum ada aktivitas', 'pesan' => 'Perubahan data oleh admin dan dosen akan tercatat di sini.'])
@else
<ul class="list-plain">
@foreach ($aktivitas as $a)
<li class="row-between" style="align-items:baseline;font-size:14px"><span>@if ($a->nama)<strong style="color:var(--ink)">{{ $a->nama }}</strong> · @endif{{ $a->deskripsi }}</span><span class="muted nowrap">{{ \Illuminate\Support\Carbon::parse($a->created_at)->locale('id')->diffForHumans() }}</span></li>
@endforeach
</ul>
@endif
</section>

<section class="panel"><h2>Aksi Cepat</h2>
<div class="grid-2" style="grid-template-columns:repeat(2,minmax(0,1fr));gap:10px"><a class="btn btn-dark" href="{{ route('admin.dosen') }}#form">+ Tambah Dosen</a><a class="btn btn-dark" href="{{ route('admin.mahasiswa') }}">Impor Mahasiswa</a><a class="btn btn-outline" href="{{ route('admin.kegiatan') }}#form-keg">+ Kegiatan</a><a class="btn btn-outline" href="{{ route('admin.riset') }}#form-riset">+ Penelitian</a><a class="btn btn-outline" href="{{ route('admin.profil') }}">Profil Prodi</a><a class="btn btn-outline" href="{{ route('admin.alumni') }}#form-tracer">Tracer Study</a></div>
<h3 style="font-size:15px;margin:20px 0 8px">Peran pengguna</h3>
<ul style="margin:0;padding-left:18px;font-size:14px">
@foreach ($peran as $p)
<li><strong>{{ $p->nama }}</strong>@if ($p->deskripsi) — {{ $p->deskripsi }}@endif</li>
@endforeach
</ul>
</section></div>
@endsection
