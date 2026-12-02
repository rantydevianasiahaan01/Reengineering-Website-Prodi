@extends('layouts.admin')
@section('title', 'Data Dosen')
@section('description', 'Panel admin website prodi')
@section('content')
@use('App\Support\Label')
<div class="admin-top">
<div class="title"><button class="nav-toggle" type="button" data-nav-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu admin"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
<div><h1>Data Dosen</h1><span class="muted" style="font-size:14px">{{ $kpi['tetap'] }} dosen tetap · {{ $kpi['tidak_tetap'] }} dosen tidak tetap · {{ $kpi['tugas_belajar'] }} tugas belajar</span></div></div>
<div class="row"><a class="btn btn-outline" href="#">Impor Excel / PDDikti</a><a class="btn btn-outline" href="#">Ekspor</a><a class="btn " href="{{ route('admin.dosen') }}#form">+ Tambah Dosen</a></div>
</div>
<div class="grid-auto-sm"><div class="kpi"><span class="l">Dosen tetap</span><span class="n">{{ $kpi['tetap'] }}</span></div><div class="kpi"><span class="l">Tidak tetap</span><span class="n">{{ $kpi['tidak_tetap'] }}</span></div><div class="kpi"><span class="l">Tugas belajar</span><span class="n">{{ $kpi['tugas_belajar'] }}</span></div><div class="kpi"><span class="l">Bergelar S3</span><span class="n">{{ $kpi['s3'] }}</span></div><div class="kpi"><span class="l">Data belum lengkap</span><span class="n">{{ $kpi['belum_lengkap'] }}</span></div></div><section class="panel panel-flush"><div class="table-toolbar"><label class="field-grow"><span class="sr-only">Cari</span><input class="input" type="search" placeholder="Cari nama atau NIDN" data-search="tabel-dosen"></label><label><span class="sr-only">Jabatan fungsional</span><select class="input" style="width:auto"><option>Semua jafung</option><option>Profesor</option><option>Lektor Kepala</option><option>Lektor</option><option>Asisten Ahli</option><option>Tenaga Pengajar</option></select></label><label><span class="sr-only">Kelompok keahlian</span><select class="input" style="width:auto"><option>Semua KK</option>@foreach ($kelompokKeahlian as $k)<option value="{{ $k->id }}">{{ $k->nama }}</option>@endforeach</select></label><label><span class="sr-only">Status</span><select class="input" style="width:auto"><option>Semua status</option><option>Aktif</option><option>Tugas belajar</option><option>Tidak aktif</option></select></label></div><div class="table-wrap" style="border:none;border-radius:0"><table class="data" id="tabel-dosen" style="min-width:1040px"><thead><tr><th scope="col"><input type="checkbox" aria-label="Pilih semua"></th><th scope="col">Nama</th><th scope="col">NIDN</th><th scope="col">Jafung</th><th scope="col">Pendidikan</th><th scope="col">Kelompok keahlian</th><th scope="col">Serdos</th><th scope="col">Status</th><th scope="col">Kelengkapan</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead><tbody>
@forelse ($dosen as $d)
<tr><td><input type="checkbox" aria-label="Pilih baris"></td><td><span class="row" style="flex-wrap:nowrap;gap:10px"><span class="avatar avatar-sm">{{ Label::inisial($d->nama) }}</span><strong style="color:var(--ink)">{{ Label::namaDosen($d) }}</strong></span></td><td><span class="mono">{{ $d->nidn }}</span></td><td>{{ $d->jafung ?? '–' }}</td><td>{{ $d->pendidikan ?? '–' }}</td><td>{{ $d->kelompok ?? '–' }}</td><td>{{ $d->sertifikasi_dosen ? 'Ya' : 'Belum' }}</td><td>@if (! $d->aktif)<span class="badge badge-dark">Tidak aktif</span>@else {{ Label::badge($d->status_kepegawaian) }} @endif</td><td><span class="mono">{{ $d->persen_kelengkapan !== null ? (int) $d->persen_kelengkapan . '%' : '–' }}</span></td><td><span class="nowrap"><a href="{{ route('admin.dosen', ['edit' => $d->id]) }}#form" style="font-weight:700">Edit</a>@if ($d->aktif) · <a href="{{ route('public.dosen_profil', $d->id) }}" target="_blank" rel="noopener">Lihat</a>@endif · <form method="post" action="{{ route('admin.dosen.hapus', $d->id) }}" class="inline-form" data-confirm="Hapus data dosen {{ Label::namaDosen($d) }}? Riwayat pendidikan, jabatan, dan foto ikut terhapus. Tindakan ini tidak bisa dibatalkan.">@csrf @method('DELETE')<button type="submit" class="link-danger">Hapus</button></form></span></td></tr>
@empty
@include('partials.kosong', ['kolom' => 10, 'kecil' => true, 'ikon' => 'orang', 'judul' => 'Belum ada data dosen', 'pesan' => 'Tambahkan dosen pertama melalui formulir di bawah.'])
@endforelse
</tbody></table></div><div class="table-foot"><span>{{ count($dosen) }} data</span></div></section>
@php
    // Nilai awal field: input lama (setelah gagal validasi) > data dosen yang diedit > default
    $v = fn (string $k, $default = '') => old($k, $edit->{$k} ?? $default);
    $pend = fn (string $j, string $k) => old("pendidikan.$j.$k", $edit?->pendidikan[$j]->{$k === 'perguruan_tinggi' ? 'institusi' : $k} ?? '');
    $cek = fn (string $k, bool $default) => (bool) old($k, $edit ? ($edit->{$k} ?? $default) : $default);
    $jafungEdit = old('jabatan_fungsional', $edit?->jafung?->jabatan ?? '');
