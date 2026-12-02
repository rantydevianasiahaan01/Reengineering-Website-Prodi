<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Helper tampilan untuk halaman publik (dipakai di Blade: \App\Support\Fmt::tanggal($x)).
 * Aman dipanggil dengan nilai null.
 */
class Fmt
{
    /** Tanggal dalam bahasa Indonesia, mis. "1 Desember 2026". */
    public static function tanggal($nilai, string $format = 'j F Y'): string
    {
        if (blank($nilai)) {
            return '–';
        }

        return Carbon::parse($nilai)->locale('id')->translatedFormat($format);
    }

    /** Tahun saja dari tanggal, mis. "2026". */
    public static function tahun($nilai): string
    {
        return blank($nilai) ? '–' : Carbon::parse($nilai)->format('Y');
    }

    /** Nama dosen lengkap dengan gelar, mis. "Dr. Nama, S.Kom., M.Eng.". */
    public static function namaDosen($dosen): string
    {
        if (!$dosen) {
            return '–';
        }
        $nama = trim(($dosen->gelar_depan ? $dosen->gelar_depan.' ' : '').$dosen->nama);

        return $dosen->gelar_belakang ? $nama.', '.$dosen->gelar_belakang : $nama;
    }

    /** Inisial 2 huruf untuk avatar, mis. "RS". */
    public static function inisial(?string $nama): string
    {
        $kata = preg_split('/\s+/', trim((string) $nama)) ?: [];

        return strtoupper(mb_substr($kata[0] ?? '', 0, 1).mb_substr($kata[1] ?? '', 0, 1)) ?: '–';
    }

    /** Rupiah ringkas, mis. 150000000 -> "Rp 150 jt". */
    public static function rupiah($angka): string
    {
        if (blank($angka)) {
            return '–';
        }
        $angka = (int) $angka;
        if ($angka >= 1_000_000_000) {
            return 'Rp '.rtrim(rtrim(number_format($angka / 1_000_000_000, 1, ',', '.'), '0'), ',').' M';
        }
        if ($angka >= 1_000_000) {
            return 'Rp '.number_format($angka / 1_000_000, 0, ',', '.').' jt';
        }

        return 'Rp '.number_format($angka, 0, ',', '.');
    }

    /** Teks multi-baris menjadi daftar baris yang tidak kosong. */
    public static function baris(?string $teks): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $teks)), 'strlen'));
    }
}
