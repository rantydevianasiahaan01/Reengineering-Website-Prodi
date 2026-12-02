@extends('layouts.public')
@section('title', 'Riset Dosen')
@section('description', 'Roadmap, penelitian, publikasi, PkM, dan HKI dosen Informatika')
@section('content')
@php
    use App\Support\Fmt;
    // PB-19 · data dari PublikController::riset() — hanya yang sudah DISETUJUI admin (view v_*_publik)
    $INDEKS = ['scopus' => 'Scopus', 'wos' => 'Web of Science', 'sinta_1' => 'SINTA 1', 'sinta_2' => 'SINTA 2', 'sinta_3' => 'SINTA 3', 'sinta_4' => 'SINTA 4', 'sinta_5' => 'SINTA 5', 'sinta_6' => 'SINTA 6', 'garuda' => 'Garuda', 'tidak_terindeks' => 'Tidak terindeks'];
    $SKEMA = ['internal' => 'Internal PT', 'hibah_nasional' => 'Hibah nasional', 'mandiri' => 'Mandiri', 'kerja_sama' => 'Kerja sama', 'internasional' => 'Internasional'];
    $HKI = ['paten' => 'Paten', 'paten_sederhana' => 'Paten sederhana', 'hak_cipta' => 'Hak cipta', 'merek' => 'Merek', 'desain_industri' => 'Desain industri', 'lainnya' => 'Lainnya'];
    $adaFilter = $filter['tahun'] || $filter['kk'];
