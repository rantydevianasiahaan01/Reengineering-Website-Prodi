<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/**
 * Impor prestasi massal dari Excel/CSV (fixture SINTETIS tests/Fixtures/prestasi/contoh-prestasi.xlsx,
 * format sama dengan rekap Kemahasiswaan "Data Prestasi").
 */
class ImporPrestasiTest extends TestCase
{
    use RefreshDatabase;

    private const FIXTURE = 'tests/Fixtures/prestasi/contoh-prestasi.xlsx';

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([['11S90001', 'Uji Satu'], ['11S90002', 'Uji Dua'], ['11S90003', 'Uji Tiga']] as [$nim, $nama]) {
            DB::table('mahasiswa')->insert(['nim' => $nim, 'nama' => $nama, 'angkatan' => 2022, 'status' => 'aktif']);
        }
    }

    private function akun(string $peran): User
    {
        return User::forceCreate(['nama' => ucfirst($peran) . ' Impor', 'email' => "{$peran}.impor@t.test", 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', $peran)->value('id'), 'aktif' => true]);
    }

    private function file(): UploadedFile
    {
        return new UploadedFile(base_path(self::FIXTURE), 'Dashboard_Prestasi.xlsx', null, null, true);
    }

    private function prestasi(string $kegiatan): ?object
    {
        return DB::table('prestasi')->where('nama_kegiatan', $kegiatan)->first();
    }

    private function anggota(int $prestasiId): array
    {
        return DB::table('prestasi_mahasiswa')->join('mahasiswa', 'mahasiswa.id', '=', 'prestasi_mahasiswa.mahasiswa_id')
            ->where('prestasi_id', $prestasiId)->orderBy('nim')->pluck('nim')->all();
    }

    public function test_admin_mengimpor_excel_dengan_ringkasan_hasil(): void
    {
        $admin = $this->akun('admin');
        $sebelum = DB::table('prestasi')->count();

        $res = $this->actingAs($admin)->post(route('admin.prestasi.impor'), ['berkas' => $this->file(), 'setujui' => '1']);
        $res->assertRedirect(route('admin.mahasiswa', ['tab' => 'prestasi']))->assertSessionHasNoErrors();

        $h = session('impor_prestasi');
        $this->assertSame('Data Prestasi', $h['sheet']);
        $this->assertSame(4, $h['berhasil']);
        $this->assertSame(3, $h['prestasi']);
        $this->assertCount(1, $h['dilewati']);   // baris "Tidak – duplikat No. 1"
        $this->assertCount(2, $h['gagal']);      // NIM tidak terdaftar + tingkat kosong
        $this->assertCount(1, $h['lewat_nama']); // NIM kosong -> cocok lewat nama "Uji Tiga"
        $this->assertSame([6, 7], array_column($h['gagal'], 'baris'));
        $this->assertStringContainsString('11S99999', $h['gagal'][0]['alasan']);
        $this->assertSame($sebelum + 3, DB::table('prestasi')->count());
    }

    public function test_pemetaan_kolom_tim_bukti_dan_waktu(): void
    {
        $admin = $this->akun('admin');
        $this->actingAs($admin)->post(route('admin.prestasi.impor'), ['berkas' => $this->file(), 'setujui' => '1']);

        // dua baris (Uji Satu + "Anggota tim" Uji Dua) -> satu prestasi dengan dua anggota
        $tim = $this->prestasi('Lomba Uji Nasional');
        $this->assertSame(['11S90001', '11S90002'], $this->anggota($tim->id));
        $this->assertSame(['nasional', 'akademik', 'Juara 1', '2025-05-12', 2025, '12 - 14 Mei 2025', 'https://drive.google.com/file/d/contoh-bukti/view'],
            [$tim->tingkat, $tim->kategori, $tim->peringkat, $tim->tanggal, (int) $tim->tahun, $tim->keterangan_waktu, $tim->tautan_portofolio]);
        $this->assertSame(['disetujui', $admin->id, $admin->id], [$tim->status, (int) $tim->dibuat_oleh, (int) $tim->diverifikasi_oleh]);

        $intl = $this->prestasi('Kompetisi Uji Internasional');
        $this->assertSame(['internasional', '2024-03-21', null], [$intl->tingkat, $intl->tanggal, $intl->keterangan_waktu]);

        // keterangan waktu tidak pasti: tanpa tanggal, tahun tetap benar
        $porseni = $this->prestasi('Pekan Olahraga Uji');
        $this->assertSame(['regional', 'non_akademik', null, 2026, 'Semester I Tahun 2026'],
            [$porseni->tingkat, $porseni->kategori, $porseni->tanggal, (int) $porseni->tahun, $porseni->keterangan_waktu]);
        $this->assertSame(['11S90003'], $this->anggota($porseni->id));
    }

    public function test_impor_ulang_tidak_menggandakan_data(): void
    {
        $admin = $this->akun('admin');
        $this->actingAs($admin)->post(route('admin.prestasi.impor'), ['berkas' => $this->file()]);
        $jumlah = DB::table('prestasi')->count();

        $this->actingAs($admin)->post(route('admin.prestasi.impor'), ['berkas' => $this->file()]);

        $h = session('impor_prestasi');
        $this->assertSame([0, 0], [$h['berhasil'], $h['prestasi']]);
        $this->assertCount(5, $h['dilewati']);
        $this->assertSame($jumlah, DB::table('prestasi')->count());
    }

    public function test_tanpa_setujui_masuk_sebagai_menunggu(): void
    {
        $this->actingAs($this->akun('admin'))->post(route('admin.prestasi.impor'), ['berkas' => $this->file(), 'setujui' => '0']);

        $p = $this->prestasi('Lomba Uji Nasional');
        $this->assertSame('menunggu', $p->status);
        $this->assertNull($p->diverifikasi_oleh);
    }

    public function test_hasil_impor_tampil_di_halaman_publik_dengan_tahun_benar(): void
    {
        $this->actingAs($this->akun('admin'))->post(route('admin.prestasi.impor'), ['berkas' => $this->file(), 'setujui' => '1']);
        $this->post(route('logout'));

        $this->get('/mahasiswa')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('prestasi', fn ($p) => ($x = collect($p)->firstWhere('nama_kegiatan', 'Pekan Olahraga Uji'))
                && (int) $x['tahun'] === 2026 && $x['keterangan_waktu'] === 'Semester I Tahun 2026'
                && str_contains((string) collect($p)->firstWhere('nama_kegiatan', 'Lomba Uji Nasional')['nama_mahasiswa'], 'Uji Dua')));
    }

    public function test_csv_titik_koma_juga_bisa(): void
    {
        $csv = "\xEF\xBB\xBFTahun;NIM;Nama Mahasiswa;Nama Kompetisi;Capaian;Kategori Prestasi;Tingkat;Tanggal;Bukti\r\n"
            . "2025;11S90002;Uji Dua;Hackathon Uji CSV;Juara 2;Akademik;Lokal/Institusi;23-04-2025;https://www.instagram.com/p/uji/\r\n";
        $file = UploadedFile::fake()->createWithContent('prestasi.csv', $csv);

        $this->actingAs($this->akun('admin'))->post(route('admin.prestasi.impor'), ['berkas' => $file])->assertSessionHasNoErrors();

        $p = $this->prestasi('Hackathon Uji CSV');
        $this->assertSame(['internal', '2025-04-23', 'https://www.instagram.com/p/uji/'], [$p->tingkat, $p->tanggal, $p->tautan_portofolio]);
    }

    public function test_file_tanpa_kolom_kegiatan_ditolak_dengan_pesan(): void
    {
        $file = UploadedFile::fake()->createWithContent('salah.csv', "nim;nama\r\n11S90001;Uji Satu\r\n");
        $this->actingAs($this->akun('admin'))->post(route('admin.prestasi.impor'), ['berkas' => $file])
            ->assertSessionHasErrors('berkas_prestasi');

        $this->actingAs($this->akun('super_admin'))->post(route('admin.prestasi.impor'), ['berkas' => UploadedFile::fake()->create('foto.png', 10, 'image/png')])
            ->assertSessionHasErrors('berkas');
    }

    public function test_hanya_admin_yang_bisa_mengimpor(): void
    {
        $jumlah = DB::table('prestasi')->count();
        foreach (['dosen', 'editor', 'reviewer'] as $peran) {
            $u = $this->akun($peran);
            $this->actingAs($u)->post(route('admin.prestasi.impor'), ['berkas' => $this->file()])->assertForbidden();
            $this->actingAs($u)->get(route('admin.prestasi.templat'))->assertForbidden();
        }
        $this->assertSame($jumlah, DB::table('prestasi')->count());

        $this->actingAs($this->akun('admin'))->get(route('admin.mahasiswa', ['tab' => 'prestasi']))->assertOk()
            ->assertInertia(fn (Halaman $h) => $h->where('url.impor_prestasi', route('admin.prestasi.impor')));
        $this->get(route('admin.prestasi.templat'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_command_impor_prestasi(): void
    {
        $this->akun('super_admin');
        $this->artisan('prodi:impor-prestasi', ['berkas' => base_path(self::FIXTURE)])
            ->expectsOutputToContain('4 baris berhasil (3 prestasi), 1 dilewati, 2 gagal')
            ->assertExitCode(1);   // ada baris gagal
        $this->assertNotNull($this->prestasi('Lomba Uji Nasional'));
    }
}
