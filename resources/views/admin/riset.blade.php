@extends('layouts.admin')
@section('title', 'Riset, Publikasi &amp; Pengabdian')
@section('description', 'Panel admin website prodi')
@section('content')
@use('App\Support\Label')
@use('App\Http\Controllers\Admin\RisetController')
@php
    // PB-17/18/19 · Kolom formulir tiap jenis dibuat dari RisetController::JENIS
    $JENIS = RisetController::JENIS;
    $tabAwal = request('tab', $modeDosen ? 'penelitian' : ($antrean->isNotEmpty() ? 'antrean' : 'penelitian'));
    $kolomTabel = [
        'penelitian' => ['skema' => 'Skema', 'sumber_dana' => 'Sumber dana', 'jumlah_dana' => 'Dana'],
        'publikasi' => ['nama_media' => 'Jurnal / prosiding', 'indeksasi' => 'Indeksasi'],
        'pkm' => ['mitra' => 'Mitra', 'lokasi' => 'Lokasi'],
        'hki' => ['jenis' => 'Jenis', 'nomor_pendaftaran' => 'No. pendaftaran'],
    ];
@endphp
<div class="admin-top">
<div class="title"><button class="nav-toggle" type="button" data-nav-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu admin"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
<div><h1>{{ $modeDosen ? 'Pengajuan Riset Saya' : 'Riset, Publikasi & Pengabdian' }}</h1><span class="muted" style="font-size:14px">{{ $modeDosen ? 'Ajukan penelitian, publikasi, PkM, dan HKI. Data tampil publik setelah diverifikasi Admin Prodi.' : 'Dosen mengajukan data sendiri; admin memverifikasi sebelum tampil' }}</span></div></div>
</div>
@if ($modeDosen && ! $dosenSaya)
<p class="alert alert-error">Akun Anda belum ditautkan ke data dosen, sehingga belum bisa mengajukan. Hubungi Admin Prodi.</p>
@endif
<div class="grid-auto-sm"><div class="kpi"><span class="l">Penelitian {{ date('Y') }}</span><span class="n">{{ $kpi['penelitian'] }}</span></div><div class="kpi"><span class="l">Dana hibah {{ date('Y') }}</span><span class="n">Rp {{ Label::rupiah($kpi['dana']) }}</span></div><div class="kpi"><span class="l">Publikasi {{ date('Y') }}</span><span class="n">{{ $kpi['publikasi'] }}</span></div><div class="kpi"><span class="l">PkM {{ date('Y') }}</span><span class="n">{{ $kpi['pkm'] }}</span></div><div class="kpi"><span class="l">Menunggu verifikasi</span><span class="n">{{ $kpi['menunggu'] }}</span></div></div>

<div class="tabs" role="tablist" aria-label="Bagian riset">
@unless ($modeDosen)<button class="tab" type="button" role="tab" id="rst-t-antrean" aria-controls="rst-p-antrean" @if ($tabAwal === 'antrean') aria-selected="true" @else aria-selected="false" tabindex="-1" @endif>Antrean verifikasi ({{ $antrean->count() }})</button>@endunless
@foreach ($JENIS as $jenis => $j)<button class="tab" type="button" role="tab" id="rst-t-{{ $jenis }}" aria-controls="rst-p-{{ $jenis }}" @if ($tabAwal === $jenis) aria-selected="true" @else aria-selected="false" tabindex="-1" @endif>{{ $j['label'] }}</button>@endforeach
@unless ($modeDosen)<button class="tab" type="button" role="tab" id="rst-t-roadmap" aria-controls="rst-p-roadmap" @if ($tabAwal === 'roadmap') aria-selected="true" @else aria-selected="false" tabindex="-1" @endif>Roadmap</button>@endunless
</div>

