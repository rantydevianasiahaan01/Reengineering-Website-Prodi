<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * PB-29 · Responsif & aksesibilitas — pemeriksaan otomatis yang bisa dijalankan di CI.
 * (Uji visual 375/768/1280 px dan kontras dilakukan dengan Playwright, lihat laporan PB-29.)
 */
class PB29AksesibilitasTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string,string> path => isi semua komponen React */
    private function berkasJsx(): array
    {
        $hasil = [];
        foreach (Finder::create()->files()->in(resource_path('js'))->name('*.jsx') as $f) {
            $hasil[$f->getRelativePathname()] = $f->getContents();
        }
        return $hasil;
    }

    public function test_halaman_memakai_viewport_responsif_dan_bahasa_indonesia(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<html lang="id">', false)
            ->assertSee('name="viewport" content="width=device-width, initial-scale=1"', false);
    }

    public function test_setiap_gambar_punya_atribut_alt(): void
    {
        $tanpaAlt = [];
        foreach ($this->berkasJsx() as $path => $isi) {
            preg_match_all('/<img\b[^>]*>/s', $isi, $m);
            foreach ($m[0] as $tag) {
                if (!preg_match('/\balt=/', $tag)) {
                    $tanpaAlt[] = "{$path}: {$tag}";
                }
            }
        }
        $this->assertSame([], $tanpaAlt, "Gambar tanpa alt:\n" . implode("\n", $tanpaAlt));
    }

    public function test_tautan_tab_baru_aman_dan_diumumkan(): void
    {
        $salah = [];
        foreach ($this->berkasJsx() as $path => $isi) {
            preg_match_all('/<a\b[^>]*target="_blank"[^>]*>.*?<\/a>/s', $isi, $m);
            foreach ($m[0] as $a) {
                if (!str_contains($a, 'rel="noopener') || !str_contains($a, 'tab baru')) {
                    $salah[] = "{$path}: " . substr($a, 0, 90);
                }
            }
        }
        $this->assertSame([], $salah, "Tautan tab baru tanpa rel=noopener / keterangan:\n" . implode("\n", $salah));
    }

    public function test_layout_punya_skip_link_dan_landmark_main(): void
    {
        foreach (['Layouts/LayoutPublik.jsx', 'Layouts/LayoutAdmin.jsx'] as $f) {
            $isi = file_get_contents(resource_path("js/{$f}"));
            $this->assertStringContainsString('className="skip-link" href="#konten"', $isi, $f);
            $this->assertMatchesRegularExpression('/<main[^>]*id="konten"/', $isi, $f);
        }
        $css = file_get_contents(public_path('assets/css/style.css'));
        $this->assertStringContainsString(':focus-visible', $css, 'Fokus keyboard harus terlihat');
    }
}
