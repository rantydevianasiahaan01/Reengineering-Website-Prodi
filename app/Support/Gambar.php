<?php

namespace App\Support;

/**
 * Optimasi foto saat diunggah.
 *
 * - Diperkecil agar muat di 1200 × 1600 piksel.
 * - JPG dikompres kualitas 80.
 * - PNG tetap PNG agar transparansi aman.
 * - Rotasi foto berdasarkan metadata EXIF.
 * - File asli digunakan jika optimasi tidak memungkinkan.
 */
class Gambar
{
    public const MAKS_LEBAR = 1200;
    public const MAKS_TINGGI = 1600;
    public const KUALITAS_JPG = 80;

    private const MAKS_PIKSEL = 40_000_000;

    public static function optimasi(string $sumber, string $ekstensi): ?string
    {
        if (
            !extension_loaded('gd') ||
            !in_array($ekstensi, ['jpg', 'png'], true)
        ) {
            return null;
        }

        $info = @getimagesize($sumber);

        if (!$info || $info[0] * $info[1] > self::MAKS_PIKSEL) {
            return null;
        }

        [$w, $h] = $info;

        $img = $ekstensi === 'jpg'
            ? @imagecreatefromjpeg($sumber)
            : @imagecreatefrompng($sumber);

        if (!$img) {
            return null;
        }

        // Memperbaiki orientasi foto berdasarkan metadata EXIF.
        $diputar = false;

        if ($ekstensi === 'jpg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($sumber, 'IFD0', true);

            $o = (int) (
                $exif['IFD0']['Orientation']
                ?? $exif['Orientation']
                ?? 1
            );

            $sudut = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;

            if ($sudut !== 0) {
                $hasilRotasi = @imagerotate($img, $sudut, 0);

                if ($hasilRotasi !== false) {
                    imagedestroy($img);
                    $img = $hasilRotasi;
                    $diputar = true;

                    if (abs($sudut) === 90) {
                        [$w, $h] = [$h, $w];
                    }
                }
            }
        }

        // Menghitung ukuran gambar agar tidak melebihi batas.
        $skala = min(
            1,
            self::MAKS_LEBAR / $w,
            self::MAKS_TINGGI / $h
        );

        if ($skala < 1) {
            $nw = max(1, (int) round($w * $skala));
            $nh = max(1, (int) round($h * $skala));

            $baru = imagecreatetruecolor($nw, $nh);

            if ($ekstensi === 'png') {
                imagealphablending($baru, false);
                imagesavealpha($baru, true);
            }

            imagecopyresampled(
                $baru,
                $img,
                0,
                0,
                0,
                0,
                $nw,
                $nh,
                $w,
                $h
            );

            imagedestroy($img);
            $img = $baru;

        } elseif ($ekstensi === 'png') {
            imagesavealpha($img, true);
        }

        // Menyimpan hasil optimasi ke file sementara.
        $tmp = tempnam(sys_get_temp_dir(), 'img');

        if ($ekstensi === 'jpg') {
            imageinterlace($img, true);
            $ok = imagejpeg($img, $tmp, self::KUALITAS_JPG);
        } else {
            $ok = imagepng($img, $tmp, 9);
        }

        imagedestroy($img);

        // Menggunakan hasil jika berhasil dan lebih kecil.
        if (
            !$ok ||
            (!$diputar && $skala === 1 && filesize($tmp) >= filesize($sumber))
        ) {
            @unlink($tmp);
            return null;
        }

        return $tmp;
    }
}