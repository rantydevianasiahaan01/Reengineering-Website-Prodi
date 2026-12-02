@extends('layouts.admin')
@section('title', 'Kegiatan')
@section('description', 'Panel admin website prodi')
@section('content')
@use('App\Support\Label')
@use('App\Http\Controllers\Admin\KegiatanController')
@php
    $KAT = KegiatanController::KATEGORI;
    $SAS = KegiatanController::SASARAN;
    $tabAwal = request('tab', 'keg');
    $kv = fn ($k, $d = '') => old($k, $editKeg->{$k} ?? $d);
    $dt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d\TH:i') : '';
    $sasaranLama = old('sasaran', $editKeg && $editKeg->sasaran ? explode(',', trim($editKeg->sasaran, '{}')) : []);
    // editor hanya boleh menyunting draf; admin semua; reviewer tidak menyunting isi
    $bolehUbah = $hak['tulis'] && (! $editKeg || ! $hak['editor'] || $editKeg->status === 'draf');
    $STATUS = ['draf' => 'Draf', 'review' => 'Review', 'terbit' => 'Terbit', 'arsip' => 'Arsip'];
@endphp
<div class="admin-top">
<div class="title"><button class="nav-toggle" type="button" data-nav-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu admin"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
<div><h1>Kegiatan</h1><span class="muted" style="font-size:14px">Alur: Draf → Review → Terbit. Hanya kegiatan Terbit yang tampil di situs.</span></div></div>
</div>
<div class="grid-auto-sm"><div class="kpi"><span class="l">Kegiatan {{ date('Y') }}</span><span class="n">{{ $kpi['tahun_ini'] }}</span></div><div class="kpi"><span class="l">Akan datang</span><span class="n">{{ $kpi['mendatang'] }}</span></div><div class="kpi"><span class="l">Menunggu review</span><span class="n">{{ $kpi['review'] }}</span></div><div class="kpi"><span class="l">Pendaftar</span><span class="n">{{ $kpi['peserta'] }}</span></div><div class="kpi"><span class="l">Foto galeri</span><span class="n">{{ $kpi['foto'] }}</span></div></div>
<div class="tabs" role="tablist" aria-label="Bagian kegiatan">
@foreach (['keg' => 'Kegiatan', 'daftar' => 'Pendaftar', 'galeri' => 'Galeri'] as $t => $l)<button class="tab" type="button" role="tab" id="keg-t-{{ $t }}" aria-controls="keg-p-{{ $t }}" @if ($tabAwal === $t) aria-selected="true" @else aria-selected="false" tabindex="-1" @endif>{{ $l }}</button>@endforeach
</div>

