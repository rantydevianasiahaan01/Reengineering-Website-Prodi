<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\ContohDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** PB-08 · Edit profil dosen mandiri (akun Budi Santoso terhubung ke data dosennya). */
class PB08ProfilSayaTest extends TestCase
{
    use RefreshDatabase;

    private function budi(): User
    {
        $this->seed(ContohDataSeeder::class);
        return User::where('email', 'budi.santoso@prodi.example.ac.id')->firstOrFail();
    }

    public function test_dosen_bisa_mengedit_profilnya_dan_tampil_publik(): void
    {
        $budi = $this->budi();
        $admin = User::forceCreate([
            'nama' => 'Admin', 'email' => 'admin.pb08@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => \App\Models\Role::where('kode', 'admin')->value('id'), 'aktif' => true,
        ]);
        $this->actingAs($budi)->get('/admin/profil-saya')->assertOk()->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->component('Admin/ProfilSaya')->has('dosen'));
        $this->actingAs($budi)->post('/admin/profil-saya', ['bidang_keahlian' => 'Arsitektur microservice', 'tampil_email' => '1'])
            ->assertRedirect(route('admin.profil_saya'))->assertSessionHas('ok');

        $id = DB::table('dosen')->where('user_id', $budi->id)->value('id');
        // Sebelum disetujui admin: masih menunggu verifikasi & data lama belum berubah di publik
        $pengajuanId = DB::table('pengajuan_perubahan_dosen')->where('dosen_id', $id)->where('status', 'menunggu')->value('id');
        $this->assertNotNull($pengajuanId);
        $this->assertNotSame('Arsitektur microservice', DB::table('dosen')->where('id', $id)->value('bidang_keahlian'));

        // Setelah disetujui Admin Prodi: diterapkan ke profil dosen & tampil publik
        $this->actingAs($admin)->post("/admin/dosen/pengajuan/{$pengajuanId}/verifikasi", ['keputusan' => 'disetujui'])
            ->assertRedirect(route('admin.dosen'))->assertSessionHas('ok');
        $this->assertSame('Arsitektur microservice', DB::table('dosen')->where('id', $id)->value('bidang_keahlian'));
        $this->get("/dosen/{$id}")->assertSee('Arsitektur microservice');
    }

    public function test_dosen_tidak_bisa_mengedit_dosen_lain(): void
    {
        $budi = $this->budi();
        $siti = DB::table('dosen')->where('nidn', '0022039002')->first();
        // form admin (bisa pilih id dosen) tertutup untuk peran dosen
        $this->actingAs($budi)->post('/admin/dosen', ['id' => $siti->id, 'nama' => 'Diubah'])->assertForbidden();
        // parameter id ke Profil Saya diabaikan: yang berubah hanya profil Budi
        $this->actingAs($budi)->post('/admin/profil-saya', ['id' => $siti->id, 'bidang_keahlian' => 'RPL', 'biografi' => 'X']);
        $this->assertNotSame('X', DB::table('dosen')->where('id', $siti->id)->value('biografi'));
    }

    public function test_validasi_dan_batas_foto(): void
    {
        Storage::fake('public');
        $budi = $this->budi();
        $this->actingAs($budi)->post('/admin/profil-saya', ['bidang_keahlian' => ''])->assertSessionHasErrors('bidang_keahlian');
        $this->actingAs($budi)->post('/admin/profil-saya', ['bidang_keahlian' => 'RPL', 'orcid' => 'salah'])->assertSessionHasErrors('orcid');
        $this->actingAs($budi)->post('/admin/profil-saya', ['bidang_keahlian' => 'RPL', 'foto' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('foto');
        $this->actingAs($budi)->post('/admin/profil-saya', ['bidang_keahlian' => 'RPL', 'foto' => UploadedFile::fake()->image('besar.jpg')->size(3000)])
            ->assertSessionHasErrors('foto');
        $this->actingAs($budi)->post('/admin/profil-saya', ['bidang_keahlian' => 'RPL', 'foto' => UploadedFile::fake()->image('foto.jpg', 300, 400)])
            ->assertSessionHasNoErrors();
    }

    public function test_peran_lain_tidak_punya_menu_profil_saya(): void
    {
        $this->seed(ContohDataSeeder::class);
        $andi = User::where('email', 'andi.pratama@prodi.example.ac.id')->first();   // editor
        $this->actingAs($andi)->get('/admin/profil-saya')->assertForbidden();
    }
}
