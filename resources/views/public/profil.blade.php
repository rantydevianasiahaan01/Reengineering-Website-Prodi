@extends('layouts.public')
@section('title', 'Profil &amp; Visi Misi')
@section('description', 'Sejarah, visi, misi, tujuan, struktur organisasi, dan akreditasi prodi')
@section('content')
@php
    use App\Support\Fmt;
    // Data dari database — dikirim controller (selama belum ada, tampil "kosong"):
    //   $profil     : baris profil_prodi (visi, sk_visi, tujuan, sejarah, sambutan_kaprodi)
    //   $misi       : misi (urutan, teks)
    //   $sasaran    : sasaran (sasaran, indikator, target)
    //   $struktur   : struktur_organisasi + relasi dosen (jabatan, tendik_nama, urutan)
    //   $akreditasi : akreditasi (peringkat, lembaga, nomor_sk, berlaku_mulai, berlaku_sampai, file_sertifikat, aktif)
    $profil = $profil ?? null;
    $misi = collect($misi ?? [])->sortBy('urutan');
    $sasaran = collect($sasaran ?? []);
    $struktur = collect($struktur ?? [])->sortBy('urutan')->values();
    $akreditasi = collect($akreditasi ?? []);
    $akreditasiAktif = $akreditasi->firstWhere('aktif', true);
    $namaPejabat = fn ($s) => $s->dosen ? Fmt::namaDosen($s->dosen) : ($s->tendik_nama ?: '–');
    $kaprodi = $struktur->first(fn ($s) => str_contains(strtolower($s->jabatan), 'ketua'));
