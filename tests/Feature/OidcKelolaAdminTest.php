<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/**
 * OIDC Langkah E · Pengguna & Hak Akses (khusus super_admin) + middleware peran berlaku
 * sama untuk akun lokal dan akun SDI.
 */
class OidcKelolaAdminTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $peran, string $email, array $ubah = []): User
    {
        return User::forceCreate(array_merge(['nama' => ucfirst($peran) . ' Uji', 'email' => $email, 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', $peran)->value('id'), 'aktif' => true], $ubah));
    }

    private function superAdmin(): User
    {
        return User::where('email', 'admin@prodi.example.ac.id')->firstOrFail();
    }

    private function dosenSdi(): User
    {
        return $this->akun('dosen', 'dosen.sdi@del.ac.id', ['auth_provider' => 'oidc', 'oidc_sub' => 'sub-e']);
    }

    // ---------- akses halaman ----------

    public function test_hanya_super_admin_yang_bisa_membuka_kelola_admin(): void
    {
        $this->actingAs($this->superAdmin())->get(route('admin.pengguna'))->assertOk()
            ->assertInertia(fn (Halaman $h) => $h->component('Admin/Pengguna/Index'));

        foreach (['admin', 'editor', 'reviewer', 'dosen'] as $peran) {
            $this->actingAs($this->akun($peran, "{$peran}.e@t.test"))->get(route('admin.pengguna'))->assertForbidden();
        }
        $this->actingAs($this->dosenSdi())->get(route('admin.pengguna'))->assertForbidden();
    }

    public function test_daftar_hanya_admin_lokal_tanpa_data_rahasia(): void
    {
        $this->akun('admin', 'rina@t.test');
        $this->akun('dosen', 'dosen.lokal@t.test');
        $this->dosenSdi();

        $res = $this->actingAs($this->superAdmin())->get(route('admin.pengguna'));
        $res->assertInertia(fn (Halaman $h) => $h
            ->where('daftar', fn ($d) => collect($d)->pluck('email')->contains('rina@t.test')
                && !collect($d)->pluck('email')->contains('dosen.lokal@t.test')
                && !collect($d)->pluck('email')->contains('dosen.sdi@del.ac.id')
                && collect($d)->every(fn ($a) => !isset($a['password_hash']) && !isset($a['remember_token']) && !isset($a['oidc_sub']))));
        $res->assertDontSee('password_hash');
    }

    public function test_menu_pengguna_hanya_untuk_super_admin(): void
    {
        $label = fn ($m) => collect($m)->flatten(1)->pluck('label');
        $this->actingAs($this->superAdmin())->get(route('admin.dashboard'))
            ->assertInertia(fn (Halaman $h) => $h->where('menu.admin', fn ($m) => $label($m)->contains('Pengguna & Hak Akses')));
        $this->actingAs($this->akun('admin', 'a.menu@t.test'))->get(route('admin.dashboard'))
            ->assertInertia(fn (Halaman $h) => $h->where('menu.admin', fn ($m) => !$label($m)->contains('Pengguna & Hak Akses')));
    }

    // ---------- tambah admin ----------

    public function test_super_admin_menambah_admin_lokal_yang_bisa_login(): void
    {
        $res = $this->actingAs($this->superAdmin())->post(route('admin.pengguna.simpan'), ['nama' => 'Rina Baru', 'email' => 'Rina.Baru@Del.ac.id']);
        $res->assertRedirect(route('admin.pengguna'))->assertSessionHas('akun_baru');

        $baru = User::where('email', 'rina.baru@del.ac.id')->firstOrFail();
        $this->assertSame(['admin', 'local', true, null], [$baru->peran, $baru->auth_provider, (bool) $baru->aktif, $baru->oidc_sub]);
        $sandi = session('akun_baru')['sandi'];
        $this->assertTrue(Hash::check($sandi, $baru->password_hash));
        $this->assertNotSame($sandi, $baru->password_hash);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'tambah_admin', 'entitas_id' => $baru->id]);

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => 'rina.baru@del.ac.id', 'password' => $sandi])->assertRedirect(route('admin.dashboard'));
    }

    public function test_email_akun_lokal_yang_sudah_ada_ditolak(): void
    {
        $this->akun('dosen', 'dipakai@t.test');
        $this->actingAs($this->superAdmin())->post(route('admin.pengguna.simpan'), ['nama' => 'X', 'email' => 'DIPAKAI@t.test'])
            ->assertSessionHasErrors('email');
        $this->assertSame(1, User::whereRaw('lower(email) = ?', ['dipakai@t.test'])->count());
    }

    public function test_email_sama_dengan_akun_sdi_tetap_boleh_jadi_admin_lokal_terpisah(): void
    {
        $sdi = $this->dosenSdi();
        $this->actingAs($this->superAdmin())->post(route('admin.pengguna.simpan'), ['nama' => 'Admin', 'email' => 'dosen.sdi@del.ac.id'])
            ->assertSessionHasNoErrors();

        $this->assertSame('dosen', $sdi->fresh()->peran);   // akun SDI tidak berubah
        $this->assertSame(2, User::whereRaw('lower(email) = ?', ['dosen.sdi@del.ac.id'])->count());
    }

    public function test_validasi_nama_dan_email(): void
    {
        $this->actingAs($this->superAdmin())->post(route('admin.pengguna.simpan'), ['nama' => '', 'email' => 'bukan-email'])
            ->assertSessionHasErrors(['nama', 'email']);
    }

    // ---------- admin tidak bisa mengelola admin ----------

    public function test_admin_biasa_tidak_bisa_menambah_atau_mencabut_admin(): void
    {
        $admin = $this->akun('admin', 'admin.a@t.test');
        $lain = $this->akun('admin', 'admin.b@t.test');
        $jumlah = User::count();

        $this->actingAs($admin)->post(route('admin.pengguna.simpan'), ['nama' => 'Y', 'email' => 'y@t.test'])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.pengguna.status', $lain->id), ['aktif' => 0])->assertForbidden();

        $this->assertSame($jumlah, User::count());
        $this->assertTrue((bool) $lain->fresh()->aktif);
    }

    public function test_dosen_lokal_maupun_sdi_tidak_bisa_mengelola_admin(): void
    {
        $lain = $this->akun('admin', 'admin.c@t.test');
        foreach ([$this->akun('dosen', 'dosen.c@t.test'), $this->dosenSdi()] as $dosen) {
            $this->actingAs($dosen)->post(route('admin.pengguna.status', $lain->id), ['aktif' => 0])->assertForbidden();
            $this->actingAs($dosen)->post(route('admin.pengguna.simpan'), ['nama' => 'Z', 'email' => 'z@t.test'])->assertForbidden();
        }
        $this->assertTrue((bool) $lain->fresh()->aktif);
    }

    // ---------- cabut / aktifkan ----------

    public function test_super_admin_mencabut_lalu_mengaktifkan_admin(): void
    {
        $admin = $this->akun('admin', 'admin.d@t.test', ['remember_token' => 'token-lama']);
        $super = $this->superAdmin();

        $this->actingAs($super)->post(route('admin.pengguna.status', $admin->id), ['aktif' => 0])->assertSessionHas('ok');
        $this->assertFalse((bool) $admin->fresh()->aktif);
        $this->assertNull($admin->fresh()->remember_token);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'cabut_admin', 'entitas_id' => $admin->id]);

        // admin yang dicabut langsung kehilangan akses
        $this->actingAs($admin->fresh())->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $this->actingAs($super)->post(route('admin.pengguna.status', $admin->id), ['aktif' => 1])->assertSessionHas('ok');
        $this->assertTrue((bool) $admin->fresh()->aktif);
    }

    public function test_super_admin_tidak_bisa_dicabut_termasuk_diri_sendiri(): void
    {
        $super = $this->superAdmin();
        $superLain = $this->akun('super_admin', 'super.lain@t.test');

        $this->actingAs($super)->post(route('admin.pengguna.status', $super->id), ['aktif' => 0])->assertSessionHasErrors('status');
        $this->actingAs($super)->post(route('admin.pengguna.status', $superLain->id), ['aktif' => 0])->assertSessionHasErrors('status');
        $this->assertTrue((bool) $super->fresh()->aktif);
        $this->assertTrue((bool) $superLain->fresh()->aktif);
    }

    public function test_akun_dosen_dan_akun_sdi_tidak_dikelola_dari_halaman_ini(): void
    {
        $super = $this->superAdmin();
        $dosen = $this->akun('dosen', 'dosen.f@t.test');
        $sdi = $this->dosenSdi();

        $this->actingAs($super)->post(route('admin.pengguna.status', $dosen->id), ['aktif' => 0])->assertSessionHasErrors('status');
        $this->actingAs($super)->post(route('admin.pengguna.status', $sdi->id), ['aktif' => 0])->assertNotFound();
        $this->assertTrue((bool) $dosen->fresh()->aktif);
        $this->assertTrue((bool) $sdi->fresh()->aktif);
    }

    // ---------- middleware peran sama untuk kedua jalur login ----------

    public function test_dosen_sdi_dan_dosen_lokal_mendapat_hak_akses_yang_sama(): void
    {
        $lokal = $this->akun('dosen', 'dosen.g@t.test');
        $sdi = $this->dosenSdi();
        $matriks = ['/admin' => 200, '/admin/riset' => 200, '/admin/mahasiswa' => 403, '/admin/profil' => 403,
            '/admin/pengguna' => 403, '/admin/sinkronisasi' => 403, '/admin/alumni' => 403];

        foreach ([$lokal, $sdi] as $u) {
            foreach ($matriks as $url => $status) {
                $this->actingAs($u)->get($url)->assertStatus($status);
            }
        }
    }

    public function test_akun_sdi_yang_dinonaktifkan_langsung_keluar(): void
    {
        $sdi = $this->dosenSdi();
        $this->actingAs($sdi)->get('/admin')->assertOk();

        DB::table('users')->where('id', $sdi->id)->update(['aktif' => false]);
        $this->actingAs($sdi->fresh())->get('/admin')->assertRedirect(route('login'));
    }

    public function test_props_bersama_hanya_memuat_data_user_yang_perlu(): void
    {
        $this->actingAs($this->dosenSdi())->get('/admin')->assertInertia(fn (Halaman $h) => $h
            ->where('auth.user', fn ($u) => collect($u)->keys()->sort()->values()->all() === ['auth_provider', 'nama', 'peran', 'peran_label'])
            ->where('auth.user.auth_provider', 'oidc'));
    }
}
