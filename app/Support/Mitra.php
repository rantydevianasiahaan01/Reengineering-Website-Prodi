<?php

namespace App\Support;

use App\Http\Controllers\Admin\KontenController;
use Illuminate\Support\Facades\DB;

/** Data mitra untuk situs publik (hanya yang ditandai tampil). */
class Mitra
{
    /** @return array<int, array{kategori:string, judul:string, mitra:array}> dikelompokkan per kategori, urutan tetap. */
    public static function perKategori(): array
    {
        $baris = collect(DB::select(
            'SELECT m.id, m.kategori, m.nama, m.bentuk_kerja_sama, m.tautan, m.logo_statis, g.path_penyimpanan AS logo_path
               FROM mitra m LEFT JOIN berkas g ON g.id = m.logo_berkas_id
              WHERE m.tampil
              ORDER BY m.urutan, m.nama'))
            ->map(fn ($m) => [
                'id' => $m->id, 'kategori' => $m->kategori, 'nama' => $m->nama,
                'bentuk_kerja_sama' => $m->bentuk_kerja_sama, 'tautan' => $m->tautan,
                'logo_url' => self::urlLogo($m->logo_path, $m->logo_statis),
            ])
            ->groupBy('kategori');

        $hasil = [];
        foreach (KontenController::KATEGORI_MITRA as $kunci => $judul) {
            if ($baris->has($kunci)) {
                $hasil[] = ['kategori' => $kunci, 'judul' => $judul, 'mitra' => $baris[$kunci]->values()->all()];
            }
        }
        return $hasil;
    }

    /** Logo unggahan admin didahulukan; bila tidak ada, pakai logo bawaan di public/assets/img/mitra. */
    public static function urlLogo(?string $pathUnggahan, ?string $logoStatis): ?string
    {
        return Berkas::urlFoto($pathUnggahan)
            ?? ($logoStatis && is_file(public_path(ltrim($logoStatis, '/'))) ? asset(ltrim($logoStatis, '/')) : null);
    }

    /** Ringkas untuk panel Beranda: maksimal $batas mitra, bergiliran antar kategori. */
    public static function ringkas(int $batas = 6): array
    {
        $kelompok = array_map(fn ($k) => $k['mitra'], self::perKategori());
        $hasil = [];
        for ($i = 0; count($hasil) < $batas; $i++) {
            $ada = false;
            foreach ($kelompok as $daftar) {
                if (isset($daftar[$i]) && count($hasil) < $batas) {
                    $hasil[] = array_intersect_key($daftar[$i], array_flip(['id', 'nama', 'logo_url']));
                    $ada = true;
                }
            }
            if (!$ada) {
                break;
            }
        }
        return $hasil;
    }
}
