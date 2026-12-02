@extends('layouts.admin')
@section('title', 'Data Mahasiswa')
@section('description', 'Panel admin website prodi')
@section('content')
@use('App\Support\Label')
<div class="admin-top">
<div class="title"><button class="nav-toggle" type="button" data-nav-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu admin"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
<div><h1>Data Mahasiswa</h1><span class="muted" style="font-size:14px">Data mahasiswa, prestasi, dan tugas akhir</span></div></div>
<div class="row"><a class="btn btn-outline" href="#">Sinkron SIAKAD</a><a class="btn btn-outline" href="#">Impor CSV</a><a class="btn btn-outline" href="#">Ekspor</a></div>
</div>
<div class="grid-auto-sm"><div class="kpi"><span class="l">Aktif</span><span class="n">{{ $kpi['aktif'] }}</span></div><div class="kpi"><span class="l">Cuti</span><span class="n">{{ $kpi['cuti'] }}</span></div><div class="kpi"><span class="l">Non-aktif</span><span class="n">{{ $kpi['nonaktif'] }}</span></div><div class="kpi"><span class="l">Sedang TA</span><span class="n">{{ $kpi['ta'] }}</span></div><div class="kpi"><span class="l">Prestasi tahun ini</span><span class="n">{{ $kpi['prestasi'] }}</span></div></div><div class="tabs" role="tablist" aria-label="Bagian data"><button class="tab" type="button" role="tab" id="mhs-t-data" aria-controls="mhs-p-data" aria-selected="true">Data Mahasiswa</button><button class="tab" type="button" role="tab" id="mhs-t-prestasi" aria-controls="mhs-p-prestasi" aria-selected="false" tabindex="-1">Prestasi</button><button class="tab" type="button" role="tab" id="mhs-t-ta" aria-controls="mhs-p-ta" aria-selected="false" tabindex="-1">Tugas Akhir / Skripsi</button></div>
<div role="tabpanel" id="mhs-p-data" aria-labelledby="mhs-t-data" class="stack">
<section class="panel panel-flush"><form class="table-toolbar" method="get" action="{{ route('admin.mahasiswa') }}" role="search"><label class="field-grow"><span class="sr-only">Cari</span><input class="input" type="search" name="q" value="{{ $filter['q'] }}" placeholder="Cari NIM atau nama"></label><label><span class="sr-only">Angkatan</span><select class="input" name="angkatan" style="width:auto"><option value="">Semua angkatan</option>@foreach ($angkatan as $a)<option @selected($filter['angkatan'] == $a)>{{ $a }}</option>@endforeach</select></label><label><span class="sr-only">Status</span><select class="input" name="status" style="width:auto"><option value="">Semua status</option>@foreach (\App\Http\Controllers\Admin\MahasiswaController::STATUS as $st)<option value="{{ $st }}" @selected($filter['status'] === $st)>{{ $st === 'do' ? 'DO' : Label::teks($st) }}</option>@endforeach</select></label><label><span class="sr-only">Dosen wali</span><select class="input" name="wali" style="width:auto"><option value="">Semua dosen wali</option>@foreach ($daftarDosen as $o)<option value="{{ $o->id }}" @selected($filter['wali'] == $o->id)>{{ $o->nama }}</option>@endforeach</select></label><button class="btn btn-outline" type="submit">Terapkan</button>@if (array_filter($filter))<a class="btn btn-outline" href="{{ route('admin.mahasiswa') }}">Reset</a>@endif</form><div class="table-wrap" style="border:none;border-radius:0"><table class="data" id="mhs-data" style="min-width:980px"><thead><tr><th scope="col">NIM</th><th scope="col">Nama</th><th scope="col">Angkatan</th><th scope="col">Peminatan</th><th scope="col">Semester</th><th scope="col">IPK</th><th scope="col">SKS lulus</th><th scope="col">Dosen wali</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead><tbody>
@forelse ($mahasiswa as $x)
<tr><td>{{ $x->nim }}</td><td>{{ $x->nama }}</td><td>{{ $x->angkatan }}</td><td>{{ $x->peminatan ?? '–' }}</td><td>{{ $x->semester ?? '–' }}</td><td>{{ $x->ipk !== null ? Label::angka($x->ipk, 2) : '–' }}</td><td>{{ $x->sks_lulus ?? '–' }}</td><td>{{ $x->dosen_wali ?? '–' }}</td><td>{{ Label::badge($x->status) }}</td><td><span class="nowrap"><a href="{{ route('admin.mahasiswa', array_filter($filter) + ['edit' => $x->id]) }}#form-data" style="font-weight:700">Edit</a> · <form method="post" action="{{ route('admin.mahasiswa.hapus', $x->id) }}" class="inline-form" data-confirm="Hapus data mahasiswa {{ $x->nim }} {{ $x->nama }}? Tindakan ini tidak bisa dibatalkan.">@csrf @method('DELETE')<button type="submit" class="link-danger">Hapus</button></form></span></td></tr>
@empty
@if (array_filter($filter))
@include('partials.kosong', ['kolom' => 10, 'kecil' => true, 'ikon' => 'cari', 'judul' => 'Tidak ada mahasiswa yang cocok', 'pesan' => 'Ubah kata kunci atau filter.'])
@else
@include('partials.kosong', ['kolom' => 10, 'kecil' => true, 'ikon' => 'orang', 'judul' => 'Belum ada data mahasiswa', 'pesan' => 'Tambahkan lewat formulir atau impor file CSV/Excel.'])
@endif
@endforelse
</tbody></table></div><div class="table-foot"><span>{{ $paginasi['total'] }} data @if ($paginasi['terakhir'] > 1) · halaman {{ $paginasi['halaman'] }} dari {{ $paginasi['terakhir'] }}@endif</span>@if ($paginasi['terakhir'] > 1)<span class="pager">@if ($paginasi['halaman'] > 1)<a class="btn btn-outline btn-sm" href="{{ route('admin.mahasiswa', array_filter($filter) + ['halaman' => $paginasi['halaman'] - 1]) }}" aria-label="Halaman sebelumnya">‹</a>@endif @if ($paginasi['halaman'] < $paginasi['terakhir'])<a class="btn btn-outline btn-sm" href="{{ route('admin.mahasiswa', array_filter($filter) + ['halaman' => $paginasi['halaman'] + 1]) }}" aria-label="Halaman berikutnya">›</a>@endif</span>@endif</div></section>
@php
    $m = fn (string $k, $d = '') => old($k, $editMhs->{$k} ?? $d);
