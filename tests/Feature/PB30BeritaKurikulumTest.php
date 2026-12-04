<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/** PB-30 · Berita, pengumuman, dan kurikulum: dikelola admin/editor, tampil publik tanpa login. */
class PB30BeritaKurikulumTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $kode): User
    {
        return User::forceCreate(['nama' => ucfirst($kode), 'email' => "{$kode}@t.test", 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', $kode)->value('id'), 'aktif' => true]);
    }

    private function berita(User $u, string $judul, string $status = 'terbit', ?string $waktu = null): void
    {
        DB::table('berita')->insert(['judul' => $judul, 'slug' => Str::slug($judul), 'isi' => "Isi {$judul}",
            'status' => $status, 'penulis_id' => $u->id, 'diterbitkan_pada' => $status === 'terbit' ? ($waktu ?? now()) : null]);
    }

    public function test_halaman_publik_bisa_diakses_tanpa_login(): void
    {
        foreach (['/berita', '/pengumuman', '/kurikulum', '/'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_editor_menulis_berita_dan_tampil_di_publik(): void
    {
        Storage::fake('public');
        $editor = $this->akun('editor');
        $this->actingAs($editor)->get('/admin/berita')->assertOk()->assertInertia(fn (Halaman $h) => $h->component('Admin/Konten/Index'));
        $this->actingAs($editor)->post('/admin/berita', [
            'judul' => 'Mahasiswa Juara Hackathon', 'kategori' => 'prestasi', 'isi' => 'Selamat kepada tim.',
            'status' => 'terbit', 'gambar' => UploadedFile::fake()->image('foto.jpg'),
        ])->assertSessionHasNoErrors();

        $b = DB::table('berita')->where('slug', 'mahasiswa-juara-hackathon')->first();
        $this->assertNotNull($b->diterbitkan_pada);   // diisi trigger saat terbit
        auth()->logout();
        $this->get('/berita')->assertInertia(fn (Halaman $h) => $h->component('Publik/Berita/Index')
            ->where('berita.data.0.judul', 'Mahasiswa Juara Hackathon'));
        $this->get('/berita/mahasiswa-juara-hackathon')->assertOk()
            ->assertInertia(fn (Halaman $h) => $h->where('berita.isi', 'Selamat kepada tim.'));
    }

    public function test_berita_draf_tidak_tampil_dan_detailnya_404(): void
    {
        $this->berita($this->akun('admin'), 'Rahasia Draf', 'draf');
        $this->get('/berita')->assertInertia(fn (Halaman $h) => $h->where('berita.total', 0));
        $this->get('/berita/rahasia-draf')->assertNotFound();
    }

    public function test_terbaru_lebih_dulu_dengan_paginasi(): void
    {
        $u = $this->akun('admin');
        for ($i = 1; $i <= 11; $i++) {
            $this->berita($u, "Berita {$i}", 'terbit', now()->subDays(20 - $i)->toDateTimeString());
        }
        $this->get('/berita')->assertInertia(fn (Halaman $h) => $h
            ->where('berita.total', 11)->where('berita.per_page', 9)->has('berita.data', 9)
            ->where('berita.data.0.judul', 'Berita 11')->where('berita.data.1.judul', 'Berita 10'));
        $this->get('/berita?page=2')->assertInertia(fn (Halaman $h) => $h->has('berita.data', 2)->where('berita.data.1.judul', 'Berita 1'));
        // beranda: 3 berita terbaru
        $this->get('/')->assertInertia(fn (Halaman $h) => $h->has('berita', 3)->where('berita.0.judul', 'Berita 11'));
    }

    public function test_pengumuman_penting_di_atas_dan_kedaluwarsa_hilang(): void
    {
        $admin = $this->akun('admin');
        $this->actingAs($admin)->post('/admin/pengumuman', ['judul' => 'Biasa', 'isi' => 'x', 'status' => 'terbit'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/admin/pengumuman', ['judul' => 'Penting KRS', 'isi' => 'x', 'status' => 'terbit', 'penting' => 1])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/admin/pengumuman', ['judul' => 'Sudah Lewat', 'isi' => 'x', 'status' => 'terbit',
            'berlaku_sampai' => now()->subDay()->toDateString()])->assertSessionHasNoErrors();

        $this->get('/pengumuman')->assertInertia(fn (Halaman $h) => $h->component('Publik/Pengumuman/Index')
            ->where('pengumuman.total', 2)->where('pengumuman.data.0.judul', 'Penting KRS'));
    }

    public function test_kurikulum_ditampilkan_per_semester(): void
    {
        $admin = $this->akun('admin');
        $this->actingAs($admin)->post('/admin/kurikulum', ['nama' => 'Kurikulum OBE 2024', 'tahun_berlaku' => 2024, 'aktif' => 1])->assertSessionHasNoErrors();
        $k = DB::table('kurikulum')->where('aktif', true)->value('id');
        foreach ([['IF1101', 'Dasar Pemrograman', 4, 1], ['IF1102', 'Matematika Diskrit', 3, 1], ['IF1201', 'Struktur Data', 3, 2]] as [$kode, $nama, $sks, $smt]) {
            $this->actingAs($admin)->post('/admin/kurikulum/mk', ['kurikulum_id' => $k, 'kode' => $kode, 'nama' => $nama,
                'sks' => $sks, 'sifat' => 'wajib', 'semester' => $smt])->assertSessionHasNoErrors();
        }
        $this->assertSame(10, (int) DB::table('kurikulum')->where('id', $k)->value('total_sks'));

        $this->get('/kurikulum')->assertInertia(fn (Halaman $h) => $h->component('Publik/Kurikulum')
            ->where('kurikulum.total_sks', 10)
            ->has('semester', 2)
            ->where('semester.0.semester', 1)->has('semester.0.mataKuliah', 2)->where('semester.0.sks', 7)
            ->where('semester.1.mataKuliah.0.kode', 'IF1201'));
    }

    public function test_hanya_satu_kurikulum_aktif_dan_yang_tidak_aktif_tidak_tampil(): void
    {
        $admin = $this->akun('admin');
        $this->actingAs($admin)->post('/admin/kurikulum', ['nama' => 'Lama', 'tahun_berlaku' => 2020, 'aktif' => 1]);
        $this->actingAs($admin)->post('/admin/kurikulum', ['nama' => 'Baru', 'tahun_berlaku' => 2024, 'aktif' => 1]);
        $this->assertSame(['Baru'], DB::table('kurikulum')->where('aktif', true)->pluck('nama')->all());
        $this->get('/kurikulum')->assertInertia(fn (Halaman $h) => $h->where('kurikulum.nama', 'Baru'));
    }

    public function test_validasi_dan_hak_akses(): void
    {
        $this->actingAs($this->akun('editor'))->post('/admin/berita', ['judul' => '', 'isi' => '', 'kategori' => 'umum', 'status' => 'draf'])
            ->assertSessionHasErrors(['judul', 'isi']);
        $this->actingAs($this->akun('editor'))->get('/admin/kurikulum')->assertForbidden();
        $this->actingAs($this->akun('dosen'))->get('/admin/berita')->assertForbidden();
    }
}
