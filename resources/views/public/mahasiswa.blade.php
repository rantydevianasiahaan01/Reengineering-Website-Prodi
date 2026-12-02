@extends('layouts.public')
@section('title', 'Mahasiswa')
@section('description', 'Statistik, prestasi, dan karya mahasiswa Informatika')
@section('content')
@php
    use App\Support\Fmt;
    // Data dari database — dikirim controller (selama belum ada, tampil "kosong"):
    //   $statMahasiswa : ['aktif' => 412, 'ipk' => '3,41', 'rasio' => 18, 'prestasi' => 12, 'masa_studi' => 47, 'beasiswa' => 30]
    //   $perAngkatan   : rekap mahasiswa per angkatan (angkatan, diterima, aktif, cuti, lulus, rata_ipk)
    //   $prestasi      : prestasi berstatus disetujui + relasi mahasiswa (nama_kegiatan, tingkat, peringkat, tanggal)
    //   $karya         : karya_mahasiswa + relasi pembimbing (judul, jenis, deskripsi, tautan_demo, tautan_repo)
    $st = $statMahasiswa ?? [];
    $perAngkatan = collect($perAngkatan ?? [])->sortByDesc('angkatan');
    $prestasi = collect($prestasi ?? []);
    $karya = collect($karya ?? []);
