<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/** TC-M13-06 · Filter publikasi berdasarkan jenis (Jurnal, Prosiding, Majalah, Lainnya) di halaman /riset. */
class RisetPublikasiFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_filter_publikasi_berdasarkan_jenis_jurnal(): void
    {
        $dosenId = DB::table('dosen')->insertGetId([
            'nidn' => '0101010101',
            'nama' => 'Dosen Uji',
            'email' => 'dosen-riset@t.test',
            'aktif' => true,
            'tampil_publik' => true,
        ]);

        DB::table('publikasi')->insert([
            [
                'dosen_id' => $dosenId,
                'judul' => 'Artikel Jurnal Uji',
                'jenis' => 'jurnal',
                'nama_media' => 'Jurnal Informatika',
                'tahun' => 2026,
                'status' => 'disetujui',
            ],
            [
                'dosen_id' => $dosenId,
                'judul' => 'Makalah Prosiding Uji',
                'jenis' => 'prosiding',
                'nama_media' => 'Proceedings IEEE',
                'tahun' => 2026,
                'status' => 'disetujui',
            ],
        ]);

        $this->get('/riset')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Publik/Riset')
            ->has('publikasi', 2));

        $this->get('/riset?jenis=jurnal')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Publik/Riset')
            ->where('filter.jenis', 'jurnal')
            ->has('publikasi', 1)
            ->where('publikasi.0.judul', 'Artikel Jurnal Uji')
            ->where('publikasi.0.jenis', 'jurnal'));
    }
}
