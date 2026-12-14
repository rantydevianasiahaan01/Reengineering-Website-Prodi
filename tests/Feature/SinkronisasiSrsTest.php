<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/**
 * Menguji fitur-fitur hasil sinkronisasi penuh SRS <-> Codebase:
 *  - GET /galeri (album terbit & filter) & GET /kalender (v_kalender_publik)
 *  - POST /formulir/{slug} -> pengajuan_layanan + nomor_tiket & /admin/layanan
 *  - /admin/pengaturan (khusus super_admin, sinkron dengan props site & /kontak)
 *  - /admin/log-aktivitas (khusus super_admin, cari & filter modul & paginasi)
 *  - /admin/pengguna (tambah editor/admin, ubah nama/peran, reset kata sandi)
 *  - GET /riset?dosen= (filter per dosen peneliti)
 */
class SinkronisasiSrsTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $peran, string $email): User
    {
        return User::forceCreate([
            'nama' => ucfirst(str_replace('_', ' ', $peran)) . ' Test',
            'email' => $email,
            'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', $peran)->value('id'),
            'aktif' => true,
            'auth_provider' => 'local',
        ]);
    }

    private function superAdmin(): User
    {
        return User::where('email', 'admin@prodi.example.ac.id')->firstOrFail();
    }

    public function test_halaman_galeri_dan_kalender_publik_terhubung_database(): void
    {
        $admin = $this->superAdmin();

        $berkasId = DB::table('berkas')->insertGetId([
            'nama_asli' => 'kegiatan.jpg',
            'nama_tersimpan' => 'kegiatan-test-01.jpg',
            'path_penyimpanan' => 'galeri/kegiatan-test-01.jpg',
            'jenis' => 'foto',
            'mime_type' => 'image/jpeg',
            'ekstensi' => 'jpg',
            'ukuran_byte' => 1024,
            'diunggah_oleh' => $admin->id,
        ]);
        $albumTerbit = DB::table('album')->insertGetId([
            'nama' => 'Album Wisuda Publik',
            'alt_text_umum' => 'Dokumentasi wisuda',
            'status' => 'terbit',
            'diunggah_oleh' => $admin->id,
        ]);
        $albumDraf = DB::table('album')->insertGetId([
            'nama' => 'Album Draf Privat',
            'alt_text_umum' => 'Belum terbit',
            'status' => 'draf',
            'diunggah_oleh' => $admin->id,
        ]);
        DB::table('foto')->insert([
            ['album_id' => $albumTerbit, 'berkas_id' => $berkasId, 'alt_text' => 'Foto wisuda', 'urutan' => 1],
            ['album_id' => $albumDraf, 'berkas_id' => $berkasId, 'alt_text' => 'Foto draf', 'urutan' => 1],
        ]);

        $this->get('/galeri')
            ->assertOk()
            ->assertInertia(fn (Halaman $h) => $h
                ->component('Publik/Galeri')
                ->has('foto', 1)
                ->where('foto.0.album', 'Album Wisuda Publik'));

        DB::table('kalender_akademik')->insert([
            [
                'tahun_akademik' => '2026/2027',
                'periode' => 'ganjil',
                'judul' => 'Awal Kuliah Ganjil',
                'kategori' => 'akademik',
                'tanggal_mulai' => '2026-09-01',
                'status' => 'terbit',
                'dibuat_oleh' => $admin->id,
            ],
            [
                'tahun_akademik' => '2026/2027',
                'periode' => 'ganjil',
                'judul' => 'Draf Jadwal Privat',
                'kategori' => 'ujian',
                'tanggal_mulai' => '2026-10-01',
                'status' => 'draf',
                'dibuat_oleh' => $admin->id,
            ],
        ]);

        $this->get('/kalender')
            ->assertOk()
            ->assertInertia(fn (Halaman $h) => $h
                ->component('Publik/Kalender')
                ->where('tahunAkademik', '2026/2027')
                ->has('acara', 1)
                ->where('acara.0.judul', 'Awal Kuliah Ganjil'));
    }

    public function test_formulir_layanan_disimpan_dengan_nomor_tiket_dan_dikelola_admin(): void
    {
        $res = $this->post('/formulir/helpdesk', [
            'nama' => 'Budi Santoso',
            'nim' => '11S24001',
            'kategori' => 'SIAKAD',
            'email' => 'budi@students.del.ac.id',
            'kendala' => 'Tidak bisa mengisi KRS mata kuliah pilihan.',
        ]);
        $res->assertRedirect('/formulir/helpdesk')->assertSessionHas('formulir_ok');

        $tiket = DB::table('pengajuan_layanan')->where('email', 'budi@students.del.ac.id')->first();
        $this->assertNotNull($tiket);
        $this->assertSame('baru', $tiket->status);
        $this->assertStringStartsWith('LYN-', $tiket->nomor_tiket);

        $admin = $this->akun('admin', 'admin.layanan@t.test');
        $dosen = $this->akun('dosen', 'dosen.layanan@t.test');
        $editor = $this->akun('editor', 'editor.layanan@t.test');

        $this->actingAs($dosen)->get('/admin/layanan')->assertForbidden();
        $this->actingAs($editor)->get('/admin/layanan')->assertForbidden();

        $this->actingAs($admin)->get('/admin/layanan?buka=' . $tiket->id)
            ->assertOk()
            ->assertInertia(fn (Halaman $h) => $h
                ->component('Admin/Layanan/Index')
                ->where('detail.nomor_tiket', $tiket->nomor_tiket));

        $this->actingAs($admin)->post("/admin/layanan/{$tiket->id}/status", [
            'status' => 'selesai',
            'catatan_admin' => 'Sudah disinkronkan oleh BAAK.',
        ])->assertSessionHas('ok');

        $this->assertDatabaseHas('pengajuan_layanan', [
            'id' => $tiket->id,
            'status' => 'selesai',
            'ditangani_oleh' => $admin->id,
        ]);
    }

    public function test_pengaturan_situs_hanya_super_admin_dan_tampil_di_kontak(): void
    {
        $super = $this->superAdmin();
        $admin = $this->akun('admin', 'admin.set@t.test');

        $this->actingAs($admin)->get('/admin/pengaturan')->assertForbidden();
        $this->actingAs($admin)->post('/admin/pengaturan', ['nama_situs' => 'X', 'nama_institusi' => 'Y'])->assertForbidden();

        $this->actingAs($super)->post('/admin/pengaturan', [
            'nama_situs' => 'S1 Informatika',
            'nama_institusi' => 'Institut Teknologi Del',
            'email_kontak' => 'if.resmi@del.ac.id',
            'telepon' => '0632-331234',
            'alamat' => 'Jl. Sisingamangaraja Sitoluama',
            'jam_layanan' => 'Senin–Jumat 08.00–16.00',
        ])->assertRedirect(route('admin.pengaturan'))->assertSessionHas('ok');

        $this->get('/kontak')
            ->assertOk()
            ->assertInertia(fn (Halaman $h) => $h
                ->where('info.email', 'if.resmi@del.ac.id')
                ->where('info.telepon', '0632-331234')
                ->where('site.kontak', '0632-331234 · if.resmi@del.ac.id'));
    }

    public function test_log_aktivitas_khusus_super_admin_dan_mendukung_pencarian(): void
    {
        $super = $this->superAdmin();
        $admin = $this->akun('admin', 'admin.log@t.test');

        $this->actingAs($admin)->get('/admin/log-aktivitas')->assertForbidden();

        DB::table('log_aktivitas')->insert([
            'user_id' => $super->id,
            'aksi' => 'ubah',
            'modul' => 'kurikulum',
            'deskripsi' => 'Uji pencarian log kurikulum khusus',
        ]);

        $this->actingAs($super)->get('/admin/log-aktivitas?modul=kurikulum&q=khusus')
            ->assertOk()
            ->assertInertia(fn (Halaman $h) => $h
                ->component('Admin/LogAktivitas/Index')
                ->has('logs', 1)
                ->where('logs.0.modul', 'kurikulum'));
    }

    public function test_super_admin_dapat_tambah_editor_ubah_peran_dan_reset_sandi(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super)->post(route('admin.pengguna.simpan'), [
            'nama' => 'Siti Konten',
            'email' => 'siti.konten@del.ac.id',
            'peran' => 'editor',
        ])->assertRedirect(route('admin.pengguna'))->assertSessionHas('akun_baru');

        $user = User::where('email', 'siti.konten@del.ac.id')->firstOrFail();
        $this->assertSame('editor', $user->peran);

        $this->actingAs($super)->post(route('admin.pengguna.ubah', $user->id), [
            'nama' => 'Siti Admin Prodi',
            'peran' => 'admin',
        ])->assertRedirect(route('admin.pengguna'))->assertSessionHas('ok');
        $this->assertSame('admin', $user->fresh()->peran);
        $this->assertSame('Siti Admin Prodi', $user->fresh()->nama);

        $this->actingAs($super)->post(route('admin.pengguna.reset_sandi', $user->id))
            ->assertRedirect(route('admin.pengguna'))
            ->assertSessionHas('akun_baru');
        $sandiBaru = session('akun_baru')['sandi'];
        $this->assertTrue(Hash::check($sandiBaru, $user->fresh()->password_hash));

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => 'siti.konten@del.ac.id', 'password' => $sandiBaru])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_riset_publik_dapat_difilter_per_dosen(): void
    {
        $admin = $this->superAdmin();
        $d1 = DB::table('dosen')->insertGetId([
            'nidn' => '0101010101', 'nama' => 'Dosen Satu', 'email' => 'd1@del.ac.id',
            'status_kepegawaian' => 'tetap', 'aktif' => true, 'tampil_publik' => true, 'dibuat_oleh' => $admin->id,
        ]);
        $d2 = DB::table('dosen')->insertGetId([
            'nidn' => '0202020202', 'nama' => 'Dosen Dua', 'email' => 'd2@del.ac.id',
            'status_kepegawaian' => 'tetap', 'aktif' => true, 'tampil_publik' => true, 'dibuat_oleh' => $admin->id,
        ]);
        DB::table('penelitian')->insert([
            ['dosen_id' => $d1, 'judul' => 'Riset Dosen Satu', 'skema' => 'internal', 'tahun' => 2026, 'peran' => 'ketua', 'status' => 'disetujui', 'dibuat_oleh' => $admin->id],
            ['dosen_id' => $d2, 'judul' => 'Riset Dosen Dua', 'skema' => 'internal', 'tahun' => 2026, 'peran' => 'ketua', 'status' => 'disetujui', 'dibuat_oleh' => $admin->id],
        ]);

        $this->get('/riset?dosen=' . $d1)
            ->assertOk()
            ->assertInertia(fn (Halaman $h) => $h
                ->has('penelitian', 1)
                ->where('penelitian.0.judul', 'Riset Dosen Satu')
                ->where('filter.dosen', $d1));
    }
}
