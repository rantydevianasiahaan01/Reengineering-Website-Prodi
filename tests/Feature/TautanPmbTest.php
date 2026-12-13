<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/** Tautan portal SPMB IT Del pada tombol Daftar PMB (Header & halaman /pmb). */
class TautanPmbTest extends TestCase
{
    use RefreshDatabase;

    public function test_alamat_bawaan_spmb_valid_https(): void
    {
        $url = config('prodi.site.spmb_url');
        $this->assertSame('https://spmbdel.del.ac.id/', $url);
        $this->assertNotFalse(filter_var($url, FILTER_VALIDATE_URL));
    }

    public function test_alamat_spmb_dikirim_ke_halaman_publik(): void
    {
        config(['prodi.site.spmb_url' => 'https://spmb.example.org/']);
        foreach (['/', '/pmb', '/berita'] as $url) {
            $this->get($url)->assertOk()->assertInertia(
                fn (Halaman $h) => $h->where('site.spmb_url', 'https://spmb.example.org/')
            );
        }
    }

    public function test_tombol_daftar_pmb_di_header_dan_halaman_pmb_membuka_tab_baru(): void
    {
        $header = file_get_contents(resource_path('js/Components/Header.jsx'));
        $this->assertMatchesRegularExpression(
            '/<a className="btn" href=\{site\.spmb_url\} target="_blank" rel="noopener noreferrer"[^>]*>\s*Daftar PMB/',
            $header
        );

        $pmb = file_get_contents(resource_path('js/Pages/Publik/Pmb.jsx'));
        $this->assertStringContainsString('target="_blank" rel="noopener noreferrer"', $pmb);
        $this->assertMatchesRegularExpression('/<TautanDaftarPmb[^>]*spmbUrl=\{site\.spmb_url\}>Daftar sekarang<\/TautanDaftarPmb>/', $pmb);
        $this->assertSame(2, substr_count($pmb, 'Daftar jalur ini'));
    }
}