{{-- ======================= PB-20 · Kegiatan & alur status ======================= --}}
<div role="tabpanel" id="keg-p-keg" aria-labelledby="keg-t-keg" class="stack" @if ($tabAwal !== 'keg') hidden @endif>
<section class="panel panel-flush"><div class="table-toolbar"><label class="field-grow"><span class="sr-only">Cari</span><input class="input" type="search" placeholder="Cari judul" data-search="keg-tabel"></label>
<nav class="chips" aria-label="Saring status"><a class="chip" href="{{ route('admin.kegiatan', ['status' => '']) }}" @if (! $filterStatus) aria-current="true" @endif>Semua</a>@foreach ($STATUS as $sk => $sl)<a class="chip" href="{{ route('admin.kegiatan', ['status' => $sk]) }}" @if ($filterStatus === $sk) aria-current="true" @endif>{{ $sl }}</a>@endforeach</nav></div>
<div class="table-wrap" style="border:none;border-radius:0"><table class="data" id="keg-tabel" style="min-width:960px"><thead><tr><th scope="col">Judul</th><th scope="col">Kategori</th><th scope="col">Waktu</th><th scope="col">Pembuat</th><th scope="col">Pendaftar</th><th scope="col">Foto</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead><tbody>
@forelse ($kegiatan as $x)
<tr><td>{{ $x->judul }}@if ($x->status === 'draf' && $x->catatan_review)<br><span style="font-size:12px;color:var(--danger,#b42318)"><b>Catatan reviewer:</b> {{ $x->catatan_review }}</span>@endif</td><td>{{ $KAT[$x->kategori] ?? $x->kategori }}</td><td>{{ Label::tanggal($x->mulai, 'j M Y, H.i') }}</td><td>{{ $x->pembuat }}</td>
<td>@if ($x->peserta)<a href="{{ route('admin.kegiatan', ['tab' => 'daftar', 'peserta_kegiatan' => $x->id]) }}">{{ $x->peserta }}{{ $x->kuota ? ' / '.$x->kuota : '' }}</a>@else 0{{ $x->kuota ? ' / '.$x->kuota : '' }}@endif</td><td>{{ $x->foto }}</td><td>{{ Label::badge($x->status) }}</td>
<td><a href="{{ route('admin.kegiatan', ['edit' => $x->id]) }}#form-keg" style="font-weight:700">{{ $x->status === 'review' && $hak['review'] ? 'Tinjau' : 'Buka' }}</a></td></tr>
@empty
@include('partials.kosong', ['kolom' => 8, 'kecil' => true, 'ikon' => 'kalender', 'judul' => $filterStatus ? 'Tidak ada kegiatan berstatus '.$STATUS[$filterStatus] : 'Belum ada kegiatan', 'pesan' => $hak['tulis'] ? 'Buat kegiatan lewat formulir di bawah.' : 'Kegiatan yang diajukan editor akan muncul di sini.'])
@endforelse
</tbody></table></div><div class="table-foot"><span>{{ count($kegiatan) }} data</span></div></section>

@if ($editKeg)
<section class="panel stack" aria-labelledby="judul-alur">
<div class="row-between"><h2 id="judul-alur" style="margin:0">Status: {{ Label::badge($editKeg->status) }}</h2>@if ($editKeg->status === 'terbit')<a href="{{ route('public.kegiatan_lihat', $editKeg->id) }}" target="_blank" rel="noopener">Lihat di situs<span class="sr-only"> (tab baru)</span></a>@endif</div>
@if ($editKeg->status === 'draf' && $editKeg->catatan_review)<p class="alert alert-error" style="margin:0"><b>Dikembalikan reviewer:</b> {{ $editKeg->catatan_review }}</p>@endif
<div class="row">
@if ($editKeg->status === 'draf' && $hak['tulis'])
<form method="post" action="{{ route('admin.kegiatan.status', $editKeg->id) }}">@csrf<button class="btn" type="submit" name="aksi" value="ajukan">Ajukan review</button></form>
@endif
@if ($editKeg->status === 'review' && $hak['review'])
<form method="post" action="{{ route('admin.kegiatan.status', $editKeg->id) }}" data-confirm="Terbitkan kegiatan ini ke situs publik?">@csrf<button class="btn" type="submit" name="aksi" value="terbitkan">Terbitkan</button></form>
<form class="row" method="post" action="{{ route('admin.kegiatan.status', $editKeg->id) }}" style="align-items:flex-end">@csrf
<label class="field">Catatan untuk penulis *<input class="input" type="text" name="catatan" maxlength="500" required placeholder="mis. Lengkapi nama pembicara"></label>
<button class="btn btn-outline" type="submit" name="aksi" value="kembalikan">Kembalikan ke Draf</button></form>
@endif
@if ($editKeg->status === 'review' && ! $hak['review'])<p class="muted" style="margin:0">Menunggu ditinjau reviewer. Isi kegiatan dikunci selama review.</p>@endif
@if ($editKeg->status === 'terbit' && $hak['admin'])
<form method="post" action="{{ route('admin.kegiatan.status', $editKeg->id) }}" data-confirm="Arsipkan kegiatan ini? Kegiatan tidak lagi tampil di situs.">@csrf<button class="btn btn-outline" type="submit" name="aksi" value="arsipkan">Arsipkan</button></form>
@endif
@if ($editKeg->status === 'arsip' && $hak['admin'])
<form method="post" action="{{ route('admin.kegiatan.status', $editKeg->id) }}">@csrf<button class="btn btn-outline" type="submit" name="aksi" value="buka_draf">Buka kembali sebagai Draf</button></form>
@endif
@if ($hak['tulis'] && ($hak['admin'] || $editKeg->status === 'draf'))
<form method="post" action="{{ route('admin.kegiatan.hapus', $editKeg->id) }}" data-confirm="Hapus kegiatan &quot;{{ $editKeg->judul }}&quot;?">@csrf @method('DELETE')<button class="btn btn-outline link-danger" type="submit">Hapus</button></form>
@endif
</div>
<details><summary style="cursor:pointer;font-weight:700">Riwayat status ({{ $riwayat->count() }})</summary>
<ol class="list-plain" style="font-size:14px;margin-top:8px">@foreach ($riwayat as $r)<li>{{ Label::tanggal($r->waktu, 'j M Y, H.i') }} · <b>{{ $r->oleh_nama }}</b>: {{ $r->dari_status ? $STATUS[$r->dari_status].' → ' : '' }}{{ $STATUS[$r->ke_status] }}@if ($r->catatan) — “{{ $r->catatan }}”@endif</li>@endforeach</ol></details>
</section>
@endif

