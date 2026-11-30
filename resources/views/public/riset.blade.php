@extends('layouts.public')
@section('title', 'Riset Dosen')
@section('description', 'Roadmap, penelitian, publikasi, dan HKI dosen Informatika')
@section('content')
@php
    use App\Support\Fmt;
    // Data dari database — dikirim controller (selama belum ada, tampil "kosong"):
    //   $statRiset  : ['aktif' => 12, 'dana_3th' => 1500000000, 'scopus' => 20, 'sinta' => 45, 'hki' => 8]
    //   $roadmap    : roadmap_riset disetujui + relasi kelompokKeahlian (tahap 1–3, periode, tema)
    //   $penelitian : penelitian + relasi ketua (judul, skema, sumber_dana, dana, mulai, selesai)
    //   $publikasi  : publikasi + relasi penulis (judul, jenis, indeks, nama_forum, tahun, doi)
    $st = $statRiset ?? [];
    $roadmap = collect($roadmap ?? []);
    $penelitian = collect($penelitian ?? [])->sortByDesc('mulai');
    $publikasi = collect($publikasi ?? [])->sortByDesc('tahun');
    $periodeTahap = fn ($n) => $roadmap->firstWhere('tahap', $n)?->periode;
    $katPublikasi = function ($p) {
        $t = strtolower($p->indeks.' '.$p->jenis);
        return str_contains($t, 'scopus') ? 'scopus' : (str_contains($t, 'sinta') ? 'sinta' : (str_contains($t, 'prosiding') ? 'pros' : (str_contains($t, 'buku') ? 'buku' : 'lain')));
    };
    $namaPenulis = fn ($p) => collect($p->penulis ?? [])->sortBy('urutan')->map(fn ($x) => $x->dosen->nama ?? $x->mahasiswa->nama ?? $x->nama_eksternal)->filter()->implode(', ');
