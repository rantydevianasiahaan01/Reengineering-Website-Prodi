<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/** Pengaturan bahasa Indonesia (id) dan Inggris (en) via /bahasa/{locale}. */
class PengaturanBahasaTest extends TestCase
{
    use RefreshDatabase;

    public function test_bawaan_bahasa_indonesia(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('locale', 'id')
            ->where('menu.publik.0.label', 'Beranda'));
    }

    public function test_ganti_ke_bahasa_inggris_dan_kembali_ke_indonesia(): void
    {
        $this->post('/bahasa/en')->assertRedirect()->assertCookie('locale', 'en');
        $this->get('/')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('locale', 'en')
            ->where('menu.publik.0.label', 'Home'));

        $this->post('/bahasa/id')->assertRedirect()->assertCookie('locale', 'id');
        $this->get('/')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('locale', 'id')
            ->where('menu.publik.0.label', 'Beranda'));
    }

    public function test_bahasa_tidak_valid_ditolak_404(): void
    {
        $this->post('/bahasa/fr')->assertNotFound();
    }
}