@if ($hak['tulis'] || $editKeg)
<form class="panel stack" id="form-keg" method="post" action="{{ route('admin.kegiatan.simpan') }}" enctype="multipart/form-data" novalidate>@csrf
@if ($editKeg)<input type="hidden" name="id" value="{{ $editKeg->id }}">@endif
<div class="row-between"><h2 style="margin:0">{{ $editKeg ? 'Kegiatan: '.$editKeg->judul : 'Kegiatan Baru' }}</h2><span class="muted" style="font-size:13px">{{ $editKeg ? '' : 'Tersimpan sebagai Draf' }}</span></div>
<fieldset class="group" @disabled(! $bolehUbah)><legend>Informasi kegiatan</legend><div class="form-grid">
<label class="field" style="grid-column:1/-1">Judul *<input class="input" type="text" name="judul" value="{{ $kv('judul') }}" maxlength="255" required></label>
<label class="field">Kategori *<select class="input" name="kategori" required>@foreach ($KAT as $k => $l)<option value="{{ $k }}" @selected($kv('kategori', 'seminar') === $k)>{{ $l }}</option>@endforeach</select></label>
<label class="field">Mode<select class="input" name="mode"><option value="">–</option>@foreach (['luring' => 'Luring', 'daring' => 'Daring', 'hibrida' => 'Hibrida'] as $k => $l)<option value="{{ $k }}" @selected($kv('mode') === $k)>{{ $l }}</option>@endforeach</select></label>
<label class="field">Mulai *<input class="input" type="datetime-local" name="mulai" value="{{ old('mulai', $dt($editKeg?->mulai)) }}" required></label>
<label class="field">Selesai<input class="input" type="datetime-local" name="selesai" value="{{ old('selesai', $dt($editKeg?->selesai)) }}"></label>
<label class="field">Lokasi / tautan<input class="input" type="text" name="lokasi_tautan" value="{{ $kv('lokasi_tautan') }}" maxlength="255"></label>
<label class="field">Penyelenggara<input class="input" type="text" name="penyelenggara" value="{{ $kv('penyelenggara') }}" maxlength="190"></label>
<label class="field">Penanggung jawab<select class="input" name="penanggung_jawab_id"><option value="">–</option>@foreach ($daftarDosen as $o)<option value="{{ $o->id }}" @selected((string) $kv('penanggung_jawab_id') === (string) $o->id)>{{ $o->nama }}</option>@endforeach</select></label>
<label class="field">Pembicara<input class="input" type="text" name="pembicara" value="{{ $kv('pembicara') }}" maxlength="255"></label>
<label class="field">Mitra<input class="input" type="text" name="mitra" value="{{ $kv('mitra') }}" maxlength="255"></label>
<fieldset class="field" style="border:0;padding:0;margin:0"><legend style="font-weight:600">Sasaran peserta</legend><span class="row">@foreach ($SAS as $k => $l)<label class="check"><input type="checkbox" name="sasaran[]" value="{{ $k }}" @checked(in_array($k, $sasaranLama, true))> {{ $l }}</label>@endforeach</span></fieldset>
<label class="field" style="grid-column:1/-1">Deskripsi<textarea class="input" name="deskripsi" rows="5" maxlength="10000">{{ $kv('deskripsi') }}</textarea></label>
<label class="field">Poster (JPG/PNG ≤ 2 MB)<input class="input" type="file" name="poster" accept=".jpg,.jpeg,.png"></label>
<label class="field">Tautan rekaman<input class="input" type="url" name="tautan_rekaman" value="{{ $kv('tautan_rekaman') }}" placeholder="https://"></label>
<label class="field">Jumlah hadir (setelah acara)<input class="input" type="number" name="jumlah_hadir" value="{{ $kv('jumlah_hadir') }}" min="0"></label>
</div></fieldset>
<fieldset class="group" @disabled(! $bolehUbah)><legend>Pendaftaran online (PB-21)</legend><div class="form-grid">
<label class="check"><input type="checkbox" name="buka_pendaftaran" value="1" @checked((bool) $kv('buka_pendaftaran', false))> Buka pendaftaran di situs</label>
<label class="field">Kuota (kosong = tanpa batas)<input class="input" type="number" name="kuota" value="{{ $kv('kuota') }}" min="1"></label>
<label class="field">Batas pendaftaran (kosong = sampai acara mulai)<input class="input" type="datetime-local" name="batas_pendaftaran" value="{{ old('batas_pendaftaran', $dt($editKeg?->batas_pendaftaran)) }}"></label>
<label class="check"><input type="checkbox" name="e_sertifikat" value="1" @checked((bool) $kv('e_sertifikat', false))> E-sertifikat untuk peserta hadir</label>
<label class="check"><input type="checkbox" name="tampil_beranda" value="1" @checked((bool) $kv('tampil_beranda', false))> Tampilkan di beranda</label>
</div></fieldset>
@if ($bolehUbah)<div class="form-actions">@if ($editKeg)<a class="btn btn-outline" href="{{ route('admin.kegiatan') }}">Tutup</a>@else<button class="btn btn-outline" type="reset">Batal</button>@endif<button class="btn" type="submit">{{ $editKeg ? 'Simpan perubahan' : 'Simpan sebagai Draf' }}</button></div>
@elseif ($editKeg)<p class="muted" style="margin:0">Isi kegiatan tidak dapat diubah pada status ini.</p>@endif
</form>
@endif
</div>