@endphp
<form class="panel stack" id="form" method="post" action="{{ route('admin.dosen.simpan') }}" enctype="multipart/form-data" novalidate>
@csrf
@if ($edit)<input type="hidden" name="id" value="{{ $edit->id }}">@endif
<div class="row-between"><h2 style="margin:0">{{ $edit ? 'Ubah Data Dosen — ' . Label::namaDosen($edit) : 'Formulir Dosen' }}</h2><span class="muted" style="font-size:13px">Kolom bertanda * wajib diisi</span></div>
<fieldset class="group"><legend>Identitas Pribadi</legend><div class="form-grid">
<label class="field">Nama lengkap *
<input class="input" type="text" name="nama" value="{{ $v('nama') }}" placeholder="Nama tanpa gelar" required maxlength="150"></label>
<label class="field">Gelar depan
<input class="input" type="text" name="gelar_depan" value="{{ $v('gelar_depan') }}" placeholder="Dr." maxlength="30"></label>
<label class="field">Gelar belakang
<input class="input" type="text" name="gelar_belakang" value="{{ $v('gelar_belakang') }}" placeholder="S.Kom., M.Kom." maxlength="50"></label>
<label class="field">Jenis kelamin
<select class="input" name="jenis_kelamin"><option value="">Pilih</option><option value="L" @selected($v('jenis_kelamin') === 'L')>Laki-laki</option><option value="P" @selected($v('jenis_kelamin') === 'P')>Perempuan</option></select></label>
<label class="field">Email kampus *
<input class="input" type="email" name="email" value="{{ $v('email') }}" placeholder="nama@@del.ac.id" required></label>
<label class="field">No. telepon
<input class="input" type="tel" name="no_telepon" value="{{ $v('no_telepon') }}" placeholder="08xx"></label>
</div></fieldset>
<fieldset class="group"><legend>Kepegawaian</legend><div class="form-grid">
<label class="field">NIDN / NIDK *
<input class="input" type="text" name="nidn" value="{{ $v('nidn') }}" placeholder="10 digit" inputmode="numeric" maxlength="10" required></label>
<label class="field">NIP
<input class="input" type="text" name="nip" value="{{ $v('nip') }}" placeholder="18 digit (opsional)" inputmode="numeric" maxlength="18"></label>
<label class="field">Status kepegawaian *
<select class="input" name="status_kepegawaian">@foreach (['tetap' => 'Dosen tetap', 'tidak_tetap' => 'Dosen tidak tetap', 'luar_biasa' => 'Dosen luar biasa', 'tugas_belajar' => 'Tugas belajar'] as $kode => $nama)<option value="{{ $kode }}" @selected($v('status_kepegawaian', 'tetap') === $kode)>{{ $nama }}</option>@endforeach</select></label>
<label class="field">Jabatan fungsional
<select class="input" name="jabatan_fungsional"><option value="">Belum ada / pilih</option>@foreach (['Tenaga Pengajar', 'Asisten Ahli', 'Lektor', 'Lektor Kepala', 'Profesor'] as $j)<option @selected($jafungEdit === $j)>{{ $j }}</option>@endforeach</select></label>
<label class="field">TMT jabatan fungsional
<input class="input" type="date" name="tmt_jabatan" value="{{ old('tmt_jabatan', $edit?->jafung?->tmt ?? '') }}"></label>
<label class="field">Sertifikasi dosen
<select class="input" name="sertifikasi_dosen"><option value="1" @selected((string) $v('sertifikasi_dosen', '0') === '1')>Sudah</option><option value="0" @selected((string) $v('sertifikasi_dosen', '0') !== '1')>Belum</option></select></label>
</div></fieldset>
<fieldset class="group"><legend>Kepakaran</legend><div class="form-grid">
<label class="field">Kelompok keahlian
<select class="input" name="kelompok_keahlian_id"><option value="">Pilih kelompok keahlian</option>@foreach ($kelompokKeahlian as $k)<option value="{{ $k->id }}" @selected((string) $v('kelompok_keahlian_id') === (string) $k->id)>{{ $k->nama }}</option>@endforeach</select></label>
<label class="field" style="grid-column:span 2">Bidang keahlian (pisahkan koma)
<input class="input" type="text" name="bidang_keahlian" value="{{ $v('bidang_keahlian') }}" placeholder="Machine learning, NLP" maxlength="255"></label>
</div></fieldset>
<fieldset class="group"><legend>Identitas Akademik Daring</legend><div class="form-grid">
<label class="field">ID SINTA
<input class="input" type="text" name="sinta_id" value="{{ $v('sinta_id') }}" placeholder="Angka ID SINTA" inputmode="numeric"></label>
<label class="field">Scopus Author ID
<input class="input" type="text" name="scopus_id" value="{{ $v('scopus_id') }}" placeholder="Angka Author ID" inputmode="numeric"></label>
<label class="field">Google Scholar URL
<input class="input" type="url" name="google_scholar" value="{{ $v('google_scholar') }}" placeholder="https://scholar.google.com/…"></label>
<label class="field">ORCID
<input class="input" type="text" name="orcid" value="{{ $v('orcid') }}" placeholder="0000-0000-0000-0000"></label>
<label class="field">ID GARUDA
<input class="input" type="text" name="garuda_id" value="{{ $v('garuda_id') }}" placeholder="Nomor"></label>
</div></fieldset>
<fieldset class="group"><legend>Riwayat Pendidikan</legend><p class="muted" style="font-size:13px;margin:0 0 8px">Kosongkan baris jenjang yang tidak ada. Ijazah tersimpan privat (tidak tampil di situs publik).</p><div class="table-wrap" style="border:none"><table class="data" style="min-width:720px"><thead><tr><th scope="col">Jenjang</th><th scope="col">Perguruan tinggi</th><th scope="col">Program studi</th><th scope="col">Tahun lulus</th><th scope="col">Ijazah (PDF)</th></tr></thead><tbody>
@foreach (['S1', 'S2', 'S3'] as $j)
<tr><th scope="row" style="color:var(--accent)">{{ $j }}</th><td><input class="input" name="pendidikan[{{ $j }}][perguruan_tinggi]" value="{{ $pend($j, 'perguruan_tinggi') }}" aria-label="Perguruan tinggi {{ $j }}" placeholder="Nama perguruan tinggi"></td><td><input class="input" name="pendidikan[{{ $j }}][program_studi]" value="{{ $pend($j, 'program_studi') }}" aria-label="Program studi {{ $j }}" placeholder="Program studi"></td><td><input class="input" type="number" name="pendidikan[{{ $j }}][tahun_lulus]" value="{{ $pend($j, 'tahun_lulus') }}" aria-label="Tahun lulus {{ $j }}" placeholder="Tahun" min="1950" max="2100" style="width:110px"></td><td><input type="file" name="ijazah[{{ $j }}]" accept="application/pdf" aria-label="Ijazah {{ $j }}">@if ($edit?->pendidikan[$j]->ijazah_berkas_id ?? null)<br><span class="muted" style="font-size:12px">Sudah ada ijazah tersimpan</span>@endif</td></tr>
@endforeach
</tbody></table></div></fieldset>
<fieldset class="group stack"><legend>Foto, Biografi &amp; Visibilitas</legend>
<div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr))"><label class="field">Foto resmi (JPG/PNG, maks. 2 MB, rasio 3:4)@if ($edit?->foto_path)<img src="{{ asset('storage/' . $edit->foto_path) }}" alt="Foto saat ini" style="width:120px;aspect-ratio:3/4;object-fit:cover;border-radius:8px">@else<span class="dropzone">Belum ada foto</span>@endif<input type="file" name="foto" accept="image/jpeg,image/png"></label>
<label class="field" style="grid-column:span 2">Biografi singkat<textarea class="input" name="biografi" rows="7" placeholder="Fokus riset, pengalaman, minat pengajaran">{{ $v('biografi') }}</textarea></label></div>
<div class="row" style="gap:10px 24px">
<input type="hidden" name="tampil_publik" value="0"><label class="check"><input type="checkbox" name="tampil_publik" value="1" @checked($cek('tampil_publik', true))> Tampilkan di situs publik</label>
<input type="hidden" name="tampil_email" value="0"><label class="check"><input type="checkbox" name="tampil_email" value="1" @checked($cek('tampil_email', false))> Tampilkan email</label>
<input type="hidden" name="akses_login" value="0"><label class="check"><input type="checkbox" name="akses_login" value="1" @checked((bool) old('akses_login', $edit && $edit->user_id && $edit->login_aktif))> Beri akses login dosen (edit profil sendiri)</label>
@if ($edit)<input type="hidden" name="aktif" value="0"><label class="check"><input type="checkbox" name="aktif" value="1" @checked($cek('aktif', true))> Masih aktif di prodi</label>@endif
</div>
</fieldset>
<div class="form-actions"><a class="btn btn-outline" href="{{ route('admin.dosen') }}#form">{{ $edit ? 'Batal ubah' : 'Kosongkan' }}</a><button class="btn" type="submit">{{ $edit ? 'Simpan Perubahan' : 'Simpan Dosen' }}</button></div>
</form>
@endsection
