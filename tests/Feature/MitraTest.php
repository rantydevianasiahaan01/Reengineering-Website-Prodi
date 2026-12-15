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

/** Mitra kerja sama: data awal dari migrasi, dikelola admin/editor (tab Mitra), tampil di Profil #mitra dan Beranda. */
class MitraTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $kode): User
    {
        return User::forceCreate(['nama' => ucfirst($kode), 'email' => "{$kode}@t.test", 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', $kode)->value('id'), 'aktif' => true]);
    }

    public function test_migrasi_mengisi_sepuluh_mitra_dalam_tiga_kategori(): void
    {
        $this->assertSame(10, DB::table('mitra')->count());
        $this->assertSame(['industri' => 4, 'perguruan_tinggi' => 4, 'riset' => 2],
            DB::table('mitra')->selectRaw('kategori, count(*) AS n')->groupBy('kategori')->orderBy('kategori')->pluck('n', 'kategori')->map(fn ($n) => (int) $n)->all());
    }

    public function test_profil_publik_menampilkan_mitra_terkelompok_sesuai_urutan(): void
    {
        $this->get('/profil')->assertOk()->assertInertia(fn (Halaman $h) => $h->component('Publik/Profil')
            ->has('mitra', 3)
            ->where('mitra.0.kategori', 'industri')
            ->where('mitra.0.mitra.0.nama', 'PT Telkomsel')
            ->where('mitra.0.mitra.0.logo_url', fn ($url) => str_ends_with((string) $url, '/assets/img/mitra/telkom.png'))
            ->where('mitra.0.mitra.2.logo_url', null)   // Bank Mandiri belum punya logo
            ->where('mitra.1.kategori', 'perguruan_tinggi')
            ->where('mitra.1.mitra.0.nama', 'STEI ITB (Institut Teknologi Bandung)')
            ->where('mitra.2.judul', 'Lembaga Riset & Keamanan Siber')
            ->has('mitra.2.mitra', 2));
    }

    public function test_beranda_menampilkan_enam_mitra_bergiliran_kategori(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Halaman $h) => $h->component('Publik/Index')
            ->has('mitra', 6)
            ->where('mitra.0.nama', 'PT Telkomsel')
            ->where('mitra.1.nama', 'STEI ITB (Institut Teknologi Bandung)')
            ->where('mitra.2.nama', 'BRIN (Badan Riset dan Inovasi Nasional)'));
    }

    public function test_editor_menambah_mengubah_menyembunyikan_dan_menghapus_mitra(): void
    {
        Storage::fake('public');
        $editor = $this->akun('editor');
        $this->actingAs($editor)->get('/admin/berita?tab=mitra')->assertOk()
            ->assertInertia(fn (Halaman $h) => $h->component('Admin/Konten/Index')->where('tab', 'mitra')->has('mitra', 10));

        $this->actingAs($editor)->post('/admin/mitra', [
            'kategori' => 'industri', 'nama' => 'PT Contoh Teknologi', 'bentuk_kerja_sama' => 'Magang mahasiswa.',
            'tautan' => 'https://contoh.co.id', 'urutan' => 0, 'tampil' => 1, 'logo' => UploadedFile::fake()->image('logo.png'),
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/berita?tab=mitra');
        $m = DB::table('mitra')->where('nama', 'PT Contoh Teknologi')->first();
        $this->assertNotNull($m->logo_berkas_id);
        $this->assertSame($editor->id, (int) $m->dibuat_oleh);

        $this->actingAs($editor)->post('/admin/mitra', [
            'id' => $m->id, 'kategori' => 'industri', 'nama' => 'PT Contoh Teknologi', 'bentuk_kerja_sama' => 'Magang dan riset.',
            'urutan' => 9, 'tampil' => 0, 'hapus_logo' => 1,
        ])->assertSessionHasNoErrors();
        $m = DB::table('mitra')->find($m->id);
        $this->assertSame('Magang dan riset.', $m->bentuk_kerja_sama);
        $this->assertFalse((bool) $m->tampil);
        $this->assertNull($m->logo_berkas_id);

        // hapus logo pada mitra berlogo bawaan -> logo bawaan ikut dilepas
        $telkomsel = DB::table('mitra')->where('nama', 'PT Telkomsel')->first();
        $this->actingAs($editor)->post('/admin/mitra', ['id' => $telkomsel->id, 'kategori' => 'industri', 'nama' => 'PT Telkomsel',
            'bentuk_kerja_sama' => $telkomsel->bentuk_kerja_sama, 'urutan' => 1, 'tampil' => 1, 'hapus_logo' => 1])->assertSessionHasNoErrors();
        $this->assertNull(DB::table('mitra')->where('id', $telkomsel->id)->value('logo_statis'));
        auth()->logout();
        $this->get('/profil')->assertInertia(fn (Halaman $h) => $h->has('mitra.0.mitra', 4));   // yang disembunyikan tidak tampil

        $this->actingAs($editor)->delete("/admin/mitra/{$m->id}")->assertRedirect();
        $this->assertNull(DB::table('mitra')->find($m->id));
    }

    public function test_validasi_nama_ganda_kategori_dan_tautan(): void
    {
        $admin = $this->akun('admin');
        $this->actingAs($admin)->post('/admin/mitra', [
            'kategori' => 'industri', 'nama' => 'pt telkomsel', 'bentuk_kerja_sama' => 'x', 'tautan' => 'javascript:alert(1)',
        ])->assertSessionHasErrors(['nama', 'tautan']);
        $this->actingAs($admin)->post('/admin/mitra', [
            'kategori' => 'lainnya', 'nama' => 'Baru', 'bentuk_kerja_sama' => '',
        ])->assertSessionHasErrors(['kategori', 'bentuk_kerja_sama']);
        $this->assertSame(10, DB::table('mitra')->count());
    }

    public function test_dosen_dan_mahasiswa_tidak_boleh_mengelola_mitra(): void
    {
        $id = DB::table('mitra')->value('id');
        foreach (['dosen', 'mahasiswa'] as $kode) {
            $u = $this->akun($kode);
            $this->actingAs($u)->post('/admin/mitra', ['kategori' => 'riset', 'nama' => 'Coba', 'bentuk_kerja_sama' => 'x'])->assertForbidden();
            $this->actingAs($u)->delete("/admin/mitra/{$id}")->assertForbidden();
        }
        $this->assertSame(10, DB::table('mitra')->count());
    }
}
