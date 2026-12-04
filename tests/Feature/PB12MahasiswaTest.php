<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\ContohDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** PB-12 · CRUD data mahasiswa  (+ PB-23 · alumni otomatis saat lulus) */
class PB12MahasiswaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private int $wali;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContohDataSeeder::class);
        $this->admin = User::forceCreate(['nama' => 'Admin', 'email' => 'a@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
        $this->wali = DB::table('dosen')->where('nidn', '0011028801')->value('id');
    }

    private function isian(array $ubah = []): array
    {
        return $ubah + ['nim' => 'IF99001', 'nama' => 'Mhs Uji', 'email' => 'mhs@students.del.ac.id',
            'angkatan' => 2024, 'status' => 'aktif', 'dosen_wali_id' => $this->wali];
    }

    public function test_tambah_ubah_hapus(): void
    {
        $this->actingAs($this->admin)->post('/admin/mahasiswa', $this->isian())->assertSessionHas('ok');
        $id = DB::table('mahasiswa')->where('nim', 'IF99001')->value('id');
        $this->assertNotNull($id);

        $this->actingAs($this->admin)->post('/admin/mahasiswa', $this->isian(['id' => $id, 'nama' => 'Nama Baru']))->assertSessionHas('ok');
        $this->assertSame('Nama Baru', DB::table('mahasiswa')->where('id', $id)->value('nama'));

        $this->actingAs($this->admin)->delete("/admin/mahasiswa/{$id}")->assertSessionHas('ok');
        $this->assertDatabaseMissing('mahasiswa', ['id' => $id]);
    }

    public function test_nim_unik_dan_field_wajib(): void
    {
        $this->actingAs($this->admin)->post('/admin/mahasiswa', $this->isian());
        $this->actingAs($this->admin)->post('/admin/mahasiswa', $this->isian(['email' => 'lain@t.test']))->assertSessionHasErrors('nim');
        $this->actingAs($this->admin)->post('/admin/mahasiswa', ['nim' => 'IF99002'])->assertSessionHasErrors(['nama', 'email', 'angkatan', 'dosen_wali_id']);
    }

    public function test_pencarian_dan_paginasi(): void
    {
        foreach (range(1, 23) as $i) {
            DB::table('mahasiswa')->insert(['nim' => 'IF88' . str_pad($i, 3, '0', STR_PAD_LEFT), 'nama' => "Cari {$i}",
                'email' => "c{$i}@t.test", 'angkatan' => 2023]);
        }
        $this->actingAs($this->admin)->get('/admin/mahasiswa?q=IF88')->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->component('Admin/Mahasiswa/Index')
            ->where('paginasi.total', 23)->where('paginasi.halaman', 1)->where('paginasi.terakhir', 2));
        $this->actingAs($this->admin)->get('/admin/mahasiswa?q=IF88&halaman=2')->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->has('mahasiswa', 3)
            ->where('mahasiswa', fn ($m) => collect($m)->contains('nama', 'Cari 9') && ! collect($m)->contains('nama', 'Cari 10')));
        $this->actingAs($this->admin)->get('/admin/mahasiswa?q=tidakada')->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->has('mahasiswa', 0)->where('filter.q', 'tidakada'));
    }

    public function test_hapus_ditolak_bila_sudah_alumni(): void
    {
        $this->actingAs($this->admin)->post('/admin/mahasiswa', $this->isian(['status' => 'lulus']));
        $id = DB::table('mahasiswa')->where('nim', 'IF99001')->value('id');
        $this->actingAs($this->admin)->delete("/admin/mahasiswa/{$id}")->assertSessionHasErrors('hapus');
        $this->assertDatabaseHas('mahasiswa', ['id' => $id]);
    }

    /* PB-23 */
    public function test_status_lulus_membuat_alumni_otomatis_tanpa_ganda(): void
    {
        $this->actingAs($this->admin)->post('/admin/mahasiswa', $this->isian());
        $id = DB::table('mahasiswa')->where('nim', 'IF99001')->value('id');

        $this->actingAs($this->admin)->post('/admin/mahasiswa', $this->isian(['id' => $id, 'status' => 'lulus']))
            ->assertSessionHas('ok', fn ($p) => str_contains($p, 'data alumni dibuat otomatis'));
        $this->assertDatabaseHas('alumni', ['nim' => 'IF99001', 'nama' => 'Mhs Uji', 'angkatan' => 2024, 'tahun_lulus' => (int) date('Y')]);

        $this->actingAs($this->admin)->post('/admin/mahasiswa', $this->isian(['id' => $id, 'status' => 'aktif']));
        $this->actingAs($this->admin)->post('/admin/mahasiswa', $this->isian(['id' => $id, 'status' => 'lulus']));
        $this->assertSame(1, DB::table('alumni')->where('nim', 'IF99001')->count());
    }
}