@endphp
<section class="page-hero">
@include('partials.hero-art', ['art' => 'dokumen'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / Profil</div>
<h1>Profil Program Studi</h1>
<p class="lead">Identitas, arah pengembangan, dan tata kelola Program Studi S1 Informatika {{ $site['universitas'] }}.</p>
<nav class="anchor-nav" aria-label="Bagian halaman"><a href="#sejarah">Sejarah</a><a href="#vmts">Visi &amp; Misi</a><a href="#tujuan">Tujuan &amp; Sasaran</a><a href="#struktur">Struktur Organisasi</a><a href="#akreditasi">Akreditasi</a></nav>
</div></section>
<div class="container stack" style="gap:48px;padding-top:40px;padding-bottom:56px">
<section id="sejarah" class="split">
<div class="stack"><h2>Sejarah Singkat</h2>
@if ($profil?->sejarah)
    @foreach (preg_split('/\r?\n\s*\r?\n/', $profil->sejarah) as $paragraf)<p>{{ $paragraf }}</p>@endforeach
@else
    @include('partials.kosong', ['judul' => 'Sejarah prodi belum diisi', 'ikon' => 'dokumen', 'kecil' => true])
@endif
@if ($profil?->sambutan_kaprodi)
<div class="card" style="flex-direction:row;gap:16px;align-items:flex-start"><span class="avatar" aria-hidden="true">KP</span><div><strong style="color:var(--ink)">Sambutan Ketua Program Studi</strong><p style="font-size:15px">“{{ $profil->sambutan_kaprodi }}”</p>@if ($kaprodi)<span class="muted" style="font-size:13px">{{ $namaPejabat($kaprodi) }}</span>@endif</div></div>
@endif
</div>
{{-- Tonggak penting belum punya tabel di database: masih teks tetap. --}}
<div class="card"><strong style="color:var(--ink)">Tonggak penting</strong><ul class="list-plain"><li style="display:flex;gap:14px"><span class="mono" style="color:var(--accent);width:64px;flex:none;font-size:13px">[20xx]</span><span>Pendirian program studi</span></li><li style="display:flex;gap:14px"><span class="mono" style="color:var(--accent);width:64px;flex:none;font-size:13px">[20xx]</span><span>Akreditasi pertama</span></li><li style="display:flex;gap:14px"><span class="mono" style="color:var(--accent);width:64px;flex:none;font-size:13px">[20xx]</span><span>Pembukaan bidang peminatan baru</span></li><li style="display:flex;gap:14px"><span class="mono" style="color:var(--accent);width:64px;flex:none;font-size:13px">[20xx]</span><span>Akreditasi [peringkat]</span></li></ul></div>
</section>
<section id="vmts" class="stack">
<h2>Visi &amp; Misi</h2>
<div class="card"><span class="eyebrow">Visi</span>
@if ($profil?->visi)<p class="vision">“{{ $profil->visi }}”</p>@if ($profil->sk_visi)<span class="muted" style="font-size:13px">Ditetapkan melalui SK {{ $profil->sk_visi }}</span>@endif
@else @include('partials.kosong', ['judul' => 'Visi belum diisi', 'ikon' => 'dokumen', 'kecil' => true]) @endif
</div>
<div class="card"><span class="eyebrow">Misi</span>
@forelse ($misi as $m)@if ($loop->first)<ol style="margin:0;padding-left:22px;display:flex;flex-direction:column;gap:10px">@endif<li>{{ $m->teks }}</li>@if ($loop->last)</ol>@endif
@empty @include('partials.kosong', ['judul' => 'Misi belum diisi', 'ikon' => 'dokumen', 'kecil' => true]) @endforelse
</div>
</section>
<section id="tujuan" class="split">
<div class="card"><h2 style="font-size:24px">Tujuan</h2>
@forelse (Fmt::baris($profil?->tujuan) as $t)@if ($loop->first)<ol style="margin:0;padding-left:22px;display:flex;flex-direction:column;gap:8px">@endif<li>{{ $t }}</li>@if ($loop->last)</ol>@endif
@empty @include('partials.kosong', ['judul' => 'Tujuan belum diisi', 'ikon' => 'dokumen', 'kecil' => true]) @endforelse
</div>
<div class="card"><h2 style="font-size:24px">Sasaran &amp; Indikator</h2><div class="table-wrap" style="border:none"><table class="data" style="min-width:460px"><thead><tr><th scope="col">Sasaran</th><th scope="col">Indikator</th><th scope="col">Target</th></tr></thead><tbody>
@forelse ($sasaran as $s)<tr><td><strong style="color:var(--ink)">{{ $s->sasaran }}</strong></td><td>{{ $s->indikator }}</td><td><span class="mono">{{ $s->target ?: '–' }}</span></td></tr>
@empty @include('partials.kosong', ['judul' => 'Sasaran belum diisi', 'ikon' => 'dokumen', 'kecil' => true, 'kolom' => 3]) @endforelse
</tbody></table></div></div>
</section>
<section id="struktur" class="stack"><h2>Struktur Organisasi</h2>
<div class="card">
@if ($struktur->isEmpty())
    @include('partials.kosong', ['judul' => 'Struktur organisasi belum diisi', 'ikon' => 'orang', 'kecil' => true])
@else
<div class="org">
@foreach ($struktur->take(2) as $s)
<div class="org-box {{ $loop->first ? 'org-top' : 'org-mid' }}"><small>{{ $s->jabatan }}</small><strong>{{ $namaPejabat($s) }}</strong></div>@if (!$loop->last || $struktur->count() > 2)<div class="org-line"></div>@endif
@endforeach
@if ($struktur->count() > 2)
<div class="grid-auto-sm" style="width:100%">@foreach ($struktur->slice(2) as $s)<div class="org-box org-sub"><small>{{ $s->jabatan }}</small><strong style="color:var(--ink)">{{ $namaPejabat($s) }}</strong></div>@endforeach</div>
@endif
</div>
@endif
</div></section>
<section id="akreditasi" class="split">
@if ($akreditasiAktif)
<div class="note stack" style="gap:8px"><span class="eyebrow" style="color:#8A4B00">Akreditasi saat ini</span><span style="font-size:40px;font-weight:800;color:var(--ink)">{{ $akreditasiAktif->peringkat }}</span><span>Lembaga: {{ $akreditasiAktif->lembaga }}</span><span>SK: {{ $akreditasiAktif->nomor_sk }} · Berlaku s.d. {{ Fmt::tanggal($akreditasiAktif->berlaku_sampai) }}</span>@if ($akreditasiAktif->file_sertifikat)<a href="{{ asset('storage/'.$akreditasiAktif->file_sertifikat) }}" style="font-weight:700">Unduh sertifikat (PDF)</a>@endif</div>
@else
@include('partials.kosong', ['judul' => 'Data akreditasi belum diisi', 'pesan' => 'Peringkat akreditasi aktif akan tampil di sini.', 'ikon' => 'dokumen'])
@endif
<div class="card"><h2 style="font-size:22px">Riwayat Akreditasi</h2><div class="table-wrap" style="border:none"><table class="data" style="min-width:420px"><thead><tr><th scope="col">Periode</th><th scope="col">Peringkat</th><th scope="col">Lembaga</th><th scope="col">Dokumen</th></tr></thead><tbody>
@forelse ($akreditasi->sortByDesc('berlaku_mulai') as $a)<tr><td>{{ Fmt::tahun($a->berlaku_mulai) }}–{{ Fmt::tahun($a->berlaku_sampai) }}</td><td>{{ $a->peringkat }}</td><td>{{ $a->lembaga }}</td><td>@if ($a->file_sertifikat)<a href="{{ asset('storage/'.$a->file_sertifikat) }}">SK (PDF)</a>@else – @endif</td></tr>
@empty @include('partials.kosong', ['judul' => 'Belum ada riwayat akreditasi', 'ikon' => 'dokumen', 'kecil' => true, 'kolom' => 4]) @endforelse
</tbody></table></div></div>
</section>
</div>
@endsection
