<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\Kurikulum2024Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/** REQ-FU-31 & REQ-FU-37 · Pencarian, paginasi kurikulum/mata kuliah dan penautan berkas RPS. */
class KurikulumRpsTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $kode): User
    {
        return User::forceCreate([
            'nama' => ucfirst($kode),
            'email' => "{$kode}@t.test",
            'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', $kode)->value('id'),
            'aktif' => true,
        ]);
    }

    private function buatKurikulumAktif(string $nama = 'Kurikulum OBE 2024', int $tahun = 2024): int
    {
        return (int) DB::table('kurikulum')->insertGetId([
            'nama' => $nama,
            'tahun_berlaku' => $tahun,
            'total_sks' => 0,
            'aktif' => true,
        ]);
    }

    private function tambahMk(
        int $kurikulumId,
        string $kode,
        string $nama,
        int $semester = 1,
        int $sks = 3,
        string $sifat = 'wajib',
        ?string $deskripsi = null,
        ?int $rpsBerkasId = null
    ): int {
        $mkId = (int) DB::table('mata_kuliah')->insertGetId([
            'kode' => $kode,
            'nama' => $nama,
            'sks' => $sks,
            'sifat' => $sifat,
            'deskripsi' => $deskripsi,
            'rps_berkas_id' => $rpsBerkasId,
        ]);
        DB::table('kurikulum_mk')->insert([
            'kurikulum_id' => $kurikulumId,
            'mata_kuliah_id' => $mkId,
            'semester' => $semester,
        ]);

        return $mkId;
    }

    private function buatBerkasPdf(User $user, string $path, string $namaAsli = 'rps-sample.pdf'): int
    {
        $disk = str_starts_with($path, 'publik/') ? 'public' : 'local';
        $konten = '%PDF-1.4 dummy rps content';
        Storage::disk($disk)->put($path, $konten);

        return (int) DB::table('berkas')->insertGetId([
            'nama_asli' => $namaAsli,
            'nama_tersimpan' => Str::uuid() . '.pdf',
            'path_penyimpanan' => $path,
            'jenis' => 'dokumen',
            'mime_type' => 'application/pdf',
            'ekstensi' => 'pdf',
            'ukuran_byte' => strlen($konten),
            'checksum_sha256' => hash('sha256', $konten),
            'diunggah_oleh' => $user->id,
        ]);
    }

    public function test_publik_kurikulum_mendukung_pencarian_filter_dan_paginasi(): void
    {
        Storage::fake('public');
        $admin = $this->akun('admin');
        $kId = $this->buatKurikulumAktif();
        $berkasId = $this->buatBerkasPdf($admin, 'publik/rps/kripto.pdf', 'RPS-11S3143.pdf');

        for ($i = 1; $i <= 13; $i++) {
            $kode = sprintf('IF10%02d', $i);
            $this->tambahMk($kId, $kode, "Mata Kuliah Dasar {$i}", 1, 3, 'wajib');
        }
        $this->tambahMk($kId, '11S3143', 'Kriptografi dan Keamanan Informasi', 5, 3, 'wajib', 'Membahas enkripsi simetris dan RSA.', $berkasId);
        $this->tambahMk($kId, '11S4054', 'UI/UX Design', 8, 3, 'pilihan', 'Merancang pengalaman pengguna.');

        // Halaman 1: 10 item dari 15, overview semester tetap utuh (3 semester: 1, 5, 8)
        $this->get('/kurikulum')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Publik/Kurikulum')
            ->has('semester', 3)
            ->has('mataKuliah', 10)
            ->where('paginasi.total', 15)
            ->where('paginasi.per', 10)
            ->where('paginasi.halaman', 1)
            ->where('paginasi.terakhir', 2)
        );

        // Halaman 2 & out-of-range clamp
        $this->get('/kurikulum?halaman=2')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->has('mataKuliah', 5)
            ->where('paginasi.halaman', 2)
        );
        $this->get('/kurikulum?halaman=99')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->has('mataKuliah', 5)
            ->where('paginasi.halaman', 2)
        );

        // Pencarian berdasarkan kode, nama, deskripsi (case-insensitive)
        $this->get('/kurikulum?q=11s3143')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('paginasi.total', 1)
            ->where('mataKuliah.0.kode', '11S3143')
            ->has('semester', 3)
        );
        $this->get('/kurikulum?q=enkripsi')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('paginasi.total', 1)
            ->where('mataKuliah.0.kode', '11S3143')
        );

        // Filter semester, sifat, dan ketersediaan RPS
        $this->get('/kurikulum?semester=5')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('paginasi.total', 1)
            ->where('mataKuliah.0.kode', '11S3143')
        );
        $this->get('/kurikulum?sifat=pilihan')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('paginasi.total', 1)
            ->where('mataKuliah.0.kode', '11S4054')
        );
        $this->get('/kurikulum?rps=ada')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('paginasi.total', 1)
            ->where('mataKuliah.0.kode', '11S3143')
        );
        $this->get('/kurikulum?rps=belum')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('paginasi.total', 14)
        );
    }

    public function test_admin_kurikulum_mendukung_pencarian_dan_paginasi_kurikulum_serta_mk(): void
    {
        Storage::fake('public');
        $admin = $this->akun('admin');

        $aktifId = $this->buatKurikulumAktif('Kurikulum Utama 2024', 2024);
        for ($i = 1; $i <= 6; $i++) {
            DB::table('kurikulum')->insert([
                'nama' => "Kurikulum Arsip {$i}",
                'tahun_berlaku' => 2015 + $i,
                'total_sks' => 0,
                'aktif' => false,
            ]);
        }

        $berkasId = $this->buatBerkasPdf($admin, 'publik/rps/web.pdf', 'RPS-11S3133.pdf');
        for ($i = 1; $i <= 12; $i++) {
            $this->tambahMk($aktifId, sprintf('IF20%02d', $i), "Matkul Admin {$i}", ($i % 2) + 1, 3, 'wajib');
        }
        $this->tambahMk($aktifId, '11S3133', 'Pengembangan Aplikasi Berbasis Web', 5, 4, 'pilihan', null, $berkasId);

        // Paginasi daftar kurikulum (5 per halaman, total 7 -> 2 halaman)
        $this->actingAs($admin)->get('/admin/kurikulum')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Admin/Kurikulum/Index')
            ->has('daftar', 5)
            ->where('paginasiKurikulum.total', 7)
            ->where('paginasiKurikulum.terakhir', 2)
            ->has('mataKuliah', 10)
            ->where('paginasiMk.total', 13)
            ->where('paginasiMk.terakhir', 2)
        );

        $this->actingAs($admin)->get('/admin/kurikulum?hk=2')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->has('daftar', 2)
            ->where('paginasiKurikulum.halaman', 2)
        );

        // Pencarian kurikulum
        $this->actingAs($admin)->get('/admin/kurikulum?qk=Arsip%203')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('paginasiKurikulum.total', 1)
            ->where('daftar.0.nama', 'Kurikulum Arsip 3')
        );

        // Pencarian & filter mata kuliah pada kurikulum terpilih
        $this->actingAs($admin)->get("/admin/kurikulum?k={$aktifId}&q=berbasis+web&semester=5&sifat=pilihan&rps=ada")
            ->assertOk()
            ->assertInertia(fn (Halaman $h) => $h
                ->where('paginasiMk.total', 1)
                ->where('mataKuliah.0.kode', '11S3133')
                ->where('ringkasanMk.total_mk', 13)
                ->where('ringkasanMk.jumlah_rps', 1)
            );

        $this->actingAs($admin)->get("/admin/kurikulum?k={$aktifId}&halaman=2")
            ->assertOk()
            ->assertInertia(fn (Halaman $h) => $h
                ->has('mataKuliah', 3)
                ->where('paginasiMk.halaman', 2)
            );
    }

    public function test_admin_dapat_mengaitkan_dan_melepas_berkas_rps_baru_dan_tersedia(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $admin = $this->akun('admin');
        $kId = $this->buatKurikulumAktif();
        $mk1 = $this->tambahMk($kId, '10S3001', 'Kecerdasan Buatan (+P)', 5, 3, 'wajib');
        $mk2 = $this->tambahMk($kId, '11S3132', 'Analisis dan Perancangan Perangkat Lunak', 5, 3, 'wajib');

        // 1. Unggah berkas RPS baru ke mk1
        $pdf = UploadedFile::fake()->create('RPS-AI.pdf', 120, 'application/pdf');
        $this->actingAs($admin)
            ->post("/admin/kurikulum/mk/{$mk1}/rps", [
                'kurikulum_id' => $kId,
                'rps' => $pdf,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect("/admin/kurikulum?k={$kId}");

        $berkas1 = (int) DB::table('mata_kuliah')->where('id', $mk1)->value('rps_berkas_id');
        $this->assertGreaterThan(0, $berkas1);
        $this->assertDatabaseHas('log_aktivitas', ['modul' => 'mata_kuliah', 'entitas_id' => $mk1, 'aksi' => 'ubah']);

        // Bisa diakses publik melalui /kurikulum/rps/{mk}
        auth()->logout();
        $this->get("/kurikulum/rps/{$mk1}")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // 2. Kaitkan berkas PDF yang sudah tersedia dari unggahan massal ke mk2
        $sharedBerkasId = $this->buatBerkasPdf($admin, 'publik/unggahan/2026/12/rps-apll.pdf', 'RPS-APPL.pdf');
        $batchId = (int) DB::table('batch_unggah')->insertGetId(['diunggah_oleh' => $admin->id]);
        DB::table('batch_unggah_item')->insert([
            'batch_id' => $batchId,
            'nama_asli' => 'RPS-APPL.pdf',
            'status' => 'berhasil',
            'berkas_id' => $sharedBerkasId,
            'ukuran_byte' => 25,
        ]);

        $this->actingAs($admin)
            ->post("/admin/kurikulum/mk/{$mk2}/rps", [
                'kurikulum_id' => $kId,
                'rps_berkas_id' => $sharedBerkasId,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($sharedBerkasId, (int) DB::table('mata_kuliah')->where('id', $mk2)->value('rps_berkas_id'));
        $this->get("/kurikulum/rps/{$mk2}")->assertOk()->assertHeader('Content-Type', 'application/pdf');

        // 3. Lepas berkas RPS dari mk1 (tidak dipakai di tempat lain -> baris berkas ikut terhapus)
        $this->actingAs($admin)
            ->delete("/admin/kurikulum/mk/{$mk1}/rps?k={$kId}")
            ->assertSessionHasNoErrors()
            ->assertRedirect("/admin/kurikulum?k={$kId}");

        $this->assertNull(DB::table('mata_kuliah')->where('id', $mk1)->value('rps_berkas_id'));
        $this->assertDatabaseMissing('berkas', ['id' => $berkas1]);
        $this->get("/kurikulum/rps/{$mk1}")->assertNotFound();

        // 4. Lepas berkas RPS dari mk2 (masih dipakai di batch_unggah_item -> baris berkas TIDAK boleh terhapus)
        $this->actingAs($admin)
            ->delete("/admin/kurikulum/mk/{$mk2}/rps?k={$kId}")
            ->assertSessionHasNoErrors();

        $this->assertNull(DB::table('mata_kuliah')->where('id', $mk2)->value('rps_berkas_id'));
        $this->assertDatabaseHas('berkas', ['id' => $sharedBerkasId]);
    }

    public function test_validasi_dan_hak_akses_penautan_rps(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $admin = $this->akun('admin');
        $editor = $this->akun('editor');
        $dosen = $this->akun('dosen');

        $kId = $this->buatKurikulumAktif();
        $mkId = $this->tambahMk($kId, '11S3126', 'Manajemen Proyek Teknologi Informasi', 5, 3, 'wajib');

        // Editor dan Dosen dilarang mengelola RPS mata kuliah
        $pdf = UploadedFile::fake()->create('rps.pdf', 50, 'application/pdf');
        $this->actingAs($editor)->post("/admin/kurikulum/mk/{$mkId}/rps", ['rps' => $pdf])->assertForbidden();
        $this->actingAs($dosen)->post("/admin/kurikulum/mk/{$mkId}/rps", ['rps' => $pdf])->assertForbidden();
        $this->actingAs($editor)->delete("/admin/kurikulum/mk/{$mkId}/rps")->assertForbidden();
        $this->actingAs($dosen)->delete("/admin/kurikulum/mk/{$mkId}/rps")->assertForbidden();

        // Permintaan kosong ditolak
        $this->actingAs($admin)
            ->post("/admin/kurikulum/mk/{$mkId}/rps", ['kurikulum_id' => $kId])
            ->assertSessionHasErrors('rps');

        // Format non-PDF ditolak
        $bukanPdf = UploadedFile::fake()->create('rps.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        $this->actingAs($admin)
            ->post("/admin/kurikulum/mk/{$mkId}/rps", ['kurikulum_id' => $kId, 'rps' => $bukanPdf])
            ->assertSessionHasErrors('rps');

        // Berkas privat dari modul lain (mis. ijazah) ditolak
        $ijazahId = $this->buatBerkasPdf($admin, 'ijazah/rahasia.pdf', 'ijazah.pdf');
        $this->actingAs($admin)
            ->post("/admin/kurikulum/mk/{$mkId}/rps", ['kurikulum_id' => $kId, 'rps_berkas_id' => $ijazahId])
            ->assertSessionHasErrors('rps_berkas_id');
    }

    public function test_seeder_kurikulum_2024_idempoten_dan_menjaga_rps(): void
    {
        Storage::fake('public');
        $admin = $this->akun('admin');

        $this->seed(Kurikulum2024Seeder::class);

        $k = DB::table('kurikulum')->where('aktif', true)->first();
        $this->assertNotNull($k);
        $this->assertSame('Kurikulum 2024 S1 Informatika', $k->nama);
        $this->assertSame(75, DB::table('kurikulum_mk')->where('kurikulum_id', $k->id)->count());
        $this->assertSame(8, DB::table('kurikulum_mk')->where('kurikulum_id', $k->id)->distinct('semester')->count('semester'));

        // Kaitkan RPS pada salah satu mata kuliah semester 5
        $mkId = (int) DB::table('mata_kuliah')->where('kode', '11S3135')->value('id');
        $berkasId = $this->buatBerkasPdf($admin, 'publik/rps/11S3135.pdf', 'RPS-11S3135.pdf');
        DB::table('mata_kuliah')->where('id', $mkId)->update(['rps_berkas_id' => $berkasId]);

        // Jalankan ulang seeder -> tetap 75 MK dan rps_berkas_id terjaga
        $this->seed(Kurikulum2024Seeder::class);

        $this->assertSame(1, DB::table('kurikulum')->where('aktif', true)->count());
        $this->assertSame(75, DB::table('kurikulum_mk')->where('kurikulum_id', $k->id)->count());
        $this->assertSame($berkasId, (int) DB::table('mata_kuliah')->where('id', $mkId)->value('rps_berkas_id'));
        $this->assertNotEmpty(DB::table('mata_kuliah')->where('id', $mkId)->value('deskripsi'));
    }
}
