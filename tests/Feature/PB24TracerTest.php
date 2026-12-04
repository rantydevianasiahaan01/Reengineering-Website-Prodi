<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** PB-24 · Tracer study: periode, isi hanya saat aktif, sekali per periode, rekap & ekspor */
class PB24TracerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::forceCreate(['nama' => 'Admin', 'email' => 'a@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
        // mahasiswa lulus -> trigger PB-23 membuat alumni dengan tahun_lulus = tahun ini
        DB::table('mahasiswa')->insert(['nim' => 'IF20001', 'nama' => 'Alumni Satu', 'email' => 'al1@t.test', 'angkatan' => 2020, 'status' => 'lulus']);
    }

    private function periode(array $ubah = []): int
    {
        $th = (int) date('Y');
        $this->actingAs($this->admin)->post('/admin/tracer', $ubah + ['nama' => 'Tracer Uji', 'tahun_lulus_dari' => $th - 1, 'tahun_lulus_sampai' => $th,
            'tanggal_buka' => now()->subDay()->toDateString(), 'tanggal_tutup' => now()->addMonth()->toDateString(),
            'pengingat' => 'tidak', 'status' => 'aktif'])->assertSessionHas('ok');
        return (int) DB::table('tracer_periode')->max('id');
    }

    private function isi(int $periode, array $ubah = [])
    {
        $wajib = DB::table('tracer_pertanyaan')->where('periode_id', $periode)->where('tipe', 'skala')->value('id');
        return $this->post('/alumni/tracer', $ubah + ['periode_id' => $periode, 'nim' => 'IF20001', 'tahun_lulus' => date('Y'),
            'status_kerja' => 'bekerja', 'masa_tunggu_bulan' => 3, 'kesesuaian_bidang' => 'sesuai', 'rentang_gaji' => '5_8jt',
            'jawaban' => [$wajib => 4], 'setuju' => 1]);
    }

    public function test_admin_membuat_dan_mengatur_periode(): void
    {
        $id = $this->periode(['status' => 'draf']);
        $this->assertSame(4, DB::table('tracer_pertanyaan')->where('periode_id', $id)->count());   // formulir bawaan
        $this->actingAs($this->admin)->post('/admin/tracer', ['id' => $id, 'nama' => 'Tracer Uji', 'tahun_lulus_dari' => 2025, 'tahun_lulus_sampai' => 2020,
            'tanggal_buka' => '2026-02-01', 'tanggal_tutup' => '2026-01-01', 'pengingat' => 'tidak', 'status' => 'aktif'])
            ->assertSessionHasErrors(['tahun_lulus_sampai', 'tanggal_tutup']);
    }

    public function test_hanya_bisa_diisi_saat_periode_aktif(): void
    {
        $id = $this->periode(['status' => 'draf']);
        $this->get('/alumni/tracer')->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->component('Publik/Tracer')->where('periode', null));
        $this->isi($id)->assertSessionHasErrors('tracer');

        DB::table('tracer_periode')->where('id', $id)->update(['status' => 'aktif', 'tanggal_buka' => now()->addWeek(), 'tanggal_tutup' => now()->addMonth()]);
        $this->isi($id)->assertSessionHasErrors('tracer');                                     // belum tanggal buka

        DB::table('tracer_periode')->where('id', $id)->update(['tanggal_buka' => now()->subDay()]);
        $this->get('/alumni/tracer')->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->component('Publik/Tracer')->where('periode.id', $id));
        $this->isi($id)->assertRedirect('/alumni/tracer')->assertSessionHas('tracer_ok');
        $this->assertDatabaseHas('alumni', ['nim' => 'IF20001', 'status_tracer' => 'sudah_isi', 'status_kerja' => 'bekerja']);
    }

    public function test_sekali_per_periode_dan_verifikasi_nim(): void
    {
        $id = $this->periode();
        $this->isi($id, ['nim' => 'IF99999'])->assertSessionHasErrors('nim');
        $this->isi($id, ['tahun_lulus' => 2001])->assertSessionHasErrors('nim');
        $this->isi($id)->assertSessionHas('tracer_ok');
        $this->isi($id)->assertSessionHasErrors(['nim' => 'Anda sudah mengisi tracer study untuk periode ini. Terima kasih!']);
        $this->assertSame(1, DB::table('tracer_respons')->count());
    }

    public function test_rekap_dan_ekspor(): void
    {
        $id = $this->periode();
        $this->isi($id);
        $this->actingAs($this->admin)->get("/admin/alumni?tab=tracer&periode={$id}")->assertOk()->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->component('Admin/Alumni/Index')->where('rekap.periode', 'Tracer Uji')->has('statusKerja.bekerja'));
        $csv = $this->actingAs($this->admin)->get("/admin/tracer/{$id}/ekspor")->assertOk()->getContent();
        $this->assertStringContainsString('IF20001', $csv);
        $this->assertStringContainsString('Rp5–8 juta', $csv);

        DB::table('tracer_periode')->where('id', $id)->update(['status' => 'diterbitkan']);
        auth()->logout();
        $this->get('/alumni')->assertInertia(fn (\Inertia\Testing\AssertableInertia $h) => $h
            ->component('Publik/Alumni')->where('tracer.periode', 'Tracer Uji'))->assertDontSee('IF20001');
    }
}
