@extends('layouts.admin')
@section('title', 'Profil &amp; Visi Misi')
@section('description', 'Panel admin website prodi')
@section('content')
@use('App\Support\Label')
@php
    // Daftar jabatan struktural yang ditampilkan di form (nilai tersimpan di struktur_organisasi.jabatan)
    $jabatanStruktur = ['Ketua Program Studi', 'Sekretaris Program Studi', 'Koordinator Tugas Akhir',
                        'Koordinator KP & MBKM', 'Gugus Penjaminan Mutu', 'Kepala Laboratorium'];
    $pilihanPejabat = function (string $jabatan) use ($struktur) {
        $s = $struktur[$jabatan] ?? null;
        return $s ? ($s->dosen_id ? "dosen:{$s->dosen_id}" : ($s->tendik_id ? "tendik:{$s->tendik_id}" : '')) : '';
    };
    $peringkat = ['unggul' => 'Unggul', 'baik_sekali' => 'Baik Sekali', 'baik' => 'Baik', 'A' => 'A', 'B' => 'B', 'C' => 'C'];
@endphp
<div class="admin-top">
<div class="title"><button class="nav-toggle" type="button" data-nav-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu admin"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
<div><h1>Profil &amp; Visi Misi</h1><span class="muted" style="font-size:14px">@if ($vmts)Versi {{ $vmts->nomor_versi }} · diterbitkan {{ Label::tanggal($vmts->dibuat_pada) }} oleh {{ $vmts->pengubah }}@else Belum ada versi yang diterbitkan — isi formulir lalu klik Terbitkan @endif</span></div></div>
<div class="row"><button class="btn btn-outline" type="button">Simpan draf</button><button class="btn" type="button">Terbitkan</button></div>
</div>
<form class="split split-main" data-demo>
<div class="stack">
<section class="panel stack"><h2 style="margin:0">Visi</h2>
<label class="field">Rumusan visi<textarea class="input" rows="3" placeholder="Contoh: Menjadi program studi informatika yang unggul dan berdaya saing internasional dalam pengembangan teknologi cerdas pada tahun 20xx.">{{ $vmts->visi ?? '' }}</textarea></label>
<div class="form-grid"><label class="field">Nomor SK penetapan
<input class="input" type="text" placeholder="Nomor SK" value="{{ $vmts->sk_visi_nomor ?? '' }}"></label><label class="field">Dokumen SK (PDF)
<input class="input" type="file" accept="application/pdf"></label></div></section>

<section class="panel"><div class="row-between" style="align-items:center;margin-bottom:12px"><h2 style="margin:0">Misi</h2><button class="btn btn-outline btn-sm" type="button" id="misi-add">+ Tambah butir</button></div>
<div id="misi-list">
@forelse ($misi as $m)
<div class="misi-row"><span class="no">{{ $loop->iteration }}</span><textarea class="input" rows="2" aria-label="Misi {{ $loop->iteration }}">{{ $m->teks }}</textarea><button class="icon-btn" type="button" data-act="naik" aria-label="Naikkan">↑</button><button class="icon-btn danger" type="button" data-act="hapus" aria-label="Hapus butir">✕</button></div>
@empty
{{-- satu baris kosong sebagai titik awal (dipakai juga oleh tombol "+ Tambah butir") --}}
<div class="misi-row"><span class="no">1</span><textarea class="input" rows="2" aria-label="Misi 1" placeholder="Tulis butir misi pertama"></textarea><button class="icon-btn" type="button" data-act="naik" aria-label="Naikkan">↑</button><button class="icon-btn danger" type="button" data-act="hapus" aria-label="Hapus butir">✕</button></div>
@endforelse
</div></section>

<section class="panel stack"><h2 style="margin:0">Tujuan &amp; Sasaran</h2>
<label class="field">Tujuan (satu butir per baris)<textarea class="input" rows="4" placeholder="Satu tujuan per baris">{{ $vmts->tujuan ?? '' }}</textarea></label>
<div class="table-wrap" style="border:none"><table class="data" style="min-width:560px"><thead><tr><th scope="col">Sasaran</th><th scope="col">Indikator</th><th scope="col">Target</th></tr></thead><tbody>
@forelse ($sasaran as $x)
<tr><td><input class="input" aria-label="Sasaran" value="{{ $x->sasaran }}"></td><td><input class="input" aria-label="Indikator" value="{{ $x->indikator }}"></td><td><input class="input" aria-label="Target" value="{{ $x->target }}" style="width:110px"></td></tr>
@empty
<tr><td><input class="input" aria-label="Sasaran" placeholder="Contoh: Lulusan tepat waktu"></td><td><input class="input" aria-label="Indikator" placeholder="Contoh: Persentase lulus ≤ 4 tahun"></td><td><input class="input" aria-label="Target" placeholder="%" style="width:110px"></td></tr>
@endforelse
</tbody></table></div>
<button class="btn btn-outline btn-sm" type="button" style="align-self:flex-start">+ Tambah sasaran</button></section>

