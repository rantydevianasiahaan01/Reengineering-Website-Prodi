<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\Berkas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/** PB-28 · Unggah file dengan validasi format, ukuran, nama aman, dan unduh kembali. */
class PB28UnggahBerkasTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $kode, string $email): User
    {
        return User::forceCreate(['nama' => ucfirst($kode), 'email' => $email, 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', $kode)->value('id'), 'aktif' => true]);
    }

    private function lolos(string $jenis, UploadedFile $f): bool
    {
        return Validator::make(['f' => $f], ['f' => Berkas::aturan($jenis, true)])->passes();
    }

    public function test_hanya_jpg_png_untuk_foto_dan_pdf_untuk_dokumen(): void
    {
        $this->assertTrue($this->lolos('foto', UploadedFile::fake()->image('a.jpg')));
        $this->assertTrue($this->lolos('foto', UploadedFile::fake()->image('a.png')));
        $this->assertFalse($this->lolos('foto', UploadedFile::fake()->create('a.gif', 10, 'image/gif')));
        $this->assertFalse($this->lolos('foto', UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')));

        $this->assertTrue($this->lolos('dokumen', UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')));
        $this->assertFalse($this->lolos('dokumen', UploadedFile::fake()->create('a.docx', 10)));
        $this->assertFalse($this->lolos('dokumen', UploadedFile::fake()->create('virus.exe', 10)));
    }

    public function test_file_melebihi_batas_ditolak_dengan_pesan_jelas(): void
    {
        $this->assertFalse($this->lolos('foto', UploadedFile::fake()->image('besar.jpg')->size(3000)));
        $this->assertFalse($this->lolos('dokumen', UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf')));
        // bukti berupa foto tetap maks 2 MB, PDF maks 5 MB
        $this->assertFalse($this->lolos('bukti', UploadedFile::fake()->image('scan.jpg')->size(3000)));
        $this->assertTrue($this->lolos('bukti', UploadedFile::fake()->create('scan.pdf', 4000, 'application/pdf')));

        // pesan yang dilihat pengguna (lewat formulir admin)
        $admin = $this->akun('admin', 'a@t.test');
        $this->actingAs($admin)->post('/admin/riset/penelitian', [
            'bukti' => UploadedFile::fake()->create('laporan.pdf', 8000, 'application/pdf'),
        ])->assertSessionHasErrors('bukti');
        $this->assertStringContainsString('5 MB', Berkas::PESAN['dokumen']);
    }

    public function test_nama_file_disimpan_aman_dengan_uuid(): void
    {
        Storage::fake('local');
        $admin = $this->akun('admin', 'a@t.test');
        $file = []; $id = Berkas::simpan(UploadedFile::fake()->create('../../etc/passwd ;rm.pdf', 5, 'application/pdf'), 'dokumen', 'uji', $admin->id, $file);

        $b = \DB::table('berkas')->find($id);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}\.pdf$/', $b->nama_tersimpan);
        $this->assertSame('uji/' . $b->nama_tersimpan, $b->path_penyimpanan);
        $this->assertStringNotContainsString('..', $b->path_penyimpanan);
        $this->assertSame(64, strlen($b->checksum_sha256));
        Storage::disk('local')->assertExists($b->path_penyimpanan);
    }

    public function test_file_dapat_dilihat_dan_diunduh_kembali(): void
    {
        Storage::fake('local');
        $admin = $this->akun('admin', 'a@t.test');
        $file = []; $id = Berkas::simpan(UploadedFile::fake()->create('Laporan Akhir.pdf', 5, 'application/pdf'), 'dokumen', 'uji', $admin->id, $file);

        $lihat = $this->actingAs($admin)->get("/admin/berkas/{$id}")->assertOk();
        $this->assertStringStartsWith('inline', $lihat->headers->get('content-disposition'));
        $this->assertStringContainsString('Laporan Akhir.pdf', $lihat->headers->get('content-disposition'));

        $unduh = $this->actingAs($admin)->get("/admin/berkas/{$id}?unduh=1")->assertOk();
        $this->assertStringStartsWith('attachment', $unduh->headers->get('content-disposition'));
    }

    public function test_file_privat_tidak_bisa_diakses_tamu_atau_dosen_lain(): void
    {
        Storage::fake('local');
        $admin = $this->akun('admin', 'a@t.test');
        $file = []; $id = Berkas::simpan(UploadedFile::fake()->create('ijazah.pdf', 5, 'application/pdf'), 'dokumen', 'uji', $admin->id, $file);

        $this->get("/admin/berkas/{$id}")->assertRedirect('/login');
        $this->actingAs($this->akun('dosen', 'd@t.test'))->get("/admin/berkas/{$id}")->assertForbidden();
    }
}
