@extends('layouts.public')
@section('title', ($dosen ?? null) ? $dosen->nama : 'Profil Dosen')
@section('description', 'Profil, pendidikan, pengajaran, penelitian, dan publikasi dosen')
@section('content')
@php
    use App\Support\Fmt;
    // $dosen : satu baris dosen + relasi kelompokKeahlian, pendidikan, riwayatJafung,
    //          pengampu.mataKuliah, penelitian, publikasi, pkm, hki (dikirim controller).
    //          Selama belum ada (null), halaman menampilkan tampilan kosong.
    $dosen = $dosen ?? null;
    $daftar = fn ($relasi) => collect($dosen?->{$relasi} ?? []);
@endphp
<div class="container section">
<div class="breadcrumb muted" style="margin-bottom:16px"><a href="{{ route('public.dosen') }}">Dosen</a> / {{ $dosen?->nama ?? 'Profil dosen' }}</div>
@if (!$dosen)
@include('partials.kosong', ['judul' => 'Profil dosen belum tersedia', 'pesan' => 'Data dosen akan tampil di sini setelah diisi melalui panel admin.', 'ikon' => 'orang', 'aksi' => ['← Kembali ke daftar dosen', route('public.dosen')]])
@else
@php
    $info = array_filter([
        'NIDN' => [$dosen->nidn, true],
        'NIP/NIK' => [$dosen->nip_nik, true],
        'Jabatan' => [$dosen->jabatan_struktural, false],
        'Jabatan fungsional' => [$dosen->jabatan_fungsional, false],
        'Email' => [$dosen->tampil_email ? $dosen->email : null, false],
        'Ruang' => [$dosen->ruang, false],
        'Konsultasi' => [$dosen->jam_konsultasi, false],
        'Serdos' => [$dosen->serdos ? 'Ya'.($dosen->no_serdos ? ' ('.$dosen->no_serdos.')' : '') : null, false],
        'SINTA ID' => [$dosen->sinta_id, true],
        'Scopus ID' => [$dosen->scopus_id, true],
    ], fn ($v) => filled($v[0]));
    $tautan = array_filter([
        'SINTA' => $dosen->sinta_id ? 'https://sinta.kemdiktisaintek.go.id/authors/profile/'.$dosen->sinta_id : null,
        'Google Scholar' => $dosen->scholar_url,
        'Scopus' => $dosen->scopus_id ? 'https://www.scopus.com/authid/detail.uri?authorId='.$dosen->scopus_id : null,
        'ORCID' => $dosen->orcid ? 'https://orcid.org/'.$dosen->orcid : null,
    ]);
