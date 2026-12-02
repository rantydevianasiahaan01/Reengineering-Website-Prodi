@extends('layouts.admin')
@section('title', 'Profil &amp; Visi Misi')
@section('description', 'Panel admin website prodi')
@section('content')
@use('App\Support\Label')
@php
    // Daftar jabatan struktural yang ditampilkan di form (nilai tersimpan di struktur_organisasi.jabatan)
    $jabatanStruktur = \App\Http\Controllers\Admin\ProfilController::JABATAN;
    $old = fn (string $k, $d = '') => old($k, $d);
    $pilihanPejabat = function (string $jabatan) use ($struktur) {
        $s = $struktur[$jabatan] ?? null;
        return $s ? ($s->dosen_id ? "dosen:{$s->dosen_id}" : ($s->tendik_id ? "tendik:{$s->tendik_id}" : '')) : '';
    };
    $peringkat = ['unggul' => 'Unggul', 'baik_sekali' => 'Baik Sekali', 'baik' => 'Baik', 'A' => 'A', 'B' => 'B', 'C' => 'C'];
@endphp
<div class="admin-top">
<div class="title"><button class="nav-toggle" type="button" data-nav-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu admin"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
<div><h1>Profil &amp; Visi Misi</h1><span class="muted" style="font-size:14px">@if ($vmts)Versi {{ $vmts->nomor_versi }} ({{ $vmts->is_aktif ? 'aktif di situs' : 'draf' }}) · {{ Label::tanggal($vmts->dibuat_pada) }} oleh {{ $vmts->pengubah }}@else Belum ada versi — isi formulir lalu klik Terbitkan @endif</span></div></div>
<div class="row"><button class="btn btn-outline" type="submit" form="form-profil" name="aksi" value="draf">Simpan draf</button><button class="btn" type="submit" form="form-profil" name="aksi" value="terbit">Terbitkan</button></div>
</div>
<form class="split split-main" id="form-profil" method="post" action="{{ route('admin.profil.simpan') }}" enctype="multipart/form-data" novalidate>
@csrf
<div class="stack">
<section class="panel stack"><h2 style="margin:0">Visi</h2>
<label class="field">Rumusan visi *<textarea class="input" name="visi" rows="3" required placeholder="Contoh: Menjadi program studi informatika yang unggul dan berdaya saing internasional dalam pengembangan teknologi cerdas pada tahun 20xx.">{{ $old('visi', $vmts->visi ?? '') }}</textarea></label>
<div class="form-grid"><label class="field">Nomor SK penetapan
<input class="input" type="text" name="sk_visi_nomor" placeholder="Nomor SK" value="{{ $old('sk_visi_nomor', $vmts->sk_visi_nomor ?? '') }}"></label><label class="field">Dokumen SK (PDF, maks. 5 MB)@if ($vmts?->sk_nama)<span class="muted" style="font-size:12px">Tersimpan: {{ $vmts->sk_nama }}</span>@endif
<input class="input" type="file" name="sk_visi" accept="application/pdf"></label></div></section>

<section class="panel"><div class="row-between" style="align-items:center;margin-bottom:12px"><h2 style="margin:0">Misi *</h2><button class="btn btn-outline btn-sm" type="button" id="misi-add">+ Tambah butir</button></div>
<div id="misi-list">
@forelse ($misi as $m)
<div class="misi-row"><span class="no">{{ $loop->iteration }}</span><textarea class="input" name="misi[]" rows="2" aria-label="Misi {{ $loop->iteration }}">{{ $m->teks }}</textarea><button class="icon-btn" type="button" data-act="naik" aria-label="Naikkan">↑</button><button class="icon-btn danger" type="button" data-act="hapus" aria-label="Hapus butir">✕</button></div>
@empty
{{-- satu baris kosong sebagai titik awal (dipakai juga oleh tombol "+ Tambah butir") --}}
<div class="misi-row"><span class="no">1</span><textarea class="input" name="misi[]" rows="2" aria-label="Misi 1" placeholder="Tulis butir misi pertama"></textarea><button class="icon-btn" type="button" data-act="naik" aria-label="Naikkan">↑</button><button class="icon-btn danger" type="button" data-act="hapus" aria-label="Hapus butir">✕</button></div>
@endforelse
</div></section>

