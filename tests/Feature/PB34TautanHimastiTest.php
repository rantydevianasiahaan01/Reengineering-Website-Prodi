<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/** PB-34 · Tautan HIMASTI di header & footer, terbuka di tab baru, alamat dari konfigurasi. */
class PB34TautanHimastiTest extends TestCase
{
    use RefreshDatabase;

    public function test_alamat_himasti_dikirim_ke_semua_halaman_publik(): void
    {
        config(['prodi.site.himasti_url' => 'https://himasti.example.org']);
        foreach (['/', '/dosen', '/berita'] as $url) {
            $this->get($url)->assertOk()->assertInertia(fn (Halaman $h) => $h->where('site.himasti_url', 'https://himasti.example.org'));
        }
    }

    public function test_alamat_bawaan_valid_https(): void
    {
        $url = config('prodi.site.himasti_url');
        $this->assertNotEmpty($url);
        $this->assertStringStartsWith('https://', $url);
        $this->assertNotFalse(filter_var($url, FILTER_VALIDATE_URL));
    }

    public function test_tautan_di_footer_dan_header_membuka_tab_baru(): void
    {
        foreach (['Footer', 'Header'] as $komponen) {
            $isi = file_get_contents(resource_path("js/Components/{$komponen}.jsx"));
            $this->assertMatchesRegularExpression('/<a href=\{site\.himasti_url\} target="_blank" rel="noopener noreferrer">[^<]*HIMASTI/', $isi, $komponen);
        }
    }
}