{{-- ======================= PB-21 · Pendaftar ======================= --}}
<div role="tabpanel" id="keg-p-daftar" aria-labelledby="keg-t-daftar" class="stack" @if ($tabAwal !== 'daftar') hidden @endif>
<section class="panel panel-flush"><form class="table-toolbar" method="get" action="{{ route('admin.kegiatan') }}"><input type="hidden" name="tab" value="daftar">
<label class="field-grow"><span class="sr-only">Kegiatan</span><select class="input" name="peserta_kegiatan"><option value="">Semua kegiatan</option>@foreach ($daftarKegiatan as $o)<option value="{{ $o->id }}" @selected($pesertaKeg == $o->id)>{{ $o->judul }}</option>@endforeach</select></label>
<button class="btn btn-outline" type="submit">Tampilkan</button>@if ($pesertaKeg)<a class="btn btn-outline" href="{{ route('admin.kegiatan.peserta.ekspor', $pesertaKeg) }}">Unduh CSV</a>@endif</form>
<div class="table-wrap" style="border:none;border-radius:0"><table class="data" style="min-width:980px"><thead><tr><th scope="col">Kode</th><th scope="col">Nama</th><th scope="col">NIM / instansi</th><th scope="col">Email</th><th scope="col">Kegiatan</th><th scope="col">Waktu daftar</th><th scope="col">Status</th><th scope="col">Hadir</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead><tbody>
@forelse ($peserta as $p)
<tr><td>{{ $p->kode_pendaftaran }}</td><td>{{ $p->nama }}</td><td>{{ $p->nim_instansi ?? '–' }}</td><td>{{ $p->email }}</td><td>{{ $p->kegiatan }}</td><td>{{ Label::tanggal($p->waktu_daftar, 'j M Y, H.i') }}</td><td>{{ Label::badge($p->status) }}</td><td>{{ $p->hadir ? 'Ya' : '–' }}@if ($p->nomor_sertifikat)<br><span class="muted" style="font-size:12px">{{ $p->nomor_sertifikat }}</span>@endif</td>
<td>@if ($hak['tulis'] && $p->status !== 'batal')<form class="inline-form" method="post" action="{{ route('admin.kegiatan.peserta.ubah', $p->id) }}">@csrf<button class="link" type="submit" name="aksi" value="{{ $p->hadir ? 'batal_hadir' : 'hadir' }}" style="background:none;border:0;color:var(--link,#1d4ed8);font-weight:700;cursor:pointer">{{ $p->hadir ? 'Batal hadir' : 'Tandai hadir' }}</button></form>@endif</td></tr>
@empty
@include('partials.kosong', ['kolom' => 9, 'kecil' => true, 'ikon' => 'orang', 'judul' => 'Belum ada pendaftar', 'pesan' => 'Pendaftar dari formulir di halaman kegiatan publik akan muncul di sini.'])
@endforelse
</tbody></table></div><div class="table-foot"><span>{{ count($peserta) }} pendaftar</span></div></section>
</div>

