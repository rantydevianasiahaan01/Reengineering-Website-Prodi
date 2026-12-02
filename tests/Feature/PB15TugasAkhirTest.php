<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\ContohDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** PB-15 · Tugas akhir */
class PB15TugasAkhirTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private int $d1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContohDataSeeder::class);
        $this->admin = User::forceCreate(['nama' => 'Admin', 'email' => 'a@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
        $this->d1 = DB::table('dosen')->value('id');
        DB::table('mahasiswa')->insert([
            ['nim' => 'IF21001', 'nama' => 'Angkatan Lama', 'email' => 'l@t.test', 'angkatan' => 2021],
            ['nim' => 'IF22001', 'nama' => 'Angkatan Baru', 'email' => 'b@t.test', 'angkatan' => 2022],
        ]);
    }

    private function simpan(array $ubah = [])
    {
        return $this->actingAs($this->admin)->post('/admin/tugas-akhir', $ubah + ['nim' => 'IF21001', 'judul' => 'Sistem Rekomendasi',
            'pembimbing1_id' => $this->d1, 'tahap' => 'proposal', 'status' => 'berjalan', 'tanggal_sidang' => '2026-12-20 09:00']);
    }

    public function test_kelola_dan_perbarui_progres(): void
    {
        $this->simpan()->assertSessionHas('ok');
        $id = DB::table('tugas_akhir')->value('id');
        $this->simpan(['id' => $id, 'tahap' => 'selesai', 'status' => 'lulus', 'nilai' => 88])->assertSessionHas('ok');
        $this->assertDatabaseHas('tugas_akhir', ['id' => $id, 'tahap' => 'selesai', 'status' => 'lulus']);
        $this->actingAs($this->admin)->delete("/admin/tugas-akhir/{$id}")->assertSessionHas('ok');
        $this->assertSame(0, DB::table('tugas_akhir')->count());
    }

    public function test_validasi(): void
    {
        $this->simpan(['nim' => 'TIDAKADA'])->assertSessionHasErrors('nim');
        $this->simpan(['pembimbing2_id' => $this->d1])->assertSessionHasErrors('pembimbing2_id');
        $this->simpan();
        $this->simpan(['judul' => 'Judul kedua'])->assertSessionHasErrors('nim');   // satu mahasiswa satu TA
    }

    public function test_cari_dan_filter_angkatan_status(): void
    {
        $this->simpan();
        $this->simpan(['nim' => 'IF22001', 'judul' => 'Deteksi Hoaks', 'status' => 'lulus']);
        $this->actingAs($this->admin)->get('/admin/mahasiswa?tab=ta&ta_angkatan=2022')->assertSee('Deteksi Hoaks')->assertDontSee('Sistem Rekomendasi');
        $this->actingAs($this->admin)->get('/admin/mahasiswa?tab=ta&ta_status=berjalan')->assertSee('Sistem Rekomendasi')->assertDontSee('Deteksi Hoaks');
        $this->actingAs($this->admin)->get('/admin/mahasiswa?tab=ta&ta_q=hoaks')->assertSee('Deteksi Hoaks')->assertDontSee('Sistem Rekomendasi');
    }
}
