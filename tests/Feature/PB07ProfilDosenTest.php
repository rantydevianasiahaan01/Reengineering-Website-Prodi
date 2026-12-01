<?php

namespace Tests\Feature;

use Database\Seeders\ContohDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** PB-07 · Profil detail dosen */
class PB07ProfilDosenTest extends TestCase
{
    use RefreshDatabase;

    public function test_kartu_dosen_menuju_profil_dan_enam_tab(): void
    {
        $this->seed(ContohDataSeeder::class);
        $id = DB::table('dosen')->where('nidn', '0011028801')->value('id');

        $this->get('/dosen')->assertSee(route('public.dosen_profil', $id), false);
        $this->get("/dosen/{$id}")->assertOk()->assertSee('Budi Santoso')
            ->assertSee('Biodata &amp; Pendidikan', false)->assertSee('Pengajaran')->assertSee('Penelitian')
            ->assertSee('Publikasi')->assertSee('Pengabdian')->assertSee('HKI &amp; Penghargaan', false);
    }

    public function test_tab_tanpa_data_menampilkan_keterangan(): void
    {
        $this->seed(ContohDataSeeder::class);
        $id = DB::table('dosen')->where('nidn', '0033049103')->value('id');   // Rina: belum ada rekam jejak
        $this->get("/dosen/{$id}")->assertSee('Belum ada data penelitian')->assertSee('Belum ada data publikasi');
    }

    public function test_tautan_sinta_hanya_bila_ada(): void
    {
        $this->seed(ContohDataSeeder::class);
        $budi = DB::table('dosen')->where('nidn', '0011028801')->first();
        $rina = DB::table('dosen')->where('nidn', '0033049103')->first();
        if ($budi->sinta_id) {
            $this->get("/dosen/{$budi->id}")->assertSee('sinta.kemdiktisaintek.go.id/authors/profile/' . $budi->sinta_id, false);
        }
        $this->assertNull($rina->sinta_id);
        $this->get("/dosen/{$rina->id}")->assertDontSee('sinta.kemdiktisaintek.go.id', false);
    }

    public function test_dosen_disembunyikan_404(): void
    {
        $this->seed(ContohDataSeeder::class);
        $id = DB::table('dosen')->where('nidn', '0033049103')->value('id');
        DB::table('dosen')->where('id', $id)->update(['tampil_publik' => false]);
        $this->get("/dosen/{$id}")->assertNotFound();
    }
}
