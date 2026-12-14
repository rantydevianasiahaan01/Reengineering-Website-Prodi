<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Label & badge untuk nilai status dari database (dipakai view admin). */
class Label
{
    public const BADGE = [   // public: juga dikirim ke React (HandleInertiaRequests)
        // verifikasi (riset, prestasi, pengajuan)
        'menunggu' => ['Menunggu', 'badge-warn'],
        'disetujui' => ['Terverifikasi', 'badge-ok'],
        'ditolak' => ['Ditolak', 'badge-outline'],
        // konten / kegiatan / album / berita
        'draf' => ['Draf', 'badge-outline'],
        'review' => ['Menunggu review', 'badge-info'],
        'terbit' => ['Terbit', 'badge-ok'],
        'arsip' => ['Arsip', 'badge-dark'],
        // mahasiswa
        'aktif' => ['Aktif', 'badge-ok'],
        'cuti' => ['Cuti', 'badge-warn'],
        'nonaktif' => ['Non-aktif', 'badge-outline'],
        'lulus' => ['Lulus', 'badge-info'],
        'mengundurkan_diri' => ['Mengundurkan diri', 'badge-dark'],
        'do' => ['DO', 'badge-dark'],
        // tugas akhir
        'berjalan' => ['Berjalan', 'badge-info'],
        'tidak_lulus' => ['Tidak lulus', 'badge-outline'],
        // peserta kegiatan
        'terdaftar' => ['Terdaftar', 'badge-info'],
        'terverifikasi' => ['Terverifikasi', 'badge-ok'],
        'batal' => ['Batal', 'badge-outline'],
        // lowongan & tracer
        'tayang' => ['Tayang', 'badge-ok'],
        'selesai' => ['Selesai', 'badge-warn'],
        'diterbitkan' => ['Diterbitkan', 'badge-ok'],
        'belum_isi' => ['Belum isi tracer', 'badge-warn'],
        'sudah_isi' => ['Sudah isi tracer', 'badge-ok'],
        // pesan kontak
        'baru' => ['Baru', 'badge-warn'],
        'dibaca' => ['Dibaca', 'badge-info'],
        // kepegawaian dosen
        'tetap' => ['Aktif', 'badge-ok'],
        'tidak_tetap' => ['Tidak tetap', 'badge-info'],
        'luar_biasa' => ['Luar biasa', 'badge-info'],
        'tugas_belajar' => ['Tugas belajar', 'badge-warn'],
    ];

    /** <span class="badge ...">Label</span> — teks sudah di-escape. */
    public static function badge(?string $nilai): HtmlString
    {
        [$teks, $kelas] = self::BADGE[$nilai] ?? [self::teks($nilai), 'badge-outline'];
        return new HtmlString('<span class="badge ' . $kelas . '">' . e($teks) . '</span>');
    }

    /** snake_case -> "Kalimat biasa"; NULL/kosong -> "–". */
    public static function teks(?string $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return '–';
        }
        return ucfirst(str_replace('_', ' ', $nilai));
    }

    public static function rupiah(float|int|string|null $n): string
    {
        return $n === null || $n === '' ? '–' : number_format((float) $n, 0, ',', '.');
    }

    public static function angka(float|int|string|null $n, int $desimal = 0): string
    {
        return number_format((float) ($n ?? 0), $desimal, ',', '.');
    }

    public static function tanggal(?string $t, string $format = 'j M Y'): string
    {
        return $t ? \Illuminate\Support\Carbon::parse($t)->locale('id')->translatedFormat($format) : '–';
    }

    public static function namaDosen(object $d): string
    {
        return trim(($d->gelar_depan ?? '') . ' ' . $d->nama) . (($d->gelar_belakang ?? null) ? ', ' . $d->gelar_belakang : '');
    }

    public static function inisial(?string $nama): string
    {
        $kata = preg_split('/\s+/', trim((string) $nama)) ?: [];
        return mb_strtoupper(mb_substr($kata[0] ?? '', 0, 1) . mb_substr($kata[1] ?? '', 0, 1));
    }
}
