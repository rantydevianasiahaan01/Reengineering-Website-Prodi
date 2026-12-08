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

/** PB-32 · Unggah banyak file sekaligus: validasi per file, ringkasan berhasil/gagal, file gagal tidak menghentikan yang lain. */
class PB32UnggahBanyakTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->admin = User::forceCreate(['nama' => 'Admin', 'email' => 'a@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
    }

    private function batch(array $file): array
    {
        return $this->actingAs($this->admin)->postJson('/admin/unggah/batch', ['file' => $file])->assertCreated()->json();
    }

    public function test_banyak_file_dalam_satu_proses_dan_satu_gagal_tidak_menghentikan_lainnya(): void
    {
        $b = $this->batch([
            ['nama' => 'foto.jpg', 'ukuran' => 1000, 'mime' => 'image/jpeg'],
            ['nama' => 'laporan.pdf', 'ukuran' => 2000, 'mime' => 'application/pdf'],
            ['nama' => 'besar.png', 'ukuran' => 3 * 1024 * 1024, 'mime' => 'image/png'],
            ['nama' => 'surat.docx', 'ukuran' => 500],
            ['nama' => 'palsu.jpg', 'ukuran' => 100, 'mime' => 'image/jpeg'],
        ]);
        [$foto, $pdf, $besar, $docx, $palsu] = $b['item'];

        // validasi awal (format & ukuran) langsung menandai file yang salah
        $this->assertSame(['menunggu', 'menunggu', 'gagal', 'gagal', 'menunggu'], array_column($b['item'], 'status'));
        $this->assertStringContainsString('melebihi batas 2 MB', $besar['pesan']);
        $this->assertStringContainsString('.docx tidak diizinkan', $docx['pesan']);

        // file dikirim satu per satu
        $this->postJson("/admin/unggah/item/{$foto['id']}", ['file' => UploadedFile::fake()->image('foto.jpg')])->assertOk()->assertJson(['status' => 'berhasil']);
        // isi file palsu (bukan gambar) -> gagal, proses tetap lanjut ke file berikutnya
        $this->postJson("/admin/unggah/item/{$palsu['id']}", ['file' => UploadedFile::fake()->createWithContent('palsu.jpg', 'bukan gambar')])
            ->assertStatus(422)->assertJson(['status' => 'gagal']);
        $this->postJson("/admin/unggah/item/{$pdf['id']}", ['file' => UploadedFile::fake()->create('laporan.pdf', 2, 'application/pdf')])->assertOk();

        $this->postJson("/admin/unggah/batch/{$b['batch_id']}/selesai")->assertOk()->assertExactJson(['berhasil' => 2, 'gagal' => 3]);

        $this->assertSame(2, DB::table('berkas')->count());
        $this->assertNotNull(DB::table('batch_unggah')->find($b['batch_id'])->selesai_pada);
        $this->assertSame(3, DB::table('batch_unggah_item')->where(['batch_id' => $b['batch_id'], 'status' => 'gagal'])->whereNotNull('pesan_error')->count());
    }

    public function test_server_tetap_memvalidasi_ukuran_walau_browser_dilewati(): void
    {
        $b = $this->batch([['nama' => 'kecil.pdf', 'ukuran' => 10]]);   // mengaku kecil...
        $this->postJson("/admin/unggah/item/{$b['item'][0]['id']}", ['file' => UploadedFile::fake()->create('kecil.pdf', 6000, 'application/pdf')])
            ->assertStatus(422)->assertJsonFragment(['status' => 'gagal']);   // ...padahal 6 MB
        $this->assertDatabaseHas('batch_unggah_item', ['id' => $b['item'][0]['id'], 'status' => 'gagal']);
        $this->assertSame(0, DB::table('berkas')->count());
    }

    public function test_batas_jumlah_file_dan_file_tidak_bisa_dikirim_dua_kali(): void
    {
        $this->actingAs($this->admin)->postJson('/admin/unggah/batch', ['file' => array_fill(0, 51, ['nama' => 'a.jpg', 'ukuran' => 1])])
            ->assertStatus(422)->assertJsonValidationErrors('file');

        $b = $this->batch([['nama' => 'a.jpg', 'ukuran' => 1000]]);
        $id = $b['item'][0]['id'];
        $this->postJson("/admin/unggah/item/{$id}", ['file' => UploadedFile::fake()->image('a.jpg')])->assertOk();
        $this->postJson("/admin/unggah/item/{$id}", ['file' => UploadedFile::fake()->image('a.jpg')])->assertStatus(409);
    }

    public function test_halaman_dan_riwayat_serta_hak_akses(): void
    {
        $b = $this->batch([['nama' => 'a.jpg', 'ukuran' => 1000]]);
        $this->postJson("/admin/unggah/batch/{$b['batch_id']}/selesai")->assertOk();   // belum dikirim -> dianggap gagal
        $this->get('/admin/unggah')->assertOk()->assertInertia(fn (Halaman $h) => $h->component('Admin/Unggah/Index')
            ->where('riwayat.0.total', 1)->where('riwayat.0.gagal', 1)->where('riwayat.0.item.0.pesan_error', 'File tidak terkirim (proses dihentikan).'));

        $editor = User::forceCreate(['nama' => 'E', 'email' => 'e@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'editor')->value('id'), 'aktif' => true]);
        $this->actingAs($editor)->get('/admin/unggah')->assertForbidden();
        $this->actingAs($editor)->postJson("/admin/unggah/item/{$b['item'][0]['id']}")->assertForbidden();
    }
}
