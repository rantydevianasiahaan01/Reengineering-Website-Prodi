<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/** PB-35 · Statistik kepakaran dosen per kelompok keahlian + jumlah mahasiswa aktif & alumni (publik, otomatis, tanpa data pribadi). */
class PB35StatistikPublikTest extends TestCase
{
    use RefreshDatabase;

    private function dosen(string $nidn, ?string $kkKode, bool $publik = true): void
    {
        DB::table('dosen')->insert(['nidn' => $nidn, 'nama' => "Rahasia Dosen {$nidn}", 'email' => "{$nidn}@del.ac.id", 'status_kepegawaian' => 'tetap',
            'aktif' => true, 'tampil_publik' => $publik,
            'kelompok_keahlian_id' => $kkKode ? DB::table('kelompok_keahlian')->where('kode', $kkKode)->value('id') : null]);
    }

    private function siapkanData(): void
    {
        DB::table('dosen')->update(['tampil_publik' => false]);   // dosen contoh bawaan tidak ikut dihitung
        DB::table('kelompok_keahlian')->insertOrIgnore([['kode' => 'RPL', 'nama' => 'Rekayasa Perangkat Lunak'], ['kode' => 'KCD', 'nama' => 'Kecerdasan Buatan & Data Science']]);
        $this->dosen('1000000001', 'RPL');
        $this->dosen('1000000002', 'RPL');
        $this->dosen('1000000003', 'KCD');
        $this->dosen('1000000004', null);           // belum ditetapkan
        $this->dosen('1000000005', 'RPL', false);   // disembunyikan dari publik -> tidak dihitung

        foreach ([['IF2401', 'aktif'], ['IF2402', 'aktif'], ['IF2403', 'aktif'], ['IF2404', 'cuti'], ['IF1901', 'lulus'], ['IF1902', 'lulus']] as [$nim, $status]) {
            DB::table('mahasiswa')->insert(['nim' => $nim, 'nama' => "Rahasia Mhs {$nim}", 'angkatan' => (int) ('20' . substr($nim, 2, 2)), 'status' => $status]);
        }
        // satu lulusan juga tercatat di tabel alumni -> tidak boleh dihitung dua kali
        $m = DB::table('mahasiswa')->where('nim', 'IF1901')->first();
        DB::table('alumni')->insertOrIgnore(['mahasiswa_id' => $m->id, 'nim' => $m->nim, 'nama' => $m->nama, 'angkatan' => 2019, 'tahun_lulus' => 2023]);
    }

    public function test_beranda_menampilkan_statistik_kepakaran_per_kelompok_keahlian(): void
    {
        $this->siapkanData();
        $this->get('/')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Publik/Index')
            ->where('kepakaran.total_dosen', 4)
            ->where('kepakaran.per_kk', fn ($kk) => collect($kk)->pluck('jumlah', 'nama')->only(['Rekayasa Perangkat Lunak', 'Kecerdasan Buatan & Data Science', 'Belum ditetapkan'])->all()
                === ['Rekayasa Perangkat Lunak' => 2, 'Kecerdasan Buatan & Data Science' => 1, 'Belum ditetapkan' => 1])
            ->where('kepakaran.per_kk.0.persen', 50));
    }

    public function test_jumlah_mahasiswa_aktif_dan_alumni_dihitung_otomatis(): void
    {
        $this->siapkanData();
        $this->get('/')->assertInertia(fn (Halaman $h) => $h
            ->where('ringkasan.mahasiswa_aktif', 3)
            ->where('ringkasan.alumni', 2)
            ->where('statistik.mahasiswa', 3));

        // data berubah -> angka ikut berubah tanpa input manual
        DB::table('mahasiswa')->where('nim', 'IF2401')->update(['status' => 'lulus']);
        $this->get('/')->assertInertia(fn (Halaman $h) => $h->where('ringkasan.mahasiswa_aktif', 2)->where('ringkasan.alumni', 3));
    }

    public function test_tidak_ada_data_pribadi_yang_dikirim(): void
    {
        $this->siapkanData();
        $isi = json_encode($this->get('/')->viewData('page')['props']);
        foreach (['Rahasia Dosen', 'Rahasia Mhs', 'IF2401', '1000000001', '@del.ac.id'] as $pribadi) {
            $this->assertStringNotContainsString($pribadi, $isi, "Data pribadi bocor: {$pribadi}");
        }
    }

    public function test_tanpa_data_tetap_tampil_nol(): void
    {
        DB::table('dosen')->update(['aktif' => false]);
        $this->get('/')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('kepakaran.total_dosen', 0)->where('ringkasan.mahasiswa_aktif', 0)->where('ringkasan.alumni', 0));
    }
}
