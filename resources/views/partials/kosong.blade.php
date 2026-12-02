{{--
    Tampilan kosong ("belum ada data") — desain Sprint 3.

    Pakai di dalam @forelse ... @empty ... @endforelse, contoh:
        @forelse ($dosen as $d)
            ...kartu dosen...
        @empty
            @include('partials.kosong', ['judul' => 'Belum ada data dosen'])
        @endforelse

    Parameter (semua opsional):
        judul   : teks tebal            (default "Belum ada data")
        pesan   : penjelasan singkat     (default "Data akan tampil di sini setelah diisi melalui panel admin.")
        ikon    : inbox | orang | dokumen | kalender | cari   (default inbox)
        aksi    : ['Teks tombol', 'url']  — tombol opsional
        kolom   : angka; kalau diisi, dirender sebagai satu baris tabel <tr><td colspan="kolom">
        kecil   : true untuk versi ringkas (di dalam kartu/daftar)
--}}
@php
    $judul = $judul ?? 'Belum ada data';
    $pesan = $pesan ?? 'Data akan tampil di sini setelah diisi melalui panel admin.';
    $ikon = $ikon ?? 'inbox';
    $kecil = $kecil ?? false;
    $ikonSvg = [
        'inbox' => '<path d="M4 13h4l2 3h4l2-3h4"/><path d="M5.5 6h13L21 13v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5z"/>',
        'orang' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'dokumen' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
        'kalender' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'cari' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
    ][$ikon] ?? '';
@endphp
@if (isset($kolom))<tr class="kosong-baris"><td colspan="{{ $kolom }}">@endif
<div class="kosong @if ($kecil) kosong-kecil @endif" role="status">
    <span class="kosong-ikon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $ikonSvg !!}</svg></span>
    <strong>{{ $judul }}</strong>
    <span class="muted">{{ $pesan }}</span>
    @isset($aksi)<a class="btn btn-outline btn-sm" href="{{ $aksi[1] }}">{{ $aksi[0] }}</a>@endisset
</div>
@if (isset($kolom))</td></tr>@endif
