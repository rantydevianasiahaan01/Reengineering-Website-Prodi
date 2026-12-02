@extends('layouts.admin')
@section('title', 'Data Mahasiswa')
@section('description', 'Panel admin website prodi')
@section('content')
@use('App\Support\Label')
<div class="admin-top">
<div class="title"><button class="nav-toggle" type="button" data-nav-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu admin"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
<div><h1>Data Mahasiswa</h1><span class="muted" style="font-size:14px">Data mahasiswa, prestasi, dan tugas akhir</span></div></div>
<div class="row"><a class="btn btn-outline" href="#">Sinkron SIAKAD</a><a class="btn btn-outline" href="#impor">Impor CSV / Excel</a><a class="btn btn-outline" href="#">Ekspor</a></div>
</div>
<div class="grid-auto-sm"><div class="kpi"><span class="l">Aktif</span><span class="n">{{ $kpi['aktif'] }}</span></div><div class="kpi"><span class="l">Cuti</span><span class="n">{{ $kpi['cuti'] }}</span></div><div class="kpi"><span class="l">Non-aktif</span><span class="n">{{ $kpi['nonaktif'] }}</span></div><div class="kpi"><span class="l">Sedang TA</span><span class="n">{{ $kpi['ta'] }}</span></div><div class="kpi"><span class="l">Prestasi tahun ini</span><span class="n">{{ $kpi['prestasi'] }}</span></div></div><div class="tabs" role="tablist" aria-label="Bagian data"><button class="tab" type="button" role="tab" id="mhs-t-data" aria-controls="mhs-p-data" aria-selected="true">Data Mahasiswa</button><button class="tab" type="button" role="tab" id="mhs-t-prestasi" aria-controls="mhs-p-prestasi" aria-selected="false" tabindex="-1">Prestasi</button><button class="tab" type="button" role="tab" id="mhs-t-ta" aria-controls="mhs-p-ta" aria-selected="false" tabindex="-1">Tugas Akhir / Skripsi</button></div>
<div role="tabpanel" id="mhs-p-data" aria-labelledby="mhs-t-data" class="stack">
{{-- PB-13 · Impor CSV / Excel --}}
<details class="panel" id="impor" @if (session('impor_hasil') || $errors->has('berkas') || request('tab') === 'impor') open @endif>
<summary style="cursor:pointer;font-weight:700;color:var(--ink)">Impor mahasiswa dari CSV / Excel</summary>
<div class="stack" style="margin-top:12px">
<ol style="margin:0;padding-left:20px;font-size:14px"><li><a href="{{ route('admin.mahasiswa.templat') }}">Unduh templat</a> (kolom wajib: <code>nim, nama, angkatan</code>; opsional: <code>email, status, tahun_lulus</code>, dll.).</li><li>Isi di Excel, simpan sebagai <b>.xlsx</b> atau <b>CSV</b> (maks. 2.000 baris, 5 MB).</li><li>Unggah. Baris valid tersimpan sekaligus; NIM yang sudah ada dilewati; baris gagal ditampilkan beserta alasannya.</li></ol>
<form class="row" method="post" action="{{ route('admin.mahasiswa.impor') }}" enctype="multipart/form-data" style="align-items:flex-end">@csrf
<label class="field field-grow">File CSV / XLSX<input class="input" type="file" name="berkas" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required></label>
<button class="btn" type="submit">Impor</button></form>
@if ($hasil = session('impor_hasil'))
@foreach (['gagal' => 'Baris gagal', 'dilewati' => 'Baris dilewati (NIM sudah ada)'] as $jenis => $judulHasil)
@if (! empty($hasil[$jenis]))
<h3 style="font-size:15px;margin:8px 0 0">{{ $judulHasil }} ({{ count($hasil[$jenis]) }})</h3>
<div class="table-wrap"><table class="data"><thead><tr><th scope="col">Baris</th><th scope="col">NIM</th><th scope="col">Alasan</th></tr></thead><tbody>
@foreach ($hasil[$jenis] as $g)<tr><td>{{ $g['lokasi'] ?? $g['baris'] }}</td><td>{{ $g['nim'] }}</td><td>{{ $g['alasan'] }}</td></tr>@endforeach
</tbody></table></div>
@endif
@endforeach
@endif
@if ($riwayatImpor->isNotEmpty())
<h3 style="font-size:15px;margin:8px 0 0">Riwayat impor</h3>
<ul class="list-plain" style="font-size:14px">@foreach ($riwayatImpor as $l)<li>{{ Label::tanggal($l->created_at, 'j M Y, H.i') }} · {{ $l->nama_file }} · {{ $l->pengimpor }} — <b>{{ $l->berhasil }}</b> berhasil, {{ $l->dilewati }} dilewati, {{ $l->gagal }} gagal</li>@endforeach</ul>
@endif
</div></details>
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
<label class="field">Email kampus
<input class="input" type="email" name="email" value="{{ $m('email') }}" placeholder="nim@@students.del.ac.id"></label>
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
@php $pr = fn ($k, $d = '') => old($k, $editPrestasi->{$k} ?? $d); @endphp
<section class="panel panel-flush"><div class="table-toolbar"><label class="field-grow"><span class="sr-only">Cari</span><input class="input" type="search" placeholder="Cari nama atau lomba" data-search="mhs-prestasi"></label><span class="muted" style="font-size:13px">{{ $prestasi->where('status', 'menunggu')->count() }} menunggu persetujuan</span></div><div class="table-wrap" style="border:none;border-radius:0"><table class="data" id="mhs-prestasi" style="min-width:1040px"><thead><tr><th scope="col">Nama / tim</th><th scope="col">Kegiatan</th><th scope="col">Tingkat</th><th scope="col">Peringkat</th><th scope="col">Tahun</th><th scope="col">Pembimbing</th><th scope="col">Bukti</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead><tbody>
@forelse ($prestasi as $x)
<tr><td><span class="row" style="flex-wrap:nowrap;gap:8px">@if ($x->foto_path)<img src="{{ asset('storage/'.$x->foto_path) }}" alt="" width="40" height="40" style="width:40px;height:40px;object-fit:cover;border-radius:6px">@endif<span>{{ $x->nama_mahasiswa ?? '–' }}</span></span></td><td>{{ $x->nama_kegiatan }}</td><td>{{ Label::teks($x->tingkat) }}</td><td>{{ $x->peringkat }}</td><td>{{ $x->tahun }}</td><td>{{ $x->pembimbing ?? '–' }}</td>
<td>@if ($x->bukti_berkas_id)<a href="{{ route('admin.berkas.unduh', $x->bukti_berkas_id) }}" target="_blank" rel="noopener">Lihat bukti</a>@elseif ($x->tautan_portofolio)<a href="{{ $x->tautan_portofolio }}" target="_blank" rel="noopener">Portofolio</a>@else – @endif</td>
<td>{{ Label::badge($x->status) }}@if ($x->status === 'ditolak' && $x->catatan_penolakan)<br><span class="muted" style="font-size:12px">{{ $x->catatan_penolakan }}</span>@endif</td>
<td><span class="nowrap"><a href="{{ route('admin.mahasiswa', ['tab' => 'prestasi', 'edit_prestasi' => $x->id]) }}#form-prestasi" style="font-weight:700">Edit</a>
@if ($x->status === 'menunggu') · <a href="#verif-{{ $x->id }}">Validasi</a>@endif
· <form class="inline-form" method="post" action="{{ route('admin.prestasi.hapus', $x->id) }}" data-confirm="Hapus prestasi &quot;{{ $x->nama_kegiatan }}&quot;?">@csrf @method('DELETE')<button class="link-danger" type="submit">Hapus</button></form></span></td></tr>
@if ($x->status === 'menunggu')
<tr id="verif-{{ $x->id }}"><td colspan="9" style="background:var(--surface-2,#f6f7f9)">
<form class="row" method="post" action="{{ route('admin.prestasi.verifikasi', $x->id) }}" style="align-items:flex-end">@csrf
<span style="font-weight:700">Validasi:</span>
<label class="field field-grow">Catatan (wajib bila ditolak)<input class="input" type="text" name="catatan" maxlength="500" placeholder="mis. Sertifikat tidak terbaca"></label>
<button class="btn" type="submit" name="keputusan" value="disetujui">Setujui</button>
<button class="btn btn-outline" type="submit" name="keputusan" value="ditolak">Tolak</button></form></td></tr>
@endif
@empty
@include('partials.kosong', ['kolom' => 9, 'kecil' => true, 'ikon' => 'inbox', 'judul' => 'Belum ada data prestasi', 'pesan' => 'Catat prestasi lewat formulir di bawah. Prestasi baru menunggu persetujuan sebelum tampil di situs.'])
@endforelse
</tbody></table></div><div class="table-foot"><span>{{ count($prestasi) }} data</span></div></section>
<form class="panel stack" id="form-prestasi" method="post" action="{{ route('admin.prestasi.simpan') }}" enctype="multipart/form-data" novalidate>@csrf
@if ($editPrestasi)<input type="hidden" name="id" value="{{ $editPrestasi->id }}">@endif
<div class="row-between"><h2 style="margin:0">{{ $editPrestasi ? 'Ubah Prestasi' : 'Formulir Prestasi' }}</h2><span class="muted" style="font-size:13px">Disimpan berstatus <b>Menunggu</b>; tampil publik setelah disetujui</span></div>
<fieldset class="group"><legend>Data Prestasi</legend><div class="form-grid">
<label class="field">NIM mahasiswa / anggota tim *
<input class="input" type="text" name="nim_anggota" value="{{ $pr('nim_anggota') }}" placeholder="IF22001, IF22002" required list="daftar-nim"></label>
<label class="field">Nama kegiatan / lomba *
<input class="input" type="text" name="nama_kegiatan" value="{{ $pr('nama_kegiatan') }}" maxlength="255" required></label>
<label class="field">Penyelenggara
<input class="input" type="text" name="penyelenggara" value="{{ $pr('penyelenggara') }}" maxlength="190"></label>
<label class="field">Tingkat *
<select class="input" name="tingkat" required>@foreach (['internasional' => 'Internasional', 'nasional' => 'Nasional', 'regional' => 'Regional/Provinsi', 'internal' => 'Internal'] as $k => $n)<option value="{{ $k }}" @selected($pr('tingkat', 'nasional') === $k)>{{ $n }}</option>@endforeach</select></label>
<label class="field">Kategori
<select class="input" name="kategori"><option value="">–</option>@foreach (['akademik' => 'Akademik', 'non_akademik' => 'Non-akademik'] as $k => $n)<option value="{{ $k }}" @selected($pr('kategori') === $k)>{{ $n }}</option>@endforeach</select></label>
<label class="field">Peringkat / capaian *
<input class="input" type="text" name="peringkat" value="{{ $pr('peringkat') }}" placeholder="Juara 1" maxlength="100" required></label>
<label class="field">Tanggal
<input class="input" type="date" name="tanggal" value="{{ $pr('tanggal') }}" max="{{ date('Y-m-d') }}"></label>
<label class="field">Dosen pembimbing
<select class="input" name="pembimbing_id"><option value="">Pilih dosen</option>@foreach ($daftarDosen as $o)<option value="{{ $o->id }}" @selected((string) $pr('pembimbing_id') === (string) $o->id)>{{ $o->nama }}</option>@endforeach</select></label>
<label class="field">Bukti (JPG/PNG ≤ 2 MB atau PDF ≤ 5 MB){{ $editPrestasi?->bukti_berkas_id ? '' : ' *' }}
<input class="input" type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf">@if ($editPrestasi?->bukti_berkas_id)<span class="muted" style="font-size:12px">Kosongkan bila tidak diganti</span>@endif</label>
<label class="field">Foto dokumentasi untuk situs (JPG/PNG ≤ 2 MB)
<input class="input" type="file" name="foto" accept=".jpg,.jpeg,.png"><span class="muted" style="font-size:12px">Mis. foto saat menerima penghargaan. Tampil di halaman Mahasiswa setelah disetujui. Bukti/sertifikat tidak ditampilkan publik.</span>@if ($editPrestasi?->foto_path)<span class="row" style="gap:8px;align-items:center;font-size:13px"><img src="{{ asset('storage/'.$editPrestasi->foto_path) }}" alt="Foto saat ini" style="width:56px;height:56px;object-fit:cover;border-radius:6px"><label class="check"><input type="checkbox" name="hapus_foto" value="1"> Hapus foto</label></span>@endif</label>
<label class="field">Tautan portofolio (opsional, pengganti bukti)
<input class="input" type="url" name="tautan_portofolio" value="{{ $pr('tautan_portofolio') }}" placeholder="https://"></label>
</div></fieldset>
<div class="form-actions">@if ($editPrestasi)<a class="btn btn-outline" href="{{ route('admin.mahasiswa', ['tab' => 'prestasi']) }}">Batal</a>@else<button class="btn btn-outline" type="reset">Batal</button>@endif<button class="btn" type="submit">Simpan</button></div>
</form>
</div>
<div role="tabpanel" id="mhs-p-ta" aria-labelledby="mhs-t-ta" class="stack" hidden>
@php $tv = fn ($k, $d = '') => old($k, $editTa->{$k} ?? $d); @endphp
<section class="panel panel-flush"><form class="table-toolbar" method="get" action="{{ route('admin.mahasiswa') }}" role="search"><input type="hidden" name="tab" value="ta">
<label class="field-grow"><span class="sr-only">Cari</span><input class="input" type="search" name="ta_q" value="{{ $filterTa['q'] }}" placeholder="Cari NIM, nama, atau judul"></label>
<label><span class="sr-only">Angkatan</span><select class="input" name="ta_angkatan" style="width:auto"><option value="">Semua angkatan</option>@foreach ($angkatan as $a)<option value="{{ $a }}" @selected($filterTa['angkatan'] == $a)>{{ $a }}</option>@endforeach</select></label>
<label><span class="sr-only">Tahap</span><select class="input" name="ta_tahap" style="width:auto"><option value="">Semua tahap</option>@foreach (['pengajuan_judul', 'proposal', 'seminar_hasil', 'sidang', 'revisi', 'selesai'] as $k)<option value="{{ $k }}" @selected($filterTa['tahap'] === $k)>{{ Label::teks($k) }}</option>@endforeach</select></label>
<label><span class="sr-only">Status</span><select class="input" name="ta_status" style="width:auto"><option value="">Semua status</option>@foreach (['berjalan' => 'Berjalan', 'lulus' => 'Lulus', 'tidak_lulus' => 'Tidak lulus'] as $k => $n)<option value="{{ $k }}" @selected($filterTa['status'] === $k)>{{ $n }}</option>@endforeach</select></label>
<button class="btn btn-outline" type="submit">Terapkan</button></form>
<div class="table-wrap" style="border:none;border-radius:0"><table class="data" id="mhs-ta" style="min-width:1040px"><thead><tr><th scope="col">NIM</th><th scope="col">Nama</th><th scope="col">Angkatan</th><th scope="col">Judul</th><th scope="col">Pembimbing 1</th><th scope="col">Pembimbing 2</th><th scope="col">Tahap</th><th scope="col">Jadwal sidang</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead><tbody>
@forelse ($tugasAkhir as $x)
<tr><td>{{ $x->nim }}</td><td>{{ $x->nama }}</td><td>{{ $x->angkatan }}</td><td>{{ $x->judul }}@if ($x->naskah_berkas_id) · <a href="{{ route('admin.berkas.unduh', $x->naskah_berkas_id) }}" target="_blank" rel="noopener">Naskah</a>@endif</td><td>{{ $x->pembimbing1 }}</td><td>{{ $x->pembimbing2 ?? '–' }}</td><td>{{ Label::teks($x->tahap) }}</td><td>{{ $x->tanggal_sidang ? Label::tanggal($x->tanggal_sidang, 'j M Y, H.i') : '–' }}</td><td>{{ Label::badge($x->status) }}</td>
<td><span class="nowrap"><a href="{{ route('admin.mahasiswa', ['tab' => 'ta', 'edit_ta' => $x->id]) }}#form-ta" style="font-weight:700">Edit</a> · <form class="inline-form" method="post" action="{{ route('admin.ta.hapus', $x->id) }}" data-confirm="Hapus data tugas akhir {{ $x->nim }}?">@csrf @method('DELETE')<button class="link-danger" type="submit">Hapus</button></form></span></td></tr>
@empty
@include('partials.kosong', ['kolom' => 10, 'kecil' => true, 'ikon' => 'dokumen', 'judul' => ($filterTa['q'] !== '' || $filterTa['angkatan'] || $filterTa['status'] || $filterTa['tahap']) ? 'Tidak ada tugas akhir yang cocok' : 'Belum ada data tugas akhir', 'pesan' => 'Ubah kata kunci/filter, atau tambahkan lewat formulir di bawah.'])
@endforelse
</tbody></table></div><div class="table-foot"><span>{{ count($tugasAkhir) }} data</span></div></section>
<form class="panel stack" id="form-ta" method="post" action="{{ route('admin.ta.simpan') }}" enctype="multipart/form-data" novalidate>@csrf
@if ($editTa)<input type="hidden" name="id" value="{{ $editTa->id }}">@endif
<div class="row-between"><h2 style="margin:0">{{ $editTa ? 'Ubah Tugas Akhir — '.$editTa->nim : 'Formulir Tugas Akhir' }}</h2><span class="muted" style="font-size:13px">Satu mahasiswa satu tugas akhir</span></div>
<fieldset class="group"><legend>Tugas Akhir</legend><div class="form-grid">
<label class="field">NIM mahasiswa *
<input class="input" type="text" name="nim" value="{{ $tv('nim') }}" placeholder="NIM" required list="daftar-nim"></label>
<label class="field" style="grid-column:1/-1">Judul *
<input class="input" type="text" name="judul" value="{{ $tv('judul') }}" maxlength="500" required></label>
@foreach (['pembimbing1_id' => 'Pembimbing 1 *', 'pembimbing2_id' => 'Pembimbing 2', 'penguji_id' => 'Penguji'] as $kd => $lbl)
<label class="field">{{ $lbl }}
<select class="input" name="{{ $kd }}" @if ($kd === 'pembimbing1_id') required @endif><option value="">Pilih dosen</option>@foreach ($daftarDosen as $o)<option value="{{ $o->id }}" @selected((string) $tv($kd) === (string) $o->id)>{{ $o->nama }}</option>@endforeach</select></label>
@endforeach
<label class="field">Tahap *
<select class="input" name="tahap" required>@foreach (['pengajuan_judul', 'proposal', 'seminar_hasil', 'sidang', 'revisi', 'selesai'] as $k)<option value="{{ $k }}" @selected($tv('tahap', 'pengajuan_judul') === $k)>{{ Label::teks($k) }}</option>@endforeach</select></label>
<label class="field">Status *
<select class="input" name="status" required>@foreach (['berjalan' => 'Berjalan', 'lulus' => 'Lulus', 'tidak_lulus' => 'Tidak lulus'] as $k => $n)<option value="{{ $k }}" @selected($tv('status', 'berjalan') === $k)>{{ $n }}</option>@endforeach</select></label>
<label class="field">Jadwal sidang
<input class="input" type="datetime-local" name="tanggal_sidang" value="{{ $tv('tanggal_sidang') ? \Illuminate\Support\Carbon::parse($tv('tanggal_sidang'))->format('Y-m-d\TH:i') : '' }}"></label>
<label class="field">Nilai (0–100)
<input class="input" type="number" name="nilai" value="{{ $tv('nilai') }}" min="0" max="100" step="0.01"></label>
<label class="field">Naskah final (PDF ≤ 5 MB)
<input class="input" type="file" name="naskah" accept=".pdf,application/pdf">@if ($editTa?->naskah_berkas_id)<span class="muted" style="font-size:12px">Sudah ada naskah; kosongkan bila tidak diganti</span>@endif</label>
</div></fieldset>
<div class="form-actions">@if ($editTa)<a class="btn btn-outline" href="{{ route('admin.mahasiswa', ['tab' => 'ta']) }}">Batal</a>@else<button class="btn btn-outline" type="reset">Batal</button>@endif<button class="btn" type="submit">Simpan</button></div>
</form>
<datalist id="daftar-nim">@foreach ($daftarNim as $n)<option value="{{ $n->nim }}">{{ $n->nama }}</option>@endforeach</datalist>
</div>
@endsection
