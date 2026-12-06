<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\ContohDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Tes PB-01 s.d. PB-04 (+ hapus dosen PB-05).
 * Butuh database PostgreSQL khusus tes: prodi_informatika_test (lihat README.md).
 * Skema dipasang oleh migrasi database/migrations/2026_12_01_000000_pasang_skema_prodi.php.
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const PW = 'Rahasia#123';

    private function akun(string $peran, bool $aktif = true): User
    {
        return User::forceCreate([
            'nama' => ucfirst(str_replace('_', ' ', $peran)),
            'email' => "{$peran}@t.test",
            'password_hash' => self::PW,                        // di-hash oleh cast 'hashed'
            'role_id' => Role::where('kode', $peran)->value('id'),
            'aktif' => $aktif,
        ]);
    }

    private function masuk(string $peran, array $extra = [])
    {
        $this->akun($peran);
        return $this->post('/login', ['email' => "{$peran}@t.test", 'password' => self::PW] + $extra);
    }

    /* ---------- PB-01 ---------- */
    public function test_migrasi_menghasilkan_tabel_sesuai_erd(): void
    {
        foreach (['users', 'roles', 'permissions', 'dosen', 'riwayat_pendidikan_dosen', 'mahasiswa', 'alumni',
                  'kegiatan', 'peserta_kegiatan', 'penelitian', 'publikasi', 'tracer_jawaban', 'survei_pengguna',
                  'lowongan', 'log_aktivitas', 'notifikasi', 'vmts_versi', 'pengaturan_situs', 'dokumen_mutu'] as $t) {
            $this->assertTrue(Schema::hasTable($t), "Tabel {$t} tidak ada");
        }
    }

    public function test_seed_referensi_terpasang(): void
    {
        $this->assertSame(
            ['super_admin', 'admin', 'editor', 'reviewer', 'dosen', 'mahasiswa'],
            Role::orderBy('id')->pluck('kode')->all()
        );
        $this->assertTrue(DB::table('kelompok_keahlian')->exists());
        $this->assertSame('super_admin', User::where('email', 'admin@prodi.example.ac.id')->first()->peran);
    }

    /* ---------- PB-04 ---------- */
    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login', ['next' => '/admin']));
        $this->get('/admin/dosen')->assertRedirect(route('login', ['next' => '/admin/dosen']));
        $this->get('/admin/segera/pengguna')->assertRedirect();
        $this->post('/admin/dosen', [])->assertRedirect(route('login'));
        $this->delete('/admin/dosen/1')->assertRedirect(route('login'));
    }

    public function test_matriks_peran(): void
    {
        $cases = [
            'reviewer' => ['/admin/kegiatan' => 200, '/admin/dosen' => 403, '/admin/mahasiswa' => 403],
            'editor' => ['/admin/kegiatan' => 200, '/admin/dosen' => 403, '/admin/profil' => 403, '/admin/segera/pengguna' => 403],
            'dosen' => ['/admin/dosen' => 200, '/admin/riset' => 200, '/admin/mahasiswa' => 403, '/admin/kegiatan' => 403],
            'admin' => ['/admin/profil' => 200, '/admin/alumni' => 200, '/admin/segera/pengguna' => 403],
            'super_admin' => ['/admin/segera/pengguna' => 200, '/admin/mahasiswa' => 200],
        ];
        foreach ($cases as $peran => $paths) {
            $user = $this->akun($peran);
            foreach ($paths as $path => $status) {
                $this->actingAs($user)->get($path)->assertStatus($status);
            }
        }
    }

    public function test_aksi_tulis_dosen_hanya_admin(): void
    {
        $dosen = $this->akun('dosen');
        $this->actingAs($dosen)->post('/admin/dosen', ['nama' => 'X'])->assertForbidden();
        $this->actingAs($dosen)->delete('/admin/dosen/1')->assertForbidden();
        $this->actingAs($this->akun('editor'))->delete('/admin/dosen/1')->assertForbidden();
    }

    public function test_slug_tak_dikenal_404(): void
    {
        $this->actingAs($this->akun('super_admin'))->get('/admin/segera/tidak-ada')->assertNotFound();
    }

    public function test_route_admin_tak_terdaftar_ditolak_default(): void
    {
        Route::middleware(['web', 'auth', 'access'])->get('/admin/baru', fn () => 'x')->name('admin.baru');
        $this->actingAs($this->akun('super_admin'))->get('/admin/baru')->assertForbidden();
    }

    public function test_halaman_admin_no_store(): void
    {
        $r = $this->actingAs($this->akun('super_admin'))->get('/admin');
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
    }

    public function test_halaman_publik_terbuka(): void
    {
        foreach (['/', '/profil', '/dosen', '/dosen/detail', '/mahasiswa', '/kegiatan', '/riset', '/alumni', '/kurikulum',
                  '/pmb', '/kalender', '/layanan', '/formulir', '/formulir/tracer-study',
                  '/formulir/saran-pengaduan', '/login'] as $p) {
            $this->get($p)->assertOk();
        }
        // sejak PB-20, URL prototipe lama /kegiatan/detail dialihkan ke daftar kegiatan
        $this->get('/kegiatan/detail')->assertRedirect('/kegiatan');
        $this->get('/dosen/999')->assertNotFound();
        $this->get('/kegiatan/999')->assertNotFound();
        $this->get('/formulir/tidak-ada')->assertNotFound();
    }

    /* ---------- PB-03 ---------- */
    public function test_login_sukses_dan_logout(): void
    {
        $this->masuk('admin')->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
        $this->get('/admin')->assertOk()->assertSee('Admin Prodi');
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/admin')->assertRedirect();
    }

    public function test_akun_awal_super_admin_bisa_login(): void
    {
        $this->post('/login', ['email' => 'admin@prodi.example.ac.id', 'password' => 'Admin#Prodi2026'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertOk()->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->component('Admin/Dashboard')
            ->where('auth.user.peran_label', 'Super Admin')
            ->where('menu.admin', fn ($m) => collect($m)->flatten(1)->contains('label', 'Pengguna & Hak Akses')));
    }

    public function test_ingat_saya_menyimpan_cookie_remember(): void
    {
        $r = $this->masuk('admin', ['ingat' => '1']);
        $r->assertRedirect(route('admin.dashboard'));
        $r->assertCookie(auth()->guard()->getRecallerName());
    }

    public function test_password_tersimpan_sebagai_hash(): void
    {
        $u = $this->akun('dosen');
        $this->assertNotSame(self::PW, $u->fresh()->getRawOriginal('password_hash'));
        $this->assertTrue(Hash::check(self::PW, $u->fresh()->password_hash));
    }

    public function test_salah_password_pesan_generik(): void
    {
        $this->akun('dosen');
        $this->post('/login', ['email' => 'dosen@t.test', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
        $this->post('/login', ['email' => 'tidakada@t.test', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
        $this->assertGuest();
    }

    public function test_peran_tanpa_panel_admin_ditolak_saat_login(): void
    {
        foreach (['mahasiswa'] as $peran) {   // reviewer kini punya panel (PB-20)
            $this->masuk($peran)->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_terkunci_setelah_5_gagal(): void
    {
        $this->akun('dosen');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'dosen@t.test', 'password' => 'salah']);
        }
        $this->post('/login', ['email' => 'dosen@t.test', 'password' => self::PW])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('email'));
    }

    public function test_akun_nonaktif_ditolak(): void
    {
        $this->akun('dosen', aktif: false);
        $this->post('/login', ['email' => 'dosen@t.test', 'password' => self::PW])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_sesi_dicabut_saat_akun_dinonaktifkan(): void
    {
        $this->masuk('admin');
        User::where('email', 'admin@t.test')->update(['aktif' => false]);
        $this->app['auth']->forgetGuards();
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_next_internal_dipakai(): void
    {
        $this->masuk('admin', ['next' => '/admin/dosen'])->assertRedirect(url('/admin/dosen'));
    }

    public function test_open_redirect_https_diblok(): void
    {
        $this->masuk('admin', ['next' => 'https://jahat.example/'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_open_redirect_protocol_relative_diblok(): void
    {
        $this->masuk('admin', ['next' => '//jahat.example'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_sudah_login_tidak_bisa_buka_halaman_login(): void
    {
        $this->masuk('dosen');
        $this->get('/login')->assertRedirect(route('admin.dashboard'));
    }

    public function test_menu_sesuai_peran(): void
    {
        $labels = fn ($m) => collect($m)->flatten(1)->pluck('label')->all();
        $this->actingAs($this->akun('editor'))->get('/admin')->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->where('menu.admin', fn ($m) => in_array('Kegiatan', $labels($m), true)
                && ! in_array('Data Dosen', $labels($m), true)
                && ! in_array('Pengguna & Hak Akses', $labels($m), true)));
        $this->actingAs($this->akun('admin'))->get('/admin')->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->where('menu.admin', fn ($m) => in_array('Data Dosen', $labels($m), true)
                && ! in_array('Pengguna & Hak Akses', $labels($m), true)));
    }

    /* ---------- PB-02 ---------- */
    public function test_header_footer_komponen_tunggal_dan_menu_aktif(): void
    {
        $pages = [
            '/' => ['Publik/Index', 'public.index'],
            '/profil' => ['Publik/Profil', 'public.profil'],
            '/dosen' => ['Publik/Dosen/Index', 'public.dosen'],
            '/mahasiswa' => ['Publik/Mahasiswa', 'public.mahasiswa'],
            '/kegiatan' => ['Publik/Kegiatan/Index', 'public.kegiatan'],
            '/riset' => ['Publik/Riset', 'public.riset'],
            '/alumni' => ['Publik/Alumni', 'public.alumni'],
        ];
        foreach ($pages as $path => [$component, $routeName]) {
            $this->get($path)->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
                ->component($component)
                ->where('menu.publik', fn ($m) => collect($m)->contains(fn ($x) => $x['href'] === route($routeName) && $x['current']))
                ->has('site')->has('url'));
        }
    }

    /* ---------- PB-05: tambah & hapus dosen ---------- */
    public function test_admin_tambah_dosen_lalu_tampil_publik(): void
    {
        $this->actingAs($this->akun('admin'))->post('/admin/dosen', [
            'nama' => 'Dosen Uji', 'email' => 'uji@del.ac.id', 'nidn' => '0101010101',
            'status_kepegawaian' => 'tetap', 'sertifikasi_dosen' => '0', 'tampil_publik' => '1',
            'pendidikan' => ['S1' => ['perguruan_tinggi' => 'IT Del', 'program_studi' => 'Informatika', 'tahun_lulus' => 2015]],
        ])->assertRedirect(route('admin.dosen'))->assertSessionHas('ok');

        $this->assertDatabaseHas('dosen', ['nidn' => '0101010101', 'nama' => 'Dosen Uji']);
        $this->assertDatabaseHas('riwayat_pendidikan_dosen', ['jenjang' => 'S1', 'institusi' => 'IT Del']);
        $this->get('/dosen')->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->where('dosen', fn ($d) => collect($d)->contains(fn ($x) => str_contains($x['nama_lengkap'], 'Dosen Uji'))));
    }

    public function test_nidn_ganda_ditolak(): void
    {
        $this->seed(ContohDataSeeder::class);
        $this->actingAs($this->akun('admin'))->post('/admin/dosen', [
            'nama' => 'Kembar', 'email' => 'k@del.ac.id', 'nidn' => '0011028801',
            'status_kepegawaian' => 'tetap', 'sertifikasi_dosen' => '0',
        ])->assertSessionHasErrors('nidn');
    }

    public function test_hapus_dosen_tanpa_rekam_jejak(): void
    {
        $this->seed(ContohDataSeeder::class);
        $id = DB::table('dosen')->where('nidn', '0033049103')->value('id');   // Rina: belum ada rekam jejak

        $this->actingAs($this->akun('admin'))->delete("/admin/dosen/{$id}")
            ->assertRedirect(route('admin.dosen'))->assertSessionHas('ok');
        $this->assertDatabaseMissing('dosen', ['id' => $id]);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'hapus', 'modul' => 'dosen', 'entitas_id' => $id]);
    }

    public function test_hapus_dosen_dengan_rekam_jejak_ditolak(): void
    {
        $this->seed(ContohDataSeeder::class);
        $id = DB::table('dosen')->where('nidn', '0011028801')->value('id');   // Budi: punya penelitian & publikasi

        $this->actingAs($this->akun('admin'))->delete("/admin/dosen/{$id}")
            ->assertRedirect(route('admin.dosen'))->assertSessionHasErrors('hapus');
        $this->assertDatabaseHas('dosen', ['id' => $id]);
        $this->assertTrue(DB::table('penelitian')->where('dosen_id', $id)->exists());
    }
}