@endphp
<form class="panel stack" id="form-data" method="post" action="{{ route('admin.mahasiswa.simpan') }}" novalidate>
@csrf
@if ($editMhs)<input type="hidden" name="id" value="{{ $editMhs->id }}">@endif
<div class="row-between"><h2 style="margin:0">{{ $editMhs ? 'Ubah Data Mahasiswa — '.$editMhs->nim : 'Formulir Mahasiswa' }}</h2><span class="muted" style="font-size:13px">IPK &amp; data pribadi tidak ditampilkan di situs publik</span></div>
<fieldset class="group"><legend>Identitas</legend><div class="form-grid">
<label class="field">NIM *
<input class="input" type="text" name="nim" value="{{ $m('nim') }}" placeholder="NIM" required maxlength="20"></label>
<label class="field">Nama lengkap *
<input class="input" type="text" name="nama" value="{{ $m('nama') }}" placeholder="Nama" required maxlength="150"></label>
<label class="field">Jenis kelamin
<select class="input" name="jenis_kelamin"><option value="">Pilih</option><option value="L" @selected($m('jenis_kelamin') === 'L')>Laki-laki</option><option value="P" @selected($m('jenis_kelamin') === 'P')>Perempuan</option></select></label>
<label class="field">Tempat lahir
<input class="input" type="text" name="tempat_lahir" value="{{ $m('tempat_lahir') }}" placeholder="Kota"></label>
<label class="field">Tanggal lahir
<input class="input" type="date" name="tanggal_lahir" value="{{ $m('tanggal_lahir') }}"></label>
<label class="field">Email kampus *
<input class="input" type="email" name="email" value="{{ $m('email') }}" placeholder="nim@@students.del.ac.id" required></label>
<label class="field">No. HP
<input class="input" type="tel" name="hp" value="{{ $m('hp') }}" placeholder="08xx"></label>
<label class="field">Asal sekolah / kota
<input class="input" type="text" name="asal_sekolah" value="{{ $m('asal_sekolah') }}" placeholder="Nama SMA, kota"></label>
</div></fieldset>
<fieldset class="group"><legend>Akademik</legend><div class="form-grid">
<label class="field">Angkatan *
<input class="input" type="number" name="angkatan" value="{{ $m('angkatan') }}" placeholder="{{ date('Y') }}" min="2000" max="2100" required></label>
<label class="field">Jalur masuk
<select class="input" name="jalur_masuk"><option value="">Pilih</option>@foreach (\App\Http\Controllers\Admin\MahasiswaController::JALUR as $j)<option value="{{ $j }}" @selected($m('jalur_masuk') === $j)>{{ ucfirst($j) }}</option>@endforeach</select></label>
<label class="field">Status *
<select class="input" name="status">@foreach (\App\Http\Controllers\Admin\MahasiswaController::STATUS as $st)<option value="{{ $st }}" @selected($m('status', 'aktif') === $st)>{{ $st === 'do' ? 'DO' : Label::teks($st) }}</option>@endforeach</select><span class="muted" style="font-size:12px">Lulus → data alumni dibuat otomatis.</span></label>
<label class="field">Semester berjalan
<input class="input" type="number" name="semester" value="{{ $m('semester') }}" min="1" max="20"></label>
<label class="field">IPK
<input class="input" type="number" name="ipk" value="{{ $m('ipk') }}" step="0.01" min="0" max="4" placeholder="0.00–4.00"></label>
<label class="field">SKS lulus
<input class="input" type="number" name="sks_lulus" value="{{ $m('sks_lulus') }}" min="0" max="400"></label>
<label class="field">Dosen wali *
<select class="input" name="dosen_wali_id" required><option value="">Pilih dosen</option>@foreach ($daftarDosen as $o)<option value="{{ $o->id }}" @selected((string) $m('dosen_wali_id') === (string) $o->id)>{{ $o->nama }}</option>@endforeach</select></label>
<label class="field">Peminatan
<select class="input" name="peminatan_id"><option value="">Pilih peminatan</option>@foreach ($peminatan as $p)<option value="{{ $p->id }}" @selected((string) $m('peminatan_id') === (string) $p->id)>{{ $p->nama }}</option>@endforeach</select></label>
<label class="field">Penerima beasiswa
<select class="input" name="beasiswa">@foreach (['tidak' => 'Tidak', 'KIP_kuliah' => 'KIP Kuliah', 'prestasi' => 'Beasiswa prestasi', 'lainnya' => 'Lainnya'] as $kb => $nb)<option value="{{ $kb }}" @selected($m('beasiswa', 'tidak') === $kb)>{{ $nb }}</option>@endforeach</select></label>
</div></fieldset>

