@extends('layouts.public')
@section('title', 'Kurikulum & RPS')
@section('description', 'Struktur kurikulum OBE dan Rencana Pembelajaran Semester (RPS) Program Studi S1 Informatika')
@section('content')
@php
    use App\Support\Fmt;
    // Data dari database — dikirim controller (selama belum ada, tampil "kosong"):
    //   $kurikulum  : kurikulum aktif (tahun, nama, deskripsi, file)
    //   $mataKuliah : mata_kuliah + relasi pengampu.dosen (kode, nama, sks, semester)
    $kurikulum = $kurikulum ?? null;
    $mataKuliah = collect($mataKuliah ?? [])->sortBy('kode');
    $koordinator = fn ($mk) => collect($mk->pengampu ?? [])->first()?->dosen;
@endphp
<section class="page-hero">
@include('partials.hero-art', ['art' => 'dokumen'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / Kurikulum &amp; RPS</div>
<h1>Kurikulum &amp; RPS</h1>
<p class="lead">Struktur kurikulum OBE S1 Informatika dan Rencana Pembelajaran Semester (RPS) setiap mata kuliah.</p>
<div class="row" style="margin-top:20px"><a class="btn btn-gold" href="#rps">Lihat RPS</a>@if ($kurikulum?->file)<a class="btn btn-ghost-light" href="{{ asset('storage/'.$kurikulum->file) }}">Unduh dokumen kurikulum (PDF)</a>@endif</div>
</div></section>
<div class="container stack" style="gap:48px;padding-top:40px;padding-bottom:56px">
<section class="stack" id="struktur">
<div><h2 style="font-size:26px">Struktur Kurikulum {{ $kurikulum?->tahun }}</h2><p class="muted">{{ $kurikulum?->deskripsi ?: 'Kurikulum berbasis Outcome-Based Education (OBE), mengacu pada KKNI level 6 dan rekomendasi ACM/IEEE.' }}</p></div>
<div class="grid-auto-sm" style="grid-template-columns:repeat(auto-fill,minmax(min(100%,190px),1fr));max-width:840px">
<div class="stat"><div class="n">{{ $mataKuliah->isEmpty() ? '–' : $mataKuliah->sum('sks') }}</div><div class="l">Total SKS</div></div>
<div class="stat"><div class="n">8</div><div class="l">Semester (4 tahun)</div></div>
<div class="stat"><div class="n">{{ $mataKuliah->isEmpty() ? '–' : $mataKuliah->count() }}</div><div class="l">Jumlah mata kuliah</div></div>
</div>
<div class="grid-4">
@if ($mataKuliah->isEmpty())
@include('partials.kosong', ['judul' => 'Belum ada data mata kuliah', 'pesan' => 'Sebaran mata kuliah per semester akan tampil di sini setelah diisi melalui panel admin.', 'ikon' => 'dokumen'])
@else
@for ($smt = 1; $smt <= 8; $smt++)
<div class="card smt-card"><h3>Semester {{ $smt }}</h3>
@forelse ($mataKuliah->where('semester', $smt) as $mk)@if ($loop->first)<ul class="list-plain">@endif<li><span>{{ $mk->nama }}</span><span class="mono">{{ $mk->sks ?? '–' }} SKS</span></li>@if ($loop->last)</ul>@endif
@empty<p class="muted" style="font-size:14px">Belum ada mata kuliah.</p>@endforelse
</div>
@endfor
@endif
</div>
</section>
<section id="rps">
<div class="section-head"><h2 style="font-size:26px">Rencana Pembelajaran Semester (RPS)</h2><p class="muted">Unduh RPS terbaru untuk setiap mata kuliah.</p></div>
<div class="table-wrap"><table class="data" style="min-width:720px"><thead><tr><th scope="col">Kode</th><th scope="col">Mata kuliah</th><th scope="col">Semester</th><th scope="col">SKS</th><th scope="col">Dosen koordinator</th><th scope="col">RPS</th></tr></thead><tbody>
@forelse ($mataKuliah as $mk)
<tr><td>{{ $mk->kode }}</td><td>{{ $mk->nama }}</td><td>{{ $mk->semester ?? '–' }}</td><td>{{ $mk->sks ?? '–' }}</td><td>{{ $koordinator($mk) ? Fmt::namaDosen($koordinator($mk)) : '–' }}</td><td>–</td></tr>
@empty @include('partials.kosong', ['judul' => 'Belum ada data RPS', 'ikon' => 'dokumen', 'kecil' => true, 'kolom' => 6]) @endforelse
</tbody></table></div>
<p class="note" style="margin-top:16px">RPS diperbarui setiap awal semester oleh dosen koordinator mata kuliah.</p>
</section>
</div>
@endsection
