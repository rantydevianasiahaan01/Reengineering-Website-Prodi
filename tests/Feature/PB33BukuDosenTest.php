<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\BukuController;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/** PB-33 · Dosen mengelola rekam jejak buku (judul, penerbit, tahun, ISBN); tampil di profil publik. */
class PB33BukuDosenTest extends TestCase
{
    use RefreshDatabase;

    private function dosen(string $email = 'dosen@t.test'): array
    {
        $u = User::forceCreate(['nama' => 'Dosen', 'email' => $email, 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'dosen')->value('id'), 'aktif' => true]);
        $id = DB::table('dosen')->insertGetId(['user_id' => $u->id, 'nidn' => str_pad((string) (crc32($email) % 10000000000), 10, '0', STR_PAD_LEFT), 'nama' => "Dosen {$email}",
            'email' => $email, 'status_kepegawaian' => 'tetap', 'aktif' => true, 'tampil_publik' => true]);
        return [$u, $id];
    }

    private function isian(array $ubah = []): array
    {
        return $ubah + ['judul' => 'Rekayasa Perangkat Lunak Modern', 'penerbit' => 'Penerbit Andi', 'tahun' => 2025, 'isbn' => '978-0-306-40615-7'];
    }

    public function test_dosen_menambah_mengubah_dan_menghapus_buku(): void
    {
        [$u, $dosenId] = $this->dosen();
        $this->actingAs($u)->post('/admin/buku', $this->isian())->assertSessionHasNoErrors()->assertRedirect();
        $buku = DB::table('buku')->where('dosen_id', $dosenId)->first();
        $this->assertSame('9780306406157', $buku->isbn);   // disimpan tanpa tanda hubung

        $this->actingAs($u)->post('/admin/buku', $this->isian(['id' => $buku->id, 'judul' => 'Edisi Kedua', 'tahun' => 2026]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('buku', ['id' => $buku->id, 'judul' => 'Edisi Kedua', 'tahun' => 2026]);

        $this->actingAs($u)->delete("/admin/buku/{$buku->id}")->assertRedirect();
        $this->assertDatabaseMissing('buku', ['id' => $buku->id]);
    }

    public function test_kolom_wajib_dan_format_divalidasi(): void
    {
        [$u] = $this->dosen();
        $this->actingAs($u)->post('/admin/buku', ['judul' => '  ', 'penerbit' => '', 'tahun' => ''])
            ->assertSessionHasErrors(['judul', 'penerbit', 'tahun']);
        $this->actingAs($u)->post('/admin/buku', $this->isian(['isbn' => '978-0-306-40615-8']))->assertSessionHasErrors('isbn');   // digit pemeriksa salah
        $this->actingAs($u)->post('/admin/buku', $this->isian(['tahun' => 1800]))->assertSessionHasErrors('tahun');
        $this->actingAs($u)->post('/admin/buku', $this->isian(['tautan' => 'bukan-url']))->assertSessionHasErrors('tautan');
        $this->actingAs($u)->post('/admin/buku', $this->isian(['isbn' => '']))->assertSessionHasNoErrors();   // ISBN opsional
        $this->assertSame(1, DB::table('buku')->count());

        // ISBN yang sama tidak boleh dobel untuk dosen yang sama
        $this->actingAs($u)->post('/admin/buku', $this->isian());
        $this->actingAs($u)->post('/admin/buku', $this->isian(['judul' => 'Lain']))->assertSessionHasErrors('isbn');
    }

    public function test_buku_tampil_di_profil_publik_dan_profil_saya(): void
    {
        [$u, $dosenId] = $this->dosen();
        $this->actingAs($u)->post('/admin/buku', $this->isian());
        $this->actingAs($u)->get('/admin/profil-saya')->assertInertia(fn (Halaman $h) => $h->has('buku', 1));
        auth()->logout();
        $this->get("/dosen/{$dosenId}")->assertInertia(fn (Halaman $h) => $h
            ->where('dosen.buku.0.judul', 'Rekayasa Perangkat Lunak Modern')->where('dosen.buku.0.penerbit', 'Penerbit Andi'));
    }

    public function test_dosen_tidak_bisa_mengubah_buku_dosen_lain(): void
    {
        [$a] = $this->dosen('a@t.test');
        [$b, $dosenB] = $this->dosen('b@t.test');
        $id = DB::table('buku')->insertGetId(['dosen_id' => $dosenB, 'judul' => 'Milik B', 'penerbit' => 'X', 'tahun' => 2020]);
        $this->actingAs($a)->post('/admin/buku', $this->isian(['id' => $id]))->assertForbidden();
        $this->actingAs($a)->delete("/admin/buku/{$id}")->assertForbidden();
        $this->assertDatabaseHas('buku', ['id' => $id, 'judul' => 'Milik B']);
    }

    public function test_validasi_isbn(): void
    {
        $this->assertTrue(BukuController::isbnValid('0-306-40615-2'));
        $this->assertTrue(BukuController::isbnValid('978 0 306 40615 7'));
        $this->assertFalse(BukuController::isbnValid('1234567890'));
    }
}
