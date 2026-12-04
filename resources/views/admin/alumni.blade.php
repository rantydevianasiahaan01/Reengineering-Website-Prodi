@extends('layouts.admin')
@section('title', 'Alumni &amp; Tracer Study')
@section('description', 'Panel admin website prodi')
@section('content')
@use('App\Support\Label')
<div class="admin-top">
<div class="title"><button class="nav-toggle" type="button" data-nav-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu admin"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
<div><h1>Alumni &amp; Tracer Study</h1><span class="muted" style="font-size:14px">Data lulusan otomatis berpindah dari Data Mahasiswa saat status “Lulus”</span></div></div>
<div class="row"><a class="btn btn-outline" href="#">Kirim undangan tracer</a><a class="btn btn-outline" href="#">Ekspor laporan</a></div>
</div>
<div class="grid-auto-sm"><div class="kpi"><span class="l">Alumni terdata</span><span class="n">{{ Label::angka($kpi['alumni']) }}</span></div><div class="kpi"><span class="l">Respons tracer</span><span class="n">{{ Label::angka($kpi['respons']) }}</span></div><div class="kpi"><span class="l">Masa tunggu rata-rata</span><span class="n">{{ $kpi['masa_tunggu'] ? Label::angka($kpi['masa_tunggu'], 1) . ' bln' : '–' }}</span></div><div class="kpi"><span class="l">Sesuai bidang</span><span class="n">{{ $kpi['sesuai'] ? $kpi['sesuai'] . '%' : '–' }}</span></div><div class="kpi"><span class="l">Lowongan tayang</span><span class="n">{{ $kpi['lowongan'] }}</span></div></div><div class="tabs" role="tablist" aria-label="Bagian data"><button class="tab" type="button" role="tab" id="alm-t-data" aria-controls="alm-p-data" aria-selected="true">Data Alumni</button><button class="tab" type="button" role="tab" id="alm-t-keg" aria-controls="alm-p-keg" aria-selected="false" tabindex="-1">Kegiatan Alumni</button><button class="tab" type="button" role="tab" id="alm-t-tracer" aria-controls="alm-p-tracer" aria-selected="false" tabindex="-1">Tracer Study</button><button class="tab" type="button" role="tab" id="alm-t-loker" aria-controls="alm-p-loker" aria-selected="false" tabindex="-1">Lowongan Kerja</button></div>
<div role="tabpanel" id="alm-p-data" aria-labelledby="alm-t-data" class="stack">
<section class="panel panel-flush"><div class="table-toolbar"><label class="field-grow"><span class="sr-only">Cari</span><input class="input" type="search" placeholder="Cari nama, NIM, atau perusahaan" data-search="alm-data"></label><label><span class="sr-only">Tahun lulus</span><select class="input" style="width:auto"><option>Semua tahun lulus</option>@foreach ($tahunLulus as $t)<option>{{ $t }}</option>@endforeach</select></label><label><span class="sr-only">Status kerja</span><select class="input" style="width:auto"><option>Semua</option><option>Bekerja</option><option>Wirausaha</option><option>Studi lanjut</option><option>Mencari kerja</option></select></label><label><span class="sr-only">Tracer</span><select class="input" style="width:auto"><option>Semua</option><option>Sudah isi</option><option>Belum isi</option></select></label></div><div class="table-wrap" style="border:none;border-radius:0"><table class="data" id="alm-data" style="min-width:980px"><thead><tr><th scope="col">NIM</th><th scope="col">Nama</th><th scope="col">Tahun lulus</th><th scope="col">IPK</th><th scope="col">Tempat kerja</th><th scope="col">Jabatan</th><th scope="col">Masa tunggu</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead><tbody>
@forelse ($alumni as $x)
<tr><td>{{ $x->nim }}</td><td>{{ $x->nama }}</td><td>{{ $x->tahun_lulus }}</td><td>{{ $x->ipk_akhir !== null ? Label::angka($x->ipk_akhir, 2) : '–' }}</td><td>{{ $x->instansi ?? '–' }}</td><td>{{ $x->jabatan ?? '–' }}</td><td>{{ $x->masa_tunggu_bulan !== null ? $x->masa_tunggu_bulan . ' bulan' : '–' }}</td><td>{{ Label::badge($x->status_tracer) }}</td><td><span class="nowrap"><a href="#form-data" style="font-weight:700">Edit</a></span></td></tr>
@empty
@include('partials.kosong', ['kolom' => 9, 'kecil' => true, 'ikon' => 'orang', 'judul' => 'Belum ada data alumni', 'pesan' => 'Alumni otomatis tercatat saat status mahasiswa diubah menjadi Lulus.'])
@endforelse
</tbody></table></div><div class="table-foot"><span>{{ count($alumni) }} data</span></div></section><form class="panel stack" id="form-data" data-demo>
<div class="row-between"><h2 style="margin:0">Formulir Alumni</h2><span class="muted" style="font-size:13px">Data kontak hanya untuk internal prodi</span></div>
<fieldset class="group"><legend>Data Lulusan</legend><div class="form-grid">
<label class="field">NIM *
<input class="input" type="text" placeholder="NIM"></label>
<label class="field">Nama *
<input class="input" type="text" placeholder="Nama"></label>
<label class="field">Tahun lulus *
<input class="input" type="number" placeholder="20xx"></label>
<label class="field">Tanggal yudisium
<input class="input" type="date" placeholder=""></label>
<label class="field">IPK akhir
<input class="input" type="text" placeholder="x,xx"></label>
<label class="field">Judul skripsi
<input class="input" type="text" placeholder="Judul"></label>
<label class="field">Email pribadi
<input class="input" type="email" placeholder="email"></label>
<label class="field">No. HP / WhatsApp
<input class="input" type="tel" placeholder="08xx"></label>
<label class="field">LinkedIn
<input class="input" type="url" placeholder="https://linkedin.com/in/…"></label>
</div></fieldset>
<fieldset class="group"><legend>Karier Saat Ini</legend><div class="form-grid">
<label class="field">Status
<select class="input"><option>Bekerja</option><option>Wirausaha</option><option>Studi lanjut</option><option>Mencari kerja</option></select></label>
<label class="field">Nama instansi / perusahaan
<input class="input" type="text" placeholder="Nama"></label>
<label class="field">Jenis instansi
<select class="input"><option>Swasta nasional</option><option>Multinasional</option><option>Pemerintah / BUMN</option><option>Startup</option><option>Pendidikan</option></select></label>
<label class="field">Jabatan
<input class="input" type="text" placeholder="Jabatan"></label>
<label class="field">Kesesuaian bidang
<select class="input"><option>Sangat sesuai</option><option>Sesuai</option><option>Kurang sesuai</option><option>Tidak sesuai</option></select></label>
<label class="field">Masa tunggu kerja pertama (bulan)
<input class="input" type="number" placeholder="x"></label>
<label class="field">Kota
<input class="input" type="text" placeholder="Kota"></label>
<label class="field">Tampilkan di Cerita Alumni
<select class="input"><option>Tidak</option><option>Ya</option></select></label>
</div></fieldset>
<label class="field">Catatan / testimoni alumni
<textarea class="input" rows="4" placeholder=""></textarea></label>
<div class="form-actions"><button class="btn btn-outline" type="reset">Batal</button><button class="btn " type="submit">Simpan</button></div>
</form>
</div>
<div role="tabpanel" id="alm-p-keg" aria-labelledby="alm-t-keg" class="stack" hidden>
<section class="panel panel-flush"><div class="table-toolbar"><label class="field-grow"><span class="sr-only">Cari</span><input class="input" type="search" placeholder="Cari judul kegiatan" data-search="alm-keg"></label><label><span class="sr-only">Jenis</span><select class="input" style="width:auto"><option>Semua jenis</option><option>Reuni</option><option>Alumni mengajar</option><option>Mentoring karier</option><option>Webinar</option><option>Donasi / beasiswa</option></select></label></div><div class="table-wrap" style="border:none;border-radius:0"><table class="data" id="alm-keg" style="min-width:980px"><thead><tr><th scope="col">Judul</th><th scope="col">Jenis</th><th scope="col">Tanggal</th><th scope="col">Lokasi</th><th scope="col">Alumni terlibat</th><th scope="col">Peserta</th><th scope="col">Dokumentasi</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead><tbody>
@forelse ($kegiatanAlumni as $x)
<tr><td>{{ $x->judul }}</td><td>{{ Label::teks($x->jenis) }}</td><td>{{ Label::tanggal($x->tanggal) }}</td><td>{{ $x->lokasi_tautan ?? '–' }}</td><td>{{ $x->alumni_terlibat }} alumni</td><td>{{ $x->jumlah_peserta ?? '–' }}</td><td>{{ $x->foto }} foto</td><td>{{ Label::badge($x->status) }}</td><td><span class="nowrap"><a href="#form-keg" style="font-weight:700">Edit</a></span></td></tr>
@empty
@include('partials.kosong', ['kolom' => 9, 'kecil' => true, 'ikon' => 'kalender', 'judul' => 'Belum ada kegiatan alumni', 'pesan' => 'Reuni, alumni mengajar, dan kegiatan lain akan muncul di sini.'])
@endforelse
</tbody></table></div><div class="table-foot"><span>{{ count($kegiatanAlumni) }} data</span></div></section><form class="panel stack" id="form-keg" data-demo>
<div class="row-between"><h2 style="margin:0">Formulir Kegiatan Alumni</h2><span class="muted" style="font-size:13px">Tampil di bagian Kegiatan Alumni pada halaman publik</span></div>
<fieldset class="group"><legend>Kegiatan</legend><div class="form-grid">
<label class="field">Judul *
<input class="input" type="text" placeholder="Judul"></label>
<label class="field">Jenis *
<select class="input"><option>Reuni</option><option>Alumni mengajar</option><option>Mentoring karier</option><option>Webinar</option><option>Donasi / beasiswa</option><option>Lainnya</option></select></label>
<label class="field">Tanggal *
<input class="input" type="date" placeholder=""></label>
<label class="field">Lokasi / tautan
<input class="input" type="text" placeholder="Lokasi"></label>
<label class="field">Alumni terlibat
<input class="input" type="text" placeholder="Cari &amp; pilih alumni"></label>
<label class="field">Jumlah peserta
<input class="input" type="number" placeholder="xx"></label>
<label class="field">Foto dokumentasi
<input class="input" type="file" accept="image/*"></label>
</div></fieldset>
<label class="field">Deskripsi kegiatan
<textarea class="input" rows="4" placeholder=""></textarea></label>
<div class="form-actions"><button class="btn btn-outline" type="reset">Batal</button><button class="btn " type="submit">Simpan</button></div>
</form>
</div>
<div role="tabpanel" id="alm-p-tracer" aria-labelledby="alm-t-tracer" class="stack" hidden>
@use('App\Http\Controllers\Admin\TracerController', 'TC')
@php
    $tv = fn ($k, $d = '') => old($k, $periodeAktif->{$k} ?? $d);
