@extends('layouts.public')
@section('title', 'Kurikulum & RPS')
@section('description', 'Struktur kurikulum OBE dan Rencana Pembelajaran Semester (RPS) Program Studi S1 Informatika')
@section('content')
<section class="page-hero">
@include('partials.hero-art', ['art' => 'dokumen'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / Kurikulum &amp; RPS</div>
<h1>Kurikulum &amp; RPS</h1>
<p class="lead">Struktur kurikulum OBE S1 Informatika dan Rencana Pembelajaran Semester (RPS) setiap mata kuliah.</p>
<div class="row" style="margin-top:20px"><a class="btn btn-gold" href="#rps">Lihat RPS</a><a class="btn btn-ghost-light" href="#">Unduh dokumen kurikulum (PDF)</a></div>
</div></section>
<div class="container stack" style="gap:48px;padding-top:40px;padding-bottom:56px">
<section class="stack" id="struktur">
<div><h2 style="font-size:26px">Struktur Kurikulum [Tahun]</h2><p class="muted">Kurikulum berbasis Outcome-Based Education (OBE), mengacu pada KKNI level 6 dan rekomendasi ACM/IEEE.</p></div>
<div class="grid-auto-sm" style="grid-template-columns:repeat(auto-fill,minmax(min(100%,190px),1fr));max-width:840px">
<div class="stat"><div class="n">144</div><div class="l">Total SKS minimum</div></div>
<div class="stat"><div class="n">8</div><div class="l">Semester (4 tahun)</div></div>
<div class="stat"><div class="n">[xx]</div><div class="l">Mata kuliah wajib</div></div>
<div class="stat"><div class="n">[xx]</div><div class="l">Mata kuliah pilihan</div></div>
</div>
<div class="grid-4">
@for ($smt = 1; $smt <= 8; $smt++)
<div class="card smt-card"><h3>Semester {{ $smt }}</h3>
<ul class="list-plain">@for ($mk = 1; $mk <= 4; $mk++)<li><span>[Mata kuliah {{ $smt }}.{{ $mk }}]</span><span class="mono">[x] SKS</span></li>@endfor</ul>
</div>
@endfor
</div>
</section>
<section id="rps">
<div class="section-head"><h2 style="font-size:26px">Rencana Pembelajaran Semester (RPS)</h2><p class="muted">Unduh RPS terbaru untuk setiap mata kuliah.</p></div>
<div class="table-wrap"><table class="data" style="min-width:720px"><thead><tr><th scope="col">Kode</th><th scope="col">Mata kuliah</th><th scope="col">Semester</th><th scope="col">SKS</th><th scope="col">Dosen koordinator</th><th scope="col">RPS</th></tr></thead><tbody>
@for ($i = 1; $i <= 6; $i++)
<tr><td>[IF{{ $i }}0{{ $i }}]</td><td>[Mata kuliah {{ $i }}]</td><td>{{ $i }}</td><td>[x]</td><td>[Nama dosen]</td><td><a href="#" style="font-weight:700">Unduh RPS</a></td></tr>
@endfor
</tbody></table></div>
<p class="note" style="margin-top:16px">RPS diperbarui setiap awal semester oleh dosen koordinator mata kuliah.</p>
</section>
</div>
@endsection
