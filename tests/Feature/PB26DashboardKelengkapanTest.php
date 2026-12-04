<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/** PB-26 · Dashboard kelengkapan data akreditasi, tautan data belum lengkap, aktivitas terbaru, akses admin. */
class PB26DashboardKelengkapanTest extends TestCase
{
    use RefreshDatabase;

    private function buatAkun(string $kode): User
    {
        return User::forceCreate([
            'nama' => ucfirst(str_replace('_', ' ', $kode)),
            'email' => "{$kode}@t.test",
            'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', $kode)->value('id'),
            'aktif' => true,
        ]);
    }

    public function test_dashboard_menampilkan_persentase_kelengkapan_per_modul(): void
    {
        $admin = $this->buatAkun('admin');

        $dosenId = DB::table('dosen')->insertGetId([
            'nidn' => '0099887766',
            'nama' => 'Dosen Uji Kelengkapan',
            'email' => 'duji@del.ac.id',
            'status_kepegawaian' => 'tetap',
            'aktif' => true,
        ]);
        DB::table('riwayat_pendidikan_dosen')->insert([
            'dosen_id' => $dosenId,
            'jenjang' => 'S2',
            'institusi' => 'ITB',
            'program_studi' => 'Informatika',
            'tahun_lulus' => 2018,
        ]);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Admin/Dashboard')
            ->where('adalahAdmin', true)
            ->has('kelengkapan', 8)
            ->where('kelengkapan', function ($items) {
                $byKode = collect($items)->keyBy('kode');
                return $byKode->has(['dosen_profil', 'dosen_pendidikan', 'dosen_jabatan', 'dosen_penelitian', 'dosen_publikasi', 'dosen_pkm', 'mahasiswa_data', 'alumni_tracer'])
                    && (int) $byKode['dosen_pendidikan']['total'] === 1
                    && (int) $byKode['dosen_pendidikan']['lengkap'] === 1
                    && (float) $byKode['dosen_pendidikan']['persen_lengkap'] === 100.0
                    && (int) $byKode['dosen_profil']['belum_lengkap'] === 1
                    && (float) $byKode['dosen_profil']['persen_lengkap'] === 0.0
                    && $byKode['dosen_profil']['url'] === route('admin.dosen')
                    && $byKode['dosen_penelitian']['url'] === route('admin.riset', ['tab' => 'penelitian'])
                    && $byKode['mahasiswa_data']['url'] === route('admin.mahasiswa')
                    && $byKode['alumni_tracer']['url'] === route('admin.alumni', ['tab' => 'tracer']);
            }));
    }

    public function test_data_belum_lengkap_ditandai_dan_punya_tautan_ke_halaman_terkait(): void
    {
        $admin = $this->buatAkun('admin');

        $dosenId = DB::table('dosen')->insertGetId([
            'nidn' => '0011223344',
            'nama' => 'Dosen Belum Lengkap',
            'email' => 'dbl@del.ac.id',
            'status_kepegawaian' => 'tetap',
            'aktif' => true,
        ]);
        $mhsId = DB::table('mahasiswa')->insertGetId([
            'nim' => 'IF24999',
            'nama' => 'Mahasiswa Tanpa Wali',
            'email' => 'mhs999@students.del.ac.id',
            'angkatan' => 2024,
            'status' => 'aktif',
        ]);

        $urlDosen = route('admin.dosen', ['edit' => $dosenId]) . '#form';
        $urlMhs = route('admin.mahasiswa', ['edit' => $mhsId]) . '#form-data';

        $this->actingAs($admin)->get('/admin')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('belumLengkap', fn ($items) => collect($items)->contains(fn ($x) => $x['kategori'] === 'Dosen' && $x['judul'] === 'Dosen Belum Lengkap' && $x['url'] === $urlDosen)
                && collect($items)->contains(fn ($x) => $x['kategori'] === 'Mahasiswa' && str_contains($x['judul'], 'IF24999') && $x['url'] === $urlMhs)));

        // Tautan yang dihasilkan benar-benar dapat dibuka oleh admin
        $this->actingAs($admin)->get("/admin/dosen?edit={$dosenId}")->assertOk();
        $this->actingAs($admin)->get("/admin/mahasiswa?edit={$mhsId}")->assertOk();
    }

    public function test_dashboard_menampilkan_aktivitas_terbaru(): void
    {
        $admin = $this->buatAkun('admin');
        ActivityLog::record($admin->id, 'tambah', 'dosen', 99, 'Menambahkan dosen uji PB-26');

        $this->actingAs($admin)->get('/admin')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('aktivitas', fn ($a) => count($a) <= 10
                && collect($a)->contains(fn ($x) => $x['deskripsi'] === 'Menambahkan dosen uji PB-26' && $x['nama'] === 'Admin' && $x['aksi'] === 'tambah')));
    }

    public function test_dashboard_kelengkapan_hanya_dapat_diakses_admin(): void
    {
        $this->get('/admin')->assertRedirect(route('login', ['next' => '/admin']));

        foreach (['dosen', 'editor', 'reviewer'] as $peran) {
            $user = $this->buatAkun($peran);
            $this->actingAs($user)->get('/admin')->assertOk()->assertInertia(fn (Halaman $h) => $h
                ->component('Admin/Dashboard')
                ->where('adalahAdmin', false)
                ->has('kelengkapan', 0)
                ->has('belumLengkap', 0)
                ->has('aktivitas', 0));
        }

        foreach (['admin', 'super_admin'] as $peran) {
            $user = $this->buatAkun($peran);
            $this->actingAs($user)->get('/admin')->assertOk()->assertInertia(fn (Halaman $h) => $h
                ->component('Admin/Dashboard')
                ->where('adalahAdmin', true)
                ->has('kelengkapan', 8));
        }
    }
}