@endphp
<section class="panel panel-flush"><div class="table-wrap" style="border:none;border-radius:0"><table class="data" id="alm-tracer" style="min-width:980px"><caption class="sr-only">Periode tracer study</caption><thead><tr><th scope="col">Periode</th><th scope="col">Lulusan sasaran</th><th scope="col">Buka – tutup</th><th scope="col">Sasaran</th><th scope="col">Responden</th><th scope="col">Tingkat respons</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead><tbody>
@forelse ($tracer as $x)
<tr @if ($periodeAktif?->id === $x->periode_id) aria-current="true" style="background:var(--surface-2,#f6f7f9)" @endif><td>{{ $x->periode }}</td><td>{{ $x->tahun_lulus_dari }}–{{ $x->tahun_lulus_sampai }}</td><td>{{ Label::tanggal($x->tanggal_buka) }} – {{ Label::tanggal($x->tanggal_tutup) }}</td><td>{{ $x->jumlah_sasaran }}</td><td>{{ $x->jumlah_responden }}</td><td>{{ $x->jumlah_sasaran ? round(100 * $x->jumlah_responden / $x->jumlah_sasaran) . '%' : '–' }}</td><td>{{ Label::badge($x->status) }}</td>
<td><span class="nowrap"><a href="{{ route('admin.alumni', ['tab' => 'tracer', 'periode' => $x->periode_id]) }}#rekap-tracer" style="font-weight:700">Rekap &amp; edit</a>@if ($x->jumlah_responden) · <a href="{{ route('admin.tracer.ekspor', $x->periode_id) }}">Ekspor CSV</a>@else · <form class="inline-form" method="post" action="{{ route('admin.tracer.hapus', $x->periode_id) }}" data-confirm="Hapus periode &quot;{{ $x->periode }}&quot;?">@csrf @method('DELETE')<button class="link-danger" type="submit">Hapus</button></form>@endif</span></td></tr>
@empty
@include('partials.kosong', ['kolom' => 8, 'kecil' => true, 'ikon' => 'dokumen', 'judul' => 'Belum ada periode tracer study', 'pesan' => 'Buat periode baru melalui formulir di bawah.'])
@endforelse
</tbody></table></div><div class="table-foot"><span>{{ count($tracer) }} periode</span></div></section>