<div class="form-actions"><a class="btn btn-outline" href="{{ route('admin.mahasiswa') }}#form-data">{{ $editMhs ? 'Batal ubah' : 'Kosongkan' }}</a><button class="btn " type="submit">{{ $editMhs ? 'Simpan Perubahan' : 'Simpan' }}</button></div>
</form>
</div>
<div role="tabpanel" id="mhs-p-prestasi" aria-labelledby="mhs-t-prestasi" class="stack" hidden>
<section class="panel panel-flush"><div class="table-toolbar"><label class="field-grow"><span class="sr-only">Cari</span><input class="input" type="search" placeholder="Cari nama atau lomba" data-search="mhs-prestasi"></label><label><span class="sr-only">Tingkat</span><select class="input" style="width:auto"><option>Semua tingkat</option><option>Internasional</option><option>Nasional</option><option>Regional</option><option>Internal</option></select></label><label><span class="sr-only">Tahun</span><select class="input" style="width:auto"><option>Semua tahun</option>@for ($t = (int) date('Y'); $t >= (int) date('Y') - 4; $t--)<option>{{ $t }}</option>@endfor</select></label></div><div class="table-wrap" style="border:none;border-radius:0"><table class="data" id="mhs-prestasi" style="min-width:980px"><thead><tr><th scope="col">Nama / tim</th><th scope="col">Kegiatan</th><th scope="col">Tingkat</th><th scope="col">Peringkat</th><th scope="col">Tahun</th><th scope="col">Pembimbing</th><th scope="col">Bukti</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead><tbody>
@forelse ($prestasi as $x)
<tr><td>{{ $x->nama_mahasiswa ?? '–' }}</td><td>{{ $x->nama_kegiatan }}</td><td>{{ Label::teks($x->tingkat) }}</td><td>{{ $x->peringkat }}</td><td>{{ $x->tahun }}</td><td>{{ $x->pembimbing ?? '–' }}</td><td>@if ($x->bukti_berkas_id) Ada @elseif ($x->tautan_portofolio)<a href="{{ $x->tautan_portofolio }}" target="_blank" rel="noopener">Portofolio</a>@else – @endif</td><td>{{ Label::badge($x->status) }}</td><td><span class="nowrap"><a href="#form-prestasi" style="font-weight:700">Edit</a>@if ($x->status === 'menunggu') · <a href="#">Validasi</a>@endif</span></td></tr>
@empty
@include('partials.kosong', ['kolom' => 9, 'kecil' => true, 'ikon' => 'inbox', 'judul' => 'Belum ada data prestasi', 'pesan' => 'Prestasi yang diajukan mahasiswa akan muncul di sini untuk divalidasi.'])
@endforelse
</tbody></table></div><div class="table-foot"><span>{{ count($prestasi) }} data</span></div></section><form class="panel stack" id="form-prestasi" data-demo>
<div class="row-between"><h2 style="margin:0">Formulir Prestasi</h2><span class="muted" style="font-size:13px">Prestasi yang disetujui tampil di halaman Mahasiswa</span></div>
<fieldset class="group"><legend>Data Prestasi</legend><div class="form-grid">
<label class="field">Mahasiswa / anggota tim *
<input class="input" type="text" placeholder="Cari NIM atau nama"></label>
<label class="field">Nama kegiatan / lomba *
<input class="input" type="text" placeholder="Nama lomba"></label>
<label class="field">Penyelenggara
<input class="input" type="text" placeholder="Instansi"></label>
<label class="field">Tingkat *
<select class="input"><option>Internasional</option><option>Nasional</option><option>Regional/Provinsi</option><option>Internal</option></select></label>
<label class="field">Kategori
<select class="input"><option>Akademik</option><option>Non-akademik</option></select></label>
<label class="field">Peringkat / capaian *
<input class="input" type="text" placeholder="Juara 1"></label>
<label class="field">Tanggal
<input class="input" type="date" placeholder=""></label>
<label class="field">Dosen pembimbing
<select class="input"><option value="">Pilih dosen</option>@foreach ($daftarDosen as $o)<option value="{{ $o->id }}">{{ $o->nama }}</option>@endforeach</select></label>
<label class="field">Bukti (sertifikat / foto)
<input class="input" type="file"></label>
</div></fieldset>

