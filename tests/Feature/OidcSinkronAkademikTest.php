<?php

namespace Tests\Feature;

use App\Services\Akademik\AcademicDataProvider;
use App\Services\Akademik\GalatUsersService;
use App\Services\Akademik\UsersServiceClient;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as PermintaanHttp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/**
 * OIDC Langkah F · UsersServiceClient + AcademicDataProvider + prodi:sinkron-akademik.
 * Semua HTTP dipalsukan. ID prodi "7" dan token "itdel_uji" hanya nilai uji (ID asli PERLU KONFIRMASI).
 */
class OidcSinkronAkademikTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://users.test/api/v1';

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();   // jeda retry tidak benar-benar ditunggu
        config(['services.users_service' => [
            'base_url' => self::BASE, 'access_token' => 'itdel_uji', 'prodi_if_id' => '7', 'nim_prefix_if' => '',
            'per_page' => 2, 'maks_halaman' => 10, 'limit_dosen' => 1000, 'timeout' => 5,
        ]]);
    }

    private function ok(array $users): array
    {
        return ['status' => 'success', 'message' => 'Berhasil mengambil data.', 'data' => ['users' => $users]];
    }

    private function mhs(string $nim, string $nama, array $tambah = []): array
    {
        return array_merge(['id' => 'uuid-' . $nim, 'name' => $nama, 'username' => strtolower($nim), 'email' => strtolower($nim) . '@students.del.ac.id',
            'alias' => 'Mahasiswa', 'nim' => $nim, 'gender' => 'M', 'photo' => 'https://x/y.png'], $tambah);
    }

    private function dosenLokal(string $nidn, string $nama, ?string $email): void
    {
        DB::table('dosen')->insert(['nidn' => $nidn, 'nama' => $nama, 'email' => $email,
            'status_kepegawaian' => 'tetap', 'aktif' => true, 'tampil_publik' => true]);
    }

    // ---------- klien ----------

    public function test_klien_memakai_token_service_dan_filter_prodi_tanpa_data_privat(): void
    {
        Http::fake([self::BASE . '/users/mahasiswa*' => Http::response($this->ok([$this->mhs('11S23001', 'A')]))]);

        $users = UsersServiceClient::dariConfig()->getMahasiswaInformatika(1, 100);

        $this->assertCount(1, $users);
        Http::assertSent(fn (PermintaanHttp $r) => str_starts_with($r->url(), self::BASE . '/users/mahasiswa?')
            && $r->hasHeader('Authorization', 'Bearer itdel_uji')
            && $r['cisProdiIds'] === '7' && (int) $r['page'] === 1 && (int) $r['perPage'] === 100
            && !str_contains($r->url(), 'with_private'));
    }

    public function test_klien_dosen_memakai_alias_dosen(): void
    {
        Http::fake([self::BASE . '/users*' => Http::response($this->ok([]))]);
        UsersServiceClient::dariConfig()->getDosen(500);

        Http::assertSent(fn (PermintaanHttp $r) => str_starts_with($r->url(), self::BASE . '/users?')
            && $r['alias'] === 'Dosen' && (int) $r['limit'] === 500);
    }

    public function test_galat_401_403_dan_5xx_pesannya_aman(): void
    {
        // satu Http::fake saja (fake kedua dalam satu test tidak menimpa yang pertama); 500 diulang 3x
        Http::fake([self::BASE . '/*' => Http::sequence()
            ->push(['status' => 'fail'], 401)->push(['status' => 'fail'], 403)
            ->push(['status' => 'error'], 500)->push(['status' => 'error'], 500)->push(['status' => 'error'], 500)]);

        foreach (['401', '403', 'HTTP 500'] as $kata) {
            try {
                UsersServiceClient::dariConfig()->getDosen();
                $this->fail("{$kata} seharusnya galat");
            } catch (GalatUsersService $e) {
                $this->assertStringContainsString($kata, $e->getMessage());
                $this->assertStringNotContainsString('itdel_uji', $e->getMessage());
            }
        }
    }

    public function test_5xx_diulang_sampai_berhasil(): void
    {
        Http::fake([self::BASE . '/*' => Http::sequence()
            ->push(['status' => 'error'], 503)->push(['status' => 'error'], 502)->push($this->ok([]))]);

        $this->assertSame([], UsersServiceClient::dariConfig()->getDosen());
        Http::assertSentCount(3);
    }

    public function test_4xx_tidak_diulang(): void
    {
        Http::fake([self::BASE . '/*' => Http::response(['status' => 'fail'], 401)]);
        try {
            UsersServiceClient::dariConfig()->getDosen();
        } catch (GalatUsersService) {
        }
        Http::assertSentCount(1);
    }

    public function test_tanpa_id_prodi_klien_tidak_mengambil_mahasiswa(): void
    {
        Http::fake();
        config(['services.users_service.prodi_if_id' => '']);
        $this->expectException(GalatUsersService::class);
        try {
            UsersServiceClient::dariConfig()->getMahasiswaInformatika();
        } finally {
            Http::assertNothingSent();
        }
    }

    // ---------- provider ----------

    public function test_provider_mengambil_semua_halaman_lalu_berhenti(): void
    {
        Http::fake([self::BASE . '/users/mahasiswa*' => Http::sequence()
            ->push($this->ok([$this->mhs('11S23001', 'A'), $this->mhs('11S23002', 'B')]))
            ->push($this->ok([$this->mhs('11S24001', 'C')]))]);

        $hasil = iterator_to_array(AcademicDataProvider::dariConfig()->mahasiswaInformatika(), false);

        $this->assertCount(3, $hasil);
        Http::assertSentCount(2);
        Http::assertSent(fn (PermintaanHttp $r) => (int) $r['page'] === 2);
    }

    public function test_normalisasi_hanya_data_minimum_dan_angkatan(): void
    {
        $p = AcademicDataProvider::dariConfig();

        $this->assertSame(['nim' => '11S23005', 'nama' => 'Abdul', 'angkatan' => 2023], $p->normalMahasiswa($this->mhs('11s23005', ' Abdul ')));
        $this->assertSame(2022, $p->normalMahasiswa($this->mhs('11S23005', 'A', ['angkatan' => 2022]))['angkatan']);
        $this->assertSame(['lewati' => 'bukan_mahasiswa'], $p->normalMahasiswa($this->mhs('11S23005', 'A', ['alias' => 'Pegawai'])));
        $this->assertSame(['lewati' => 'data_tidak_lengkap'], $p->normalMahasiswa($this->mhs('', 'A')));
        $this->assertSame(['lewati' => 'angkatan_tidak_diketahui'], $p->normalMahasiswa($this->mhs('ABCDEF', 'A')));

        config(['services.users_service.nim_prefix_if' => '11S']);
        $this->assertSame(['lewati' => 'bukan_informatika'], AcademicDataProvider::dariConfig()->normalMahasiswa($this->mhs('12S23001', 'A')));
    }

    // ---------- command ----------

    public function test_sinkron_mahasiswa_menyimpan_data_minimum_dan_tidak_menimpa_data_admin(): void
    {
        DB::table('mahasiswa')->insert(['nim' => '11S23002', 'nama' => 'Nama Dari Excel', 'angkatan' => 2023, 'status' => 'aktif', 'sumber_data' => 'impor']);
        DB::table('mahasiswa')->insert(['nim' => '11S22009', 'nama' => 'Nama Lama', 'angkatan' => 2022, 'status' => 'lulus', 'sumber_data' => 'siakad']);
        Http::fake([
            self::BASE . '/users/mahasiswa*' => Http::sequence()
                ->push($this->ok([$this->mhs('11S23001', 'Mhs Baru'), $this->mhs('11S23002', 'Nama Dari Layanan')]))
                ->push($this->ok([$this->mhs('11S22009', 'Nama Baru'), $this->mhs('', 'Tanpa NIM')]))
                ->push($this->ok([])),
            self::BASE . '/users*' => Http::response($this->ok([])),
        ]);

        $this->artisan('prodi:sinkron-akademik')
            ->expectsOutputToContain('1 baru, 1 diperbarui, 1 tidak ditimpa (manual/impor), 1 dilewati')
            ->assertExitCode(0);

        $baru = DB::table('mahasiswa')->where('nim', '11S23001')->first();
        $this->assertSame(['Mhs Baru', 2023, 'aktif', 'siakad'], [$baru->nama, (int) $baru->angkatan, $baru->status, $baru->sumber_data]);
        $this->assertNull($baru->email);   // email/foto/gender tidak disimpan
        $this->assertNotNull($baru->disinkronkan_pada);
        $this->assertSame('Nama Dari Excel', DB::table('mahasiswa')->where('nim', '11S23002')->value('nama'));
        $lama = DB::table('mahasiswa')->where('nim', '11S22009')->first();
        $this->assertSame(['Nama Baru', 'lulus'], [$lama->nama, $lama->status]);   // status tidak diubah
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'sinkron_akademik', 'modul' => 'mahasiswa']);
    }

    public function test_tanpa_id_prodi_mahasiswa_dilewati_dan_tidak_dipanggil(): void
    {
        config(['services.users_service.prodi_if_id' => '']);
        Http::fake([self::BASE . '/users*' => Http::response($this->ok([]))]);

        $this->artisan('prodi:sinkron-akademik')
            ->expectsOutputToContain('Mahasiswa DILEWATI')
            ->assertExitCode(0);
        Http::assertNotSent(fn (PermintaanHttp $r) => str_contains($r->url(), '/users/mahasiswa'));
    }

    public function test_belum_dikonfigurasi_gagal_tanpa_memanggil_layanan(): void
    {
        Http::fake();
        config(['services.users_service.access_token' => null]);

        $this->artisan('prodi:sinkron-akademik')->expectsOutputToContain('belum dikonfigurasi')->assertExitCode(1);
        Http::assertNothingSent();
    }

    public function test_token_ditolak_command_gagal_dan_log_tanpa_token(): void
    {
        Log::spy();
        Http::fake([self::BASE . '/*' => Http::response(['status' => 'fail', 'message' => 'Unauthorized'], 401)]);

        $this->artisan('prodi:sinkron-akademik')->expectsOutputToContain('401')->assertExitCode(1);
        Log::shouldHaveReceived('warning')->withArgs(fn ($pesan, $konteks) => !str_contains(json_encode($konteks), 'itdel_uji'));
        $this->assertSame(0, DB::table('mahasiswa')->where('sumber_data', 'siakad')->count());
    }

    public function test_cek_dosen_hanya_mencocokkan_tanpa_mengubah_tabel_dosen(): void
    {
        $this->dosenLokal('0011223344', 'Dosen Cocok', 'Cocok@del.ac.id');
        $this->dosenLokal('0011223355', 'Dosen Email Beda', 'beda@gmail.com');
        $jumlahDosen = DB::table('dosen')->count();
        $sebelum = DB::table('dosen')->orderBy('id')->get()->toJson();
        Http::fake([self::BASE . '/users*' => Http::response($this->ok([
            ['id' => 'u1', 'name' => 'Dosen Cocok', 'email' => 'cocok@del.ac.id', 'alias' => 'Dosen'],
            ['id' => 'u2', 'name' => 'Dosen Prodi Lain', 'email' => 'lain@del.ac.id', 'alias' => 'Dosen'],
            ['id' => 'u3', 'name' => 'Pegawai', 'email' => 'pegawai@del.ac.id', 'alias' => 'Pegawai'],
        ]))]);

        $this->artisan('prodi:sinkron-akademik', ['--hanya' => 'dosen'])
            ->expectsOutputToContain('Dosen Email Beda')
            ->assertExitCode(0);

        $this->assertSame($jumlahDosen, DB::table('dosen')->count());   // dosen prodi lain tidak ditambahkan
        $this->assertSame($sebelum, DB::table('dosen')->orderBy('id')->get()->toJson());
        $this->assertDatabaseMissing('dosen', ['email' => 'lain@del.ac.id']);
    }

    public function test_opsi_hanya_tidak_dikenal_ditolak(): void
    {
        $this->artisan('prodi:sinkron-akademik', ['--hanya' => 'nilai'])->assertExitCode(2);
    }

    public function test_dijadwalkan_harian_pukul_0130(): void
    {
        $jadwal = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains((string) $e->command, 'prodi:sinkron-akademik'));

        $this->assertNotNull($jadwal, 'prodi:sinkron-akademik belum dijadwalkan');
        $this->assertSame('30 1 * * *', $jadwal->expression);
        $this->assertTrue($jadwal->withoutOverlapping);
    }
}
