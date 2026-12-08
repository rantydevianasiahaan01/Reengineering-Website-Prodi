<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\RuangApiSinta;
use App\Services\SinkronEksternal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as PermintaanHttp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/**
 * SINTA lewat RuangAPI · respons palsu memakai contoh ASLI dari RuangAPI
 * (tests/Fixtures/ruangapi/author-6891719.json & author-7001535.json, data publik SINTA).
 */
class RuangApiSintaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private int $ranty;
    private int $romasi;

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
        Cache::flush();
        config([
            'services.ruangapi' => ['key' => 'kunci-ruangapi-uji', 'base_url' => 'https://api.ruangapi.id/v1/research:sinta', 'view' => null,
                'affiliation_id' => '614', 'prodi' => 'Informatika', 'timeout' => 5, 'jeda_massal_menit' => 1440],
            'services.scopus.key' => null,
            'services.sinta.url' => 'https://sinta.test',
        ]);
        $this->admin = User::forceCreate(['nama' => 'Admin', 'email' => 'a.ruang@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
        $this->ranty = $this->dosen('0099000001', 'Ranty Deviana Siahaan', '6891719', '58126289100');
        $this->romasi = $this->dosen('0099000002', 'Romasi Gohanna Sibarani', '7001535', '60422292600');
    }

    private function dosen(string $nidn, string $nama, string $sinta, string $scopus): int
    {
        return DB::table('dosen')->insertGetId(['nidn' => $nidn, 'nama' => $nama, 'email' => strtolower(strtok($nama, ' ')) . '.ruang@del.ac.id',
            'status_kepegawaian' => 'tetap', 'aktif' => true, 'tampil_publik' => true, 'sinta_id' => $sinta, 'scopus_id' => $scopus]);
    }

    private function contoh(string $id): array
    {
        return json_decode(file_get_contents(base_path("tests/Fixtures/ruangapi/author-{$id}.json")), true);
    }

    private function palsukan(array $ubah = []): void
    {
        Http::fake($ubah + [
            'api.ruangapi.id/v1/research:sinta/author/6891719*' => Http::response($this->contoh('6891719')),
            'api.ruangapi.id/v1/research:sinta/author/7001535*' => Http::response($this->contoh('7001535')),
        ]);
    }

    private function metrik(int $dosenId, string $sumber): ?object
    {
        return DB::table('metrik_penulis')->where(['dosen_id' => $dosenId, 'sumber' => $sumber])->first();
    }

    private function sinkronDosen(int $dosenId)
    {
        return $this->actingAs($this->admin)->post(route('admin.sinkronisasi.jalankan'), ['dosen_id' => $dosenId, 'sumber' => 'sinta']);
    }

    // ---------- per dosen ----------

    public function test_sinkron_per_dosen_menyimpan_skor_statistik_dan_publikasi_dari_ruangapi(): void
    {
        $this->palsukan();
        $this->sinkronDosen($this->ranty)->assertSessionHas('ok')->assertSessionHasNoErrors();

        $s = $this->metrik($this->ranty, 'sinta');
        $this->assertSame([1057.0, 455.0, 4, 2, 23, 49],
            [(float) $s->skor_keseluruhan, (float) $s->skor_3_tahun, $s->h_index, $s->i10_index, $s->jumlah_dokumen, $s->jumlah_sitasi]);
        $c = $this->metrik($this->ranty, 'scopus');   // tanpa kunci Elsevier: statistik Scopus versi SINTA
        $this->assertSame([2, 0, 8, 14], [$c->h_index, $c->i10_index, $c->jumlah_dokumen, $c->jumlah_sitasi]);
        $this->assertNull($c->skor_keseluruhan);

        // 10 item, 3 judul+tahun ganda -> 7 publikasi, langsung disetujui (tampil di profil)
        $pub = DB::table('publikasi')->where(['dosen_id' => $this->ranty, 'sumber' => 'sinta']);
        $this->assertSame(7, $pub->count());
        $this->assertSame(0, (clone $pub)->where('status', '<>', 'disetujui')->count());
        $p = DB::table('publikasi')->where('dosen_id', $this->ranty)->where('judul', 'like', 'User-Centered Gamification%')->first();
        $this->assertSame(['prosiding', 'Procedia Computer Science 289, 610-619', 2026], [$p->jenis, $p->nama_media, (int) $p->tahun]);
        $this->assertNotNull($p->disinkronkan_pada);

        $this->assertDatabaseHas('sinkronisasi_eksternal', ['dosen_id' => $this->ranty, 'sumber' => 'sinta', 'status' => 'berhasil', 'publikasi_baru' => 7]);
        Http::assertSent(fn (PermintaanHttp $r) => str_ends_with(parse_url($r->url(), PHP_URL_PATH), '/author/6891719')
            && $r->hasHeader('x-api-key', 'kunci-ruangapi-uji'));
        Http::assertNotSent(fn (PermintaanHttp $r) => str_contains($r->url(), 'sinta.test'));   // halaman SINTA tidak dibaca
    }

    public function test_sinkron_ulang_tidak_menggandakan_publikasi(): void
    {
        $this->palsukan();
        $this->sinkronDosen($this->romasi);
        $this->sinkronDosen($this->romasi);

        $this->assertSame(4, DB::table('publikasi')->where(['dosen_id' => $this->romasi, 'sumber' => 'sinta'])->count());
        $this->assertDatabaseHas('sinkronisasi_eksternal', ['dosen_id' => $this->romasi, 'publikasi_baru' => 0, 'publikasi_diperbarui' => 4]);
    }

    public function test_tanpa_kunci_ruangapi_tetap_memakai_cara_pb31(): void
    {
        config(['services.ruangapi.key' => null]);
        Http::fake(['sinta.test/*' => Http::response('bukan profil', 500)]);
        $this->sinkronDosen($this->ranty);

        Http::assertSent(fn (PermintaanHttp $r) => str_contains($r->url(), 'sinta.test/authors/profile/6891719'));
        Http::assertNotSent(fn (PermintaanHttp $r) => str_contains($r->url(), 'ruangapi'));
    }

    public function test_kunci_elsevier_ada_maka_metrik_scopus_tidak_ditimpa(): void
    {
        config(['services.scopus.key' => 'kunci-elsevier']);
        DB::table('metrik_penulis')->insert(['dosen_id' => $this->ranty, 'sumber' => 'scopus', 'h_index' => 9, 'jumlah_dokumen' => 30, 'jumlah_sitasi' => 99]);
        $this->palsukan();
        $this->sinkronDosen($this->ranty);

        $this->assertSame(9, $this->metrik($this->ranty, 'scopus')->h_index);
        $this->assertSame(455.0, (float) $this->metrik($this->ranty, 'sinta')->skor_3_tahun);
    }

    // ---------- penjagaan ----------

    public function test_sinta_id_milik_kampus_lain_ditolak_dan_data_lama_tetap(): void
    {
        DB::table('metrik_penulis')->insert(['dosen_id' => $this->ranty, 'sumber' => 'sinta', 'skor_keseluruhan' => 10, 'skor_3_tahun' => 5]);
        $lain = $this->contoh('6891719');
        $lain['data']['affiliationId'] = '384';
        $lain['data']['affiliationName'] = 'Universitas Lain';
        Http::fake(['api.ruangapi.id/*' => Http::response($lain)]);

        $this->sinkronDosen($this->ranty);

        $this->assertSame(5.0, (float) $this->metrik($this->ranty, 'sinta')->skor_3_tahun);
        $this->assertSame(0, DB::table('publikasi')->where('dosen_id', $this->ranty)->count());
        $log = DB::table('sinkronisasi_eksternal')->where('dosen_id', $this->ranty)->first();
        $this->assertSame(['gagal', 'id_tidak_valid'], [$log->status, $log->jenis_galat]);
        $this->assertStringContainsString('Universitas Lain', $log->pesan_error);
    }

    public function test_api_key_ditolak_atau_kuota_habis_pesan_jelas_tanpa_membocorkan_key(): void
    {
        Http::fake(['api.ruangapi.id/*' => Http::sequence()->push(['message' => 'Invalid API key'], 401)->push(['message' => 'Too many'], 429)]);
        $this->sinkronDosen($this->ranty);
        $this->sinkronDosen($this->romasi);

        $pesan = DB::table('sinkronisasi_eksternal')->orderBy('id')->pluck('pesan_error')->all();
        $this->assertStringContainsString('API key RuangAPI ditolak', $pesan[0]);
        $this->assertStringContainsString('Kuota/batas RuangAPI habis', $pesan[1]);
        foreach ($pesan as $p) {
            $this->assertStringNotContainsString('kunci-ruangapi-uji', $p);
        }
    }

    public function test_respons_bukan_untuk_id_yang_diminta_ditolak(): void
    {
        Http::fake(['api.ruangapi.id/*' => Http::response($this->contoh('7001535'))]);
        $this->sinkronDosen($this->ranty);

        $this->assertDatabaseHas('sinkronisasi_eksternal', ['dosen_id' => $this->ranty, 'status' => 'gagal', 'jenis_galat' => 'id_tidak_valid']);
        $this->assertNull($this->metrik($this->ranty, 'sinta'));
    }

    // ---------- semua dosen + jeda kuota ----------

    public function test_perbarui_semua_dosen_satu_permintaan_per_dosen_lalu_dijeda(): void
    {
        $this->palsukan();
        $this->actingAs($this->admin)->post(route('admin.sinkronisasi.jalankan'), ['sumber' => 'semua'])->assertSessionHas('ok');

        // hanya SINTA via RuangAPI (Scopus ikut), satu permintaan per dosen yang punya SINTA ID
        $jumlahDosenBerId = DB::table('dosen')->where('aktif', true)->whereNotNull('sinta_id')->where('sinta_id', '<>', '')->count();
        Http::assertSentCount($jumlahDosenBerId);
        $this->assertNotNull($this->metrik($this->ranty, 'sinta'));
        $this->assertNotNull($this->metrik($this->romasi, 'scopus'));

        // dijalankan lagi sebelum jeda habis -> ditolak tanpa memanggil API
        $this->actingAs($this->admin)->post(route('admin.sinkronisasi.jalankan'), ['sumber' => 'semua'])
            ->assertSessionHasErrors('sinkron');
        Http::assertSentCount($jumlahDosenBerId);

        // per dosen tetap boleh
        $this->sinkronDosen($this->ranty)->assertSessionHasNoErrors();
    }

    public function test_jeda_nol_berarti_tanpa_batas(): void
    {
        config(['services.ruangapi.jeda_massal_menit' => 0]);
        $this->palsukan();
        $this->actingAs($this->admin)->post(route('admin.sinkronisasi.jalankan'), ['sumber' => 'semua']);
        $this->actingAs($this->admin)->post(route('admin.sinkronisasi.jalankan'), ['sumber' => 'semua'])->assertSessionHasNoErrors();
    }

    // ---------- halaman ----------

    public function test_halaman_admin_tahu_ruangapi_siap_tanpa_menerima_key(): void
    {
        $res = $this->actingAs($this->admin)->get(route('admin.sinkronisasi'));
        $res->assertInertia(fn (Halaman $h) => $h->component('Admin/Sinkronisasi/Index')->where('ruangapi.siap', true));
        $res->assertDontSee('kunci-ruangapi-uji');
    }

    public function test_hasil_tampil_di_profil_publik_dari_database_tanpa_memanggil_api(): void
    {
        $this->palsukan();
        $this->sinkronDosen($this->ranty);
        Http::assertSentCount(1);   // hanya 1 permintaan: dari tombol sinkron admin

        $this->post(route('logout'));
        $this->get("/dosen/{$this->ranty}")->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Publik/Dosen/Profil')
            ->where('metrik.sinta.skor', fn ($v) => (float) $v === 1057.0)
            ->where('metrik.scopus.h_index', fn ($v) => (int) $v === 2)
            ->has('metrik.sinta.diperbarui_pada'));
        Http::assertSentCount(1);   // halaman publik membaca database, tidak memanggil API
    }

    public function test_dosen_tidak_bisa_menjalankan_sinkron(): void
    {
        $dosen = User::forceCreate(['nama' => 'Dosen', 'email' => 'd.ruang@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'dosen')->value('id'), 'aktif' => true]);
        Http::fake();
        $this->actingAs($dosen)->post(route('admin.sinkronisasi.jalankan'), ['sumber' => 'semua'])->assertForbidden();
        Http::assertNothingSent();
    }

    // ---------- pemetaan murni ----------

    public function test_tautan_dan_jenis_dipetakan_aman(): void
    {
        $this->assertSame("https://scholar.google.com/scholar?q=+intitle:%27A%20B%27", RuangApiSinta::tautan("https://scholar.google.com/scholar?q=+intitle:'A B'"));
        $this->assertNull(RuangApiSinta::tautan('javascript:alert(1)'));
        $this->assertSame('prosiding', RuangApiSinta::jenis('2026 8th International Conference on Cybernetics'));
        $this->assertSame('jurnal', RuangApiSinta::jenis('Jurnal Abdimas Ilmiah Citra Bakti 7 (2)'));
        $this->assertSame('lainnya', RuangApiSinta::jenis('MMFAST PUBLISHING'));
        $this->assertTrue(app(SinkronEksternal::class) instanceof SinkronEksternal);
    }
}
