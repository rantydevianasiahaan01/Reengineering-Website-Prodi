@extends('layouts.public')
@section('title', 'Kalender Akademik')
@section('description', 'Jadwal kegiatan akademik semester Ganjil dan Genap Program Studi S1 Informatika')
@section('content')
@php($kegiatan = ['Pengisian KRS', 'Perkuliahan dimulai', 'Batas perubahan KRS', 'Ujian Tengah Semester (UTS)', 'Ujian Akhir Semester (UAS)', 'Batas pengumpulan nilai', 'Libur semester', 'Wisuda'])
<section class="page-hero">
@include('partials.hero-art', ['art' => 'kalender'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / Kalender Akademik</div>
<h1>Kalender Akademik</h1>
<p class="lead">Jadwal kegiatan akademik semester Ganjil dan Genap tahun akademik [20xx/20xx].</p>
<div class="row" style="margin-top:20px"><a class="btn btn-gold" href="#">Unduh kalender (PDF)</a><a class="btn btn-ghost-light" href="#genap">Semester Genap</a></div>
</div></section>
<div class="container stack" style="gap:48px;padding-top:40px;padding-bottom:56px">
@foreach (['ganjil' => 'Ganjil', 'genap' => 'Genap'] as $id => $smt)
<section id="{{ $id }}">
<h2 style="font-size:26px;margin-bottom:18px">Semester {{ $smt }} [20xx/20xx]</h2>
<div class="table-wrap"><table class="data" style="min-width:620px"><thead><tr><th scope="col">Kegiatan</th><th scope="col">Tanggal mulai</th><th scope="col">Tanggal selesai</th><th scope="col">Keterangan</th></tr></thead><tbody>
@foreach ($kegiatan as $k)<tr><td>{{ $k }}</td><td>[tanggal]</td><td>[tanggal]</td><td>[keterangan]</td></tr>
@endforeach
</tbody></table></div>
</section>
@endforeach
<p class="note">Perubahan jadwal diumumkan melalui halaman Beranda dan SIAKAD.</p>
</div>
@endsection