{{-- ===================== PB-18 · Antrean verifikasi (admin) ===================== --}}
@unless ($modeDosen)
<div role="tabpanel" id="rst-p-antrean" aria-labelledby="rst-t-antrean" class="stack" @if ($tabAwal !== 'antrean') hidden @endif>
<section class="panel panel-flush"><div class="table-wrap" style="border:none;border-radius:0"><table class="data" style="min-width:980px"><caption class="sr-only">Pengajuan dosen yang menunggu verifikasi</caption><thead><tr><th scope="col">Jenis</th><th scope="col">Judul</th><th scope="col">Dosen</th><th scope="col">Tahun</th><th scope="col">Diajukan</th><th scope="col">Keputusan</th></tr></thead><tbody>
@forelse ($antrean as $a)
<tr><td>{{ $JENIS[$a->jenis]['label'] }}</td><td><a href="{{ route('admin.riset', ['tab' => $a->jenis, 'edit' => $a->jenis.':'.$a->id]) }}#form-{{ $a->jenis }}">{{ $a->judul }}</a></td><td>{{ $a->nama_dosen }}</td><td>{{ $a->tahun }}</td><td>{{ Label::tanggal($a->created_at) }}</td>
<td><form class="row" method="post" action="{{ route('admin.riset.verifikasi', [$a->jenis, $a->id]) }}" style="flex-wrap:nowrap;align-items:center">@csrf<input type="hidden" name="kembali" value="antrean">
<label class="sr-only" for="cat-{{ $a->jenis }}-{{ $a->id }}">Catatan</label><input class="input" id="cat-{{ $a->jenis }}-{{ $a->id }}" type="text" name="catatan" maxlength="500" placeholder="Catatan (wajib bila ditolak)" style="min-width:200px">
<button class="btn" type="submit" name="keputusan" value="disetujui">Setujui</button><button class="btn btn-outline" type="submit" name="keputusan" value="ditolak">Tolak</button></form></td></tr>
@empty
@include('partials.kosong', ['kolom' => 6, 'kecil' => true, 'ikon' => 'inbox', 'judul' => 'Tidak ada pengajuan menunggu', 'pesan' => 'Pengajuan baru dari dosen akan muncul di sini.'])
@endforelse
</tbody></table></div></section>
</div>
@endunless

{{-- ===================== PB-17 · Data per jenis + formulir ===================== --}}
@foreach ($JENIS as $jenis => $j)
@php
    $e = ($edit && $edit->jenis === $jenis) ? $edit->data : null;
    $nilai = fn ($k, $d = '') => old($k, $e->{$k} ?? $d);
@endphp
<div role="tabpanel" id="rst-p-{{ $jenis }}" aria-labelledby="rst-t-{{ $jenis }}" class="stack" @if ($tabAwal !== $jenis) hidden @endif>
<section class="panel panel-flush"><div class="table-toolbar"><label class="field-grow"><span class="sr-only">Cari</span><input class="input" type="search" placeholder="Cari judul atau dosen" data-search="rst-{{ $jenis }}"></label></div>
<div class="table-wrap" style="border:none;border-radius:0"><table class="data" id="rst-{{ $jenis }}" style="min-width:980px"><thead><tr><th scope="col">Judul</th>@unless ($modeDosen)<th scope="col">Dosen</th>@endunless<th scope="col">Tahun</th>@foreach ($kolomTabel[$jenis] as $kt)<th scope="col">{{ $kt }}</th>@endforeach<th scope="col">Bukti</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead><tbody>
@forelse ($data[$jenis] as $x)
<tr><td>{{ $x->judul }}</td>@unless ($modeDosen)<td>{{ $x->nama_dosen }}</td>@endunless<td>{{ $x->tahun }}</td>
@foreach ($kolomTabel[$jenis] as $k => $kt)<td>@if ($k === 'jumlah_dana'){{ $x->$k !== null ? 'Rp '.Label::rupiah($x->$k) : '–' }}@elseif (($JENIS[$jenis]['kolom'][$k][1] ?? '') === 'select'){{ $JENIS[$jenis]['kolom'][$k][3][$x->$k] ?? '–' }}@else{{ $x->$k ?? '–' }}@endif</td>@endforeach
<td>@if ($x->bukti_berkas_id)<a href="{{ route('admin.berkas.unduh', $x->bukti_berkas_id) }}" target="_blank" rel="noopener">Lihat</a>@else – @endif</td>
<td>{{ Label::badge($x->status) }}@if ($x->status === 'ditolak' && $x->catatan_penolakan)<br><span style="font-size:12px;color:var(--danger,#b42318)"><b>Alasan:</b> {{ $x->catatan_penolakan }}</span>@endif</td>
<td><span class="nowrap"><a href="{{ route('admin.riset', ['tab' => $jenis, 'edit' => $jenis.':'.$x->id]) }}#form-{{ $jenis }}" style="font-weight:700">{{ $modeDosen && $x->status === 'ditolak' ? 'Perbaiki' : 'Edit' }}</a>
@if (! $modeDosen || $x->status !== 'disetujui') · <form class="inline-form" method="post" action="{{ route('admin.riset.hapus', [$jenis, $x->id]) }}" data-confirm="Hapus data &quot;{{ \Illuminate\Support\Str::limit($x->judul, 60) }}&quot;?">@csrf @method('DELETE')<button class="link-danger" type="submit">Hapus</button></form>@endif</span>
@if (! $modeDosen && $x->status === 'menunggu')
<form class="row" method="post" action="{{ route('admin.riset.verifikasi', [$jenis, $x->id]) }}" style="margin-top:6px;flex-wrap:nowrap">@csrf<label class="sr-only" for="c-{{ $jenis }}-{{ $x->id }}">Catatan</label><input class="input" id="c-{{ $jenis }}-{{ $x->id }}" type="text" name="catatan" maxlength="500" placeholder="Catatan bila ditolak" style="min-width:150px"><button class="btn" type="submit" name="keputusan" value="disetujui">Setujui</button><button class="btn btn-outline" type="submit" name="keputusan" value="ditolak">Tolak</button></form>
@endif</td></tr>
@empty
@include('partials.kosong', ['kolom' => count($kolomTabel[$jenis]) + ($modeDosen ? 5 : 6), 'kecil' => true, 'ikon' => 'dokumen', 'judul' => 'Belum ada data '.strtolower($j['label']), 'pesan' => $modeDosen ? 'Ajukan lewat formulir di bawah.' : 'Data yang diajukan dosen atau ditambahkan admin akan muncul di sini.'])
@endforelse
</tbody></table></div><div class="table-foot"><span>{{ count($data[$jenis]) }} data</span></div></section>

