<?php

namespace Tests\Feature;

use Database\Seeders\ContohDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PB-06 · Pencarian & filter dosen (data contoh: Budi=RPL, Siti=KCD, Rina=tanpa KK). */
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
        $this->get('/dosen?q=budi')->assertOk()->assertSee('Budi Santoso')->assertDontSee('Siti Rahma')
            ->assertSee('1 dari 3 dosen ditemukan');
    }

    public function test_cari_berdasarkan_nidn(): void
    {
        $this->get('/dosen?q=0022039002')->assertSee('Siti Rahma')->assertDontSee('Budi Santoso');
    }

    public function test_filter_kelompok_keahlian(): void
    {
        $this->get('/dosen?kk=rpl')->assertSee('Budi Santoso')->assertDontSee('Siti Rahma');
    }

    public function test_tanpa_hasil_menampilkan_pesan(): void
    {
        $this->get('/dosen?q=tidakadanamaini')->assertOk()->assertSee('Dosen tidak ditemukan');
    }

    public function test_statistik_tidak_ikut_terfilter(): void
    {
        $this->get('/dosen?q=budi')->assertSee('1 dari 3 dosen ditemukan');
    }
}