<section class="panel stack"><h2 style="margin:0">Sejarah &amp; Sambutan Kaprodi</h2>
<div class="editor"><div class="editor-bar"><button type="button" aria-label="Tebal"><b>B</b></button><button type="button" aria-label="Miring"><i>I</i></button><button type="button">Daftar</button><button type="button">Tautan</button><button type="button">Gambar</button></div>
<label><span class="sr-only">Isi sejarah</span><textarea class="input" rows="6" placeholder="Program Studi S1 Informatika didirikan pada tahun … berdasarkan SK …">{{ $vmts->sejarah ?? '' }}</textarea></label></div>
<label class="field">Sambutan Kaprodi<textarea class="input" rows="3" placeholder="Kutipan sambutan Kaprodi">{{ $vmts->sambutan_kaprodi ?? '' }}</textarea></label></section>
</div>

<div class="stack">
<section class="panel stack"><h2 style="margin:0">Struktur Organisasi</h2><p class="muted" style="font-size:13px">Nama diambil dari Data Dosen agar foto &amp; gelar selalu sinkron.</p>
@foreach ($jabatanStruktur as $jabatan)
<label class="field">{{ $jabatan }}
<select class="input"><option value="">{{ $pejabat->isEmpty() ? 'Belum ada data dosen / tendik' : 'Pilih dosen / tendik' }}</option>@foreach ($pejabat as $p)<option value="{{ $p->nilai }}" @selected($pilihanPejabat($jabatan) === $p->nilai)>{{ $p->nama }}</option>@endforeach</select></label>
@endforeach
</section>

<section class="panel stack" id="akreditasi"><h2 style="margin:0">Akreditasi</h2>
<label class="field">Peringkat
<select class="input"><option value="">Pilih peringkat</option>@foreach ($peringkat as $kode => $nama)<option value="{{ $kode }}" @selected(($akreditasi->peringkat ?? null) === $kode)>{{ $nama }}</option>@endforeach</select></label><label class="field">Lembaga
<select class="input">@foreach (['LAM INFOKOM', 'BAN-PT'] as $l)<option @selected(($akreditasi->lembaga ?? null) === $l)>{{ $l }}</option>@endforeach</select></label><label class="field">Nomor SK
<input class="input" type="text" placeholder="Nomor SK" value="{{ $akreditasi->nomor_sk ?? '' }}"></label>
<div class="form-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))"><label class="field">Berlaku mulai
<input class="input" type="date" value="{{ $akreditasi->berlaku_mulai ?? '' }}"></label><label class="field">Berlaku s.d.
<input class="input" type="date" value="{{ $akreditasi->berlaku_sampai ?? '' }}"></label></div>
<label class="field">Sertifikat (PDF)
<input class="input" type="file" accept="application/pdf"></label>
<label class="check"><input type="checkbox" @checked($akreditasi->pengingat_aktif ?? true)> Ingatkan admin 6 bulan sebelum kedaluwarsa</label></section>

<section class="panel"><h2>Riwayat Versi</h2>
@if ($riwayat->isEmpty())
@include('partials.kosong', ['kecil' => true, 'ikon' => 'dokumen', 'judul' => 'Belum ada riwayat versi', 'pesan' => 'Setiap kali profil diterbitkan, versinya tersimpan di sini dan bisa dipulihkan.'])
@else
<ul class="list-plain" style="font-size:14px">
@foreach ($riwayat as $r)
<li>Versi {{ $r->nomor_versi }} · {{ Label::tanggal($r->dibuat_pada) }} · {{ $r->diubah_oleh }} @if ($r->is_aktif)<span class="badge badge-ok">Terbit</span>@else · <a href="#">Pulihkan</a>@endif</li>
@endforeach
</ul>
@endif
</section>
</div>
</form>
@endsection