@if ($periodeAktif && $rekap)
<section class="panel stack" id="rekap-tracer"><div class="row-between"><h2 style="margin:0">Rekap — {{ $rekap->periode }}</h2>@if ($rekap->jumlah_responden)<a class="btn btn-outline" href="{{ route('admin.tracer.ekspor', $rekap->periode_id) }}">Ekspor rekap jawaban (CSV)</a>@endif</div>
@php $n = max(1, (int) $rekap->jumlah_responden); @endphp
<div class="grid-auto-sm"><div class="kpi"><span class="l">Responden</span><span class="n">{{ $rekap->jumlah_responden }} / {{ $rekap->jumlah_sasaran }}</span></div><div class="kpi"><span class="l">Rata-rata masa tunggu</span><span class="n">{{ $rekap->rata_masa_tunggu_bulan !== null ? str_replace('.', ',', $rekap->rata_masa_tunggu_bulan).' bln' : '–' }}</span></div><div class="kpi"><span class="l">Sesuai bidang</span><span class="n">{{ $rekap->jumlah_responden ? round(100 * $rekap->sesuai_bidang / $n).'%' : '–' }}</span></div><div class="kpi"><span class="l">Tunggu ≤ 6 bulan</span><span class="n">{{ $rekap->jumlah_responden ? round(100 * $rekap->tunggu_maks_6_bulan / $n).'%' : '–' }}</span></div></div>
<div class="grid-2">
<div class="card"><h3 style="font-size:16px;margin:0">Status kerja</h3><ul class="list-plain">@foreach (TC::STATUS_KERJA as $k => $l)<li class="row-between"><span>{{ $l }}</span><b>{{ $rekap->$k }} ({{ $rekap->jumlah_responden ? round(100 * $rekap->$k / $n) : 0 }}%)</b></li>@endforeach</ul></div>
<div class="card"><h3 style="font-size:16px;margin:0">Rentang gaji (agregat)</h3><ul class="list-plain">@foreach (TC::GAJI as $k => $l)<li class="row-between"><span>{{ $l }}</span><b>{{ $rekapGaji[$k] ?? 0 }}</b></li>@endforeach</ul></div>
</div>
@if ($responTerbaru->isNotEmpty())<details><summary style="cursor:pointer;font-weight:700">10 jawaban terbaru</summary><ul class="list-plain" style="font-size:14px">@foreach ($responTerbaru as $r)<li>{{ Label::tanggal($r->diisi_pada, 'j M Y, H.i') }} · {{ $r->nim }} {{ $r->nama }} (lulus {{ $r->tahun_lulus }}) — {{ TC::STATUS_KERJA[$r->status_kerja] ?? '–' }}</li>@endforeach</ul></details>@endif
</section>
@endif

