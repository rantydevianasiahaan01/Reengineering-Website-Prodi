<?php

namespace Tests\Unit;

use App\Support\Gambar;
use PHPUnit\Framework\TestCase;

/** Optimasi foto saat unggah: diperkecil ke maks. 1200×1600 px & dikompres. */
class GambarTest extends TestCase
{
    public function test_foto_besar_diperkecil_dan_lebih_ringan(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Ekstensi GD tidak aktif.');
        }
        $asli = tempnam(sys_get_temp_dir(), 'f') . '.jpg';
        $im = imagecreatetruecolor(4000, 3000);
        for ($i = 0; $i < 3000; $i++) {
            imagefilledellipse($im, rand(0, 4000), rand(0, 3000), 60, 60, imagecolorallocate($im, rand(0, 255), rand(0, 255), rand(0, 255)));
        }
        imagejpeg($im, $asli, 95);

        $hasil = Gambar::optimasi($asli, 'jpg');
        $this->assertNotNull($hasil);
        [$w, $h] = getimagesize($hasil);
        $this->assertSame([1200, 900], [$w, $h]);
        $this->assertLessThan(filesize($asli), filesize($hasil));
    }

    public function test_foto_kecil_tidak_diubah(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Ekstensi GD tidak aktif.');
        }
        $asli = tempnam(sys_get_temp_dir(), 'f') . '.png';
        imagepng(imagecreatetruecolor(300, 200), $asli);
        $this->assertNull(Gambar::optimasi($asli, 'png'));
    }
}