<form class="panel stack" id="form-{{ $jenis }}" method="post" action="{{ route('admin.riset.simpan', $jenis) }}" enctype="multipart/form-data" novalidate>@csrf
@if ($e)<input type="hidden" name="id" value="{{ $e->id }}">@endif
<div class="row-between"><h2 style="margin:0">{{ $e ? 'Ubah '.$j['label'] : ($modeDosen ? 'Ajukan '.$j['label'] : 'Formulir '.$j['label']) }}</h2><span class="muted" style="font-size:13px">* wajib · disimpan berstatus <b>Menunggu</b> sampai diverifikasi</span></div>
@if ($e && $e->status === 'ditolak' && $e->catatan_penolakan)<p class="alert alert-error" style="margin:0"><b>Alasan penolakan:</b> {{ $e->catatan_penolakan }} — perbaiki lalu simpan untuk mengajukan ulang.</p>@endif
<fieldset class="group"><legend>Data {{ $j['label'] }}</legend><div class="form-grid">
@unless ($modeDosen)
<label class="field">Dosen *
<select class="input" name="dosen_id" required><option value="">Pilih dosen</option>@foreach ($daftarDosen as $o)<option value="{{ $o->id }}" @selected((string) $nilai('dosen_id') === (string) $o->id)>{{ $o->nama }}</option>@endforeach</select></label>
@endunless
@foreach ($j['kolom'] as $k => [$label, $tipe, $wajib, $opsi])
<label class="field" @if ($tipe === 'textarea' || $k === 'judul') style="grid-column:1/-1" @endif>{{ $label }}{{ $wajib ? ' *' : '' }}
@if ($tipe === 'select')
<select class="input" name="{{ $k }}" @if ($wajib) required @endif>@unless ($wajib)<option value="">–</option>@endunless @foreach ($opsi as $ov => $ol)<option value="{{ $ov }}" @selected((string) $nilai($k) === (string) $ov)>{{ $ol }}</option>@endforeach</select>
@elseif ($tipe === 'roadmap')
<select class="input" name="{{ $k }}"><option value="">–</option>@foreach ($roadmap as $r)<option value="{{ $r->id }}" @selected((string) $nilai($k) === (string) $r->id)>{{ $r->tema }} ({{ $r->tahun_mulai }}–{{ $r->tahun_selesai }})</option>@endforeach</select>
@elseif ($tipe === 'textarea')
<textarea class="input" name="{{ $k }}" rows="4" maxlength="{{ $opsi }}">{{ $nilai($k) }}</textarea>
@elseif ($tipe === 'tahun')
<input class="input" type="number" name="{{ $k }}" value="{{ $nilai($k, date('Y')) }}" min="1990" max="{{ date('Y') + 1 }}" required>
@elseif ($tipe === 'uang')
<input class="input" type="number" name="{{ $k }}" value="{{ $nilai($k) }}" min="0" step="1000">
@elseif ($tipe === 'date')
<input class="input" type="date" name="{{ $k }}" value="{{ $nilai($k) }}">
@elseif ($tipe === 'url')
<input class="input" type="url" name="{{ $k }}" value="{{ $nilai($k) }}" placeholder="https://" maxlength="{{ $opsi }}">
@else
<input class="input" type="text" name="{{ $k }}" value="{{ $nilai($k) }}" @if ($opsi) maxlength="{{ $opsi }}" @endif @if ($wajib) required @endif>
@endif
</label>
@endforeach
<label class="field">Bukti (PDF ≤ 5 MB / JPG/PNG ≤ 2 MB){{ $e?->bukti_berkas_id ? '' : ' *' }}
<input class="input" type="file" name="bukti" accept=".pdf,.jpg,.jpeg,.png" @unless ($e?->bukti_berkas_id) required @endunless>@if ($e?->bukti_berkas_id)<span class="muted" style="font-size:12px">Sudah ada bukti; kosongkan bila tidak diganti</span>@endif</label>
</div></fieldset>
<div class="form-actions">@if ($e)<a class="btn btn-outline" href="{{ route('admin.riset', ['tab' => $jenis]) }}">Batal</a>@else<button class="btn btn-outline" type="reset">Batal</button>@endif<button class="btn" type="submit" @if ($modeDosen && ! $dosenSaya) disabled @endif>{{ $modeDosen ? 'Ajukan' : 'Simpan' }}</button></div>
</form>
</div>
@endforeach