<form class="panel stack" id="form-tracer" method="post" action="{{ route('admin.tracer.simpan') }}" enctype="multipart/form-data" novalidate>@csrf
@if ($periodeAktif)<input type="hidden" name="id" value="{{ $periodeAktif->id }}">@endif
<div class="row-between"><h2 style="margin:0">{{ $periodeAktif ? 'Ubah Periode — '.$periodeAktif->nama : 'Periode Tracer Study Baru' }}</h2><span class="muted" style="font-size:13px">Alumni mengisi di <a href="{{ route('public.tracer') }}" target="_blank" rel="noopener">/alumni/tracer</a> saat status Aktif &amp; dalam tanggal buka–tutup</span></div>
<fieldset class="group"><legend>Periode Survei</legend><div class="form-grid">
<label class="field">Nama periode *<input class="input" type="text" name="nama" value="{{ $tv('nama') }}" placeholder="Tracer Study {{ date('Y') }}" maxlength="150" required></label>
<label class="field">Lulusan tahun (dari) *<input class="input" type="number" name="tahun_lulus_dari" value="{{ $tv('tahun_lulus_dari', date('Y') - 2) }}" min="2000" max="2100" required></label>
<label class="field">Lulusan tahun (sampai) *<input class="input" type="number" name="tahun_lulus_sampai" value="{{ $tv('tahun_lulus_sampai', date('Y') - 1) }}" min="2000" max="2100" required></label>
<label class="field">Tanggal buka *<input class="input" type="date" name="tanggal_buka" value="{{ $tv('tanggal_buka') }}" required></label>
<label class="field">Tanggal tutup *<input class="input" type="date" name="tanggal_tutup" value="{{ $tv('tanggal_tutup') }}" required></label>
<label class="field">Status *<select class="input" name="status" required>@foreach (['draf' => 'Draf (belum dibuka)', 'aktif' => 'Aktif (bisa diisi)', 'selesai' => 'Selesai (ditutup)', 'diterbitkan' => 'Diterbitkan (rekap tampil publik)'] as $k => $l)<option value="{{ $k }}" @selected($tv('status', 'draf') === $k)>{{ $l }}</option>@endforeach</select></label>
<label class="field">Tautan kuesioner luar (kosongkan = pakai formulir bawaan)<input class="input" type="url" name="tautan_kuesioner" value="{{ $tv('tautan_kuesioner') }}" placeholder="https://"></label>
<label class="field">Kirim pengingat<select class="input" name="pengingat">@foreach (['mingguan' => 'Mingguan', 'dua_mingguan' => 'Dua mingguan', 'tidak' => 'Tidak'] as $k => $l)<option value="{{ $k }}" @selected($tv('pengingat', 'tidak') === $k)>{{ $l }}</option>@endforeach</select></label>
<label class="field">Laporan akhir (PDF ≤ 5 MB, tampil publik)<input class="input" type="file" name="laporan" accept=".pdf,application/pdf">@if ($periodeAktif?->laporan_berkas_id)<span class="muted" style="font-size:12px">Sudah ada laporan; kosongkan bila tidak diganti</span>@endif</label>
</div></fieldset>
<label class="field">Pesan undangan untuk alumni<textarea class="input" name="pesan_undangan" rows="3" maxlength="3000">{{ $tv('pesan_undangan') }}</textarea></label>
@unless ($periodeAktif)<p class="muted" style="margin:0;font-size:13px">Formulir bawaan berisi: status kerja, masa tunggu, kesesuaian bidang, rentang gaji, dan {{ count(TC::PERTANYAAN_BAWAAN) }} pertanyaan tambahan.</p>@endunless
<div class="form-actions">@if ($periodeAktif)<a class="btn btn-outline" href="{{ route('admin.alumni', ['tab' => 'tracer']) }}">Periode baru</a>@else<button class="btn btn-outline" type="reset">Batal</button>@endif<button class="btn" type="submit">Simpan</button></div>
</form>
</div>
<div role="tabpanel" id="alm-p-loker" aria-labelledby="alm-t-loker" class="stack" hidden>
@use('App\Http\Controllers\Admin\LowonganController', 'LC')
@php
    $lv = fn ($k, $d = '') => old($k, $editLoker->{$k} ?? $d);
