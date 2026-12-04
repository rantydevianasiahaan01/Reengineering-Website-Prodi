@extends('layouts.public')
@section('title', 'Tracer Study Alumni')
@section('description', 'Kuesioner tracer study alumni Program Studi S1 Informatika')
@section('content')
@use('App\Http\Controllers\Admin\TracerController', 'TC')
{{-- PB-24 · $periode = periode aktif (v_tracer_aktif) atau null; $pertanyaan = pertanyaan tambahan periode tsb --}}
<section class="page-hero">
@include('partials.hero-art', ['art' => 'alumni'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / <a href="{{ route('public.alumni') }}">Alumni</a> / Tracer Study</div>
<h1>Tracer Study Alumni</h1>
<p class="lead">{{ $periode ? $periode->nama.' · untuk lulusan '.$periode->tahun_lulus_dari.'–'.$periode->tahun_lulus_sampai.' · dibuka sampai '.\App\Support\Fmt::tanggal($periode->tanggal_tutup) : 'Bantu prodi meningkatkan kualitas lulusan.' }}</p>
</div></section>
<div class="container" style="padding-top:40px;padding-bottom:56px;max-width:820px">
@if (session('tracer_ok'))
<div class="alert alert-ok" role="status"><b>Terima kasih!</b> Jawaban tracer study Anda sudah tersimpan. Setiap alumni cukup mengisi satu kali per periode.</div>
@elseif (! $periode)
@include('partials.kosong', ['judul' => 'Tracer study sedang tidak dibuka', 'pesan' => 'Formulir hanya dapat diisi selama periode tracer study aktif. Pantau pengumuman prodi.', 'ikon' => 'dokumen'])
@elseif ($periode->tautan_kuesioner)
<div class="card stack"><p style="margin:0">{{ $periode->pesan_undangan ?? 'Periode ini memakai kuesioner eksternal.' }}</p><a class="btn btn-solid" href="{{ $periode->tautan_kuesioner }}" target="_blank" rel="noopener">Buka kuesioner<span class="sr-only"> (tab baru)</span></a></div>
@else
@if ($periode->pesan_undangan)<p style="font-size:17px">{{ $periode->pesan_undangan }}</p>@endif
@if ($errors->any())<div class="alert alert-error" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
<form class="card stack" method="post" action="{{ route('public.tracer.kirim') }}" novalidate>@csrf
<input type="hidden" name="periode_id" value="{{ $periode->id }}">
<fieldset class="group"><legend>Verifikasi alumni</legend><div class="form-grid">
<label class="field">NIM *<input class="input" type="text" name="nim" value="{{ old('nim') }}" maxlength="20" required autocomplete="off" @error('nim') aria-invalid="true" @enderror></label>
<label class="field">Tahun lulus *<input class="input" type="number" name="tahun_lulus" value="{{ old('tahun_lulus') }}" min="2000" max="{{ date('Y') }}" required></label>
</div></fieldset>
<fieldset class="group"><legend>Kondisi saat ini</legend><div class="form-grid">
<label class="field">Status saat ini *<select class="input" name="status_kerja" required><option value="">Pilih</option>@foreach (TC::STATUS_KERJA as $k => $l)<option value="{{ $k }}" @selected(old('status_kerja') === $k)>{{ $l }}</option>@endforeach</select></label>
<label class="field">Masa tunggu kerja pertama (bulan)<input class="input" type="number" name="masa_tunggu_bulan" value="{{ old('masa_tunggu_bulan') }}" min="0" max="120"></label>
<label class="field">Kesesuaian pekerjaan dengan bidang informatika<select class="input" name="kesesuaian_bidang"><option value="">–</option>@foreach (TC::KESESUAIAN as $k => $l)<option value="{{ $k }}" @selected(old('kesesuaian_bidang') === $k)>{{ $l }}</option>@endforeach</select></label>
<label class="field">Rentang penghasilan per bulan (opsional, hanya direkap)<select class="input" name="rentang_gaji"><option value="">Tidak ingin menjawab</option>@foreach (TC::GAJI as $k => $l)<option value="{{ $k }}" @selected(old('rentang_gaji') === $k)>{{ $l }}</option>@endforeach</select></label>
</div></fieldset>
@if ($pertanyaan->isNotEmpty())
<fieldset class="group"><legend>Pertanyaan lanjutan</legend><div class="stack">
@foreach ($pertanyaan as $q)
<label class="field">{{ $q->teks }}{{ $q->wajib ? ' *' : '' }}
@if ($q->tipe === 'skala')
<select class="input" name="jawaban[{{ $q->id }}]" @if ($q->wajib) required @endif><option value="">Pilih 1–5</option>@for ($i = 1; $i <= 5; $i++)<option value="{{ $i }}" @selected(old('jawaban.'.$q->id) == $i)>{{ $i }}</option>@endfor</select>
@elseif ($q->tipe === 'pilihan')
<select class="input" name="jawaban[{{ $q->id }}]" @if ($q->wajib) required @endif><option value="">Pilih</option>@foreach (json_decode($q->opsi ?? '[]', true) ?: [] as $o)<option value="{{ $o }}" @selected(old('jawaban.'.$q->id) === $o)>{{ $o }}</option>@endforeach</select>
@elseif ($q->tipe === 'angka')
<input class="input" type="number" name="jawaban[{{ $q->id }}]" value="{{ old('jawaban.'.$q->id) }}" @if ($q->wajib) required @endif>
@else
<textarea class="input" name="jawaban[{{ $q->id }}]" rows="2" maxlength="2000" @if ($q->wajib) required @endif>{{ old('jawaban.'.$q->id) }}</textarea>
@endif
</label>
@endforeach
</div></fieldset>
@endif
<label class="check"><input type="checkbox" name="setuju" value="1" required @checked(old('setuju'))> Saya setuju jawaban ini dipakai prodi untuk evaluasi &amp; akreditasi (data pribadi tidak dipublikasikan). *</label>
<div><button class="btn btn-solid" type="submit">Kirim jawaban</button></div>
</form>
@endif
</div>
@endsection