{{-- ===================== PB-19 · Roadmap penelitian (admin) ===================== --}}
@unless ($modeDosen)
@php $rv = fn ($k, $d = '') => old($k, $editRoadmap->{$k} ?? $d); @endphp
<div role="tabpanel" id="rst-p-roadmap" aria-labelledby="rst-t-roadmap" class="stack" @if ($tabAwal !== 'roadmap') hidden @endif>
<section class="panel panel-flush"><div class="table-wrap" style="border:none;border-radius:0"><table class="data" style="min-width:760px"><caption class="sr-only">Roadmap penelitian prodi</caption><thead><tr><th scope="col">Urutan</th><th scope="col">Tema</th><th scope="col">Periode</th><th scope="col">Kelompok keahlian</th><th scope="col">Tampil</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead><tbody>
@forelse ($roadmap as $r)
<tr><td>{{ $r->urutan }}</td><td><b>{{ $r->tema }}</b>@if ($r->deskripsi)<br><span class="muted" style="font-size:13px">{{ \Illuminate\Support\Str::limit($r->deskripsi, 120) }}</span>@endif</td><td>{{ $r->tahun_mulai }}–{{ $r->tahun_selesai }}</td><td>{{ $r->kelompok ?? 'Lintas KK' }}</td><td>{{ $r->aktif ? 'Ya' : 'Tidak' }}</td>
<td><span class="nowrap"><a href="{{ route('admin.riset', ['tab' => 'roadmap', 'edit_roadmap' => $r->id]) }}#form-roadmap" style="font-weight:700">Edit</a> · <form class="inline-form" method="post" action="{{ route('admin.riset.roadmap.hapus', $r->id) }}" data-confirm="Hapus tema roadmap &quot;{{ $r->tema }}&quot;?">@csrf @method('DELETE')<button class="link-danger" type="submit">Hapus</button></form></span></td></tr>
@empty
@include('partials.kosong', ['kolom' => 6, 'kecil' => true, 'ikon' => 'dokumen', 'judul' => 'Belum ada roadmap', 'pesan' => 'Tambahkan tema roadmap penelitian; tampil di halaman Riset publik.'])
@endforelse
</tbody></table></div></section>
<form class="panel stack" id="form-roadmap" method="post" action="{{ route('admin.riset.roadmap.simpan') }}" novalidate>@csrf
@if ($editRoadmap)<input type="hidden" name="id" value="{{ $editRoadmap->id }}">@endif
<h2 style="margin:0">{{ $editRoadmap ? 'Ubah Tema Roadmap' : 'Tambah Tema Roadmap' }}</h2>
<div class="form-grid">
<label class="field" style="grid-column:1/-1">Tema *<input class="input" type="text" name="tema" value="{{ $rv('tema') }}" maxlength="200" required></label>
<label class="field">Tahun mulai *<input class="input" type="number" name="tahun_mulai" value="{{ $rv('tahun_mulai', date('Y')) }}" min="2000" max="2100" required></label>
<label class="field">Tahun selesai *<input class="input" type="number" name="tahun_selesai" value="{{ $rv('tahun_selesai', date('Y') + 4) }}" min="2000" max="2100" required></label>
<label class="field">Kelompok keahlian<select class="input" name="kelompok_keahlian_id"><option value="">Lintas KK</option>@foreach ($kelompokKeahlian as $k)<option value="{{ $k->id }}" @selected((string) $rv('kelompok_keahlian_id') === (string) $k->id)>{{ $k->nama }}</option>@endforeach</select></label>
<label class="field">Urutan<input class="input" type="number" name="urutan" value="{{ $rv('urutan', 0) }}" min="0" max="999"></label>
<label class="field" style="grid-column:1/-1">Deskripsi<textarea class="input" name="deskripsi" rows="3" maxlength="3000">{{ $rv('deskripsi') }}</textarea></label>
<label class="check"><input type="hidden" name="aktif" value="0"><input type="checkbox" name="aktif" value="1" @checked((bool) $rv('aktif', true))> Tampilkan di halaman publik</label>
</div>
<div class="form-actions">@if ($editRoadmap)<a class="btn btn-outline" href="{{ route('admin.riset', ['tab' => 'roadmap']) }}">Batal</a>@endif<button class="btn" type="submit">Simpan</button></div>
</form>
</div>
@endunless
@endsection