<section class="panel stack"><h2 style="margin:0">Tujuan &amp; Sasaran</h2>
<label class="field">Tujuan * (satu butir per baris)<textarea class="input" name="tujuan" rows="4" required placeholder="Satu tujuan per baris">{{ $old('tujuan', $vmts->tujuan ?? '') }}</textarea></label>
<div class="table-wrap" style="border:none"><table class="data" style="min-width:560px" id="tabel-sasaran"><thead><tr><th scope="col">Sasaran</th><th scope="col">Indikator</th><th scope="col">Target</th></tr></thead><tbody>
@forelse ($sasaran as $x)
<tr><td><input class="input" name="sasaran[sasaran][]" aria-label="Sasaran" value="{{ $x->sasaran }}"></td><td><input class="input" name="sasaran[indikator][]" aria-label="Indikator" value="{{ $x->indikator }}"></td><td><input class="input" name="sasaran[target][]" aria-label="Target" value="{{ $x->target }}" style="width:110px"></td></tr>
@empty
<tr><td><input class="input" name="sasaran[sasaran][]" aria-label="Sasaran" placeholder="Contoh: Lulusan tepat waktu"></td><td><input class="input" name="sasaran[indikator][]" aria-label="Indikator" placeholder="Contoh: Persentase lulus ≤ 4 tahun"></td><td><input class="input" name="sasaran[target][]" aria-label="Target" placeholder="%" style="width:110px"></td></tr>
@endforelse
</tbody></table></div>
<button class="btn btn-outline btn-sm" type="button" style="align-self:flex-start" data-tambah-baris="tabel-sasaran">+ Tambah sasaran</button></section>

<section class="panel stack"><h2 style="margin:0">Sejarah &amp; Sambutan Kaprodi</h2>
<div class="editor"><div class="editor-bar"><button type="button" aria-label="Tebal"><b>B</b></button><button type="button" aria-label="Miring"><i>I</i></button><button type="button">Daftar</button><button type="button">Tautan</button><button type="button">Gambar</button></div>
<label><span class="sr-only">Isi sejarah</span><textarea class="input" name="sejarah" rows="6" required placeholder="Program Studi S1 Informatika didirikan pada tahun … berdasarkan SK …">{{ $old('sejarah', $vmts->sejarah ?? '') }}</textarea></label></div>
<p class="muted" style="font-size:12px;margin:0">Sejarah * — pisahkan paragraf dengan baris kosong.</p>
<label class="field">Sambutan Kaprodi<textarea class="input" name="sambutan_kaprodi" rows="3" placeholder="Kutipan sambutan Kaprodi">{{ $old('sambutan_kaprodi', $vmts->sambutan_kaprodi ?? '') }}</textarea></label>
<label class="field">Catatan perubahan (untuk riwayat versi)<input class="input" type="text" name="catatan_perubahan" maxlength="255" placeholder="Contoh: Pembaruan misi sesuai renstra 2026"></label></section>
</div>

<div class="stack">
<section class="panel stack"><h2 style="margin:0">Struktur Organisasi</h2><p class="muted" style="font-size:13px">Nama diambil dari Data Dosen agar foto &amp; gelar selalu sinkron.</p>
@foreach ($jabatanStruktur as $jabatan)
<label class="field">{{ $jabatan }}
<select class="input" name="struktur[{{ $jabatan }}]"><option value="">{{ $pejabat->isEmpty() ? 'Belum ada data dosen / tendik' : 'Kosong / pilih dosen atau tendik' }}</option>@foreach ($pejabat as $p)<option value="{{ $p->nilai }}" @selected(old('struktur.'.$jabatan, $pilihanPejabat($jabatan)) === $p->nilai)>{{ $p->nama }}</option>@endforeach</select></label>
@endforeach
</section>

