<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\OidcController;
use App\Models\Role;
use App\Models\User;
use App\Services\Oidc\PemeriksaPeran;
use App\Services\Oidc\Pkce;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * OIDC Langkah D · PemeriksaPeran: hanya dosen yang boleh masuk lewat SDI, dicek ulang setiap login.
 * Nama grup "Dosen" di test hanyalah contoh — nama grup asli SDI masih PERLU KONFIRMASI.
 */
class OidcPemeriksaPeranTest extends TestCase
{
    use RefreshDatabase;

    private int $nidn = 1000000000;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.sdi.dosen_groups' => ['Dosen'],
            'services.sdi.log_klaim' => false,
            'services.sdi.test_dosen_usernames' => [],
        ]);
    }

    // ---------- helper ----------

    private function periksa(array $klaim): ?User
    {
        return PemeriksaPeran::dariConfig()->periksa($klaim + ['sub' => 'sub-1', 'email' => 'dosen.baru@del.ac.id', 'name' => 'Dosen Baru']);
    }

    private function dosen(string $email, array $ubah = []): int
    {
        return DB::table('dosen')->insertGetId(array_merge([
            'nidn' => (string) ++$this->nidn, 'nama' => 'Dosen Tabel', 'email' => $email,
            'status_kepegawaian' => 'tetap', 'aktif' => true, 'tampil_publik' => true,
        ], $ubah));
    }

    private function adminLokal(string $email): User
    {
        return User::forceCreate(['nama' => 'Admin Lokal', 'email' => $email, 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
    }

    // ---------- dosen diterima ----------

    public function test_dosen_lewat_grup_dibuatkan_akun_sdi_berperan_dosen(): void
    {
        $u = $this->periksa(['groups' => ['Dosen', 'Pegawai']]);

        $this->assertNotNull($u);
        $this->assertSame('dosen', $u->peran);
        $this->assertSame('oidc', $u->auth_provider);
        $this->assertSame('sub-1', $u->oidc_sub);
        $this->assertSame('dosen.baru@del.ac.id', $u->email);
        $this->assertSame('Dosen Baru', $u->nama);
    }

    public function test_format_grup_fleksibel_dan_tidak_peka_huruf(): void
    {
        $p = PemeriksaPeran::dariConfig();
        $this->assertSame(['dosen', 'Staf'], $p->grup(['groups' => 'dosen, Staf']));
        $this->assertSame(['DOSEN'], $p->grup(['groups' => [['name' => 'DOSEN']]]));
        $this->assertNotNull($this->periksa(['groups' => 'DOSEN']));
    }

    public function test_dosen_tanpa_grup_dikenali_dari_tabel_dosen_lalu_ditautkan(): void
    {
        config(['services.sdi.dosen_groups' => []]);   // nama grup belum dikonfigurasi
        $dosenId = $this->dosen('Dosen.Baru@del.ac.id');

        $u = $this->periksa(['groups' => []]);

        $this->assertNotNull($u);
        $this->assertSame($u->id, (int) DB::table('dosen')->where('id', $dosenId)->value('user_id'));
    }

    public function test_dosen_lewat_grup_juga_ditautkan_ke_tabel_dosen_bila_email_cocok(): void
    {
        $dosenId = $this->dosen('dosen.baru@del.ac.id');
        $u = $this->periksa(['groups' => ['Dosen']]);

        $this->assertSame($u->id, (int) DB::table('dosen')->where('id', $dosenId)->value('user_id'));
    }

    public function test_login_kedua_memakai_akun_yang_sama(): void
    {
        $a = $this->periksa(['groups' => ['Dosen']]);
        $b = $this->periksa(['groups' => ['Dosen']]);

        $this->assertSame($a->id, $b->id);
        $this->assertSame(1, User::where('auth_provider', 'oidc')->count());
    }

    // ---------- ditolak ----------

    public function test_mahasiswa_ditolak_dan_tidak_dibuatkan_akun(): void
    {
        $jumlah = User::count();
        $this->assertNull($this->periksa(['groups' => ['Mahasiswa'], 'email' => 'ifs23005@students.del.ac.id']));
        $this->assertSame($jumlah, User::count());
    }

    public function test_username_uji_non_production_mengizinkan_mahasiswa_terdaftar_masuk_sebagai_dosen(): void
    {
        config(['services.sdi.dosen_groups' => [], 'services.sdi.test_dosen_usernames' => ['IFS24002', 'ifs24099']]);

        $viaPreferred = $this->periksa([
            'sub' => 'sub-mhs-1',
            'email' => 'ifs24002@students.del.ac.id',
            'preferred_username' => 'ifs24002',
            'groups' => ['Mahasiswa'],
        ]);
        $this->assertNotNull($viaPreferred);
        $this->assertSame('dosen', $viaPreferred->peran);
        $this->assertSame('oidc', $viaPreferred->auth_provider);

        $viaUsername = $this->periksa([
            'sub' => 'sub-mhs-2',
            'email' => 'mhs2@students.del.ac.id',
            'username' => 'IFS24002',
            'groups' => ['Mahasiswa'],
        ]);
        $this->assertNotNull($viaUsername);
        $this->assertSame('dosen', $viaUsername->peran);

        $viaEmailPrefix = $this->periksa([
            'sub' => 'sub-mhs-3',
            'email' => 'IFS24099@students.del.ac.id',
            'groups' => ['Mahasiswa'],
        ]);
        $this->assertNotNull($viaEmailPrefix);
        $this->assertSame('dosen', $viaEmailPrefix->peran);

        $this->assertNull($this->periksa([
            'sub' => 'sub-mhs-4',
            'email' => 'ifs24003@students.del.ac.id',
            'preferred_username' => 'ifs24003',
            'groups' => ['Mahasiswa'],
        ]));
    }

    public function test_username_uji_tidak_mencocokkan_email_belum_terverifikasi(): void
    {
        config(['services.sdi.dosen_groups' => [], 'services.sdi.test_dosen_usernames' => ['ifs24002']]);

        $this->assertNull($this->periksa([
            'sub' => 'sub-unverified',
            'email' => 'ifs24002@students.del.ac.id',
            'email_verified' => false,
            'groups' => ['Mahasiswa'],
        ]));
    }

    public function test_username_uji_diabaikan_saat_environment_production(): void
    {
        config(['services.sdi.dosen_groups' => [], 'services.sdi.test_dosen_usernames' => ['ifs24002']]);
        $this->app->detectEnvironment(fn () => 'production');
        $jumlah = User::count();

        $this->assertNull($this->periksa([
            'sub' => 'sub-prod',
            'email' => 'ifs24002@students.del.ac.id',
            'preferred_username' => 'ifs24002',
            'groups' => ['Mahasiswa'],
        ]));
        $this->assertSame($jumlah, User::count());
    }

    public function test_staf_atau_akun_tanpa_grup_ditolak(): void
    {
        $this->assertNull($this->periksa(['groups' => ['Pegawai']]));
        $this->assertNull($this->periksa([]));
        $this->assertSame(0, User::where('auth_provider', 'oidc')->count());
    }

    public function test_email_belum_terverifikasi_tidak_dipakai_mencocokkan_tabel_dosen(): void
    {
        config(['services.sdi.dosen_groups' => []]);
        $this->dosen('dosen.baru@del.ac.id');

        $this->assertNull($this->periksa(['email_verified' => false]));
    }

    public function test_dosen_nonaktif_di_tabel_tidak_dianggap_dosen(): void
    {
        config(['services.sdi.dosen_groups' => []]);
        $this->dosen('dosen.baru@del.ac.id', ['aktif' => false]);

        $this->assertNull($this->periksa([]));
    }

    public function test_peran_dicek_ulang_setiap_login(): void
    {
        $u = $this->periksa(['groups' => ['Dosen']]);
        $this->assertNotNull($u);

        // grup dosen dicabut di SDI & tidak ada di tabel dosen -> ditolak
        $this->assertNull($this->periksa(['groups' => ['Alumni']]));

        // dinonaktifkan admin -> ditolak walau grup cocok
        $u->forceFill(['aktif' => false])->save();
        $this->assertNull($this->periksa(['groups' => ['Dosen']]));

        // peran diubah jadi admin -> jalur SDI tidak pernah memberi akses admin
        $u->forceFill(['aktif' => true, 'role_id' => Role::where('kode', 'admin')->value('id')])->save();
        $this->assertNull($this->periksa(['groups' => ['Dosen']]));
    }

    public function test_akun_sdi_lain_dengan_email_sama_ditolak_tanpa_digabung(): void
    {
        $this->periksa(['groups' => ['Dosen']]);   // sub-1
        $this->assertNull($this->periksa(['sub' => 'sub-2', 'groups' => ['Dosen']]));
        $this->assertSame(1, User::where('auth_provider', 'oidc')->count());
    }

    // ---------- akun lokal tidak tersentuh ----------

    public function test_admin_lokal_dengan_email_sama_tetap_utuh_dan_akun_sdi_terpisah(): void
    {
        $admin = $this->adminLokal('dosen.baru@del.ac.id');
        $hash = $admin->fresh()->password_hash;

        $u = $this->periksa(['groups' => ['Dosen']]);

        $this->assertNotSame($admin->id, $u->id);
        $a = $admin->fresh();
        $this->assertSame(['local', null, 'admin', $hash], [$a->auth_provider, $a->oidc_sub, $a->peran, $a->password_hash]);
        $this->assertSame('dosen', $u->peran);
    }

    public function test_baris_dosen_milik_akun_lokal_testing_tidak_diambil_alih(): void
    {
        $lokal = User::forceCreate(['nama' => 'Dosen Testing', 'email' => 'dosen.baru@del.ac.id', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'dosen')->value('id'), 'aktif' => true]);
        $dosenId = $this->dosen('dosen.baru@del.ac.id', ['user_id' => $lokal->id]);

        $u = $this->periksa(['groups' => ['Dosen']]);

        $this->assertNotNull($u);
        $this->assertSame($lokal->id, (int) DB::table('dosen')->where('id', $dosenId)->value('user_id'));
    }

    // ---------- log ----------

    public function test_log_klaim_hanya_nama_grup_dan_hanya_bila_diaktifkan(): void
    {
        Log::spy();
        $this->periksa(['groups' => ['Dosen']]);
        Log::shouldNotHaveReceived('info');

        config(['services.sdi.log_klaim' => true]);
        $this->periksa(['sub' => 'sub-9', 'email' => 'lain@del.ac.id', 'groups' => ['Mahasiswa']]);
        Log::shouldHaveReceived('info')->withArgs(function ($pesan, $konteks) {
            $json = json_encode($konteks);

            return $pesan === 'Klaim SDI (OIDC_LOG_KLAIM)'
                && $konteks['groups'] === ['Mahasiswa']
                && !str_contains($json, 'sub-9')
                && !str_contains($json, 'lain@del.ac.id');
        })->once();
    }

    // ---------- lewat callback ----------

    public function test_callback_dosen_baru_lewat_grup_langsung_masuk_dashboard(): void
    {
        Cache::flush();
        $issuer = 'https://sdi.test/api/openId';
        config(['services.sdi' => [
            'issuer' => $issuer, 'client_id' => 'klien-uji', 'client_secret' => 'rahasia-uji',
            'redirect' => 'http://localhost/auth/openid/callback', 'scope' => 'openid email profile groups',
            'client_auth' => 'post', 'cache_detik' => 3600, 'leeway_detik' => 60, 'timeout' => 5,
            'dosen_groups' => ['Dosen'], 'log_klaim' => false,
        ]]);
        $pem = file_get_contents(base_path('tests/Fixtures/oidc/kunci-uji-1.pem'));
        $d = openssl_pkey_get_details(openssl_pkey_get_private($pem))['rsa'];
        $jwk = ['kty' => 'RSA', 'use' => 'sig', 'alg' => 'RS256', 'kid' => 'k1', 'n' => Pkce::base64url($d['n']), 'e' => Pkce::base64url($d['e'])];
        $idToken = JWT::encode(['iss' => $issuer, 'aud' => 'klien-uji', 'sub' => 'sub-cb', 'nonce' => 'n1', 'iat' => time(),
            'exp' => time() + 300, 'email' => 'dosen.cb@del.ac.id', 'name' => 'Dosen Callback'], $pem, 'RS256', 'k1');
        Http::fake([
            $issuer . '/.well-known/openid-configuration' => Http::response(['issuer' => $issuer,
                'authorization_endpoint' => $issuer . '/authorize', 'token_endpoint' => $issuer . '/token',
                'userinfo_endpoint' => $issuer . '/userinfo', 'jwks_uri' => $issuer . '/jwks']),
            $issuer . '/jwks' => Http::response(['keys' => [$jwk]]),
            $issuer . '/token' => Http::response(['id_token' => $idToken, 'access_token' => 'akses']),
            // groups hanya ada di UserInfo -> tetap dipakai
            $issuer . '/userinfo' => Http::response(['sub' => 'sub-cb', 'groups' => ['Dosen']]),
        ]);

        $this->withSession([OidcController::SESSION => ['state' => 's1', 'nonce' => 'n1', 'verifier' => str_repeat('v', 43),
            'redirect_uri' => 'http://localhost/auth/openid/callback', 'dibuat' => now()->getTimestamp()]])
            ->get(route('login.oidc.callback', ['code' => 'c1', 'state' => 's1']))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();
        $this->assertSame(['oidc', 'dosen', 'sub-cb'], [auth()->user()->auth_provider, auth()->user()->peran, auth()->user()->oidc_sub]);
        $this->get(route('admin.dashboard'))->assertOk();
    }
}
