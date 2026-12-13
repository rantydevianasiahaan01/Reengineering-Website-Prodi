<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/** Filter kategori, tampilan kalender, dan ekspor kegiatan publik (/kegiatan & /kegiatan/ekspor). */
class KegiatanKalenderEksporTest extends TestCase
{
    use RefreshDatabase;

    private function buatKegiatan(User $u, string $judul, string $kategori, string $mulai): void
    {
        DB::table('kegiatan')->insert([
            'judul' => $judul,
            'slug' => \Illuminate\Support\Str::slug($judul),
            'kategori' => $kategori,
            'mulai' => $mulai,
            'status' => 'terbit',
            'dibuat_oleh' => $u->id,
        ]);
    }

    public function test_halaman_kegiatan_mengirim_pilihan_kategori_dan_url_ekspor(): void
    {
        $this->get('/kegiatan')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Publik/Kegiatan/Index')
            ->where('urlEkspor', route('public.kegiatan_ekspor'))
            ->where('kategoriPilihan', fn ($k) => collect($k)->contains('Seminar')));
    }

    public function test_ekspor_kegiatan_memfilter_kategori_seminar_dalam_csv_dan_ics(): void
    {
        $admin = User::forceCreate([
            'nama' => 'Admin',
            'email' => 'admin-keg@t.test',
            'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'),
            'aktif' => true,
        ]);

        $this->buatKegiatan($admin, 'Seminar Nasional AI', 'seminar', now()->addDays(3)->toDateTimeString());
        $this->buatKegiatan($admin, 'Workshop Laravel', 'workshop', now()->addDays(5)->toDateTimeString());

        $csv = $this->get('/kegiatan/ekspor?kategori=seminar&format=csv');
        $csv->assertOk();
        $this->assertStringContainsString('attachment; filename="kegiatan-prodi-seminar.csv"', $csv->headers->get('Content-Disposition'));
        $csv->assertSee('Seminar Nasional AI');
        $csv->assertDontSee('Workshop Laravel');

        $ics = $this->get('/kegiatan/ekspor?kategori=seminar&format=ics');
        $ics->assertOk();
        $this->assertStringContainsString('attachment; filename="kegiatan-prodi-seminar.ics"', $ics->headers->get('Content-Disposition'));
        $ics->assertSee('BEGIN:VCALENDAR');
        $ics->assertSee('SUMMARY:Seminar Nasional AI');
        $ics->assertDontSee('Workshop Laravel');
    }
}
