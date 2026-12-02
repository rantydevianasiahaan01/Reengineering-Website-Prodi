<?php

namespace App\Support;

/**
 * Optimasi foto saat diunggah (dipakai Berkas::simpan untuk semua berkas jenis "foto":
 * foto dosen, prestasi, galeri, poster kegiatan, logo lowongan).
 *
 * - Diperkecil agar muat di 1200 × 1600 piksel (foto yang lebih kecil tidak diperbesar).
 * - JPG dikompres kualitas 80 (progresif); PNG tetap PNG agar transparansi logo aman.
 * - Rotasi dari kamera HP (EXIF) diluruskan, sekaligus membuang metadata EXIF (lokasi GPS, dsb.).
 * - Bila ekstensi GD tidak aktif / gambar tidak bisa dibaca / hasilnya tidak lebih kecil -> file asli dipakai.
 */
class Gambar
{
    public const MAKS_LEBAR = 1200;
    public const MAKS_TINGGI = 1600;
    public const KUALITAS_JPG = 80;
    private const MAKS_PIKSEL = 40_000_000;   // tolak memproses gambar raksasa (hemat memori)

    /** @return string|null path file sementara hasil optimasi, atau null bila tidak perlu/tidak bisa */
    public static function optimasi(string $sumber, string $ekstensi): ?string
    {
        if (!extension_loaded('gd') || !in_array($ekstensi, ['jpg', 'png'], true)) {
            return null;
        }
        $info = @getimagesize($sumber);
        if (!$info || $info[0] * $info[1] > self::MAKS_PIKSEL) {
            return null;
        }
        [$w, $h] = $info;
        $img = $ekstensi === 'jpg' ? @imagecreatefromjpeg($sumber) : @imagecreatefrompng($sumber);
        if (!$img) {
            return null;
        }

        $diputar = false;
        if ($ekstensi === 'jpg' && function_exists('exif_read_data')) {
            $o = (int) (@exif_read_data($sumber)['Orientation'] ?? 1);
            $sudut = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
            if ($sudut) {
                $img = imagerotate($img, $sudut, 0);
                $diputar = true;
                if (abs($sudut) === 90) {
                    [$w, $h] = [$h, $w];
                }
            }
        }

        $skala = min(1, self::MAKS_LEBAR / $w, self::MAKS_TINGGI / $h);
        if ($skala < 1) {
            $nw = max(1, (int) round($w * $skala));
            $nh = max(1, (int) round($h * $skala));
            $baru = imagecreatetruecolor($nw, $nh);
            if ($ekstensi === 'png') {
                imagealphablending($baru, false);
                imagesavealpha($baru, true);
            }
            imagecopyresampled($baru, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $baru;
        } elseif ($ekstensi === 'png') {
            imagesavealpha($img, true);
        }

        $tmp = tempnam(sys_get_temp_dir(), 'img');
        if ($ekstensi === 'jpg') {
            imageinterlace($img, true);
            $ok = imagejpeg($img, $tmp, self::KUALITAS_JPG);
        } else {
            $ok = imagepng($img, $tmp, 9);
        }
        imagedestroy($img);

        // pakai hasil bila berhasil dan memang lebih kecil (atau rotasinya perlu diluruskan)
        if (!$ok || (!$diputar && $skala === 1 && filesize($tmp) >= filesize($sumber))) {
            @unlink($tmp);
            return null;
        }
        return $tmp;
    }
}