{{-- ======================= PB-22 · Galeri ======================= --}}
<div role="tabpanel" id="keg-p-galeri" aria-labelledby="keg-t-galeri" class="stack" @if ($tabAwal !== 'galeri') hidden @endif>
<section class="panel panel-flush"><div class="table-wrap" style="border:none;border-radius:0"><table class="data" style="min-width:820px"><thead><tr><th scope="col">Album</th><th scope="col">Kegiatan</th><th scope="col">Foto</th><th scope="col">Pengunggah</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead><tbody>
@forelse ($album as $a)
<tr @if ($albumAktif?->id === $a->id) aria-current="true" style="background:var(--surface-2,#f6f7f9)" @endif><td>{{ $a->nama }}</td><td>{{ $a->kegiatan ?? '–' }}</td><td>{{ $a->jumlah_foto }}</td><td>{{ $a->pengunggah }}</td><td>{{ Label::badge($a->status) }}</td>
<td><span class="nowrap"><a href="{{ route('admin.kegiatan', ['tab' => 'galeri', 'album' => $a->id]) }}#album-foto" style="font-weight:700">Kelola foto</a> · <form class="inline-form" method="post" action="{{ route('admin.galeri.album.hapus', $a->id) }}" data-confirm="Hapus album &quot;{{ $a->nama }}&quot; beserta {{ $a->jumlah_foto }} foto?">@csrf @method('DELETE')<button class="link-danger" type="submit">Hapus</button></form></span></td></tr>
@empty
@include('partials.kosong', ['kolom' => 6, 'kecil' => true, 'ikon' => 'inbox', 'judul' => 'Belum ada album', 'pesan' => 'Buat album dan unggah foto lewat formulir di bawah.'])
@endforelse
</tbody></table></div></section>

