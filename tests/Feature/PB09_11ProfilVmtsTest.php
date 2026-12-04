<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\ContohDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** PB-09 Editor profil & VMTS · PB-10 Profil publik dinamis · PB-11 Riwayat versi */
class PB09_11ProfilVmtsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::forceCreate(['nama' => 'Admin', 'email' => 'a@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
    }

    private function isian(array $ubah = []): array
    {
        return array_replace_recursive([
            'aksi' => 'terbit', 'visi' => 'Menjadi prodi unggul 2030.', 'tujuan' => "Tujuan satu\nTujuan dua",
            'sejarah' => 'Prodi berdiri 2001.', 'misi' => ['Misi pertama', 'Misi kedua'],
            'sasaran' => ['sasaran' => ['Lulus tepat waktu'], 'indikator' => ['% lulus ≤ 4 th'], 'target' => ['70%']],
        ], $ubah);
    }

    public function test_terbitkan_membuat_versi_aktif_dan_tampil_publik(): void
    {
        $this->actingAs($this->admin())->post('/admin/profil', $this->isian())
            ->assertRedirect(route('admin.profil'))->assertSessionHas('ok');
        $this->assertDatabaseHas('vmts_versi', ['nomor_versi' => 1, 'is_aktif' => true]);
        $this->assertSame(2, DB::table('vmts_misi')->count());
        $this->get('/profil')->assertOk()->assertSee('Menjadi prodi unggul 2030.')->assertSee('Misi kedua')->assertSee('Lulus tepat waktu');
    }

    public function test_draf_tidak_mengubah_halaman_publik(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/profil', $this->isian());
        $this->actingAs($admin)->post('/admin/profil', $this->isian(['aksi' => 'draf', 'visi' => 'Visi draf rahasia']));
        $this->get('/profil')->assertSee('Menjadi prodi unggul 2030.')->assertDontSee('Visi draf rahasia');
        $this->actingAs($admin)->get('/admin/profil')->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->component('Admin/Profil')
            ->where('vmts.visi', 'Visi draf rahasia')
            ->where('vmts.nomor_versi', 2)
            ->where('vmts.is_aktif', false));
    }

    public function test_field_wajib_divalidasi(): void
    {
        $this->actingAs($this->admin())->post('/admin/profil', $this->isian(['visi' => '', 'misi' => ['', '']]))
            ->assertSessionHasErrors(['visi', 'misi']);
        $this->assertSame(0, DB::table('vmts_versi')->count());
    }

    public function test_struktur_dan_akreditasi_tersimpan(): void
    {
        $this->seed(ContohDataSeeder::class);
        $budi = DB::table('dosen')->where('nidn', '0011028801')->value('id');
        $this->actingAs($this->admin())->post('/admin/profil', $this->isian([
            'struktur' => ['Ketua Program Studi' => "dosen:{$budi}"],
            'akreditasi' => ['peringkat' => 'unggul', 'lembaga' => 'LAM INFOKOM', 'nomor_sk' => 'SK-1/2025',
                'berlaku_mulai' => '2025-01-01', 'berlaku_sampai' => '2030-01-01', 'pengingat_aktif' => '1'],
        ]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('struktur_organisasi', ['jabatan' => 'Ketua Program Studi', 'dosen_id' => $budi]);
        $this->assertDatabaseHas('akreditasi', ['nomor_sk' => 'SK-1/2025', 'aktif' => true]);
        $this->get('/profil')->assertSee('Unggul')->assertSee('Budi Santoso');
    }

    public function test_hanya_admin_yang_boleh_mengedit(): void
    {
        $editor = User::forceCreate(['nama' => 'E', 'email' => 'e@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'editor')->value('id'), 'aktif' => true]);
        $this->actingAs($editor)->post('/admin/profil', $this->isian())->assertForbidden();
    }

    public function test_riwayat_dan_pulihkan_versi_lama(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/profil', $this->isian(['visi' => 'Visi versi satu']));
        $this->actingAs($admin)->post('/admin/profil', $this->isian(['visi' => 'Visi versi dua']));
        $this->get('/profil')->assertSee('Visi versi dua');

        $v1 = DB::table('vmts_versi')->where('nomor_versi', 1)->value('id');
        $this->actingAs($admin)->get('/admin/profil')->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->where('riwayat', fn ($r) => collect($r)->contains(fn ($x) => $x['nomor_versi'] === 1 && ! $x['is_aktif'])));
        $this->actingAs($admin)->post("/admin/profil/versi/{$v1}/pulihkan")->assertSessionHas('ok');

        $this->assertTrue((bool) DB::table('vmts_versi')->where('id', $v1)->value('is_aktif'));
        $this->get('/profil')->assertSee('Visi versi satu')->assertDontSee('Visi versi dua');
    }
}
