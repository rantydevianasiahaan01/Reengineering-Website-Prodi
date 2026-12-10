<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/** UC-01 · Dokumen Mutu (SPMI): kelola oleh admin/super_admin, tampil publik hanya terbit & is_publik = true. */
class DokumenMutuTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $kode): User
    {
        return User::forceCreate([
            'nama' => ucfirst($kode),
            'email' => "{$kode}-mutu@t.test",
            'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', $kode)->value('id'),
            'aktif' => true,
        ]);
    }

    public function test_hak_akses_admin_dokumen_mutu(): void
    {
        $this->get('/admin/dokumen-mutu')->assertRedirect(route('login', ['next' => '/admin/dokumen-mutu']));
        $this->actingAs($this->akun('dosen'))->get('/admin/dokumen-mutu')->assertForbidden();
        $this->actingAs($this->akun('editor'))->get('/admin/dokumen-mutu')->assertForbidden();
        $this->actingAs($this->akun('admin'))->get('/admin/dokumen-mutu')->assertOk()
            ->assertInertia(fn (Halaman $h) => $h->component('Admin/DokumenMutu/Index'));
    }

    public function test_admin_unggah_ubah_hapus_dan_hanya_terbit_publik_yang_tampil(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $admin = $this->akun('admin');

        // 1. Terbit & publik -> tampil di publik
        $this->actingAs($admin)->post('/admin/dokumen-mutu', [
            'nomor_dokumen' => 'SPMI-IF/SOP/01',
            'judul' => 'SOP Tugas Akhir',
            'kategori' => 'sop',
            'versi' => '1.0',
            'tanggal_berlaku' => '2026-12-01',
            'is_publik' => 1,
            'status' => 'terbit',
            'berkas' => UploadedFile::fake()->create('sop-ta.pdf', 200, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        // 2. Terbit tapi internal (is_publik = 0) -> tidak tampil di publik
        $this->actingAs($admin)->post('/admin/dokumen-mutu', [
            'nomor_dokumen' => 'SPMI-IF/MAN/02',
            'judul' => 'Manual Internal',
            'kategori' => 'manual',
            'versi' => '1.0',
            'tanggal_berlaku' => '2026-12-02',
            'is_publik' => 0,
            'status' => 'terbit',
            'berkas' => UploadedFile::fake()->create('manual.pdf', 200, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        // 3. Draf & publik -> tidak tampil di publik
        $this->actingAs($admin)->post('/admin/dokumen-mutu', [
            'nomor_dokumen' => 'SPMI-IF/STD/03',
            'judul' => 'Standar Draf',
            'kategori' => 'standar',
            'versi' => '1.0',
            'tanggal_berlaku' => '2026-12-03',
            'is_publik' => 1,
            'status' => 'draf',
            'berkas' => UploadedFile::fake()->create('standar.pdf', 200, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        // Nomor dokumen duplikat ditolak
        $this->actingAs($admin)->post('/admin/dokumen-mutu', [
            'nomor_dokumen' => 'SPMI-IF/SOP/01',
            'judul' => 'Duplikat',
            'kategori' => 'sop',
            'versi' => '1.0',
            'tanggal_berlaku' => '2026-12-04',
            'is_publik' => 1,
            'status' => 'terbit',
            'berkas' => UploadedFile::fake()->create('dup.pdf', 200, 'application/pdf'),
        ])->assertSessionHasErrors('nomor_dokumen');

        auth()->logout();

        $this->get('/dokumen-mutu')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Publik/DokumenMutu')
            ->has('dokumen', 1)
            ->where('dokumen.0.nomor_dokumen', 'SPMI-IF/SOP/01'));

        $terbit = DB::table('dokumen_mutu')->where('nomor_dokumen', 'SPMI-IF/SOP/01')->first();
        $internal = DB::table('dokumen_mutu')->where('nomor_dokumen', 'SPMI-IF/MAN/02')->first();

        $this->get("/dokumen-mutu/{$terbit->id}/unduh")->assertOk();
        $this->get("/dokumen-mutu/{$internal->id}/unduh")->assertNotFound();

        $this->actingAs($admin)->delete("/admin/dokumen-mutu/{$terbit->id}")->assertSessionHas('ok');
        $this->assertDatabaseMissing('dokumen_mutu', ['id' => $terbit->id]);
    }
}
