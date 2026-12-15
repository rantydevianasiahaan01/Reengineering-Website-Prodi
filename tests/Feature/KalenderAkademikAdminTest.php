<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

class KalenderAkademikAdminTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $kode): User
    {
        return User::forceCreate([
            'nama' => ucfirst($kode),
            'email' => "{$kode}@t.test",
            'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', $kode)->value('id'),
            'aktif' => true,
        ]);
    }

    public function test_hanya_super_admin_dan_admin_prodi_yang_bisa_mengakses_kalender_admin(): void
    {
        $this->get('/admin/kalender')->assertRedirect('/login');
        $this->actingAs($this->akun('dosen'))->get('/admin/kalender')->assertForbidden();
        $this->actingAs($this->akun('editor'))->get('/admin/kalender')->assertForbidden();

        $this->actingAs($this->akun('admin'))
            ->get('/admin/kalender')
            ->assertOk()
            ->assertInertia(fn (Halaman $h) => $h->component('Admin/Kalender/Index'));
    }

    public function test_admin_dapat_menambah_mengubah_dan_menghapus_kalender_akademik(): void
    {
        $admin = $this->akun('admin');

        $this->actingAs($admin)->post('/admin/kalender', [
            'tahun_akademik' => '2026/2027',
            'periode' => 'ganjil',
            'judul' => 'Pengisian KRS Semester Ganjil',
            'kategori' => 'registrasi',
            'tanggal_mulai' => '2026-08-24',
            'tanggal_selesai' => '2026-08-28',
            'keterangan' => 'Dilakukan melalui CIS/SIAKAD.',
            'status' => 'draf',
        ])->assertRedirect();

        $id = DB::table('kalender_akademik')->where('judul', 'Pengisian KRS Semester Ganjil')->value('id');
        $this->assertNotNull($id);

        // Status 'draf' belum muncul di halaman publik /kalender
        $this->get('/kalender')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Publik/Kalender')
            ->has('acara', 0));

        // Ubah ke 'terbit' -> muncul di /kalender
        $this->actingAs($admin)->post('/admin/kalender', [
            'id' => $id,
            'tahun_akademik' => '2026/2027',
            'periode' => 'ganjil',
            'judul' => 'Pengisian KRS Semester Ganjil',
            'kategori' => 'registrasi',
            'tanggal_mulai' => '2026-08-24',
            'tanggal_selesai' => '2026-08-28',
            'keterangan' => 'Wajib bagi seluruh mahasiswa aktif.',
            'status' => 'terbit',
        ])->assertRedirect();

        $this->get('/kalender')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Publik/Kalender')
            ->where('tahunAkademik', '2026/2027')
            ->has('acara', 1)
            ->where('acara.0.judul', 'Pengisian KRS Semester Ganjil'));

        // Hapus
        $this->actingAs($admin)->delete("/admin/kalender/{$id}")->assertRedirect();
        $this->assertDatabaseMissing('kalender_akademik', ['id' => $id]);
    }

    public function test_validasi_format_tahun_akademik_dan_rentang_tanggal(): void
    {
        $admin = $this->akun('super_admin');

        $this->actingAs($admin)->post('/admin/kalender', [
            'tahun_akademik' => '2026',
            'periode' => 'ganjil',
            'judul' => 'UTS Ganjil',
            'kategori' => 'ujian',
            'tanggal_mulai' => '2026-10-20',
            'tanggal_selesai' => '2026-10-10',
            'status' => 'terbit',
        ])->assertSessionHasErrors(['tahun_akademik', 'tanggal_selesai']);
    }
}