@if ($albumAktif)
<section class="panel stack" id="album-foto"><h2 style="margin:0">Foto di album “{{ $albumAktif->nama }}” ({{ $fotoAlbum->count() }})</h2>
<div class="grid-auto-sm">
@forelse ($fotoAlbum as $f)
<div class="card" style="gap:8px;padding:10px"><img src="{{ asset('storage/'.$f->path) }}" alt="{{ $f->alt_text }}" loading="lazy" style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:6px">
<form class="stack" method="post" action="{{ route('admin.galeri.foto.ubah', $f->id) }}" style="gap:6px">@csrf
<label class="field" style="font-size:13px">Teks alternatif *<input class="input" type="text" name="alt_text" value="{{ $f->alt_text }}" maxlength="255" required></label>
<label class="field" style="font-size:13px">Keterangan<input class="input" type="text" name="keterangan" value="{{ $f->keterangan }}" maxlength="500"></label>
<input type="hidden" name="urutan" value="{{ $f->urutan }}"><button class="btn btn-outline" type="submit">Simpan</button></form>
<form method="post" action="{{ route('admin.galeri.foto.hapus', $f->id) }}" data-confirm="Hapus foto ini?">@csrf @method('DELETE')<button class="link-danger" type="submit">Hapus foto</button></form></div>
@empty
<p class="muted">Album ini belum berisi foto.</p>
@endforelse
</div></section>
@endif

<form class="panel stack" id="form-galeri" method="post" action="{{ route('admin.galeri.album.simpan') }}" enctype="multipart/form-data" novalidate>@csrf
@if ($albumAktif)<input type="hidden" name="album_id" value="{{ $albumAktif->id }}">@endif
<div class="row-between"><h2 style="margin:0">{{ $albumAktif ? 'Tambah foto ke “'.$albumAktif->nama.'”' : 'Album Baru' }}</h2><span class="muted" style="font-size:13px">JPG/PNG ≤ 2 MB per foto · maks. {{ \App\Http\Controllers\Admin\GaleriController::MAKS_FOTO }} foto sekali unggah</span></div>
<div class="form-grid">
<label class="field">Nama album{{ $albumAktif ? '' : ' *' }}<input class="input" type="text" name="nama" value="{{ old('nama', $albumAktif->nama ?? '') }}" maxlength="190" @unless ($albumAktif) required @endunless></label>
<label class="field">Kaitkan dengan kegiatan<select class="input" name="kegiatan_id"><option value="">–</option>@foreach ($daftarKegiatan as $o)<option value="{{ $o->id }}" @selected((string) old('kegiatan_id', $albumAktif->kegiatan_id ?? '') === (string) $o->id)>{{ $o->judul }}</option>@endforeach</select></label>
<label class="field" style="grid-column:1/-1">Deskripsi gambar untuk pembaca layar{{ $albumAktif ? '' : ' *' }}<input class="input" type="text" name="alt_text_umum" value="{{ old('alt_text_umum', $albumAktif->alt_text_umum ?? '') }}" maxlength="255" placeholder="mis. Peserta workshop AI di Auditorium IT Del"></label>
<label class="field">Keterangan untuk foto baru<input class="input" type="text" name="keterangan_umum" maxlength="500"></label>
<label class="field">Kredit foto<input class="input" type="text" name="kredit" value="{{ old('kredit', $albumAktif->kredit ?? '') }}" maxlength="150"></label>
<label class="field">Status<select class="input" name="status"><option value="terbit" @selected(old('status', $albumAktif->status ?? 'terbit') === 'terbit')>Terbit (tampil di situs)</option><option value="draf" @selected(old('status', $albumAktif->status ?? '') === 'draf')>Draf</option></select></label>
<label class="check"><input type="checkbox" name="tampil_beranda" value="1" @checked((bool) old('tampil_beranda', $albumAktif->tampil_beranda ?? false))> Tampilkan di beranda</label>
<label class="field" style="grid-column:1/-1">Foto{{ $albumAktif ? '' : ' *' }} (boleh pilih beberapa)<input class="input" type="file" name="foto[]" accept=".jpg,.jpeg,.png" multiple></label>
</div>
<div class="form-actions">@if ($albumAktif)<a class="btn btn-outline" href="{{ route('admin.kegiatan', ['tab' => 'galeri']) }}">Album baru</a>@endif<button class="btn" type="submit">{{ $albumAktif ? 'Simpan & unggah' : 'Buat album' }}</button></div>
</form>
</div>
@endsection
