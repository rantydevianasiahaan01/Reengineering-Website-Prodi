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

    public function test_karya_mahasiswa_menampilkan_tautan_repo(): void
    {
        $userId = (int) DB::table('users')->value('id');
        DB::table('karya_mahasiswa')->insert([
            'judul' => 'Sistem Deteksi Aksara Batak',
            'jenis' => 'aplikasi',
            'ringkasan' => 'Aplikasi pengenalan aksara Batak berbasis web.',
            'tahun' => 2026,
            'tautan' => 'https://demo.example.com',
            'tautan_repo' => 'https://github.com/itdel/proyek',
            'status' => 'terbit',
            'dibuat_oleh' => $userId,
        ]);

        $this->get('/mahasiswa')
            ->assertOk()
            ->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
                ->component('Publik/Mahasiswa')
                ->where('karya.0.tautan_demo', 'https://demo.example.com')
                ->where('karya.0.tautan_repo', 'https://github.com/itdel/proyek')
            );
    }
}
