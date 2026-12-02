@extends('layouts.admin')
@section('title', 'Profil Saya')
@section('description', 'Dosen mengedit profilnya sendiri')
@section('content')
@use('App\Support\Label')
@use('App\Support\Berkas')
@php($v = fn (string $k) => old($k, $dosen->{$k} ?? ''))
<div class="admin-top">
<div class="title"><button class="nav-toggle" type="button" data-nav-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu admin"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
<div><h1>Profil Saya</h1><span class="muted" style="font-size:14px">Perubahan langsung tampil di halaman profil publik Anda.</span></div></div>
@if ($dosen && $dosen->aktif && $dosen->tampil_publik)<div class="row"><a class="btn btn-outline" href="{{ route('public.dosen_profil', $dosen->id) }}" target="_blank" rel="noopener">Lihat profil publik ↗</a></div>@endif
</div>

@if (! $dosen)
<section class="panel">@include('partials.kosong', ['ikon' => 'orang', 'judul' => 'Akun Anda belum terhubung ke data dosen', 'pesan' => 'Minta Admin Prodi membuka Data Dosen → Edit → centang "Beri akses login dosen" memakai email akun ini.'])</section>
@else
<form class="panel stack" method="post" action="{{ route('admin.profil_saya.simpan') }}" enctype="multipart/form-data" novalidate>
@csrf
<div class="row-between"><h2 style="margin:0">{{ Label::namaDosen($dosen) }}</h2><span class="muted" style="font-size:13px">NIDN {{ $dosen->nidn }}</span></div>
<p class="muted" style="margin:0;font-size:13px">Nama, NIDN, status kepegawaian, jabatan fungsional, dan kelompok keahlian diatur Admin Prodi. Hubungi admin bila ada yang keliru.</p>

<fieldset class="group"><legend>Identitas</legend><div class="form-grid">
<label class="field">Gelar depan<input class="input" type="text" name="gelar_depan" value="{{ $v('gelar_depan') }}" maxlength="30" placeholder="Dr."></label>
<label class="field">Gelar belakang<input class="input" type="text" name="gelar_belakang" value="{{ $v('gelar_belakang') }}" maxlength="50" placeholder="S.Kom., M.Kom."></label>
<label class="field">No. telepon<input class="input" type="tel" name="no_telepon" value="{{ $v('no_telepon') }}" placeholder="08xx"></label>
<label class="field" style="grid-column:span 2">Bidang keahlian (pisahkan koma)<input class="input" type="text" name="bidang_keahlian" value="{{ $v('bidang_keahlian') }}" maxlength="255"></label>
</div></fieldset>

<fieldset class="group"><legend>Identitas Akademik Daring</legend><div class="form-grid">
<label class="field">ID SINTA<input class="input" type="text" name="sinta_id" value="{{ $v('sinta_id') }}" inputmode="numeric"></label>
<label class="field">Scopus Author ID<input class="input" type="text" name="scopus_id" value="{{ $v('scopus_id') }}" inputmode="numeric"></label>
<label class="field">Google Scholar URL<input class="input" type="url" name="google_scholar" value="{{ $v('google_scholar') }}" placeholder="https://scholar.google.com/…"></label>
<label class="field">ORCID<input class="input" type="text" name="orcid" value="{{ $v('orcid') }}" placeholder="0000-0000-0000-0000"></label>
<label class="field">ID GARUDA<input class="input" type="text" name="garuda_id" value="{{ $v('garuda_id') }}"></label>
</div></fieldset>

<fieldset class="group stack"><legend>Foto &amp; Biografi</legend>
<div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr))">
<label class="field">Foto resmi (JPG/PNG, maks. 2 MB)
@if ($url = Berkas::urlFoto($dosen->foto_path))<img src="{{ $url }}" alt="Foto Anda saat ini" style="width:120px;aspect-ratio:3/4;object-fit:cover;border-radius:8px">@else<span class="dropzone">Belum ada foto</span>@endif
<input type="file" name="foto" accept="image/jpeg,image/png"></label>
<label class="field" style="grid-column:span 2">Biografi singkat<textarea class="input" name="biografi" rows="7" maxlength="5000" placeholder="Fokus riset, pengalaman, minat pengajaran">{{ $v('biografi') }}</textarea></label>
</div>
<input type="hidden" name="tampil_email" value="0"><label class="check"><input type="checkbox" name="tampil_email" value="1" @checked((bool) old('tampil_email', $dosen->tampil_email))> Tampilkan email saya di situs publik</label>
</fieldset>
<div class="form-actions"><button class="btn" type="submit">Simpan Profil</button></div>
</form>
@endif
@endsection