<div class="form-actions"><button class="btn btn-outline" type="reset">Batal</button><button class="btn " type="submit">Simpan</button></div>
</form>
</div>
<div role="tabpanel" id="mhs-p-ta" aria-labelledby="mhs-t-ta" class="stack" hidden>
<section class="panel panel-flush"><div class="table-toolbar"><label class="field-grow"><span class="sr-only">Cari</span><input class="input" type="search" placeholder="Cari NIM atau judul" data-search="mhs-ta"></label><label><span class="sr-only">Tahap</span><select class="input" style="width:auto"><option>Semua tahap</option><option>Pengajuan judul</option><option>Proposal</option><option>Seminar hasil</option><option>Sidang</option><option>Selesai</option></select></label><label><span class="sr-only">Pembimbing</span><select class="input" style="width:auto"><option>Semua pembimbing</option>@foreach ($daftarDosen as $o)<option value="{{ $o->id }}">{{ $o->nama }}</option>@endforeach</select></label></div><div class="table-wrap" style="border:none;border-radius:0"><table class="data" id="mhs-ta" style="min-width:980px"><thead><tr><th scope="col">NIM</th><th scope="col">Nama</th><th scope="col">Judul</th><th scope="col">Pembimbing 1</th><th scope="col">Pembimbing 2</th><th scope="col">Tahap</th><th scope="col">Tgl sidang</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead><tbody>
@forelse ($tugasAkhir as $x)
<tr><td>{{ $x->nim }}</td><td>{{ $x->nama }}</td><td>{{ $x->judul }}</td><td>{{ $x->pembimbing1 }}</td><td>{{ $x->pembimbing2 ?? '–' }}</td><td>{{ Label::teks($x->tahap) }}</td><td>{{ Label::tanggal($x->tanggal_sidang) }}</td><td>{{ Label::badge($x->status) }}</td><td><span class="nowrap"><a href="#form-ta" style="font-weight:700">Edit</a></span></td></tr>
@empty
@include('partials.kosong', ['kolom' => 9, 'kecil' => true, 'ikon' => 'dokumen', 'judul' => 'Belum ada data tugas akhir', 'pesan' => 'Data tugas akhir mahasiswa akan muncul di sini.'])
@endforelse
</tbody></table></div><div class="table-foot"><span>{{ count($tugasAkhir) }} data</span></div></section><form class="panel stack" id="form-ta" data-demo>
<div class="row-between"><h2 style="margin:0">Formulir Tugas Akhir</h2><span class="muted" style="font-size:13px">Judul yang lulus sidang otomatis masuk repositori</span></div>
<fieldset class="group"><legend>Tugas Akhir</legend><div class="form-grid">
<label class="field">Mahasiswa *
<input class="input" type="text" placeholder="Cari NIM"></label>
<label class="field">Judul *
<input class="input" type="text" placeholder="Judul skripsi"></label>
<label class="field">Pembimbing 1 *
<select class="input"><option value="">Pilih dosen</option>@foreach ($daftarDosen as $o)<option value="{{ $o->id }}">{{ $o->nama }}</option>@endforeach</select></label>
<label class="field">Pembimbing 2
<select class="input"><option value="">Pilih dosen</option>@foreach ($daftarDosen as $o)<option value="{{ $o->id }}">{{ $o->nama }}</option>@endforeach</select></label>
<label class="field">Penguji
<select class="input"><option value="">Pilih dosen</option>@foreach ($daftarDosen as $o)<option value="{{ $o->id }}">{{ $o->nama }}</option>@endforeach</select></label>
<label class="field">Tahap
<select class="input"><option>Pengajuan judul</option><option>Proposal</option><option>Seminar hasil</option><option>Sidang</option><option>Revisi</option><option>Selesai</option></select></label>
<label class="field">Tanggal sidang
<input class="input" type="date" placeholder=""></label>
<label class="field">Nilai
<input class="input" type="text" placeholder="A/B/C"></label>
<label class="field">Naskah final (PDF)
<input class="input" type="file"></label>
</div></fieldset>

<div class="form-actions"><button class="btn btn-outline" type="reset">Batal</button><button class="btn " type="submit">Simpan</button></div>
</form>
</div>
@endsection
