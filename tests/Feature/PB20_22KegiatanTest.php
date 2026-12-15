<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** PB-20 alur Draf-Review-Terbit · PB-21 pendaftaran online · PB-22 galeri */
class PB20_22KegiatanTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;
    private User $reviewer;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $buat = fn ($kode) => User::forceCreate(['nama' => ucfirst($kode), 'email' => "{$kode}@t.test", 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', $kode)->value('id'), 'aktif' => true]);
        $this->editor = $buat('editor');
        $this->reviewer = $buat('reviewer');
        $this->admin = $buat('admin');
    }

    private function buatKegiatan(array $ubah = []): int
    {
        $this->actingAs($this->editor)->post('/admin/kegiatan', $ubah + ['judul' => 'Seminar Keamanan Siber', 'kategori' => 'seminar',
            'mulai' => now()->addDays(10)->format('Y-m-d H:i'), 'buka_pendaftaran' => 1, 'kuota' => 2])->assertSessionHas('ok');
        return (int) DB::table('kegiatan')->where('judul', $ubah['judul'] ?? 'Seminar Keamanan Siber')->value('id');
    }

    private function ubahStatus(User $u, int $id, string $aksi, ?string $catatan = null)
    {
        return $this->actingAs($u)->post("/admin/kegiatan/{$id}/status", array_filter(['aksi' => $aksi, 'catatan' => $catatan]));
    }

    /* PB-20 */
    public function test_alur_draf_review_terbit(): void
    {
        $id = $this->buatKegiatan();
        $this->assertDatabaseHas('kegiatan', ['id' => $id, 'status' => 'draf']);
        $this->get('/kegiatan')->assertDontSee('Seminar Keamanan Siber');
        $this->get("/kegiatan/{$id}")->assertNotFound();

        $this->ubahStatus($this->editor, $id, 'ajukan')->assertSessionHas('ok');
        $this->ubahStatus($this->editor, $id, 'terbitkan')->assertForbidden();             // editor tidak bisa menerbitkan
        $this->actingAs($this->editor)->post('/admin/kegiatan', ['id' => $id, 'judul' => 'Ubah', 'kategori' => 'seminar', 'mulai' => now()->addDays(10)->format('Y-m-d H:i')])
            ->assertSessionHasErrors('status');                                         // terkunci selama review

        $this->ubahStatus($this->reviewer, $id, 'kembalikan')->assertSessionHasErrors('catatan');
        $this->ubahStatus($this->reviewer, $id, 'kembalikan', 'Lengkapi pembicara')->assertSessionHas('ok');
        $this->assertDatabaseHas('kegiatan', ['id' => $id, 'status' => 'draf', 'catatan_review' => 'Lengkapi pembicara']);
        $this->assertDatabaseHas('notifikasi', ['user_id' => $this->editor->id, 'judul' => 'Kegiatan dikembalikan ke Draf']);

        $this->ubahStatus($this->editor, $id, 'ajukan');
        $this->ubahStatus($this->reviewer, $id, 'terbitkan')->assertSessionHas('ok');
        $k = DB::table('kegiatan')->find($id);
        $this->assertSame('terbit', $k->status);
        $this->assertNotNull($k->diterbitkan_pada);
        $this->assertSame(5, DB::table('kegiatan_riwayat_status')->where('kegiatan_id', $id)->count());   // dibuat + 4 perpindahan

        auth()->logout();
        $this->get('/kegiatan')->assertSee('Seminar Keamanan Siber');
        $this->get("/kegiatan/{$id}")->assertOk()->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->component('Publik/Kegiatan/Detail')->where('kegiatan.bisa_daftar', true));
    }

    public function test_reviewer_bisa_login_dan_melihat_antrean(): void
    {
        $id = $this->buatKegiatan();
        $this->ubahStatus($this->editor, $id, 'ajukan');
        $this->actingAs($this->reviewer)->get('/admin/kegiatan')->assertOk()->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->component('Admin/Kegiatan/Index')
            ->where('kegiatan.0.judul', 'Seminar Keamanan Siber')
            ->where('kegiatan.0.status', 'review'));
        $this->actingAs($this->reviewer)->post('/admin/kegiatan', ['judul' => 'X'])->assertForbidden();
    }

    /* PB-21 */
    private function terbit(array $ubah = []): int
    {
        $id = $this->buatKegiatan($ubah);
        $this->ubahStatus($this->editor, $id, 'ajukan');
        $this->ubahStatus($this->reviewer, $id, 'terbitkan');
        auth()->logout();
        return $id;
    }

    public function test_pendaftaran_valid_mendapat_kode_konfirmasi(): void
    {
        $id = $this->terbit();
        $this->post("/kegiatan/{$id}/daftar", ['nama' => '', 'email' => 'bukan-email'])->assertSessionHasErrors(['nama', 'email', 'setuju']);

        $this->post("/kegiatan/{$id}/daftar", ['nama' => 'Ani', 'email' => 'ani@t.test', 'setuju' => 1])
            ->assertRedirect("/kegiatan/{$id}")->assertSessionHas('pendaftaran', fn ($d) => str_starts_with($d['kode'], 'REG-'));
        $this->followingRedirects()->post("/kegiatan/{$id}/daftar", ['nama' => 'Budi', 'email' => 'budi@t.test', 'setuju' => 1])
            ->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h->where('flash.pendaftaran.nama', 'Budi'));
        $this->post("/kegiatan/{$id}/daftar", ['nama' => 'Ani lagi', 'email' => 'ANI@t.test', 'setuju' => 1])->assertSessionHasErrors('email');
    }

    public function test_ditolak_bila_kuota_penuh_atau_lewat_batas(): void
    {
        $id = $this->terbit(['kuota' => 1]);
        $this->post("/kegiatan/{$id}/daftar", ['nama' => 'A', 'email' => 'a@t.test', 'setuju' => 1]);
        $this->post("/kegiatan/{$id}/daftar", ['nama' => 'B', 'email' => 'b@t.test', 'setuju' => 1])
            ->assertSessionHasErrors(['daftar' => 'Maaf, kuota pendaftaran sudah penuh.']);

        $id2 = $this->terbit(['judul' => 'Workshop Lewat']);
        DB::table('kegiatan')->where('id', $id2)->update(['batas_pendaftaran' => now()->subDay()]);
        $this->post("/kegiatan/{$id2}/daftar", ['nama' => 'C', 'email' => 'c@t.test', 'setuju' => 1])
            ->assertSessionHasErrors(['daftar' => 'Maaf, batas waktu pendaftaran sudah lewat.']);
        $this->assertSame(1, DB::table('peserta_kegiatan')->count());
    }

    public function test_admin_editor_melihat_daftar_pendaftar_dan_ekspor(): void
    {
        $id = $this->terbit();
        $this->post("/kegiatan/{$id}/daftar", ['nama' => 'Peserta Satu', 'email' => 'p1@t.test', 'setuju' => 1]);
        $this->actingAs($this->editor)->get("/admin/kegiatan?tab=daftar&peserta_kegiatan={$id}")->assertSee('Peserta Satu');
        $csv = $this->actingAs($this->admin)->get("/admin/kegiatan/{$id}/peserta.csv")->assertOk()->getContent();
        $this->assertStringContainsString('Peserta Satu', $csv);
    }

    /* PB-22 */
    public function test_galeri_unggah_banyak_foto_keterangan_hapus_dan_publik(): void
    {
        $id = $this->terbit();
        $this->actingAs($this->editor)->post('/admin/galeri/album', [
            'nama' => 'Dokumentasi Seminar', 'kegiatan_id' => $id, 'alt_text_umum' => 'Suasana seminar', 'status' => 'terbit',
            'foto' => [UploadedFile::fake()->create('a.jpg', 200, 'image/jpeg'), UploadedFile::fake()->create('b.png', 200, 'image/png')],
        ])->assertSessionHas('ok');
        $this->assertSame(2, DB::table('foto')->count());

        $this->actingAs($this->editor)->post('/admin/galeri/album', ['nama' => 'Salah', 'alt_text_umum' => 'x', 'status' => 'terbit',
            'foto' => [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]])->assertSessionHasErrors('foto.0');
        $this->actingAs($this->editor)->post('/admin/galeri/album', ['nama' => 'Besar', 'alt_text_umum' => 'x', 'status' => 'terbit',
            'foto' => [UploadedFile::fake()->create('besar.jpg', 6000, 'image/jpeg')]])->assertSessionHasErrors('foto.0');   // foto dokumentasi maks 5 MB

        $f = DB::table('foto')->orderBy('id')->first();
        $this->actingAs($this->editor)->post("/admin/galeri/foto/{$f->id}", ['alt_text' => 'Pemateri presentasi', 'keterangan' => 'Sesi pembuka']);
        $this->assertDatabaseHas('foto', ['id' => $f->id, 'keterangan' => 'Sesi pembuka']);

        auth()->logout();
        $this->get("/kegiatan/{$id}")->assertSee('Sesi pembuka')->assertSee('Pemateri presentasi');
        $this->get('/kegiatan')->assertSee('Pemateri presentasi');

        $this->actingAs($this->editor)->delete("/admin/galeri/foto/{$f->id}")->assertSessionHas('ok');
        $this->assertSame(1, DB::table('foto')->count());
    }
}
