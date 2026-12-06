<?php

namespace Tests\Feature;

use App\Services\Oidc\GalatOidc;
use App\Services\Oidc\OidcClient;
use App\Services\Oidc\Pkce;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * OIDC Langkah A · OidcClient (discovery, PKCE, tukar token, validasi id_token, UserInfo).
 * Semua HTTP dipalsukan (Http::fake); kunci RSA dibuat saat test, bukan kunci asli SDI.
 */
class OidcClientTest extends TestCase
{
    private const ISSUER = 'https://sdi.test/api/openId';
    private const CLIENT = 'klien-uji';

    private string $kunciPrivat;
    private array $jwk;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['services.sdi' => [
            'issuer' => self::ISSUER, 'client_id' => self::CLIENT, 'client_secret' => 'rahasia-uji',
            'redirect' => 'http://localhost/auth/openid/callback', 'scope' => 'openid email profile groups',
            'client_auth' => 'post', 'cache_detik' => 3600, 'leeway_detik' => 60, 'timeout' => 5,
        ]]);
        [$this->kunciPrivat, $this->jwk] = $this->buatKunci('kunci-1');
    }

    // ---------- helper ----------

    /**
     * Kunci RSA khusus test dari tests/Fixtures/oidc (bukan kunci SDI). Tidak memakai
     * openssl_pkey_new() karena di PHP Windows fungsi itu gagal bila openssl.cnf tidak ada.
     */
    private function buatKunci(string $kid, int $nomor = 1): array
    {
        $pem = file_get_contents(base_path("tests/Fixtures/oidc/kunci-uji-{$nomor}.pem"));
        $d = openssl_pkey_get_details(openssl_pkey_get_private($pem))['rsa'];

        return [$pem, ['kty' => 'RSA', 'use' => 'sig', 'alg' => 'RS256', 'kid' => $kid,
            'n' => Pkce::base64url($d['n']), 'e' => Pkce::base64url($d['e'])]];
    }

    private function palsukanIdp(?array $jwks = null, ?array $token = null): void
    {
        Http::fake([
            self::ISSUER . '/.well-known/openid-configuration' => Http::response([
                'issuer' => self::ISSUER,
                'authorization_endpoint' => self::ISSUER . '/authorize',
                'token_endpoint' => self::ISSUER . '/token',
                'userinfo_endpoint' => self::ISSUER . '/userinfo',
                'jwks_uri' => self::ISSUER . '/jwks',
            ]),
            self::ISSUER . '/jwks' => Http::response($jwks ?? ['keys' => [$this->jwk]]),
            self::ISSUER . '/token' => Http::response($token ?? ['id_token' => 'x.y.z', 'access_token' => 'akses', 'token_type' => 'Bearer']),
            self::ISSUER . '/userinfo' => Http::response(['sub' => 'dosen-1', 'groups' => ['Dosen']]),
        ]);
    }

    private function idToken(array $ubah = [], ?string $kunci = null, string $kid = 'kunci-1', string $alg = 'RS256'): string
    {
        $klaim = array_merge([
            'iss' => self::ISSUER, 'aud' => self::CLIENT, 'sub' => 'dosen-1', 'nonce' => 'nonce-uji',
            'iat' => time(), 'exp' => time() + 300, 'email' => 'dosen@del.ac.id',
        ], $ubah);
        $klaim = array_filter($klaim, fn ($v) => $v !== null);

        return JWT::encode($klaim, $kunci ?? $this->kunciPrivat, $alg, $kid);
    }

    private function klien(): OidcClient
    {
        return OidcClient::dariConfig();
    }

    private function harusGagal(callable $aksi, string $jenis = 'token_tidak_valid'): void
    {
        try {
            $aksi();
            $this->fail('Seharusnya ditolak.');
        } catch (GalatOidc $e) {
            $this->assertSame($jenis, $e->jenis);
        }
    }

    // ---------- discovery ----------

    public function test_discovery_di_cache_dan_hanya_diambil_sekali(): void
    {
        $this->palsukanIdp();
        $this->klien()->discovery();
        $d = $this->klien()->discovery();

        $this->assertSame(self::ISSUER . '/token', $d['token_endpoint']);
        Http::assertSentCount(1);
    }

    public function test_discovery_dengan_issuer_berbeda_ditolak(): void
    {
        Http::fake(['*' => Http::response(['issuer' => 'https://palsu.test', 'authorization_endpoint' => 'https://palsu.test/a',
            'token_endpoint' => 'https://palsu.test/t', 'jwks_uri' => 'https://palsu.test/j'])]);
        $this->harusGagal(fn () => $this->klien()->discovery(), 'discovery');
    }

    public function test_tanpa_konfigurasi_tidak_memanggil_idp(): void
    {
        Http::fake();
        config(['services.sdi.client_id' => null]);
        $this->assertFalse($this->klien()->terkonfigurasi());
        $this->harusGagal(fn () => $this->klien()->discovery(), 'konfigurasi');
        Http::assertNothingSent();
    }

    // ---------- permintaan login (PKCE) ----------

    public function test_url_login_memuat_pkce_s256_state_nonce_tanpa_verifier(): void
    {
        $this->palsukanIdp();
        $p = $this->klien()->buatPermintaanLogin();
        parse_str(parse_url($p['url'], PHP_URL_QUERY), $q);

        $this->assertStringStartsWith(self::ISSUER . '/authorize?', $p['url']);
        $this->assertSame('code', $q['response_type']);
        $this->assertSame(self::CLIENT, $q['client_id']);
        $this->assertSame('openid email profile groups', $q['scope']);
        $this->assertSame('S256', $q['code_challenge_method']);
        $this->assertSame(Pkce::challenge($p['verifier']), $q['code_challenge']);
        $this->assertSame($p['state'], $q['state']);
        $this->assertSame($p['nonce'], $q['nonce']);
        $this->assertStringNotContainsString($p['verifier'], $p['url']);
        $this->assertStringNotContainsString('rahasia-uji', $p['url']);
        $this->assertGreaterThanOrEqual(43, strlen($p['verifier']));
        $this->assertNotSame($p['state'], $this->klien()->buatPermintaanLogin()['state']);
    }

    public function test_challenge_sesuai_contoh_rfc7636(): void
    {
        // RFC 7636 Lampiran B
        $this->assertSame('E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM',
            Pkce::challenge('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk'));
    }

    // ---------- tukar code ----------

    public function test_tukar_code_mengirim_verifier_redirect_dan_secret_di_body(): void
    {
        $this->palsukanIdp();
        $hasil = $this->klien()->tukarCode('kode-1', 'verifier-1', 'http://localhost/auth/openid/callback');

        $this->assertSame('x.y.z', $hasil['id_token']);
        Http::assertSent(fn (Request $r) => $r->url() === self::ISSUER . '/token'
            && $r->method() === 'POST'
            && $r['grant_type'] === 'authorization_code'
            && $r['code'] === 'kode-1'
            && $r['code_verifier'] === 'verifier-1'
            && $r['redirect_uri'] === 'http://localhost/auth/openid/callback'
            && $r['client_id'] === self::CLIENT
            && $r['client_secret'] === 'rahasia-uji');
    }

    public function test_tukar_code_mode_basic_tidak_menaruh_secret_di_body(): void
    {
        config(['services.sdi.client_auth' => 'basic']);
        $this->palsukanIdp();
        $this->klien()->tukarCode('kode-1', 'verifier-1', 'http://localhost/auth/openid/callback');

        Http::assertSent(fn (Request $r) => $r->url() === self::ISSUER . '/token'
            && !isset($r['client_secret'])
            && $r->hasHeader('Authorization', 'Basic ' . base64_encode(self::CLIENT . ':rahasia-uji')));
    }

    public function test_tukar_code_gagal_tidak_membocorkan_code_atau_secret(): void
    {
        Http::fake([
            self::ISSUER . '/.well-known/openid-configuration' => Http::response(['issuer' => self::ISSUER,
                'authorization_endpoint' => self::ISSUER . '/authorize', 'token_endpoint' => self::ISSUER . '/token', 'jwks_uri' => self::ISSUER . '/jwks']),
            self::ISSUER . '/token' => Http::response(['error' => 'invalid_grant', 'error_description' => 'kode-rahasia-xyz salah'], 400),
        ]);
        try {
            $this->klien()->tukarCode('kode-rahasia-xyz', 'verifier-1', 'http://localhost/auth/openid/callback');
            $this->fail('Seharusnya gagal.');
        } catch (GalatOidc $e) {
            $this->assertSame('tukar_token', $e->jenis);
            $this->assertStringContainsString('invalid_grant', $e->getMessage());
            $this->assertStringNotContainsString('kode-rahasia-xyz', $e->getMessage());
            $this->assertStringNotContainsString('rahasia-uji', $e->getMessage());
        }
    }

    // ---------- validasi id_token ----------

    public function test_id_token_valid_diterima(): void
    {
        $this->palsukanIdp();
        $klaim = $this->klien()->validasiIdToken($this->idToken(), 'nonce-uji');

        $this->assertSame('dosen-1', $klaim['sub']);
        $this->assertSame('dosen@del.ac.id', $klaim['email']);
    }

    public function test_nonce_salah_ditolak(): void
    {
        $this->palsukanIdp();
        $this->harusGagal(fn () => $this->klien()->validasiIdToken($this->idToken(), 'nonce-lain'));
        $this->harusGagal(fn () => $this->klien()->validasiIdToken($this->idToken(['nonce' => null]), 'nonce-uji'));
    }

    public function test_issuer_salah_ditolak(): void
    {
        $this->palsukanIdp();
        $this->harusGagal(fn () => $this->klien()->validasiIdToken($this->idToken(['iss' => 'https://palsu.test']), 'nonce-uji'));
    }

    public function test_audiens_salah_ditolak(): void
    {
        $this->palsukanIdp();
        $this->harusGagal(fn () => $this->klien()->validasiIdToken($this->idToken(['aud' => 'aplikasi-lain']), 'nonce-uji'));
        // aud berisi banyak nilai tanpa azp = client_id
        $this->harusGagal(fn () => $this->klien()->validasiIdToken($this->idToken(['aud' => [self::CLIENT, 'lain']]), 'nonce-uji'));
    }

    public function test_token_kedaluwarsa_atau_tanpa_exp_ditolak(): void
    {
        $this->palsukanIdp();
        $this->harusGagal(fn () => $this->klien()->validasiIdToken($this->idToken(['exp' => time() - 3600]), 'nonce-uji'));
        $this->harusGagal(fn () => $this->klien()->validasiIdToken($this->idToken(['exp' => null]), 'nonce-uji'));
    }

    public function test_tanda_tangan_kunci_lain_ditolak(): void
    {
        $this->palsukanIdp();
        [$kunciLain] = $this->buatKunci('kunci-1', 2);
        $this->harusGagal(fn () => $this->klien()->validasiIdToken($this->idToken([], $kunciLain), 'nonce-uji'));
    }

    public function test_algoritma_hs256_dan_none_ditolak(): void
    {
        $this->palsukanIdp();
        $hs = $this->idToken([], 'rahasia-simetris-yang-cukup-panjang-32b', 'kunci-1', 'HS256');
        $this->harusGagal(fn () => $this->klien()->validasiIdToken($hs, 'nonce-uji'));

        [$h, $b] = explode('.', $this->idToken());
        $none = Pkce::base64url(json_encode(['alg' => 'none', 'kid' => 'kunci-1'])) . '.' . $b . '.';
        $this->harusGagal(fn () => $this->klien()->validasiIdToken($none, 'nonce-uji'));
    }

    public function test_kid_baru_memicu_ambil_ulang_jwks_sekali(): void
    {
        [$privBaru, $jwkBaru] = $this->buatKunci('kunci-2', 2);
        $urutan = [['keys' => [$this->jwk]], ['keys' => [$this->jwk, $jwkBaru]]];
        Http::fake([
            self::ISSUER . '/.well-known/openid-configuration' => Http::response(['issuer' => self::ISSUER,
                'authorization_endpoint' => self::ISSUER . '/authorize', 'token_endpoint' => self::ISSUER . '/token', 'jwks_uri' => self::ISSUER . '/jwks']),
            self::ISSUER . '/jwks' => Http::sequence()->push($urutan[0])->push($urutan[1]),
        ]);
        $this->klien()->jwks();   // cache berisi kunci lama saja

        $klaim = $this->klien()->validasiIdToken($this->idToken([], $privBaru, 'kunci-2'), 'nonce-uji');
        $this->assertSame('dosen-1', $klaim['sub']);
    }

    // ---------- UserInfo ----------

    public function test_userinfo_dengan_envelope_dan_sub_sama_dipakai(): void
    {
        Http::fake([
            self::ISSUER . '/.well-known/openid-configuration' => Http::response(['issuer' => self::ISSUER,
                'authorization_endpoint' => self::ISSUER . '/authorize', 'token_endpoint' => self::ISSUER . '/token', 'jwks_uri' => self::ISSUER . '/jwks']),
            self::ISSUER . '/userinfo' => Http::response(['status' => 'success', 'data' => ['sub' => 'dosen-1', 'groups' => ['Dosen']]]),
        ]);
        $info = $this->klien()->userInfo('akses', 'dosen-1');

        $this->assertSame(['Dosen'], $info['groups']);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/userinfo') && $r->hasHeader('Authorization', 'Bearer akses'));
    }

    public function test_userinfo_dengan_sub_berbeda_diabaikan(): void
    {
        $this->palsukanIdp();   // UserInfo membalas sub "dosen-1"
        $this->assertSame([], $this->klien()->userInfo('akses', 'orang-lain'));
    }

    public function test_userinfo_gagal_diabaikan(): void
    {
        // satu Http::fake saja: fake kedua dalam test yang sama TIDAK menimpa yang pertama
        Http::fake([
            self::ISSUER . '/.well-known/openid-configuration' => Http::response(['issuer' => self::ISSUER,
                'authorization_endpoint' => self::ISSUER . '/authorize', 'token_endpoint' => self::ISSUER . '/token', 'jwks_uri' => self::ISSUER . '/jwks']),
            self::ISSUER . '/userinfo' => Http::response(['error' => 'server_error'], 500),
        ]);
        $this->assertSame([], $this->klien()->userInfo('akses', 'dosen-1'));
        $this->assertSame([], $this->klien()->userInfo('', 'dosen-1'));   // tanpa access_token: tidak memanggil IdP
    }
}