@endphp
<section class="page-hero">
@include('partials.hero-art', ['art' => 'riset'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / Riset</div>
<h1>Penelitian &amp; Publikasi Dosen</h1>
<p class="lead">Roadmap, hibah, publikasi ilmiah, dan kekayaan intelektual dari sivitas Informatika.</p>
<div class="grid-auto-sm" style="margin-top:24px"><div class="stat stat-dark"><div class="n">{{ $st['aktif'] ?? '–' }}</div><div class="l">Penelitian aktif</div></div><div class="stat stat-dark"><div class="n">{{ isset($st['dana_3th']) ? Fmt::rupiah($st['dana_3th']) : '–' }}</div><div class="l">Total dana hibah 3 tahun</div></div><div class="stat stat-dark"><div class="n">{{ $st['scopus'] ?? '–' }}</div><div class="l">Artikel Scopus</div></div><div class="stat stat-dark"><div class="n">{{ $st['sinta'] ?? '–' }}</div><div class="l">Artikel SINTA</div></div><div class="stat stat-dark"><div class="n">{{ $st['hki'] ?? '–' }}</div><div class="l">HKI terdaftar</div></div></div>
</div></section>
<div class="container stack" style="gap:48px;padding-top:40px;padding-bottom:56px">
<section><div class="section-head"><h2 style="font-size:26px">Roadmap Penelitian</h2><p class="muted">Tema unggulan per kelompok keahlian dalam tiga tahap.</p></div>
<div class="table-wrap"><table class="data" style="min-width:760px"><thead><tr><th scope="col">Kelompok keahlian</th>@for ($n = 1; $n <= 3; $n++)<th scope="col">Tahap {{ $n }}@if ($periodeTahap($n)) · {{ $periodeTahap($n) }}@endif</th>@endfor</tr></thead><tbody>
@forelse ($roadmap->groupBy(fn ($r) => $r->kelompokKeahlian?->nama ?? '–') as $kk => $baris)<tr><td><strong style="color:var(--ink)">{{ $kk }}</strong></td>@for ($n = 1; $n <= 3; $n++)<td>{{ $baris->where('tahap', $n)->pluck('tema')->implode('; ') ?: '–' }}</td>@endfor</tr>
@empty @include('partials.kosong', ['judul' => 'Roadmap penelitian belum diisi', 'ikon' => 'dokumen', 'kecil' => true, 'kolom' => 4]) @endforelse
</tbody></table></div></section>
<section><div class="row-between section-head"><h2 style="font-size:26px">Daftar Penelitian</h2>
<label class="field">Tahun<select class="input"><option>Semua tahun</option>@foreach ($penelitian->map(fn ($p) => Fmt::tahun($p->mulai))->unique()->filter(fn ($t) => $t !== '–') as $t)<option>{{ $t }}</option>@endforeach</select></label></div>
<div class="table-wrap"><table class="data" style="min-width:860px"><thead><tr><th scope="col">Judul</th><th scope="col">Ketua</th><th scope="col">Skema / sumber dana</th><th scope="col">Tahun</th><th scope="col">Dana</th><th scope="col">Status</th></tr></thead><tbody>
@forelse ($penelitian as $p)
@php($selesai = $p->selesai && \Carbon\Carbon::parse($p->selesai)->isPast())
<tr><td><strong style="color:var(--ink)">{{ $p->judul }}</strong></td><td>@if ($p->ketua)<a href="{{ route('public.dosen_profil', $p->ketua->id) }}">{{ $p->ketua->nama }}</a>@else – @endif</td><td>{{ collect([$p->skema, $p->sumber_dana])->filter()->implode(' — ') }}</td><td>{{ Fmt::tahun($p->mulai) }}</td><td>{{ Fmt::rupiah($p->dana) }}</td><td><span class="badge {{ $selesai ? 'badge-ok' : 'badge-warn' }}">{{ $selesai ? 'Selesai' : 'Berjalan' }}</span></td></tr>
@empty @include('partials.kosong', ['judul' => 'Belum ada data penelitian', 'ikon' => 'dokumen', 'kecil' => true, 'kolom' => 6]) @endforelse
</tbody></table></div></section>
<section><div class="row-between section-head"><h2 style="font-size:26px">Publikasi Terbaru</h2><div class="chips" role="group" aria-label="Jenis publikasi" data-filter="pub"><button class="chip" type="button" data-value="semua" aria-pressed="true">Semua</button><button class="chip" type="button" data-value="scopus" aria-pressed="false">Jurnal Scopus</button><button class="chip" type="button" data-value="sinta" aria-pressed="false">Jurnal SINTA</button><button class="chip" type="button" data-value="pros" aria-pressed="false">Prosiding</button><button class="chip" type="button" data-value="buku" aria-pressed="false">Buku</button></div></div>
@forelse ($publikasi as $p)@if ($loop->first)<div class="card" style="padding-top:4px;padding-bottom:4px"><ul class="list-plain" data-filter-items="pub">@endif
<li data-cat="{{ $katPublikasi($p) }}" style="display:flex;flex-wrap:wrap;gap:6px 16px;align-items:baseline"><strong style="width:110px;flex:none;font-size:12px;color:var(--accent)">{{ $p->indeks ?: $p->jenis }}</strong><span style="flex:1 1 360px"><strong style="color:var(--ink)">{{ $p->judul }}</strong><br><span class="muted" style="font-size:14px">{{ collect([$namaPenulis($p), $p->nama_forum, $p->tahun])->filter()->implode(' · ') }}</span></span>@if ($p->doi)<a href="https://doi.org/{{ $p->doi }}" target="_blank" rel="noopener" style="font-weight:700;font-size:14px">DOI</a>@endif</li>
@if ($loop->last)</ul></div>@endif
@empty
@include('partials.kosong', ['judul' => 'Belum ada data publikasi', 'ikon' => 'dokumen'])
@endforelse
</section>
<section class="grid-2">
<div class="card"><h2 style="font-size:20px">Jurnal yang Dikelola Prodi</h2><p><strong>[Nama Jurnal Informatika]</strong> · Terakreditasi SINTA [x] · e-ISSN [xxxx-xxxx]</p><a href="#" style="font-weight:700">Kunjungi situs jurnal →</a></div>
<div class="card"><h2 style="font-size:20px">Kekayaan Intelektual</h2><p>{{ isset($st['hki']) ? $st['hki'].' kekayaan intelektual terdaftar.' : 'Data HKI belum tersedia.' }}</p><a href="#" style="font-weight:700">Lihat daftar HKI →</a></div>
</section></div>
@endsection
