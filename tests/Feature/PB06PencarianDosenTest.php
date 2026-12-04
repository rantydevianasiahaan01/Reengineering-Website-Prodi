<?php

namespace Tests\Feature;

use Database\Seeders\ContohDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/**
 * PB-06 · Pencarian & filter dosen (data contoh: Budi=RPL, Siti=KCD, Rina=tanpa KK).
 * Halaman kini React (Inertia): yang diuji adalah data (props) yang dikirim server ke komponen React.
 */
class PB06PencarianDosenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContohDataSeeder::class);
    }

    public function test_cari_berdasarkan_nama(): void
    {
        $this->get('/dosen?q=budi')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Publik/Dosen/Index')
            ->has('dosen', 1)
            ->where('dosen.0.nama_lengkap', fn ($n) => str_contains($n, 'Budi Santoso'))
            ->where('statistik.total', 3)
            ->where('filter.q', 'budi'));
    }

    public function test_cari_berdasarkan_nidn(): void
    {
        $this->get('/dosen?q=0022039002')->assertInertia(fn (Halaman $h) => $h
            ->has('dosen', 1)
            ->where('dosen.0.nama_lengkap', fn ($n) => str_contains($n, 'Siti Rahma')));
    }

    public function test_filter_kelompok_keahlian(): void
    {
        $this->get('/dosen?kk=rpl')->assertInertia(fn (Halaman $h) => $h
            ->where('dosen', fn ($d) => collect($d)->every(fn ($x) => $x['kk_nama'] !== null)
                && collect($d)->contains(fn ($x) => str_contains($x['nama_lengkap'], 'Budi Santoso'))
                && ! collect($d)->contains(fn ($x) => str_contains($x['nama_lengkap'], 'Siti Rahma'))));
    }

    public function test_tanpa_hasil_mengirim_daftar_kosong(): void
    {
        // React menampilkan "Dosen tidak ditemukan" bila dosen kosong & ada filter
        $this->get('/dosen?q=tidakadanamaini')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->has('dosen', 0)->where('statistik.total', 3)->where('filter.q', 'tidakadanamaini'));
    }

    public function test_statistik_tidak_ikut_terfilter(): void
    {
        $this->get('/dosen?q=budi')->assertInertia(fn (Halaman $h) => $h->has('dosen', 1)->where('statistik.total', 3));
    }
}
