<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\OidcController;
use App\Models\Role;
use App\Models\User;
use App\Services\Oidc\Pkce;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as PermintaanHttp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * OIDC Langkah C · Callback /auth/openid/callback + kolom auth_provider/oidc_sub.
 * HTTP ke SDI dipalsukan; id_token ditandatangani kunci RSA khusus test (tests/Fixtures/oidc).
 */
class OidcCallbackTest extends TestCase
{
    use RefreshDatabase;

    private const ISSUER = 'https://sdi.test/api/openId';
    private const CLIENT = 'klien-uji';
    private const REDIRECT = 'http://localhost/auth/openid/callback';

    private string $kunciPrivat;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['services.sdi' => [
            'issuer' => self::ISSUER, 'client_id' => self::CLIENT, 'client_secret' => 'rahasia-uji',
            'redirect' => self::REDIRECT, 'scope' => 'openid email profile groups',
            'client_auth' => 'post', 'cache_detik' => 3600, 'leeway_detik' => 60, 'timeout' => 5,
        ]]);
        $this->kunciPrivat = file_get_contents(base_path('tests/Fixtures/oidc/kunci-uji-1.pem'));
    }

    // ---------- helper ----------

    private function jwk(): array
    {
        $d = openssl_pkey_get_details(openssl_pkey_get_private($this->kunciPrivat))['rsa'];

        return ['kty' => 'RSA', 'use' => 'sig', 'alg' => 'RS256', 'kid' => 'kunci-1',
            'n' => Pkce::base64url($d['n']), 'e' => Pkce::base64url($d['e'])];
    }

    private function idToken(array $ubah = []): string
    {
        $klaim = array_merge(['iss' => self::ISSUER, 'aud' => self::CLIENT, 'sub' => 'sub-dosen-1',
            'nonce' => 'nonce-uji', 'iat' => time(), 'exp' => time() + 300, 'email' => 'dosen.sdi@del.ac.id'], $ubah);

        return JWT::encode($klaim, $this->kunciPrivat, 'RS256', 'kunci-1');
    }

    private function palsukanSdi(?string $idToken = null, int $statusToken = 200): void
    {
        Http::fake([
            self::ISSUER . '/.well-known/openid-configuration' => Http::response([
                'issuer' => self::ISSUER, 'authorization_endpoint' => self::ISSUER . '/authorize',
                'token_endpoint' => self::ISSUER . '/token', 'userinfo_endpoint' => self::ISSUER . '/userinfo',
                'jwks_uri' => self::ISSUER . '/jwks',
            ]),
            self::ISSUER . '/jwks' => Http::response(['keys' => [$this->jwk()]]),
            self::ISSUER . '/token' => $statusToken === 200
                ? Http::response(['id_token' => $idToken ?? $this->idToken(), 'access_token' => 'akses-uji', 'token_type' => 'Bearer'])
                : Http::response(['error' => 'invalid_grant'], $statusToken),
            self::ISSUER . '/userinfo' => Http::response(['sub' => 'sub-dosen-1', 'groups' => ['Dosen']]),
        ]);
    }

    private function sesiLogin(array $ubah = []): array
    {
        return [OidcController::SESSION => array_merge([
            'state' => 'state-uji', 'nonce' => 'nonce-uji', 'verifier' => 'verifier-uji-0123456789012345678901234567890123',
            'redirect_uri' => self::REDIRECT, 'dibuat' => now()->getTimestamp(),
        ], $ubah)];
    }

    private function panggilCallback(array $query = ['code' => 'kode-uji', 'state' => 'state-uji'])
    {
        return $this->get(route('login.oidc.callback', $query));
    }

    private function buatAkunSdi(string $sub = 'sub-dosen-1', string $peran = 'dosen', bool $aktif = true): User
    {
        return User::forceCreate(['nama' => 'Dosen SDI', 'email' => 'dosen.sdi@del.ac.id', 'password_hash' => 'Acak#' . bin2hex(random_bytes(16)),
            'role_id' => Role::where('kode', $peran)->value('id'), 'aktif' => $aktif, 'auth_provider' => 'oidc', 'oidc_sub' => $sub]);
    }

    /** Sejak Langkah D akun SDI harus tetap memenuhi syarat dosen: di sini lewat email di tabel dosen. */
    private function dosenDiTabel(string $email = 'dosen.sdi@del.ac.id'): void
    {
        DB::table('dosen')->insert(['nidn' => '0099887766', 'nama' => 'Dosen SDI', 'email' => $email,
            'status_kepegawaian' => 'tetap', 'aktif' => true, 'tampil_publik' => true]);
    }

    private function ditolak($res, ?string $pesan = null): void
    {
        $res->assertRedirect(route('login'));
        $res->assertSessionHas('oidc_galat', fn ($p) => $pesan === null || str_contains($p, $pesan));
        $this->assertGuest();
        $this->assertNull(session(OidcController::SESSION), 'data login sementara harus dihapus');
    }

    private function ditolakAkses($res): void
    {
        $res->assertForbidden();
        $res->assertSee('Akses Ditolak');
        $res->assertSee(OidcController::PESAN_TANPA_AKSES);
        $this->assertGuest();
        $this->assertNull(session(OidcController::SESSION), 'data login sementara harus dihapus');
    }

    // ---------- migrasi ----------

    public function test_akun_lama_otomatis_local(): void
    {
        $this->assertSame(0, DB::table('users')->where('auth_provider', '<>', 'local')->count());
        $this->assertSame(0, DB::table('users')->whereNotNull('oidc_sub')->count());
        $this->assertGreaterThan(0, DB::table('users')->count());
    }

    public function test_akun_lokal_dan_sdi_boleh_memakai_email_sama(): void
    {
        $admin = User::forceCreate(['nama' => 'Admin', 'email' => 'dosen.sdi@del.ac.id', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
        $sdi = $this->buatAkunSdi();

        $this->assertNotSame($admin->id, $sdi->id);
        $this->assertSame('local', $admin->fresh()->auth_provider);
    }

    // ---------- penolakan ----------

    public function test_error_dari_sdi_ditolak_tanpa_menukar_code(): void
    {
        Http::fake();
        $this->ditolak($this->withSession($this->sesiLogin())->panggilCallback(['error' => 'access_denied', 'state' => 'state-uji']), 'dibatalkan');
        Http::assertNothingSent();
    }

    public function test_state_salah_ditolak_tanpa_menukar_code(): void
    {
        Http::fake();
        $this->ditolak($this->withSession($this->sesiLogin())->panggilCallback(['code' => 'kode-uji', 'state' => 'state-lain']), 'tidak valid');
        Http::assertNothingSent();
    }

    public function test_callback_tanpa_sesi_login_ditolak(): void
    {
        Http::fake();
        $this->ditolak($this->panggilCallback(), 'tidak valid');
        Http::assertNothingSent();
    }

    public function test_state_tidak_bisa_dipakai_dua_kali(): void
    {
        $this->buatAkunSdi();
        $this->dosenDiTabel();
        $this->palsukanSdi();
        $this->withSession($this->sesiLogin())->panggilCallback()->assertRedirect(route('admin.dashboard'));
        $this->post(route('logout'));

        $this->ditolak($this->panggilCallback(), 'tidak valid');   // sesi login sudah dihapus
    }

    public function test_sesi_login_kedaluwarsa_ditolak(): void
    {
        Http::fake();
        $this->ditolak($this->withSession($this->sesiLogin(['dibuat' => now()->getTimestamp() - 601]))->panggilCallback(), 'kedaluwarsa');
        Http::assertNothingSent();
    }

    public function test_nonce_salah_ditolak(): void
    {
        $this->buatAkunSdi();
        $this->palsukanSdi($this->idToken(['nonce' => 'nonce-lain']));
        $this->ditolak($this->withSession($this->sesiLogin())->panggilCallback(), 'tidak dapat diverifikasi');
    }

    public function test_penukaran_code_gagal_ditolak_dan_log_tanpa_code(): void
    {
        Log::spy();
        $this->palsukanSdi(null, 400);
        $this->ditolak($this->withSession($this->sesiLogin())->panggilCallback(), 'gagal diproses');

        Log::shouldHaveReceived('warning')->with('Login SDI gagal', ['jenis' => 'tukar_token'])->once();
    }

    public function test_akun_sdi_belum_terdaftar_ditolak_tanpa_akses(): void
    {
        $this->palsukanSdi(); // mis. mahasiswa / dosen yang belum ditautkan
        $jumlah = User::count();

        $this->ditolakAkses($this->withSession($this->sesiLogin())->panggilCallback());
        $this->assertSame($jumlah, User::count(), 'Langkah C tidak membuat akun otomatis');
    }

    public function test_akun_sdi_nonaktif_atau_bukan_dosen_ditolak(): void
    {
        $this->palsukanSdi();
        $u = $this->buatAkunSdi(aktif: false);
        $this->ditolakAkses($this->withSession($this->sesiLogin())->panggilCallback());

        $u->forceFill(['aktif' => true, 'role_id' => Role::where('kode', 'admin')->value('id')])->save();
        $this->ditolakAkses($this->withSession($this->sesiLogin())->panggilCallback());
    }

    public function test_email_sama_dengan_admin_lokal_tidak_menyentuh_akun_admin(): void
    {
        $admin = User::forceCreate(['nama' => 'Admin', 'email' => 'dosen.sdi@del.ac.id', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
        $hashLama = $admin->fresh()->password_hash;
        $this->palsukanSdi();   // id_token ber-email sama dengan admin lokal, tapi belum ada akun SDI

        $this->ditolakAkses($this->withSession($this->sesiLogin())->panggilCallback());
        $a = $admin->fresh();
        $this->assertSame('local', $a->auth_provider);
        $this->assertNull($a->oidc_sub);
        $this->assertSame($hashLama, $a->password_hash);
        $this->assertSame('admin', $a->peran);
    }

    public function test_reverse_proxy_https_headers_dipercaya_saat_trusted_proxies_diatur(): void
    {
        config(['trustedproxy.proxies' => '*']);
        $res = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'informatika.del.ac.id',
            'X-Forwarded-Port' => '443',
        ])->get('/login');

        $res->assertOk();
        $this->assertSame('https://informatika.del.ac.id/auth/openid/callback', route('login.oidc.callback'));
    }

    // ---------- berhasil ----------

    public function test_dosen_sdi_terdaftar_berhasil_login_dengan_session_baru(): void
    {
        $dosen = $this->buatAkunSdi();
        $this->dosenDiTabel();
        $this->palsukanSdi();
        $this->withSession($this->sesiLogin());
        $idLama = session()->getId();

        $this->panggilCallback()->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($dosen);
        $this->assertNotSame($idLama, session()->getId(), 'session ID harus diganti sebelum login');
        $this->assertNull(session(OidcController::SESSION));
        $this->assertNotNull($dosen->fresh()->terakhir_login);
        $this->assertDatabaseHas('log_aktivitas', ['user_id' => $dosen->id, 'aksi' => 'login']);

        Http::assertSent(fn (PermintaanHttp $r) => $r->url() === self::ISSUER . '/token'
            && $r['code'] === 'kode-uji'
            && $r['code_verifier'] === 'verifier-uji-0123456789012345678901234567890123'
            && $r['redirect_uri'] === self::REDIRECT);

        // middleware peran berlaku sama: dosen bisa buka dashboard, tidak bisa modul khusus admin
        $this->get(route('admin.dashboard'))->assertOk();
    }

    // ---------- login lokal ----------

    public function test_akun_sdi_tidak_bisa_masuk_lewat_form_login_lokal(): void
    {
        User::forceCreate(['nama' => 'Dosen SDI', 'email' => 'sdi.lokal@del.ac.id', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'dosen')->value('id'), 'aktif' => true, 'auth_provider' => 'oidc', 'oidc_sub' => 'sub-x']);

        $this->post(route('login.store'), ['email' => 'sdi.lokal@del.ac.id', 'password' => 'Rahasia#123'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
        $this->assertGuest();
    }

    public function test_admin_lokal_tetap_bisa_login_walau_ada_akun_sdi_dengan_email_sama(): void
    {
        User::forceCreate(['nama' => 'Admin', 'email' => 'dosen.sdi@del.ac.id', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
        $this->buatAkunSdi();

        $this->post(route('login.store'), ['email' => 'dosen.sdi@del.ac.id', 'password' => 'Rahasia#123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertSame('local', auth()->user()->auth_provider);
        $this->assertSame('admin', auth()->user()->peran);
    }

    public function test_password_akun_sdi_tetap_hash(): void
    {
        $u = $this->buatAkunSdi();
        $this->assertTrue(str_starts_with($u->fresh()->password_hash, '$2y$') || str_starts_with($u->fresh()->password_hash, '$argon'));
        $this->assertFalse(Hash::check('', $u->fresh()->password_hash));
    }
}
