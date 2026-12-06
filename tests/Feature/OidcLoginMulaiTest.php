<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\OidcController;
use App\Models\Role;
use App\Models\User;
use App\Services\Oidc\Pkce;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/**
 * OIDC Langkah B · Route mulai login dosen (GET /auth/openid/redirect).
 * Data login sementara (state, nonce, verifier) disimpan di session SEBELUM redirect ke SDI.
 */
class OidcLoginMulaiTest extends TestCase
{
    use RefreshDatabase;

    private const ISSUER = 'https://sdi.test/api/openId';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['services.sdi' => [
            'issuer' => self::ISSUER, 'client_id' => 'klien-uji', 'client_secret' => 'rahasia-uji',
            'redirect' => 'http://localhost/auth/openid/callback', 'scope' => 'openid email profile groups',
            'client_auth' => 'post', 'cache_detik' => 3600, 'leeway_detik' => 60, 'timeout' => 5,
        ]]);
    }

    private function palsukanDiscovery(int $status = 200): void
    {
        Http::fake([self::ISSUER . '/.well-known/openid-configuration' => Http::response([
            'issuer' => self::ISSUER,
            'authorization_endpoint' => self::ISSUER . '/authorize',
            'token_endpoint' => self::ISSUER . '/token',
            'jwks_uri' => self::ISSUER . '/jwks',
        ], $status)]);
    }

    public function test_mulai_login_menyimpan_session_lalu_redirect_ke_sdi(): void
    {
        $this->palsukanDiscovery();
        $res = $this->get(route('login.oidc'));

        $res->assertRedirect();
        $lokasi = $res->headers->get('Location');
        $this->assertStringStartsWith(self::ISSUER . '/authorize?', $lokasi);

        $s = session(OidcController::SESSION);
        $this->assertIsArray($s);
        foreach (['state', 'nonce', 'verifier', 'redirect_uri', 'dibuat'] as $k) {
            $this->assertNotEmpty($s[$k], "session OIDC tidak memuat {$k}");
        }

        parse_str(parse_url($lokasi, PHP_URL_QUERY), $q);
        $this->assertSame($s['state'], $q['state']);
        $this->assertSame($s['nonce'], $q['nonce']);
        $this->assertSame(Pkce::challenge($s['verifier']), $q['code_challenge']);
        $this->assertSame('S256', $q['code_challenge_method']);
        $this->assertSame('http://localhost/auth/openid/callback', $q['redirect_uri']);
        // verifier & secret tidak pernah ikut ke browser
        $this->assertStringNotContainsString($s['verifier'], $lokasi);
        $this->assertStringNotContainsString('rahasia-uji', $lokasi);
    }

    public function test_mulai_login_kedua_menimpa_state_lama(): void
    {
        $this->palsukanDiscovery();
        $this->get(route('login.oidc'));
        $lama = session(OidcController::SESSION)['state'];
        $this->get(route('login.oidc'));

        $this->assertNotSame($lama, session(OidcController::SESSION)['state']);
    }

    public function test_belum_dikonfigurasi_kembali_ke_login_tanpa_memanggil_sdi(): void
    {
        Http::fake();
        config(['services.sdi.client_id' => null]);

        $this->get(route('login.oidc'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('oidc_galat');
        $this->assertNull(session(OidcController::SESSION));
        Http::assertNothingSent();
    }

    public function test_sdi_tidak_bisa_dihubungi_kembali_ke_login_dengan_pesan(): void
    {
        $this->palsukanDiscovery(503);

        $this->get(route('login.oidc'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('oidc_galat', fn ($p) => str_contains($p, 'tidak dapat dihubungi'));
        $this->assertNull(session(OidcController::SESSION));
    }

    public function test_pengguna_yang_sudah_login_tidak_memulai_login_sdi(): void
    {
        Http::fake();
        $admin = User::forceCreate(['nama' => 'Admin', 'email' => 'admin-b@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);

        $this->actingAs($admin)->get(route('login.oidc'))->assertRedirect(route('admin.dashboard'));
        Http::assertNothingSent();
    }

    public function test_halaman_login_menampilkan_tombol_sdi_tanpa_membocorkan_rahasia(): void
    {
        Http::fake();
        $res = $this->get(route('login'));

        $res->assertInertia(fn (Halaman $h) => $h->component('Auth/Login')
            ->where('url.login_oidc', route('login.oidc')));
        $res->assertDontSee('rahasia-uji');
        $res->assertDontSee('klien-uji');
        // halaman login tidak memanggil SDI (permintaan HTTP lain, mis. render SSR Inertia, tidak dihitung)
        Http::assertNotSent(fn ($r) => str_starts_with($r->url(), self::ISSUER));
    }

    public function test_tombol_sdi_disembunyikan_bila_belum_dikonfigurasi(): void
    {
        config(['services.sdi.issuer' => '']);

        $this->get(route('login'))->assertInertia(fn (Halaman $h) => $h->component('Auth/Login')
            ->where('url.login_oidc', null));
    }

    public function test_form_login_lokal_admin_tetap_ada_dan_tidak_berubah(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertInertia(fn (Halaman $h) => $h->component('Auth/Login')->where('urlLoginStore', route('login.store')));
    }
}
