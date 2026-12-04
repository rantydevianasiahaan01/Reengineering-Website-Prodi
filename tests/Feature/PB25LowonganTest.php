<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** PB-25 · Lowongan kerja & auto-arsip */
class PB25LowonganTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::forceCreate(['nama' => 'Admin', 'email' => 'a@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
    }

    private function simpan(array $ubah = [])
    {
        return $this->actingAs($this->admin)->post('/admin/lowongan', $ubah + ['posisi' => 'Backend Developer', 'perusahaan' => 'PT Toba Digital',
            'jenis' => 'penuh_waktu', 'tanggal_tutup' => now()->addWeek()->toDateString(), 'tautan_lamaran' => 'https://karir.example.com', 'sumber' => 'admin']);
    }

    public function test_tambah_ubah_hapus(): void
    {
        $this->simpan()->assertSessionHas('ok');
        $id = DB::table('lowongan')->value('id');
        $this->simpan(['id' => $id, 'posisi' => 'Senior Backend'])->assertSessionHas('ok');
        $this->assertDatabaseHas('lowongan', ['id' => $id, 'posisi' => 'Senior Backend', 'status' => 'tayang']);
        $this->simpan(['posisi' => '', 'tautan_lamaran' => 'bukan-url', 'tanggal_tutup' => now()->subDay()->toDateString()])
            ->assertSessionHasErrors(['posisi', 'tautan_lamaran', 'tanggal_tutup']);
        $this->actingAs($this->admin)->delete("/admin/lowongan/{$id}")->assertSessionHas('ok');
        $this->assertSame(0, DB::table('lowongan')->count());
    }

    public function test_lewat_tanggal_tutup_otomatis_arsip_dan_tidak_tampil_publik(): void
    {
        $this->simpan();
        $this->simpan(['posisi' => 'Data Analyst Magang', 'jenis' => 'magang']);
        DB::table('lowongan')->where('posisi', 'Backend Developer')->update(['tanggal_tutup' => now()->subDay()]);

        $this->get('/alumni')->assertSee('Data Analyst Magang')->assertDontSee('Backend Developer');   // view publik menyaring tanggal
        $this->artisan('lowongan:arsipkan')->expectsOutput('1 lowongan diarsipkan.')->assertSuccessful();
        $this->assertDatabaseHas('lowongan', ['posisi' => 'Backend Developer', 'status' => 'arsip']);

        // admin tetap melihat yang diarsipkan
        $this->actingAs($this->admin)->get('/admin/alumni?tab=loker&loker_status=arsip')->assertSee('Backend Developer')->assertDontSee('Data Analyst Magang');
    }

    public function test_perpanjang_tanggal_tutup_tayang_lagi(): void
    {
        $this->simpan();
        $id = DB::table('lowongan')->value('id');
        DB::table('lowongan')->where('id', $id)->update(['status' => 'arsip', 'tanggal_tutup' => now()->subDay()]);
        $this->simpan(['id' => $id, 'tanggal_tutup' => now()->addMonth()->toDateString()]);
        $this->assertDatabaseHas('lowongan', ['id' => $id, 'status' => 'tayang']);
    }
}
