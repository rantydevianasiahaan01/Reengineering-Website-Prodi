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

/** Karya & proyek mahasiswa: dikelola admin di tab Karya (Data Mahasiswa), yang terbit tampil di /mahasiswa. */
class KaryaMahasiswaTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $kode): User
    {
        return User::forceCreate(['nama' => ucfirst($kode), 'email' => "{$kode}@t.test", 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', $kode)->value('id'), 'aktif' => true]);
    }

    private function mahasiswa(string $nim, string $nama): void
    {
        DB::table('mahasiswa')->insert(['nim' => $nim, 'nama' => $nama, 'angkatan' => 2021, 'status' => 'aktif']);
    }

    public function test_admin_menambah_karya_dengan_anggota_dan_tampil_di_publik(): void
    {
        Storage::fake('public');
        $this->mahasiswa('11S21001', 'Ani Siregar');
        $this->mahasiswa('11S21002', 'Budi Hutapea');
        $admin = $this->akun('admin');

        $this->actingAs($admin)->get('/admin/mahasiswa?tab=karya')->assertOk()
            ->assertInertia(fn (Halaman $h) => $h->component('Admin/Mahasiswa/Index')->has('karya', 0)->has('jenisKarya', 5));

        $this->actingAs($admin)->post('/admin/karya', [
            'judul' => 'Aplikasi Antrian Puskesmas', 'jenis' => 'aplikasi', 'tahun' => 2025, 'ringkasan' => 'Antrian daring.',
            'nim_anggota' => '11s21001, 11S21002', 'tautan_repo' => 'https://github.com/contoh/antrian', 'status' => 'terbit',
            'gambar' => UploadedFile::fake()->image('layar.png'),
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/mahasiswa?tab=karya');

        $k = DB::table('karya_mahasiswa')->first();
        $this->assertSame(2, DB::table('karya_mahasiswa_anggota')->where('karya_id', $k->id)->count());
        $this->assertNotNull($k->gambar_berkas_id);
        $this->assertSame($admin->id, (int) $k->dibuat_oleh);

        auth()->logout();
        $this->get('/mahasiswa')->assertInertia(fn (Halaman $h) => $h->component('Publik/Mahasiswa')
            ->where('karya.0.judul', 'Aplikasi Antrian Puskesmas')
            ->where('karya.0.anggota', 'Ani Siregar, Budi Hutapea')
            ->where('karya.0.tautan_repo', 'https://github.com/contoh/antrian')
            ->where('karya.0.gambar', fn ($g) => is_string($g) && str_starts_with($g, 'karya/')));
    }

    public function test_draf_tidak_tampil_dan_ubah_mengganti_anggota(): void
    {
        $this->mahasiswa('11S21001', 'Ani Siregar');
        $this->mahasiswa('11S21002', 'Budi Hutapea');
        $admin = $this->akun('admin');
        $this->actingAs($admin)->post('/admin/karya', ['judul' => 'Desain Logo', 'jenis' => 'desain', 'tahun' => 2024,
            'nim_anggota' => '11S21001', 'status' => 'draf'])->assertSessionHasNoErrors();
        $id = DB::table('karya_mahasiswa')->value('id');
        $this->get('/mahasiswa')->assertInertia(fn (Halaman $h) => $h->has('karya', 0));

        $this->actingAs($admin)->post('/admin/karya', ['id' => $id, 'judul' => 'Desain Logo Prodi', 'jenis' => 'desain', 'tahun' => 2024,
            'nim_anggota' => '11S21002', 'status' => 'terbit'])->assertSessionHasNoErrors();
        $this->assertSame([DB::table('mahasiswa')->where('nim', '11S21002')->value('id')],
            DB::table('karya_mahasiswa_anggota')->where('karya_id', $id)->pluck('mahasiswa_id')->all());
        $this->actingAs($admin)->get("/admin/mahasiswa?tab=karya&edit_karya={$id}")
            ->assertInertia(fn (Halaman $h) => $h->where('editKarya.judul', 'Desain Logo Prodi')->where('editKarya.nim_anggota', '11S21002'));

        $this->actingAs($admin)->delete("/admin/karya/{$id}")->assertRedirect();
        $this->assertSame(0, DB::table('karya_mahasiswa')->count());
        $this->assertSame(0, DB::table('karya_mahasiswa_anggota')->count());
    }

    public function test_validasi_nim_tidak_dikenal_tautan_dan_jenis(): void
    {
        $admin = $this->akun('admin');
        $this->actingAs($admin)->post('/admin/karya', ['judul' => 'X', 'jenis' => 'game', 'tahun' => 1990,
            'nim_anggota' => '99X99999', 'tautan' => 'javascript:alert(1)', 'status' => 'terbit'])
            ->assertSessionHasErrors(['jenis', 'tahun', 'nim_anggota', 'tautan']);
        $this->assertSame(0, DB::table('karya_mahasiswa')->count());
    }

    public function test_dosen_dan_editor_tidak_boleh_mengelola_karya(): void
    {
        foreach (['dosen', 'editor', 'mahasiswa'] as $kode) {
            $this->actingAs($this->akun($kode))->post('/admin/karya', ['judul' => 'X', 'jenis' => 'aplikasi', 'tahun' => 2025, 'status' => 'terbit'])
                ->assertForbidden();
        }
        $this->assertSame(0, DB::table('karya_mahasiswa')->count());
    }
}
