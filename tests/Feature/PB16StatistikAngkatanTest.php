<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** PB-16 · Statistik mahasiswa per angkatan (publik, tanpa data pribadi, otomatis) */
class PB16StatistikAngkatanTest extends TestCase
{
    use RefreshDatabase;

    public function test_rekap_otomatis_tanpa_data_pribadi(): void
    {
        $this->get('/mahasiswa')->assertOk()->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->component('Publik/Mahasiswa')->has('perAngkatan', 0));

        foreach (range(1, 6) as $i) {
            DB::table('mahasiswa')->insert(['nim' => "IF2300{$i}", 'nama' => "Rahasia Nama {$i}", 'email' => "r{$i}@t.test",
                'hp' => '0812000000' . $i, 'angkatan' => 2023, 'status' => $i === 6 ? 'cuti' : 'aktif', 'ipk' => 3.5]);
        }
        $r = $this->get('/mahasiswa')->assertOk();
        $r->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->where('perAngkatan.0.angkatan', 2023)
            ->where('perAngkatan.0.rata_ipk', fn ($v) => (float) $v === 3.5));
        $r->assertDontSee('Rahasia Nama')->assertDontSee('IF23001')->assertDontSee('r1@t.test')->assertDontSee('08120000001');
    }

    public function test_ipk_kelompok_kecil_disembunyikan(): void
    {
        DB::table('mahasiswa')->insert(['nim' => 'IF24001', 'nama' => 'Satu', 'email' => 's@t.test', 'angkatan' => 2024, 'ipk' => 3.91]);
        $this->get('/mahasiswa')
            ->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
                ->where('perAngkatan.0.angkatan', 2024)
                ->where('perAngkatan.0.rata_ipk', null))
            ->assertDontSee('3.91')->assertDontSee('3,91');
    }
}
