@extends('layouts.public')
@section('title', $d['nama_pendek'])
@section('description', 'Profil lengkap dosen: pendidikan, pengajaran, penelitian, publikasi')
@section('content')
<div class="container section">
<div class="breadcrumb muted" style="margin-bottom:16px"><a href="{{ route('public.dosen') }}">Dosen</a> / {{ $d['nama_pendek'] }}</div>
<div class="split split-side">
<aside class="card dsn-side" style="gap:14px">
<span class="dsn-foto dsn-foto-lg" role="img" aria-label="Foto {{ $d['nama_pendek'] }} (belum tersedia)"><b>{{ $d['inisial'] }}</b></span>
<div><h1 style="font-size:28px;line-height:1.2;margin-bottom:6px">{{ $d['nama'] }}</h1><span class="muted" style="font-size:17px;line-height:1.5">{{ $d['subjudul'] }}</span></div>
<dl class="kv">@foreach ($d['info'] as [$k, $v, $mono])<dt>{{ $k }}</dt><dd @if ($mono) class="mono" @endif>{{ $v }}</dd>@endforeach</dl>
<div class="grid-2" style="grid-template-columns:repeat(2,minmax(0,1fr));gap:8px">@foreach ($d['tautan'] as $label => $url)<a class="btn btn-outline btn-sm" href="{{ $url }}">{{ $label }}</a>@endforeach</div>
<div class="dsn-metrik">@foreach ($d['metrik'] as [$n, $l])<div class="stat"><div class="n">{{ $n }}</div><div class="l">{{ $l }}</div></div>@endforeach</div>
@if ($d['sumber_metrik'])<p class="muted" style="font-size:13px">{{ $d['sumber_metrik'] }}</p>@endif
</aside>
<div class="stack"><div class="tabs" role="tablist" aria-label="Rekam jejak dosen"><button class="tab" type="button" role="tab" id="dosen-t-bio" aria-controls="dosen-p-bio" aria-selected="true">Biodata &amp; Pendidikan</button><button class="tab" type="button" role="tab" id="dosen-t-ajar" aria-controls="dosen-p-ajar" aria-selected="false" tabindex="-1">Pengajaran</button><button class="tab" type="button" role="tab" id="dosen-t-riset" aria-controls="dosen-p-riset" aria-selected="false" tabindex="-1">Penelitian</button><button class="tab" type="button" role="tab" id="dosen-t-pub" aria-controls="dosen-p-pub" aria-selected="false" tabindex="-1">Publikasi</button><button class="tab" type="button" role="tab" id="dosen-t-pkm" aria-controls="dosen-p-pkm" aria-selected="false" tabindex="-1">Pengabdian</button><button class="tab" type="button" role="tab" id="dosen-t-hki" aria-controls="dosen-p-hki" aria-selected="false" tabindex="-1">HKI &amp; Penghargaan</button></div>
<div role="tabpanel" id="dosen-p-bio" aria-labelledby="dosen-t-bio" class="stack">
<div class="card"><h2 style="font-size:22px">Ringkasan</h2><p style="font-size:16px;line-height:1.7">{{ $d['ringkasan'] }}</p>
@if ($d['minat_riset'])<p style="font-size:16px;line-height:1.7"><strong style="color:var(--ink)">Minat riset:</strong> <span class="muted">{{ $d['minat_riset'] }}</span></p>@endif</div>
<div class="card"><h2 style="font-size:22px">Riwayat Pendidikan</h2>@forelse ($d['pendidikan'] as [$jenjang, $prodi, $ket])@if ($loop->first)<ul class="list-plain">@endif<li><div class="dsn-edu"><strong>{{ $jenjang }}</strong><span><strong style="color:var(--ink)">{{ $prodi }}</strong><br>{{ $ket }}</span></div></li>@if ($loop->last)</ul>@endif
@empty @include('partials.kosong', ['judul' => 'Riwayat pendidikan belum diisi', 'pesan' => 'Data pendidikan dosen akan tampil di sini.', 'ikon' => 'dokumen', 'kecil' => true]) @endforelse</div>
<div class="card"><h2 style="font-size:22px">{{ $d['jabatan_judul'] }}</h2>
@if ($d['jabatan'])<ul class="list-plain">@foreach ($d['jabatan'] as [$jab, $ket])<li><strong style="color:var(--ink)">{{ $jab }}</strong><br><span class="muted" style="font-size:15px">{{ $ket }}</span></li>@endforeach</ul>
@else<p>{{ $d['jabatan_teks'] }}</p>@endif</div>
</div>
<div role="tabpanel" id="dosen-p-ajar" aria-labelledby="dosen-t-ajar" class="stack" hidden>
<div class="card"><h2 style="font-size:20px">Mata Kuliah yang Diampu</h2><ul class="list-plain"><li><div class="row-between" style="align-items:baseline"><span><span class="mono" style="color:var(--accent)">[IF2xx]</span> · <strong style="color:var(--ink)">Kecerdasan Buatan</strong></span><span class="muted">3 SKS · Semester 5</span></div></li><li><div class="row-between" style="align-items:baseline"><span><span class="mono" style="color:var(--accent)">[IF3xx]</span> · <strong style="color:var(--ink)">Machine Learning</strong></span><span class="muted">3 SKS · Semester 6</span></div></li><li><div class="row-between" style="align-items:baseline"><span><span class="mono" style="color:var(--accent)">[IF3xx]</span> · <strong style="color:var(--ink)">Pemrosesan Bahasa Alami</strong></span><span class="muted">3 SKS · Pilihan</span></div></li><li><div class="row-between" style="align-items:baseline"><span><span class="mono" style="color:var(--accent)">[IF1xx]</span> · <strong style="color:var(--ink)">Algoritma &amp; Pemrograman</strong></span><span class="muted">4 SKS · Semester 1</span></div></li></ul><p class="muted" style="font-size:14px">Pembimbing skripsi: [xx] mahasiswa aktif · Dosen wali: [xx] mahasiswa</p></div>
</div>
<div role="tabpanel" id="dosen-p-riset" aria-labelledby="dosen-t-riset" class="stack" hidden>
<div class="card"><h2 style="font-size:20px">Penelitian</h2><ul class="list-plain"><li><span class="mono muted" style="font-size:12px">[Tahun] · Hibah [skema] · Rp [nilai]</span><br><strong style="color:var(--ink)">[Judul penelitian]</strong><br><span style="font-size:14px">Ketua · Anggota: [nama], [x] mahasiswa</span></li><li><span class="mono muted" style="font-size:12px">[Tahun] · Internal prodi</span><br><strong style="color:var(--ink)">[Judul penelitian]</strong><br><span style="font-size:14px">Anggota</span></li><li><span class="mono muted" style="font-size:12px">[Tahun] · Kerja sama industri</span><br><strong style="color:var(--ink)">[Judul penelitian]</strong><br><span style="font-size:14px">Ketua</span></li></ul></div>
</div>
<div role="tabpanel" id="dosen-p-pub" aria-labelledby="dosen-t-pub" class="stack" hidden>
<div class="card"><h2 style="font-size:20px">Publikasi</h2><ul class="list-plain"><li><span class="badge badge-dark">Scopus Q[x]</span><br><strong style="color:var(--ink)">[Judul artikel jurnal]</strong><br><span class="muted" style="font-size:14px">[Nama jurnal], vol. [x], [tahun]</span> · <a href="#">DOI</a></li><li><span class="badge badge-dark">SINTA [x]</span><br><strong style="color:var(--ink)">[Judul artikel jurnal]</strong><br><span class="muted" style="font-size:14px">[Nama jurnal], [tahun]</span> · <a href="#">DOI</a></li><li><span class="badge badge-dark">Prosiding</span><br><strong style="color:var(--ink)">[Judul makalah konferensi]</strong><br><span class="muted" style="font-size:14px">[Nama konferensi], [tahun]</span> · <a href="#">DOI</a></li><li><span class="badge badge-dark">Buku</span><br><strong style="color:var(--ink)">[Judul buku ajar]</strong><br><span class="muted" style="font-size:14px">[Penerbit], ISBN [x]</span> · <a href="#">DOI</a></li></ul></div>
</div>
<div role="tabpanel" id="dosen-p-pkm" aria-labelledby="dosen-t-pkm" class="stack" hidden>
<div class="card"><h2 style="font-size:20px">Pengabdian kepada Masyarakat</h2><ul class="list-plain"><li><strong style="color:var(--ink)">[Pelatihan literasi digital untuk UMKM]</strong><br><span class="muted" style="font-size:14px">[Lokasi] · [tahun] · Mitra: [nama]</span></li><li><strong style="color:var(--ink)">[Pendampingan sistem informasi desa]</strong><br><span class="muted" style="font-size:14px">[Lokasi] · [tahun]</span></li></ul></div>
</div>
<div role="tabpanel" id="dosen-p-hki" aria-labelledby="dosen-t-hki" class="stack" hidden>
<div class="card"><h2 style="font-size:20px">HKI, Sertifikasi &amp; Penghargaan</h2><ul class="list-plain"><li><div style="display:flex;gap:12px;flex-wrap:wrap"><strong style="color:var(--accent);width:110px;flex:none;font-size:13px">Hak Cipta</strong><span>[Nama perangkat lunak] · No. [EC00xxxx]</span></div></li><li><div style="display:flex;gap:12px;flex-wrap:wrap"><strong style="color:var(--accent);width:110px;flex:none;font-size:13px">Sertifikasi</strong><span>[Nama sertifikasi profesi], [tahun]</span></div></li><li><div style="display:flex;gap:12px;flex-wrap:wrap"><strong style="color:var(--accent);width:110px;flex:none;font-size:13px">Penghargaan</strong><span>[Nama penghargaan], [tahun]</span></div></li></ul></div>
</div>
</div>
</div></div>
@endsection
