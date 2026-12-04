<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\ContohDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** PB-17 pengajuan dosen · PB-18 verifikasi admin · PB-19 halaman riset publik */
class PB17_19RisetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $dosen;
    private User $dosenLain;
    private int $dosenId;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(ContohDataSeeder::class);
        $buat = fn ($kode, $email) => User::forceCreate(['nama' => $email, 'email' => $email, 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', $kode)->value('id'), 'aktif' => true]);
        $this->admin = $buat('admin', 'admin@t.test');
        $this->dosen = $buat('dosen', 'dosen@t.test');
        $this->dosenLain = $buat('dosen', 'lain@t.test');
        $ids = DB::table('dosen')->whereNull('user_id')->orderBy('id')->limit(2)->pluck('id');
        if ($ids->count() < 2) {
            DB::table('dosen')->update(['user_id' => null]);
            $ids = DB::table('dosen')->orderBy('id')->limit(2)->pluck('id');
        }
        $this->dosenId = $ids[0];
        DB::table('dosen')->where('id', $ids[0])->update(['user_id' => $this->dosen->id]);
        DB::table('dosen')->where('id', $ids[1])->update(['user_id' => $this->dosenLain->id]);
    }

    private function ajukan(array $ubah = [], ?User $oleh = null)
    {
        return $this->actingAs($oleh ?? $this->dosen)->post('/admin/riset/publikasi', $ubah + [
            'judul' => 'Deteksi Hoaks Bahasa Batak', 'jenis' => 'jurnal', 'nama_media' => 'Jurnal Uji', 'tahun' => 2025,
            'indeksasi' => 'scopus', 'doi' => '10.1234/uji.1',
            'bukti' => UploadedFile::fake()->create('lembar.pdf', 100, 'application/pdf'),
        ]);
    }

    /* PB-17 */
    public function test_dosen_mengajukan_dengan_bukti_status_menunggu(): void
    {
        $this->ajukan()->assertSessionHas('ok');
        $p = DB::table('publikasi')->where('judul', 'Deteksi Hoaks Bahasa Batak')->first();
        $this->assertSame('menunggu', $p->status);
        $this->assertSame($this->dosenId, (int) $p->dosen_id);          // dosen_id diambil dari akun, bukan dari form
        $this->assertNotNull($p->bukti_berkas_id);
        $this->actingAs($this->dosen)->get('/admin/riset?tab=publikasi')->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->component('Admin/Riset/Index')
            ->where('data.publikasi.0.judul', 'Deteksi Hoaks Bahasa Batak')
            ->where('data.publikasi.0.status', 'menunggu'));
    }

    public function test_field_wajib_dan_format_divalidasi(): void
    {
        $this->ajukan(['judul' => '', 'doi' => 'https://doi.org/salah', 'bukti' => null])->assertSessionHasErrors(['judul', 'doi', 'bukti']);
        foreach (['penelitian', 'pkm', 'hki'] as $jenis) {
            $this->actingAs($this->dosen)->post("/admin/riset/{$jenis}", [])->assertSessionHasErrors(['judul', 'tahun', 'bukti']);
        }
    }

    public function test_dosen_tidak_bisa_menyentuh_milik_dosen_lain(): void
    {
        $this->ajukan([], $this->dosenLain);
        $id = DB::table('publikasi')->where('judul', 'Deteksi Hoaks Bahasa Batak')->value('id');
        $this->actingAs($this->dosen)->get('/admin/riset?tab=publikasi')->assertDontSee('Deteksi Hoaks Bahasa Batak');
        $this->ajukan(['id' => $id, 'judul' => 'Dibajak'])->assertForbidden();
        $this->actingAs($this->dosen)->delete("/admin/riset/publikasi/{$id}")->assertForbidden();
        $this->actingAs($this->dosen)->post("/admin/riset/publikasi/{$id}/verifikasi", ['keputusan' => 'disetujui'])->assertForbidden();
    }

    /* PB-18 + PB-19 */
    public function test_disetujui_tampil_publik_dan_profil_dosen(): void
    {
        $this->ajukan();
        $id = DB::table('publikasi')->where('judul', 'Deteksi Hoaks Bahasa Batak')->value('id');
        $this->get('/riset')->assertDontSee('Deteksi Hoaks Bahasa Batak');
        $this->actingAs($this->admin)->get('/admin/riset?tab=antrean')->assertSee('Deteksi Hoaks Bahasa Batak');

        $this->actingAs($this->admin)->post("/admin/riset/publikasi/{$id}/verifikasi", ['keputusan' => 'disetujui'])->assertSessionHas('ok');
        auth()->logout();
        $this->get('/riset')->assertOk()->assertSee('Deteksi Hoaks Bahasa Batak');                  // tanpa login
        $this->get("/dosen/{$this->dosenId}")->assertSee('Deteksi Hoaks Bahasa Batak');
    }

    public function test_ditolak_tidak_publik_dan_dosen_lihat_alasan(): void
    {
        $this->ajukan();
        $id = DB::table('publikasi')->where('judul', 'Deteksi Hoaks Bahasa Batak')->value('id');
        $this->actingAs($this->admin)->post("/admin/riset/publikasi/{$id}/verifikasi", ['keputusan' => 'ditolak'])->assertSessionHasErrors('catatan');
        $this->actingAs($this->admin)->post("/admin/riset/publikasi/{$id}/verifikasi", ['keputusan' => 'ditolak', 'catatan' => 'Bukti LoA belum ada']);
        $this->get('/riset')->assertDontSee('Deteksi Hoaks Bahasa Batak');
        $this->actingAs($this->dosen)->get('/admin/riset?tab=publikasi')->assertSee('Bukti LoA belum ada');

        // dosen memperbaiki -> kembali menunggu, catatan dikosongkan (trigger DB)
        $this->ajukan(['id' => $id, 'bukti' => null]);
        $this->assertDatabaseHas('publikasi', ['id' => $id, 'status' => 'menunggu', 'catatan_penolakan' => null]);
    }

    public function test_filter_tahun_dan_kk_serta_roadmap(): void
    {
        $this->actingAs($this->admin)->post('/admin/riset/roadmap', ['tema' => 'NLP Bahasa Daerah', 'tahun_mulai' => 2025, 'tahun_selesai' => 2028, 'aktif' => 1])
            ->assertSessionHas('ok');
        $this->ajukan(['tahun' => 2021]);
        DB::table('publikasi')->update(['status' => 'disetujui']);
        $kk = DB::table('dosen')->where('id', $this->dosenId)->value('kelompok_keahlian_id');

        $this->get('/riset')->assertSee('NLP Bahasa Daerah');
        $this->get('/riset?tahun=2021')->assertSee('Deteksi Hoaks Bahasa Batak');
        $this->get('/riset?tahun=2020')->assertDontSee('Deteksi Hoaks Bahasa Batak');
        if ($kk) {
            $lain = DB::table('kelompok_keahlian')->where('id', '<>', $kk)->value('id');
            $this->get("/riset?kk={$kk}")->assertSee('Deteksi Hoaks Bahasa Batak');
            $this->get("/riset?kk={$lain}")->assertDontSee('Deteksi Hoaks Bahasa Batak');
        }
    }
}
