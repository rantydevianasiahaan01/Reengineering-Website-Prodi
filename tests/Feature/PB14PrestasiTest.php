<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\ContohDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** PB-14 · Prestasi mahasiswa (catat + bukti, menunggu, setujui/tolak, publik hanya yang disetujui) */
class PB14PrestasiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(ContohDataSeeder::class);
        $this->admin = User::forceCreate(['nama' => 'Admin', 'email' => 'a@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
        DB::table('mahasiswa')->insert([
            ['nim' => 'IF77001', 'nama' => 'Ani Juara', 'email' => 'ani@t.test', 'angkatan' => 2024],
            ['nim' => 'IF77002', 'nama' => 'Budi Tim', 'email' => 'budi@t.test', 'angkatan' => 2024],
        ]);
    }

    private function catat(array $ubah = [])
    {
        return $this->actingAs($this->admin)->post('/admin/prestasi', $ubah + [
            'nim_anggota' => 'IF77001, if77002', 'nama_kegiatan' => 'Gemastik', 'tingkat' => 'nasional', 'peringkat' => 'Juara 1',
            'tanggal' => now()->subDay()->toDateString(), 'bukti' => UploadedFile::fake()->create('sertifikat.pdf', 300, 'application/pdf'),
        ]);
    }

    public function test_catat_prestasi_dengan_bukti_berstatus_menunggu(): void
    {
        $this->catat()->assertSessionHas('ok');
        $p = DB::table('prestasi')->first();
        $this->assertSame('menunggu', $p->status);
        $this->assertNotNull($p->bukti_berkas_id);
        $this->assertSame(2, DB::table('prestasi_mahasiswa')->where('prestasi_id', $p->id)->count());
        $this->actingAs($this->admin)->get("/admin/berkas/{$p->bukti_berkas_id}")->assertOk();   // PB-28: bukti bisa dibuka lagi
    }

    public function test_validasi_nim_dan_bukti(): void
    {
        $this->catat(['nim_anggota' => 'IF00000'])->assertSessionHasErrors('nim_anggota');
        $this->catat(['bukti' => UploadedFile::fake()->create('x.exe', 10)])->assertSessionHasErrors('bukti');
        $this->catat(['bukti' => null])->assertSessionHasErrors('bukti');
        $this->assertSame(0, DB::table('prestasi')->count());
    }

    public function test_publik_hanya_tampil_setelah_disetujui(): void
    {
        $this->catat();
        $id = DB::table('prestasi')->value('id');
        $this->get('/mahasiswa')->assertOk()->assertDontSee('Gemastik');

        $this->actingAs($this->admin)->post("/admin/prestasi/{$id}/verifikasi", ['keputusan' => 'disetujui'])->assertSessionHas('ok');
        $this->assertSame('disetujui', DB::table('prestasi')->value('status'));
        $this->get('/mahasiswa')->assertSee('Gemastik')->assertSee('Ani Juara')->assertDontSee('IF77001');
    }

    public function test_tolak_wajib_catatan(): void
    {
        $this->catat();
        $id = DB::table('prestasi')->value('id');
        $this->actingAs($this->admin)->post("/admin/prestasi/{$id}/verifikasi", ['keputusan' => 'ditolak'])->assertSessionHasErrors('catatan');
        $this->actingAs($this->admin)->post("/admin/prestasi/{$id}/verifikasi", ['keputusan' => 'ditolak', 'catatan' => 'Sertifikat buram']);
        $this->assertDatabaseHas('prestasi', ['id' => $id, 'status' => 'ditolak', 'catatan_penolakan' => 'Sertifikat buram']);
        $this->get('/mahasiswa')->assertDontSee('Gemastik');
    }

    public function test_editor_tidak_boleh_verifikasi(): void
    {
        $this->catat();
        $editor = User::forceCreate(['nama' => 'Ed', 'email' => 'e@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'editor')->value('id'), 'aktif' => true]);
        $this->actingAs($editor)->post('/admin/prestasi/' . DB::table('prestasi')->value('id') . '/verifikasi', ['keputusan' => 'disetujui'])->assertForbidden();
    }

    /* Revisi: foto dokumentasi tampil di kartu publik, sertifikat (bukti) tidak */
    public function test_foto_dokumentasi_tampil_di_publik_setelah_disetujui(): void
    {
        $this->catat(['foto' => UploadedFile::fake()->create('juara.jpg', 300, 'image/jpeg')])->assertSessionHas('ok');
        $p = DB::table('prestasi')->first();
        $this->assertNotNull($p->foto_berkas_id);
        $path = DB::table('berkas')->where('id', $p->foto_berkas_id)->value('path_penyimpanan');
        Storage::disk('public')->assertExists($path);

        $this->get('/mahasiswa')->assertDontSee($path);
        $this->actingAs($this->admin)->post("/admin/prestasi/{$p->id}/verifikasi", ['keputusan' => 'disetujui']);
        $this->get('/mahasiswa')->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->component('Publik/Mahasiswa')
            ->where('prestasi.0.foto', $path));
    }
}
