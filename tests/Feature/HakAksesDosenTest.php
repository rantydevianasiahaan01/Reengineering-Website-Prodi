<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/**
 * Hak akses peran Dosen: TIDAK bisa menambah/mengubah/menghapus data dosen dan TIDAK bisa
 * sinkronisasi SINTA. Diperiksa di tampilan (URL aksi tidak dikirim) dan di backend (403).
 */
class HakAksesDosenTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $peran): User
    {
        return User::forceCreate(['nama' => ucfirst($peran) . ' Uji', 'email' => "{$peran}.hak@t.test", 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', $peran)->value('id'), 'aktif' => true]);
    }

    private function dosenId(): int
    {
        return (int) (DB::table('dosen')->value('id') ?? DB::table('dosen')->insertGetId([
            'nidn' => '0099112233', 'nama' => 'Dosen Hak', 'status_kepegawaian' => 'tetap', 'aktif' => true, 'tampil_publik' => true,
        ]));
    }

    // ---------- tampilan ----------

    public function test_dosen_melihat_daftar_dosen_tanpa_tombol_tambah_ubah_hapus_impor_sinkron(): void
    {
        $this->dosenId();
        $this->actingAs($this->akun('dosen'))->get(route('admin.dosen'))->assertOk()
            ->assertInertia(fn (Halaman $h) => $h->component('Admin/Dosen/Index')
                ->where('url.tambah', null)
                ->where('url.simpan', null)
                ->where('url.impor', null)
                ->where('url.templat', null)
                ->where('url.sinkron_cis', null)
                ->where('url.sinkronisasi', null)
                ->where('modeTambah', false)
                ->where('dosen', fn ($d) => collect($d)->isNotEmpty()
                    && collect($d)->every(fn ($x) => $x['url_edit'] === null && $x['url_hapus'] === null)));
    }

    public function test_admin_dan_super_admin_tetap_mendapat_semua_tombol(): void
    {
        $this->dosenId();
        foreach (['admin', 'super_admin'] as $peran) {
            $this->actingAs($this->akun($peran))->get(route('admin.dosen'))->assertOk()
                ->assertInertia(fn (Halaman $h) => $h
                    ->where('url.tambah', fn ($v) => is_string($v))
                    ->where('url.simpan', route('admin.dosen.simpan'))
                    ->where('url.sinkronisasi', route('admin.sinkronisasi.jalankan'))
                    ->where('dosen', fn ($d) => collect($d)->every(fn ($x) => is_string($x['url_edit']) && is_string($x['url_hapus']))));
        }
    }

    public function test_dosen_tidak_bisa_membuka_form_tambah_atau_ubah_lewat_url(): void
    {
        $dosen = $this->akun('dosen');
        $this->actingAs($dosen)->get(route('admin.dosen', ['tambah' => 1]))->assertForbidden();
        $this->actingAs($dosen)->get(route('admin.dosen', ['edit' => $this->dosenId()]))->assertForbidden();

        $this->actingAs($this->akun('admin'))->get(route('admin.dosen', ['tambah' => 1]))->assertOk()
            ->assertInertia(fn (Halaman $h) => $h->where('modeTambah', true));
    }

    public function test_menu_dosen_tanpa_sinta_scopus(): void
    {
        $label = fn ($m) => collect($m)->flatten(1)->pluck('label');
        $this->actingAs($this->akun('dosen'))->get(route('admin.dashboard'))
            ->assertInertia(fn (Halaman $h) => $h->where('menu.admin', fn ($m) => !$label($m)->contains('SINTA & Scopus')));
    }

    public function test_halaman_riset_dosen_tanpa_tombol_sinkron_sinta(): void
    {
        $this->actingAs($this->akun('dosen'))->get(route('admin.riset'))->assertOk()
            ->assertInertia(fn (Halaman $h) => $h->where('url.sinkronisasi', null));
        $this->actingAs($this->akun('admin'))->get(route('admin.riset'))->assertOk()
            ->assertInertia(fn (Halaman $h) => $h->where('url.sinkronisasi', route('admin.sinkronisasi.jalankan')));
    }

    // ---------- backend ----------

    public function test_dosen_ditolak_menambah_mengubah_menghapus_dan_mengimpor_dosen(): void
    {
        $dosen = $this->akun('dosen');
        $id = $this->dosenId();
        $jumlah = DB::table('dosen')->count();

        $this->actingAs($dosen)->post(route('admin.dosen.simpan'), ['nama' => 'Dosen Baru', 'nidn' => '0011223344', 'status_kepegawaian' => 'tetap'])->assertForbidden();
        $this->actingAs($dosen)->post(route('admin.dosen.simpan'), ['id' => $id, 'nama' => 'Diubah Dosen'])->assertForbidden();
        $this->actingAs($dosen)->delete(route('admin.dosen.hapus', $id))->assertForbidden();
        $this->actingAs($dosen)->post(route('admin.dosen.impor'))->assertForbidden();
        $this->actingAs($dosen)->get(route('admin.dosen.templat'))->assertForbidden();
        $this->actingAs($dosen)->post(route('admin.dosen.sinkron_cis'))->assertForbidden();

        $this->assertSame($jumlah, DB::table('dosen')->count());
        $this->assertNotSame('Diubah Dosen', DB::table('dosen')->where('id', $id)->value('nama'));
    }

    public function test_dosen_ditolak_sinkronisasi_sinta_tanpa_memanggil_api(): void
    {
        Http::fake();
        $dosen = $this->akun('dosen');

        $this->actingAs($dosen)->get(route('admin.sinkronisasi'))->assertForbidden();
        $this->actingAs($dosen)->post(route('admin.sinkronisasi.jalankan'), ['sumber' => 'semua'])->assertForbidden();
        $this->actingAs($dosen)->post(route('admin.sinkronisasi.jalankan'), ['dosen_id' => $this->dosenId(), 'sumber' => 'sinta'])->assertForbidden();

        Http::assertNothingSent();
        $this->assertSame(0, DB::table('sinkronisasi_eksternal')->count());
    }

    public function test_admin_tetap_bisa_menjalankan_sinkronisasi(): void
    {
        Http::fake();
        $this->actingAs($this->akun('admin'))->post(route('admin.sinkronisasi.jalankan'), ['sumber' => 'sinta'])
            ->assertRedirect();   // bukan 403
    }
}