@endphp
<section class="page-hero">
@include('partials.hero-art', ['art' => 'riset'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / Riset</div>
<h1>Penelitian &amp; Publikasi Dosen</h1>
<p class="lead">Roadmap, penelitian, publikasi ilmiah, pengabdian, dan kekayaan intelektual dosen Informatika yang telah diverifikasi prodi.</p>
<div class="grid-auto-sm" style="margin-top:24px"><div class="stat stat-dark"><div class="n">{{ $stat['penelitian'] ?: '–' }}</div><div class="l">Penelitian</div></div><div class="stat stat-dark"><div class="n">{{ $stat['publikasi'] ?: '–' }}</div><div class="l">Publikasi</div></div><div class="stat stat-dark"><div class="n">{{ $stat['scopus'] ?: '–' }}</div><div class="l">Terindeks Scopus</div></div><div class="stat stat-dark"><div class="n">{{ $stat['pkm'] ?: '–' }}</div><div class="l">Pengabdian (PkM)</div></div><div class="stat stat-dark"><div class="n">{{ $stat['hki'] ?: '–' }}</div><div class="l">HKI</div></div></div>
</div></section>
<div class="container stack" style="gap:48px;padding-top:40px;padding-bottom:56px">

<section><div class="section-head"><h2 style="font-size:26px">Roadmap Penelitian</h2><p class="muted">Tema unggulan prodi beserta periodenya.</p></div>
<div class="grid-auto">
@forelse ($roadmap as $r)
<div class="card"><span class="eyebrow" style="font-size:12px">{{ $r->tahun_mulai }}–{{ $r->tahun_selesai }} · {{ $r->kelompok ?? 'Lintas KK' }}</span><strong style="color:var(--ink);font-size:17px">{{ $r->tema }}</strong>@if ($r->deskripsi)<span style="font-size:14px">{{ $r->deskripsi }}</span>@endif<span class="muted" style="font-size:13px">{{ $r->jumlah_penelitian }} penelitian terkait</span></div>
@empty
@include('partials.kosong', ['judul' => 'Roadmap penelitian belum diisi', 'ikon' => 'dokumen', 'kecil' => true])
@endforelse
</div></section>

<form class="card row" method="get" action="{{ route('public.riset') }}" role="search" aria-label="Saring riset" style="align-items:flex-end">
<label class="field">Tahun<select class="input" name="tahun"><option value="">Semua tahun</option>@foreach ($daftarTahun as $t)<option value="{{ $t }}" @selected($filter['tahun'] == $t)>{{ $t }}</option>@endforeach</select></label>
<label class="field">Kelompok keahlian<select class="input" name="kk"><option value="">Semua KK</option>@foreach ($kelompokKeahlian as $k)<option value="{{ $k->id }}" @selected($filter['kk'] == $k->id)>{{ $k->nama }}</option>@endforeach</select></label>
<button class="btn" type="submit">Terapkan</button>@if ($adaFilter)<a class="btn btn-outline" href="{{ route('public.riset') }}">Reset</a>@endif
</form>

<section id="penelitian"><div class="section-head"><h2 style="font-size:26px">Daftar Penelitian</h2>@if ($adaFilter)<p class="muted">{{ $penelitian->count() }} penelitian sesuai filter</p>@endif</div>
<div class="table-wrap"><table class="data" style="min-width:760px"><caption class="sr-only">Daftar penelitian dosen</caption><thead><tr><th scope="col">Judul</th><th scope="col">Peneliti</th><th scope="col">Skema</th><th scope="col">Kelompok keahlian</th><th scope="col">Tahun</th></tr></thead><tbody>
@forelse ($penelitian as $p)
<tr><td><strong style="color:var(--ink)">{{ $p->judul }}</strong>@if ($p->tautan) · <a href="{{ $p->tautan }}" target="_blank" rel="noopener">Tautan<span class="sr-only"> (tab baru)</span></a>@endif</td><td><a href="{{ route('public.dosen_profil', $p->dosen_id) }}">{{ $p->nama_dosen }}</a></td><td>{{ $SKEMA[$p->skema] ?? $p->skema }}</td><td>{{ $p->kelompok_keahlian ?? '–' }}</td><td>{{ $p->tahun }}</td></tr>
@empty @include('partials.kosong', ['judul' => $adaFilter ? 'Tidak ada penelitian untuk filter ini' : 'Belum ada data penelitian', 'ikon' => 'dokumen', 'kecil' => true, 'kolom' => 5]) @endforelse
</tbody></table></div></section>

<section id="publikasi"><div class="section-head"><h2 style="font-size:26px">Publikasi</h2></div>
@forelse ($publikasi as $p)@if ($loop->first)<div class="card" style="padding-top:4px;padding-bottom:4px"><ul class="list-plain">@endif
<li style="display:flex;flex-wrap:wrap;gap:6px 16px;align-items:baseline"><strong style="width:110px;flex:none;font-size:12px;color:var(--accent)">{{ $INDEKS[$p->indeksasi] ?? '' }}{{ $p->kuartil ? ' '.$p->kuartil : '' }}</strong><span style="flex:1 1 360px"><strong style="color:var(--ink)">{{ $p->judul }}</strong><br><span class="muted" style="font-size:14px"><a href="{{ route('public.dosen_profil', $p->dosen_id) }}">{{ $p->nama_dosen }}</a> · {{ $p->nama_media }} · {{ $p->tahun }}@if ($p->doi) · <a href="https://doi.org/{{ $p->doi }}" target="_blank" rel="noopener">DOI<span class="sr-only"> (tab baru)</span></a>@elseif ($p->tautan) · <a href="{{ $p->tautan }}" target="_blank" rel="noopener">Tautan<span class="sr-only"> (tab baru)</span></a>@endif</span></span></li>
@if ($loop->last)</ul></div>@endif
@empty
@include('partials.kosong', ['judul' => $adaFilter ? 'Tidak ada publikasi untuk filter ini' : 'Belum ada data publikasi', 'ikon' => 'dokumen'])
@endforelse
</section>

<section class="grid-2">
<div class="card" id="pkm"><h2 style="font-size:20px">Pengabdian kepada Masyarakat</h2>
@forelse ($pkm as $p)<p style="margin:0"><strong style="color:var(--ink)">{{ $p->judul }}</strong><br><span class="muted" style="font-size:14px">{{ collect([$p->nama_dosen, $p->mitra, $p->tahun])->filter()->implode(' · ') }}</span></p>
@empty<p class="muted" style="margin:0">Belum ada data PkM.</p>@endforelse</div>
<div class="card" id="hki"><h2 style="font-size:20px">Kekayaan Intelektual</h2>
@forelse ($hki as $h)<p style="margin:0"><strong style="color:var(--ink)">{{ $h->judul }}</strong><br><span class="muted" style="font-size:14px">{{ collect([$HKI[$h->jenis] ?? $h->jenis, $h->nama_dosen, $h->tahun])->filter()->implode(' · ') }}</span></p>
@empty<p class="muted" style="margin:0">Belum ada data HKI.</p>@endforelse</div>
</section></div>
@endsection
