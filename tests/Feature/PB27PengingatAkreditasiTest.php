<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/** PB-27 · Pengingat akreditasi di dashboard admin (6 bulan sebelum berakhir, tetap tampil sampai diperbarui). */
class PB27PengingatAkreditasiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::forceCreate(['nama' => 'Admin', 'email' => 'a@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
    }

    private function akreditasi(string $sk, string $sampai, bool $aktif = true): void
    {
        DB::table('akreditasi')->insert(['peringkat' => 'baik_sekali', 'lembaga' => 'LAM INFOKOM', 'nomor_sk' => $sk,
            'berlaku_mulai' => now()->subYears(5)->toDateString(), 'berlaku_sampai' => $sampai, 'aktif' => $aktif]);
    }

    public function test_tanggal_berakhir_tersimpan(): void
    {
        // Penyimpanan lewat form Profil sudah diuji di PB09_11ProfilVmtsTest; di sini cek kolomnya.
        $this->akreditasi('SK-9/2026', '2031-01-01');
        $this->assertDatabaseHas('akreditasi', ['nomor_sk' => 'SK-9/2026', 'berlaku_sampai' => '2031-01-01']);
    }

    public function test_belum_6_bulan_tidak_ada_pengingat(): void
    {
        $this->akreditasi('SK-JAUH', now()->addMonths(7)->toDateString());
        $this->actingAs($this->admin())->get('/admin')->assertInertia(fn (Halaman $h) => $h->has('pengingatAkreditasi', 0));
    }

    public function test_6_bulan_sebelum_berakhir_pengingat_muncul(): void
    {
        $this->akreditasi('SK-DEKAT', now()->addMonths(5)->toDateString());
        $this->actingAs($this->admin())->get('/admin')->assertInertia(fn (Halaman $h) => $h
            ->component('Admin/Dashboard')
            ->has('pengingatAkreditasi', 1)
            ->where('pengingatAkreditasi.0.nomor_sk', 'SK-DEKAT')
            ->where('pengingatAkreditasi.0.sisa_hari', fn ($n) => $n > 0 && $n <= 184));
    }

    public function test_tetap_tampil_setelah_lewat_sampai_diperbarui(): void
    {
        $this->akreditasi('SK-LAMA', now()->subDays(10)->toDateString());
        $this->actingAs($this->admin())->get('/admin')->assertInertia(fn (Halaman $h) => $h
            ->where('pengingatAkreditasi.0.sisa_hari', -10));

        // data akreditasi diperbarui (SK baru aktif) -> pengingat hilang
        DB::table('akreditasi')->update(['aktif' => false]);
        $this->akreditasi('SK-BARU', now()->addYears(5)->toDateString());
        $this->actingAs($this->admin())->get('/admin')->assertInertia(fn (Halaman $h) => $h->has('pengingatAkreditasi', 0));
    }

    public function test_bukan_admin_tidak_menerima_pengingat(): void
    {
        $this->akreditasi('SK-DEKAT', now()->addMonth()->toDateString());
        $dosen = User::forceCreate(['nama' => 'D', 'email' => 'd@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'dosen')->value('id'), 'aktif' => true]);
        $this->actingAs($dosen)->get('/admin')->assertInertia(fn (Halaman $h) => $h->missing('pengingatAkreditasi'));
    }
}