<section class="panel stack" id="akreditasi"><h2 style="margin:0">Akreditasi</h2>
<label class="field">Peringkat
<select class="input" name="akreditasi[peringkat]"><option value="">Pilih peringkat</option>@foreach ($peringkat as $kode => $nama)<option value="{{ $kode }}" @selected(old('akreditasi.peringkat', $akreditasi->peringkat ?? null) === $kode)>{{ $nama }}</option>@endforeach</select></label><label class="field">Lembaga
<select class="input" name="akreditasi[lembaga]">@foreach (['LAM INFOKOM', 'BAN-PT'] as $l)<option @selected(old('akreditasi.lembaga', $akreditasi->lembaga ?? null) === $l)>{{ $l }}</option>@endforeach</select></label><label class="field">Nomor SK
<input class="input" type="text" name="akreditasi[nomor_sk]" placeholder="Nomor SK" value="{{ old('akreditasi.nomor_sk', $akreditasi->nomor_sk ?? '') }}"></label>
<div class="form-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))"><label class="field">Berlaku mulai
<input class="input" type="date" name="akreditasi[berlaku_mulai]" value="{{ old('akreditasi.berlaku_mulai', $akreditasi->berlaku_mulai ?? '') }}"></label><label class="field">Berlaku s.d.
<input class="input" type="date" name="akreditasi[berlaku_sampai]" value="{{ old('akreditasi.berlaku_sampai', $akreditasi->berlaku_sampai ?? '') }}"></label></div>
<label class="field">Sertifikat (PDF, maks. 5 MB)@if ($akreditasi?->sertifikat_nama)<span class="muted" style="font-size:12px">Tersimpan: {{ $akreditasi->sertifikat_nama }}</span>@endif
<input class="input" type="file" name="sertifikat" accept="application/pdf"></label>
<input type="hidden" name="akreditasi[pengingat_aktif]" value="0"><label class="check"><input type="checkbox" name="akreditasi[pengingat_aktif]" value="1" @checked((bool) old('akreditasi.pengingat_aktif', $akreditasi->pengingat_aktif ?? true))> Ingatkan admin 6 bulan sebelum kedaluwarsa</label>
<p class="muted" style="font-size:12px;margin:0">Nomor SK berbeda = periode akreditasi baru; periode lama tetap tersimpan sebagai riwayat.</p></section>

<section class="panel"><h2>Riwayat Versi</h2>
@if ($riwayat->isEmpty())
@include('partials.kosong', ['kecil' => true, 'ikon' => 'dokumen', 'judul' => 'Belum ada riwayat versi', 'pesan' => 'Setiap kali profil diterbitkan, versinya tersimpan di sini dan bisa dipulihkan.'])
@else
<ul class="list-plain" style="font-size:14px">
@foreach ($riwayat as $r)
<li>Versi {{ $r->nomor_versi }} · {{ Label::tanggal($r->dibuat_pada, 'j M Y, H.i') }} · {{ $r->diubah_oleh }}@if ($r->catatan_perubahan) · <span class="muted">{{ $r->catatan_perubahan }}</span>@endif @if ($r->is_aktif)<span class="badge badge-ok">Aktif</span>@else · <button type="submit" class="link-danger" style="color:var(--accent)" form="pulihkan-{{ $r->id }}">{{ $r->dipulihkan_dari ? 'Aktifkan' : 'Pulihkan' }}</button>@endif</li>
@endforeach
</ul>
@endif
</section>
</div>
</form>
{{-- PB-11: form pulihkan versi (di luar form utama karena form HTML tidak boleh bersarang) --}}
@foreach ($riwayat->where('is_aktif', false) as $r)
<form id="pulihkan-{{ $r->id }}" method="post" action="{{ route('admin.profil.pulihkan', $r->id) }}" data-confirm="Jadikan versi {{ $r->nomor_versi }} sebagai versi aktif di situs?" hidden>@csrf</form>
@endforeach
@endsection
