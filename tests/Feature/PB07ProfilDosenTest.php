<?php

namespace Tests\Feature;

use Database\Seeders\ContohDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/** PB-07 · Profil detail dosen (halaman React; yang diuji data/props dari server). */
class PB07ProfilDosenTest extends TestCase
{
    use RefreshDatabase;

    public function test_kartu_dosen_menuju_profil_dan_data_enam_tab(): void
    {
        $this->seed(ContohDataSeeder::class);
        $id = DB::table('dosen')->where('nidn', '0011028801')->value('id');

        $this->get('/dosen')->assertInertia(fn (Halaman $h) => $h
            ->where('dosen', fn ($d) => collect($d)->contains('url', route('public.dosen_profil', $id))));
        $this->get("/dosen/{$id}")->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Publik/Dosen/Profil')
            ->where('dosen.nama', 'Budi Santoso')
            // data keenam tab: biodata & pendidikan, pengajaran, penelitian, publikasi, pengabdian, HKI
            ->has('dosen.pendidikan')->has('dosen.pengampu')->has('dosen.penelitian')
            ->has('dosen.publikasi')->has('dosen.pkm')->has('dosen.hki'));
    }

    public function test_tab_tanpa_data_dikirim_kosong(): void
    {
        $this->seed(ContohDataSeeder::class);
        $id = DB::table('dosen')->where('nidn', '0033049103')->value('id');   // Rina: belum ada rekam jejak
        $this->get("/dosen/{$id}")->assertInertia(fn (Halaman $h) => $h
            ->has('dosen.penelitian', 0)->has('dosen.publikasi', 0));
    }

    public function test_tautan_sinta_hanya_bila_ada(): void
    {
        $this->seed(ContohDataSeeder::class);
        $budi = DB::table('dosen')->where('nidn', '0011028801')->first();
        $rina = DB::table('dosen')->where('nidn', '0033049103')->first();
        if ($budi->sinta_id) {
            $this->get("/dosen/{$budi->id}")->assertInertia(fn (Halaman $h) => $h
                ->where('tautan', fn ($t) => collect($t)->contains(fn ($x) => $x[1] === 'https://sinta.kemdiktisaintek.go.id/authors/profile/' . $budi->sinta_id)));
        }
        $this->assertNull($rina->sinta_id);
        $this->get("/dosen/{$rina->id}")->assertInertia(fn (Halaman $h) => $h
            ->where('tautan', fn ($t) => ! collect($t)->contains(fn ($x) => $x[0] === 'SINTA')));
    }

    public function test_dosen_disembunyikan_404(): void
    {
        $this->seed(ContohDataSeeder::class);
        $id = DB::table('dosen')->where('nidn', '0033049103')->value('id');
        DB::table('dosen')->where('id', $id)->update(['tampil_publik' => false]);
        $this->get("/dosen/{$id}")->assertNotFound();
    }

    public function test_email_tidak_dikirim_bila_disembunyikan(): void
    {
        $this->seed(ContohDataSeeder::class);
        $d = DB::table('dosen')->where('nidn', '0011028801')->first();
        DB::table('dosen')->where('id', $d->id)->update(['tampil_email' => false]);
        $this->get("/dosen/{$d->id}")->assertDontSee($d->email);   // tidak ada di HTML maupun data React
    }
}