@endphp
<section class="panel panel-flush"><div class="table-toolbar"><label class="field-grow"><span class="sr-only">Cari</span><input class="input" type="search" placeholder="Cari posisi atau perusahaan" data-search="alm-loker"></label>
<nav class="chips" aria-label="Saring status lowongan"><a class="chip" href="{{ route('admin.alumni', ['tab' => 'loker']) }}" @if (! $lokerStatus) aria-current="true" @endif>Semua</a><a class="chip" href="{{ route('admin.alumni', ['tab' => 'loker', 'loker_status' => 'tayang']) }}" @if ($lokerStatus === 'tayang') aria-current="true" @endif>Tayang</a><a class="chip" href="{{ route('admin.alumni', ['tab' => 'loker', 'loker_status' => 'arsip']) }}" @if ($lokerStatus === 'arsip') aria-current="true" @endif>Arsip</a></nav></div>
<div class="table-wrap" style="border:none;border-radius:0"><table class="data" id="alm-loker" style="min-width:980px"><thead><tr><th scope="col">Posisi</th><th scope="col">Perusahaan</th><th scope="col">Jenis</th><th scope="col">Lokasi</th><th scope="col">Tutup</th><th scope="col">Sumber</th><th scope="col">Klik lamar</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead><tbody>
@forelse ($lowongan as $x)
<tr><td>{{ $x->posisi }}</td><td>{{ $x->perusahaan }}</td><td>{{ LC::JENIS[$x->jenis] ?? $x->jenis }}</td><td>{{ $x->lokasi ?? '–' }}</td><td>{{ Label::tanggal($x->tanggal_tutup) }}</td><td>{{ LC::SUMBER[$x->sumber] ?? $x->sumber }}</td><td>{{ $x->jumlah_klik }}</td><td>{{ Label::badge($x->status) }}</td>
<td><span class="nowrap"><a href="{{ route('admin.alumni', ['tab' => 'loker', 'edit_loker' => $x->id]) }}#form-loker" style="font-weight:700">Edit</a> · <form class="inline-form" method="post" action="{{ route('admin.lowongan.hapus', $x->id) }}" data-confirm="Hapus lowongan &quot;{{ $x->posisi }}&quot;?">@csrf @method('DELETE')<button class="link-danger" type="submit">Hapus</button></form></span></td></tr>
@empty
@include('partials.kosong', ['kolom' => 9, 'kecil' => true, 'ikon' => 'inbox', 'judul' => $lokerStatus ? 'Tidak ada lowongan berstatus '.$lokerStatus : 'Belum ada lowongan', 'pesan' => 'Lowongan kerja dan magang akan muncul di sini.'])
@endforelse
</tbody></table></div><div class="table-foot"><span>{{ count($lowongan) }} data</span></div></section>
<form class="panel stack" id="form-loker" method="post" action="{{ route('admin.lowongan.simpan') }}" enctype="multipart/form-data" novalidate>@csrf
@if ($editLoker)<input type="hidden" name="id" value="{{ $editLoker->id }}">@endif
<div class="row-between"><h2 style="margin:0">{{ $editLoker ? 'Ubah Lowongan' : 'Formulir Lowongan' }}</h2><span class="muted" style="font-size:13px">Otomatis diarsipkan setelah tanggal tutup</span></div>
<fieldset class="group"><legend>Lowongan</legend><div class="form-grid">
<label class="field">Posisi *<input class="input" type="text" name="posisi" value="{{ $lv('posisi') }}" maxlength="190" required></label>
<label class="field">Perusahaan *<input class="input" type="text" name="perusahaan" value="{{ $lv('perusahaan') }}" maxlength="190" required></label>
<label class="field">Logo perusahaan (JPG/PNG ≤ 2 MB)<input class="input" type="file" name="logo" accept=".jpg,.jpeg,.png"></label>
<label class="field">Jenis *<select class="input" name="jenis" required>@foreach (LC::JENIS as $k => $l)<option value="{{ $k }}" @selected($lv('jenis', 'penuh_waktu') === $k)>{{ $l }}</option>@endforeach</select></label>
<label class="field">Lokasi<input class="input" type="text" name="lokasi" value="{{ $lv('lokasi') }}" placeholder="Kota / Remote" maxlength="150"></label>
<label class="field">Tanggal tutup *<input class="input" type="date" name="tanggal_tutup" value="{{ $lv('tanggal_tutup') }}" required></label>
<label class="field">Tautan lamaran *<input class="input" type="url" name="tautan_lamaran" value="{{ $lv('tautan_lamaran') }}" placeholder="https://" maxlength="500" required></label>
<label class="field">Diajukan oleh *<select class="input" name="sumber" required>@foreach (LC::SUMBER as $k => $l)<option value="{{ $k }}" @selected($lv('sumber', 'admin') === $k)>{{ $l }}</option>@endforeach</select></label>
</div></fieldset>
<label class="field">Deskripsi &amp; persyaratan<textarea class="input" name="deskripsi" rows="4" maxlength="5000">{{ $lv('deskripsi') }}</textarea></label>
<div class="form-actions">@if ($editLoker)<a class="btn btn-outline" href="{{ route('admin.alumni', ['tab' => 'loker']) }}">Batal</a>@else<button class="btn btn-outline" type="reset">Batal</button>@endif<button class="btn" type="submit">Simpan</button></div>
</form>
</div>
@endsection
