@extends('layouts.public')
@section('title', 'Penerimaan Mahasiswa Baru')
@section('description', 'Jalur masuk, jadwal seleksi, syarat, dan biaya pendaftaran Program Studi S1 Informatika')
@section('content')
<section class="page-hero">
@include('partials.hero-art', ['art' => 'orang'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / Penerimaan Mahasiswa Baru</div>
<h1>Penerimaan Mahasiswa Baru</h1>
<p class="lead">Bergabung bersama keluarga besar S1 Informatika {{ $site['universitas'] }}. Pendaftaran jalur [nama jalur] dibuka [tanggal]–[tanggal].</p>
<div class="row" style="margin-top:20px"><a class="btn btn-gold" href="{{ route('public.formulir_isi', 'minat-pmb') }}">Daftar sekarang</a><a class="btn btn-ghost-light" href="#jadwal">Lihat jadwal</a></div>
</div></section>
<div class="container stack" style="gap:48px;padding-top:40px;padding-bottom:56px">
<section>
<div class="section-head"><h2 style="font-size:26px">Jalur Masuk</h2><p class="muted">Pilih jalur yang sesuai dengan Anda.</p></div>
<div class="grid-3">
<div class="card"><h3 style="font-size:18px">Jalur Prestasi (PMDK)</h3><p>Seleksi berdasarkan nilai rapor dan prestasi akademik/non-akademik.</p><a href="#" style="font-weight:700">Daftar jalur ini</a></div>
<div class="card"><h3 style="font-size:18px">Ujian Saringan Masuk (USM)</h3><p>Tes potensi akademik dan wawancara di kampus atau secara daring.</p><a href="#" style="font-weight:700">Daftar jalur ini</a></div>
<div class="card"><h3 style="font-size:18px">Jalur Kerja Sama / Beasiswa</h3><p>Kerja sama dengan pemerintah daerah, industri, dan yayasan.</p><a href="#" style="font-weight:700">Info beasiswa</a></div>
</div>
</section>
<section id="jadwal">
<h2 style="font-size:26px;margin-bottom:18px">Jadwal Seleksi [Tahun]</h2>
<div class="table-wrap"><table class="data" style="min-width:520px"><thead><tr><th scope="col">Tahap</th><th scope="col">Jalur Prestasi</th><th scope="col">Jalur USM</th></tr></thead><tbody>
@foreach (['Pendaftaran', 'Seleksi berkas / ujian', 'Wawancara', 'Pengumuman', 'Daftar ulang'] as $tahap)
<tr><td>{{ $tahap }}</td><td>[tanggal]</td><td>[tanggal]</td></tr>
@endforeach
</tbody></table></div>
</section>
<section class="grid-2">
<div class="card"><h2 style="font-size:20px">Syarat Pendaftaran</h2><ul class="list-plain"><li>Lulusan SMA/SMK/MA (IPA atau sederajat)</li><li>Scan rapor semester 1–5</li><li>Pas foto dan kartu identitas</li><li>Sertifikat prestasi (jika ada)</li></ul></div>
<div class="card"><h2 style="font-size:20px">Biaya &amp; Beasiswa</h2><dl class="kv" style="font-size:15px"><dt>Biaya pendaftaran</dt><dd>Rp[xxx.xxx]</dd><dt>Biaya kuliah per semester</dt><dd>Rp[x.xxx.xxx]</dd><dt>Beasiswa</dt><dd><a href="#">Lihat jenis beasiswa</a></dd></dl></div>
</section>
<p class="note">Pertanyaan seputar PMB? Lihat <a href="{{ route('public.layanan') }}#faq">FAQ</a> atau hubungi <a href="{{ route('public.formulir_isi', 'helpdesk') }}">helpdesk</a>.</p>
</div>
@endsection