@endphp
<div class="split split-side">
<aside class="card dsn-side" style="gap:14px">
<span class="dsn-foto dsn-foto-lg" role="img" aria-label="Foto {{ $dosen->nama }}">@if ($dosen->foto)<img src="{{ asset('storage/'.$dosen->foto) }}" alt="">@endif<b>{{ Fmt::inisial($dosen->nama) }}</b></span>
<div><h1 style="font-size:28px;line-height:1.2;margin-bottom:6px">{{ Fmt::namaDosen($dosen) }}</h1><span class="muted" style="font-size:17px;line-height:1.5">{{ collect([$dosen->jabatan_fungsional, $dosen->jabatan_struktural, $dosen->kelompokKeahlian ? 'KK '.$dosen->kelompokKeahlian->nama : null])->filter()->implode(' · ') }}</span></div>
<dl class="kv">@foreach ($info as $k => [$v, $mono])<dt>{{ $k }}</dt><dd @if ($mono) class="mono" @endif>{{ $v }}</dd>@endforeach</dl>
@if ($tautan)<div class="grid-2" style="grid-template-columns:repeat(2,minmax(0,1fr));gap:8px">@foreach ($tautan as $label => $url)<a class="btn btn-outline btn-sm" href="{{ $url }}" target="_blank" rel="noopener">{{ $label }}</a>@endforeach</div>@endif
</aside>
<div class="stack">
<div class="tabs" role="tablist" aria-label="Rekam jejak dosen"><button class="tab" type="button" role="tab" id="dosen-t-bio" aria-controls="dosen-p-bio" aria-selected="true">Biodata &amp; Pendidikan</button><button class="tab" type="button" role="tab" id="dosen-t-ajar" aria-controls="dosen-p-ajar" aria-selected="false" tabindex="-1">Pengajaran</button><button class="tab" type="button" role="tab" id="dosen-t-riset" aria-controls="dosen-p-riset" aria-selected="false" tabindex="-1">Penelitian</button><button class="tab" type="button" role="tab" id="dosen-t-pub" aria-controls="dosen-p-pub" aria-selected="false" tabindex="-1">Publikasi</button><button class="tab" type="button" role="tab" id="dosen-t-pkm" aria-controls="dosen-p-pkm" aria-selected="false" tabindex="-1">Pengabdian</button><button class="tab" type="button" role="tab" id="dosen-t-hki" aria-controls="dosen-p-hki" aria-selected="false" tabindex="-1">HKI &amp; Penghargaan</button></div>
<div role="tabpanel" id="dosen-p-bio" aria-labelledby="dosen-t-bio" class="stack">
<div class="card"><h2 style="font-size:22px">Ringkasan</h2>
@if ($dosen->biografi)@foreach (preg_split('/\r?\n\s*\r?\n/', $dosen->biografi) as $p)<p style="font-size:16px;line-height:1.7">{{ $p }}</p>@endforeach
@else @include('partials.kosong', ['judul' => 'Biografi belum diisi', 'ikon' => 'dokumen', 'kecil' => true]) @endif
@if ($dosen->bidang_keahlian)<p style="font-size:16px;line-height:1.7"><strong style="color:var(--ink)">Bidang keahlian:</strong> <span class="muted">{{ $dosen->bidang_keahlian }}</span></p>@endif</div>
<div class="card"><h2 style="font-size:22px">Riwayat Pendidikan</h2>
@forelse ($daftar('pendidikan')->sortByDesc('jenjang') as $p)@if ($loop->first)<ul class="list-plain">@endif<li><div class="dsn-edu"><strong>{{ $p->jenjang }}</strong><span><strong style="color:var(--ink)">{{ $p->prodi ?: '–' }}</strong><br>{{ collect([$p->perguruan_tinggi, $p->tahun_lulus])->filter()->implode(' · ') }}</span></div></li>@if ($loop->last)</ul>@endif
@empty @include('partials.kosong', ['judul' => 'Riwayat pendidikan belum diisi', 'ikon' => 'dokumen', 'kecil' => true]) @endforelse</div>
<div class="card"><h2 style="font-size:22px">Riwayat Jabatan Fungsional</h2>
@forelse ($daftar('riwayatJafung')->sortByDesc('tmt') as $j)@if ($loop->first)<ul class="list-plain">@endif<li><strong style="color:var(--ink)">{{ $j->jabatan }}</strong><br><span class="muted" style="font-size:15px">TMT {{ Fmt::tanggal($j->tmt) }}</span></li>@if ($loop->last)</ul>@endif
@empty @include('partials.kosong', ['judul' => 'Riwayat jabatan belum diisi', 'ikon' => 'dokumen', 'kecil' => true]) @endforelse</div>
</div>
<div role="tabpanel" id="dosen-p-ajar" aria-labelledby="dosen-t-ajar" class="stack" hidden>
<div class="card"><h2 style="font-size:20px">Mata Kuliah yang Diampu</h2>
@forelse ($daftar('pengampu') as $a)@if ($loop->first)<ul class="list-plain">@endif<li><div class="row-between" style="align-items:baseline"><span><span class="mono" style="color:var(--accent)">{{ $a->mataKuliah?->kode }}</span> · <strong style="color:var(--ink)">{{ $a->mataKuliah?->nama }}</strong></span><span class="muted">{{ $a->mataKuliah?->sks }} SKS · {{ $a->semester }}</span></div></li>@if ($loop->last)</ul>@endif
@empty @include('partials.kosong', ['judul' => 'Belum ada data pengajaran', 'ikon' => 'kalender', 'kecil' => true]) @endforelse</div>
</div>
<div role="tabpanel" id="dosen-p-riset" aria-labelledby="dosen-t-riset" class="stack" hidden>
<div class="card"><h2 style="font-size:20px">Penelitian</h2>
@forelse ($daftar('penelitian')->sortByDesc('mulai') as $r)@if ($loop->first)<ul class="list-plain">@endif<li><span class="mono muted" style="font-size:12px">{{ collect([Fmt::tahun($r->mulai), $r->skema ?: $r->sumber_dana, $r->dana ? Fmt::rupiah($r->dana) : null])->filter()->implode(' · ') }}</span><br><strong style="color:var(--ink)">{{ $r->judul }}</strong></li>@if ($loop->last)</ul>@endif
@empty @include('partials.kosong', ['judul' => 'Belum ada data penelitian', 'ikon' => 'dokumen', 'kecil' => true]) @endforelse</div>
</div>
<div role="tabpanel" id="dosen-p-pub" aria-labelledby="dosen-t-pub" class="stack" hidden>
<div class="card"><h2 style="font-size:20px">Publikasi</h2>
@forelse ($daftar('publikasi')->sortByDesc('tahun') as $p)@if ($loop->first)<ul class="list-plain">@endif<li><span class="badge badge-dark">{{ $p->indeks ?: $p->jenis }}</span><br><strong style="color:var(--ink)">{{ $p->judul }}</strong><br><span class="muted" style="font-size:14px">{{ collect([$p->nama_forum, $p->volume_hal, $p->tahun])->filter()->implode(', ') }}</span>@if ($p->doi) · <a href="https://doi.org/{{ $p->doi }}" target="_blank" rel="noopener">DOI</a>@endif</li>@if ($loop->last)</ul>@endif
@empty @include('partials.kosong', ['judul' => 'Belum ada data publikasi', 'ikon' => 'dokumen', 'kecil' => true]) @endforelse</div>
</div>
<div role="tabpanel" id="dosen-p-pkm" aria-labelledby="dosen-t-pkm" class="stack" hidden>
<div class="card"><h2 style="font-size:20px">Pengabdian kepada Masyarakat</h2>
@forelse ($daftar('pkm')->sortByDesc('tanggal') as $k)@if ($loop->first)<ul class="list-plain">@endif<li><strong style="color:var(--ink)">{{ $k->judul }}</strong><br><span class="muted" style="font-size:14px">{{ collect([$k->lokasi, Fmt::tahun($k->tanggal), $k->mitra ? 'Mitra: '.$k->mitra : null])->filter()->implode(' · ') }}</span></li>@if ($loop->last)</ul>@endif
@empty @include('partials.kosong', ['judul' => 'Belum ada data pengabdian', 'ikon' => 'dokumen', 'kecil' => true]) @endforelse</div>
</div>
<div role="tabpanel" id="dosen-p-hki" aria-labelledby="dosen-t-hki" class="stack" hidden>
<div class="card"><h2 style="font-size:20px">HKI &amp; Penghargaan</h2>
@forelse ($daftar('hki') as $h)@if ($loop->first)<ul class="list-plain">@endif<li><div style="display:flex;gap:12px;flex-wrap:wrap"><strong style="color:var(--accent);width:110px;flex:none;font-size:13px">{{ $h->jenis }}</strong><span>{{ $h->judul }}@if ($h->nomor) · No. {{ $h->nomor }}@endif</span></div></li>@if ($loop->last)</ul>@endif
@empty @include('partials.kosong', ['judul' => 'Belum ada data HKI', 'ikon' => 'dokumen', 'kecil' => true]) @endforelse</div>
</div>
</div></div>
@endif
</div>
@endsection
