<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** UC-10 · Pendaftaran kegiatan, verifikasi kehadiran, koreksi tidak_hadir, dan unduh e-sertifikat PDF. */
class KegiatanSertifikatTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::forceCreate([
            'nama' => 'Admin Prodi',
            'email' => 'admin-sert@t.test',
            'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'),
            'aktif' => true,
        ]);
    }

    private function buatKegiatan(User $u, bool $eSertifikat = true): int
    {
        return DB::table('kegiatan')->insertGetId([
            'judul' => $eSertifikat ? 'Seminar Sertifikat' : 'Seminar Tanpa Sertifikat',
            'slug' => Str::slug($eSertifikat ? 'Seminar Sertifikat' : 'Seminar Tanpa Sertifikat') . '-' . Str::random(4),
            'kategori' => 'seminar',
            'mulai' => now()->addDays(2),
            'status' => 'terbit',
            'buka_pendaftaran' => true,
            'e_sertifikat' => $eSertifikat,
            'dibuat_oleh' => $u->id,
        ]);
    }

    public function test_email_tidak_valid_dan_pendaftaran_ganda_ditolak(): void
    {
        $id = $this->buatKegiatan($this->admin());

        $this->post("/kegiatan/{$id}/daftar", [
            'nama' => 'Budi',
            'email' => 'budi@',
            'setuju' => 1,
        ])->assertSessionHasErrors(['email' => 'Format email tidak valid.']);

        $this->post("/kegiatan/{$id}/daftar", [
            'nama' => 'Budi',
            'email' => 'budi@gmail.com',
            'setuju' => 1,
        ])->assertSessionHas('pendaftaran');

        $this->post("/kegiatan/{$id}/daftar", [
            'nama' => 'Budi Lagi',
            'email' => 'budi@gmail.com',
            'setuju' => 1,
        ])->assertSessionHasErrors(['email' => 'Email ini sudah terdaftar pada kegiatan ini.']);
    }

    public function test_verifikasi_hadir_terbit_pdf_unduh_dan_koreksi_tidak_hadir(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $id = $this->buatKegiatan($admin, true);

        $this->post("/kegiatan/{$id}/daftar", [
            'nama' => 'Budi Santoso',
            'email' => 'budi@gmail.com',
            'setuju' => 1,
        ])->assertSessionHas('pendaftaran');

        $p = DB::table('peserta_kegiatan')->where('kegiatan_id', $id)->first();

        // Belum hadir mencoba mengunduh
        $this->get('/kegiatan/sertifikat/unduh?kode=' . $p->kode_pendaftaran)
            ->assertRedirect(route('public.kegiatan_sertifikat'))
            ->assertSessionHasErrors(['kode' => 'Peserta belum terverifikasi hadir; e-sertifikat tidak tersedia.']);

        // Kode tidak ditemukan
        $this->get('/kegiatan/sertifikat/unduh?kode=XXXX0000')
            ->assertRedirect(route('public.kegiatan_sertifikat'))
            ->assertSessionHasErrors(['kode' => 'Kode pendaftaran tidak ditemukan.']);

        // Admin menandai hadir -> nomor sertifikat & PDF dibuat
        $this->actingAs($admin)->post("/admin/kegiatan/peserta/{$p->id}", ['aksi' => 'hadir'])->assertSessionHas('ok');
        $p = DB::table('peserta_kegiatan')->find($p->id);
        $this->assertTrue((bool) $p->hadir);
        $this->assertNotNull($p->nomor_sertifikat);
        $this->assertNotNull($p->sertifikat_berkas_id);

        // Peserta mengunduh e-sertifikat PDF
        auth()->logout();
        $res = $this->get('/kegiatan/sertifikat/unduh?kode=' . $p->kode_pendaftaran);
        $res->assertOk();
        $this->assertStringContainsString('application/pdf', $res->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-1.4', $res->getContent());
        $this->assertStringContainsString('Budi Santoso', $res->getContent());
        $this->assertStringContainsString($p->nomor_sertifikat, $res->getContent());

        // Admin koreksi status menjadi tidak_hadir -> e-sertifikat dinonaktifkan
        $this->actingAs($admin)->post("/admin/kegiatan/peserta/{$p->id}", ['aksi' => 'tidak_hadir'])->assertSessionHas('ok');
        $p = DB::table('peserta_kegiatan')->find($p->id);
        $this->assertFalse((bool) $p->hadir);
        $this->assertNull($p->nomor_sertifikat);
        $this->assertNull($p->sertifikat_berkas_id);

        auth()->logout();
        $this->get('/kegiatan/sertifikat/unduh?kode=' . $p->kode_pendaftaran)
            ->assertRedirect(route('public.kegiatan_sertifikat'))
            ->assertSessionHasErrors(['kode' => 'Peserta belum terverifikasi hadir; e-sertifikat tidak tersedia.']);
    }

    public function test_kegiatan_tanpa_opsi_esertifikat_tidak_menerbitkan_sertifikat(): void
    {
        $admin = $this->admin();
        $id = $this->buatKegiatan($admin, false);

        $this->post("/kegiatan/{$id}/daftar", [
            'nama' => 'Siti Aminah',
            'email' => 'siti@gmail.com',
            'setuju' => 1,
        ])->assertSessionHas('pendaftaran');

        $p = DB::table('peserta_kegiatan')->where('kegiatan_id', $id)->first();
        $this->actingAs($admin)->post("/admin/kegiatan/peserta/{$p->id}", ['aksi' => 'hadir'])->assertSessionHas('ok');

        $p = DB::table('peserta_kegiatan')->find($p->id);
        $this->assertTrue((bool) $p->hadir);
        $this->assertNull($p->nomor_sertifikat);
        $this->assertNull($p->sertifikat_berkas_id);
    }
}