@endphp
<section class="page-hero">
@include('partials.hero-art', ['art' => 'orang'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / Mahasiswa</div>
<h1>Mahasiswa Informatika</h1>
<p class="lead">Statistik mahasiswa, prestasi, karya, dan wadah pengembangan diri. Data pribadi seperti IPK per mahasiswa hanya tersedia di SIAKAD.</p>
<div class="grid-auto-sm" style="margin-top:24px"><div class="stat stat-dark"><div class="n">{{ $st['aktif'] ?? '–' }}</div><div class="l">Mahasiswa aktif</div></div><div class="stat stat-dark"><div class="n">{{ $st['ipk'] ?? '–' }}</div><div class="l">Rata-rata IPK prodi</div></div><div class="stat stat-dark"><div class="n">{{ isset($st['rasio']) ? '1 : '.$st['rasio'] : '–' }}</div><div class="l">Rasio dosen : mahasiswa</div></div><div class="stat stat-dark"><div class="n">{{ $st['prestasi'] ?? '–' }}</div><div class="l">Prestasi tahun ini</div></div><div class="stat stat-dark"><div class="n">{{ isset($st['masa_studi']) ? $st['masa_studi'].' bln' : '–' }}</div><div class="l">Rata-rata masa studi</div></div></div>
</div></section>
<div class="container stack" style="gap:48px;padding-top:40px;padding-bottom:56px">
<section><div class="section-head"><h2 style="font-size:26px">Data Mahasiswa per Angkatan</h2><p class="muted">Dihitung otomatis dari data mahasiswa prodi. Hanya angka rekap — tanpa data pribadi.</p></div>
@if ($perAngkatan->isNotEmpty())
@php $maks = max(1, (int) $perAngkatan->max('diterima')); @endphp
<div class="card" style="margin-bottom:16px" aria-hidden="true"><strong style="color:var(--ink)">Jumlah mahasiswa per angkatan</strong>
@foreach ($perAngkatan as $r)<div style="display:grid;grid-template-columns:64px 1fr 48px;gap:10px;align-items:center;font-size:14px"><span>{{ $r->angkatan }}</span><span style="background:var(--line,#e5e7eb);border-radius:6px;height:14px;overflow:hidden"><span style="display:block;height:100%;width:{{ round($r->diterima / $maks * 100) }}%;background:var(--brand,#1d4ed8)"></span></span><span style="text-align:right;font-weight:700">{{ $r->diterima }}</span></div>@endforeach
</div>
@endif
<div class="table-wrap"><table class="data" style="min-width:620px"><caption class="sr-only">Rekap mahasiswa per angkatan</caption><thead><tr><th scope="col">Angkatan</th><th scope="col">Diterima</th><th scope="col">Aktif</th><th scope="col">Cuti</th><th scope="col">Lulus</th><th scope="col">Rata-rata IPK</th></tr></thead><tbody>
@forelse ($perAngkatan as $r)<tr><td><strong style="color:var(--ink)">{{ $r->angkatan }}</strong></td><td>{{ $r->diterima ?? '–' }}</td><td>{{ $r->aktif ?? '–' }}</td><td>{{ $r->cuti ?? '–' }}</td><td>{{ $r->lulus ?? '–' }}</td><td>{{ $r->rata_ipk ? number_format((float) $r->rata_ipk, 2, ',', '') : '–' }}</td></tr>
@empty @include('partials.kosong', ['judul' => 'Belum ada data mahasiswa', 'pesan' => 'Rekap per angkatan akan tampil di sini setelah data mahasiswa diisi.', 'ikon' => 'orang', 'kecil' => true, 'kolom' => 6]) @endforelse
</tbody></table></div></section>
<section><div class="row-between section-head"><h2 style="font-size:26px">Prestasi Mahasiswa</h2><div class="chips" role="group" aria-label="Filter tingkat prestasi" data-filter="lvl"><button class="chip" type="button" data-value="semua" aria-pressed="true">Semua</button><button class="chip" type="button" data-value="internasional" aria-pressed="false">Internasional</button><button class="chip" type="button" data-value="nasional" aria-pressed="false">Nasional</button><button class="chip" type="button" data-value="regional" aria-pressed="false">Regional</button><button class="chip" type="button" data-value="internal" aria-pressed="false">Internal</button></div></div>
<div class="grid-auto" data-filter-items="lvl">
@forelse ($prestasi->sortByDesc('tanggal') as $p)
<div class="card @if ($p->foto) card-media @endif" data-cat="{{ strtolower($p->tingkat) }}">@if ($p->foto)<img src="{{ asset('storage/'.$p->foto) }}" alt="{{ $p->nama_mahasiswa }} — {{ $p->peringkat }} {{ $p->nama_kegiatan }}" loading="lazy" style="width:100%;aspect-ratio:4/3;object-fit:cover"><div class="body">@endif<span class="badge badge-dark" style="align-self:flex-start">{{ ucfirst($p->tingkat) }}</span><strong style="color:var(--ink)">{{ $p->peringkat }} — {{ $p->nama_kegiatan }}</strong><span class="muted" style="font-size:14px">{{ collect([$p->nama_mahasiswa, $p->penyelenggara, $p->tanggal ? Fmt::tahun($p->tanggal) : null])->filter()->implode(' · ') }}</span>@if ($p->tautan_portofolio)<a href="{{ $p->tautan_portofolio }}" target="_blank" rel="noopener" style="font-size:14px;font-weight:700">Lihat portofolio<span class="sr-only"> (tab baru)</span></a>@endif @if ($p->foto)</div>@endif</div>
@empty
@include('partials.kosong', ['judul' => 'Belum ada data prestasi', 'pesan' => 'Prestasi yang sudah disetujui akan tampil di sini.', 'ikon' => 'inbox'])
@endforelse
</div></section>
<section><h2 style="font-size:26px;margin-bottom:18px">Karya &amp; Proyek Mahasiswa</h2>
<div class="grid-3">
@forelse ($karya as $k)
<div class="card">@if ($k->jenis)<span class="eyebrow" style="font-size:12px">{{ $k->jenis }}</span>@endif<strong style="color:var(--ink);font-size:17px">{{ $k->judul }}</strong>@if ($k->deskripsi)<span style="font-size:14px">{{ $k->deskripsi }}</span>@endif
@if ($k->pembimbing)<span class="muted" style="font-size:13px">Pembimbing: {{ Fmt::namaDosen($k->pembimbing) }}</span>@endif
@if ($k->tautan_demo || $k->tautan_repo)<span class="row" style="font-weight:700;font-size:14px">@if ($k->tautan_demo)<a href="{{ $k->tautan_demo }}" target="_blank" rel="noopener">Demo</a>@endif @if ($k->tautan_repo)<a href="{{ $k->tautan_repo }}" target="_blank" rel="noopener">Repositori</a>@endif</span>@endif</div>
@empty
@include('partials.kosong', ['judul' => 'Belum ada karya mahasiswa', 'ikon' => 'dokumen'])
@endforelse
</div></section>
<section class="grid-2">
<div class="card"><h2 style="font-size:20px">Organisasi &amp; Komunitas</h2><ul style="margin:0;padding-left:20px"><li><a href="#">Himpunan Mahasiswa Informatika</a> (situs resmi himpunan)</li><li>Kelompok studi: [AI Club], [Cyber Security Club], [Competitive Programming]</li><li>Asisten laboratorium &amp; asisten praktikum</li></ul></div>
<div class="card"><h2 style="font-size:20px">Beasiswa &amp; Layanan</h2><ul style="margin:0;padding-left:20px"><li>Penerima beasiswa tahun ini: {{ $st['beasiswa'] ?? '–' }} mahasiswa</li><li>Konseling akademik bersama dosen wali</li><li>Pengajuan surat &amp; formulir online</li></ul></div>
</section></div>
@endsection
