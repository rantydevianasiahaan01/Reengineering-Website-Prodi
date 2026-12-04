<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\SinkronEksternal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/** PB-31 · Pembaruan data SINTA & Scopus (semua panggilan HTTP dipalsukan dengan Http::fake). */
class PB31SintaScopusTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private int $dosenId;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.scopus.key' => 'kunci-uji', 'services.sinta.url' => 'https://sinta.test', 'services.scopus.url' => 'https://scopus.test']);
        $this->admin = User::forceCreate(['nama' => 'Admin', 'email' => 'a@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
        $this->dosenId = DB::table('dosen')->insertGetId(['nidn' => '0011223344', 'nama' => 'Dosen Riset', 'email' => 'dr@del.ac.id',
            'status_kepegawaian' => 'tetap', 'aktif' => true, 'tampil_publik' => true, 'sinta_id' => '6012345', 'scopus_id' => '57200000001']);
    }

    private function htmlSinta(string $overall = '1.706', string $tiga = '412'): string
    {
        return "<div class='pr-num'>{$overall}</div><div class='pr-txt'>SINTA Score Overall</div>
                <div class='pr-num'>{$tiga}</div><div class='pr-txt'>SINTA Score 3Yr</div>
                <table><tr><td>Article</td><td>12</td><td>45</td><td>2</td></tr><tr><td>Citation</td><td>88</td><td>310</td><td>5</td></tr>
                <tr><td>H-Index</td><td>5</td><td>9</td><td>1</td></tr><tr><td>i10-Index</td><td>2</td><td>7</td><td>0</td></tr></table>";
    }

    private function fakeScopus(): void
    {
        Http::fake([
            'scopus.test/content/author/*' => Http::response(['author-retrieval-response' => [[
                '@status' => 'found', 'h-index' => '6', 'coredata' => ['document-count' => '14', 'citation-count' => '120'],
            ]]]),
            'scopus.test/content/search/*' => Http::response(['search-results' => ['entry' => [[
                'eid' => '2-s2.0-85000000001', 'dc:title' => 'Deteksi Banjir dengan Deep Learning', 'prism:publicationName' => 'IEEE Access',
                'prism:coverDate' => '2026-05-01', 'prism:aggregationType' => 'Journal', 'prism:doi' => '10.1109/ACCESS.2026.123456',
                'prism:issn' => '21693536', 'prism:volume' => '14', 'citedby-count' => '3',
                'link' => [['@ref' => 'scopus', '@href' => 'https://www.scopus.com/record/x']],
            ]]]]),
        ]);
    }

    public function test_admin_menjalankan_pembaruan_sinta_berdasarkan_id_tersimpan(): void
    {
        Http::fake(['sinta.test/authors/profile/6012345' => Http::response($this->htmlSinta())]);
        $this->actingAs($this->admin)->post('/admin/sinkronisasi', ['dosen_id' => $this->dosenId, 'sumber' => 'sinta'])
            ->assertRedirect('/admin/sinkronisasi')->assertSessionHas('ok');

        Http::assertSent(fn ($r) => str_contains($r->url(), '/authors/profile/6012345'));
        $m = DB::table('metrik_penulis')->where(['dosen_id' => $this->dosenId, 'sumber' => 'sinta'])->first();
        $this->assertEquals(1706, $m->skor_keseluruhan);
        $this->assertEquals(412, $m->skor_3_tahun);
        $this->assertSame(9, $m->h_index);
        $this->assertNotNull($m->diperbarui_pada);
        $this->assertDatabaseHas('sinkronisasi_eksternal', ['dosen_id' => $this->dosenId, 'sumber' => 'sinta', 'status' => 'berhasil']);
    }

    public function test_scopus_menyimpan_metrik_dan_publikasi_terbaru(): void
    {
        $this->fakeScopus();
        $log = app(SinkronEksternal::class)->jalankan($this->dosenId, 'scopus', $this->admin->id);

        $this->assertSame('berhasil', $log->status);
        $this->assertSame(1, $log->publikasi_baru);
        $this->assertDatabaseHas('metrik_penulis', ['dosen_id' => $this->dosenId, 'sumber' => 'scopus', 'h_index' => 6, 'jumlah_dokumen' => 14, 'jumlah_sitasi' => 120]);
        $this->assertDatabaseHas('publikasi', ['dosen_id' => $this->dosenId, 'sumber' => 'scopus', 'id_eksternal' => '2-s2.0-85000000001',
            'indeksasi' => 'scopus', 'issn' => '2169-3536', 'status' => 'disetujui']);

        // dijalankan lagi -> diperbarui, bukan dobel
        $log2 = app(SinkronEksternal::class)->jalankan($this->dosenId, 'scopus', $this->admin->id);
        $this->assertSame([0, 1], [$log2->publikasi_baru, $log2->publikasi_diperbarui]);
        $this->assertSame(1, DB::table('publikasi')->where('sumber', 'scopus')->count());
    }

    public function test_id_tidak_valid_menampilkan_error_tanpa_menghapus_data_lama(): void
    {
        DB::table('metrik_penulis')->insert(['dosen_id' => $this->dosenId, 'sumber' => 'sinta', 'skor_keseluruhan' => 500, 'diperbarui_pada' => now()->subMonth()]);
        Http::fake(['sinta.test/*' => Http::response('<html>Halaman tidak ditemukan</html>')]);

        $this->actingAs($this->admin)->post('/admin/sinkronisasi', ['dosen_id' => $this->dosenId, 'sumber' => 'sinta'])
            ->assertSessionHasErrors('sinkron_0');
        $this->assertEquals(500, DB::table('metrik_penulis')->where('dosen_id', $this->dosenId)->value('skor_keseluruhan'));
        $this->assertDatabaseHas('sinkronisasi_eksternal', ['dosen_id' => $this->dosenId, 'status' => 'gagal', 'jenis_galat' => 'id_tidak_valid']);
    }

    public function test_sumber_tidak_bisa_diakses_tidak_menghapus_data_lama(): void
    {
        DB::table('metrik_penulis')->insert(['dosen_id' => $this->dosenId, 'sumber' => 'scopus', 'h_index' => 4, 'diperbarui_pada' => now()->subMonth()]);
        DB::table('publikasi')->insert(['dosen_id' => $this->dosenId, 'judul' => 'Publikasi lama', 'jenis' => 'jurnal', 'nama_media' => 'J',
            'tahun' => 2024, 'indeksasi' => 'scopus', 'sumber' => 'scopus', 'id_eksternal' => '2-s2.0-1', 'status' => 'disetujui', 'dibuat_oleh' => $this->admin->id]);
        Http::fake(['scopus.test/*' => Http::response('Service Unavailable', 503)]);

        $log = app(SinkronEksternal::class)->jalankan($this->dosenId, 'scopus', $this->admin->id);
        $this->assertSame(['gagal', 'sumber_tidak_tersedia'], [$log->status, $log->jenis_galat]);
        $this->assertStringContainsString('Data lama tetap dipakai', $log->pesan_error);
        $this->assertSame(4, DB::table('metrik_penulis')->where('dosen_id', $this->dosenId)->value('h_index'));
        $this->assertSame(1, DB::table('publikasi')->where('dosen_id', $this->dosenId)->count());
    }

    public function test_tanpa_kunci_api_scopus_gagal_dengan_pesan_jelas(): void
    {
        config(['services.scopus.key' => null]);
        Http::fake();
        $log = app(SinkronEksternal::class)->jalankan($this->dosenId, 'scopus', $this->admin->id);
        $this->assertSame('gagal', $log->status);
        $this->assertStringContainsString('SCOPUS_API_KEY', $log->pesan_error);
        Http::assertNothingSent();
    }

    public function test_data_terbaru_tampil_di_profil_dosen(): void
    {
        Http::fake(['sinta.test/*' => Http::response($this->htmlSinta())]);
        $this->fakeScopus();
        app(SinkronEksternal::class)->jalankan($this->dosenId, 'sinta', $this->admin->id);
        app(SinkronEksternal::class)->jalankan($this->dosenId, 'scopus', $this->admin->id);

        $this->get("/dosen/{$this->dosenId}")->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Publik/Dosen/Profil')
            ->where('metrik.sinta.skor', 1706)
            ->where('metrik.scopus.h_index', 6)
            ->has('metrik.scopus.diperbarui_pada')
            ->where('dosen.publikasi.0.judul', 'Deteksi Banjir dengan Deep Learning'));
    }

    public function test_hanya_admin_yang_bisa_menjalankan(): void
    {
        $dosen = User::forceCreate(['nama' => 'D', 'email' => 'd@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'dosen')->value('id'), 'aktif' => true]);
        $this->actingAs($dosen)->post('/admin/sinkronisasi', ['sumber' => 'semua'])->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/sinkronisasi')->assertOk()->assertInertia(fn (Halaman $h) => $h->component('Admin/Sinkronisasi/Index'));
    }
}
