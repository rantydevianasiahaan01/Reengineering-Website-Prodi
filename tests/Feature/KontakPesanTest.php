<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Halaman;
use Tests\TestCase;

/** REQ-FU-144..152 · Formulir Kontak publik (validasi, anti-spam, status baru, konfirmasi) & kotak masuk admin. */
class KontakPesanTest extends TestCase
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

    private function jawabanTantangan(): int
    {
        $this->get('/kontak')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Publik/Kontak')
            ->where('verifikasiSoal', fn ($s): bool => is_string($s) && str_starts_with($s, 'berapa '))
        );

        return (int) session('kontak_verifikasi_jawaban');
    }

    public function test_pengunjung_dapat_mengirim_pesan_dan_tersimpan_dengan_status_baru_serta_konfirmasi(): void
    {
        $jawaban = $this->jawabanTantangan();

        $res = $this->post('/kontak', [
            'nama' => 'Budi Santoso',
            'email' => 'Budi.Santoso@Example.com',
            'subjek' => 'Pertanyaan Kurikulum 2024',
            'pesan' => 'Halo admin prodi, saya ingin menanyakan jadwal pendaftaran mahasiswa baru.',
            'verifikasi' => (string) $jawaban,
            'website' => '',
        ]);

        $res->assertSessionHasNoErrors()
            ->assertRedirect('/kontak')
            ->assertSessionHas('kontak_ok', [
                'nama' => 'Budi Santoso',
                'email' => 'budi.santoso@example.com',
                'subjek' => 'Pertanyaan Kurikulum 2024',
            ]);

        $this->assertDatabaseHas('pesan_kontak', [
            'nama' => 'Budi Santoso',
            'email' => 'budi.santoso@example.com',
            'subjek' => 'Pertanyaan Kurikulum 2024',
            'status' => 'baru',
        ]);
    }

    public function test_validasi_kelengkapan_dan_format_email_pesan_kontak(): void
    {
        $jawaban = $this->jawabanTantangan();

        $this->post('/kontak', [
            'nama' => '   ',
            'email' => 'bukan-email',
            'subjek' => '',
            'pesan' => 'terlalu pendek',
            'verifikasi' => (string) $jawaban,
        ])->assertSessionHasErrors(['nama', 'email', 'subjek', 'pesan']);

        $this->assertSame(0, DB::table('pesan_kontak')->count());
    }

    public function test_perlindungan_antispam_menolak_jawaban_salah_dan_honeypot(): void
    {
        $jawaban = $this->jawabanTantangan();

        // Jawaban aritmetika salah
        $this->post('/kontak', [
            'nama' => 'Pengirim Uji',
            'email' => 'uji@example.com',
            'subjek' => 'Uji Anti Spam',
            'pesan' => 'Pesan uji coba minimal dua puluh karakter untuk validasi.',
            'verifikasi' => (string) ($jawaban + 1),
        ])->assertSessionHasErrors('verifikasi');

        // Honeypot terisi oleh bot
        $jawabanBaru = (int) session('kontak_verifikasi_jawaban');
        $this->post('/kontak', [
            'nama' => 'Bot Spam',
            'email' => 'bot@example.com',
            'subjek' => 'Spam Otomatis',
            'pesan' => 'Pesan spam otomatis yang seharusnya ditolak oleh honeypot.',
            'verifikasi' => (string) $jawabanBaru,
            'website' => 'https://spam.example.com',
        ])->assertSessionHasErrors('verifikasi');

        $this->assertSame(0, DB::table('pesan_kontak')->count());
    }

    public function test_pembatasan_frekuensi_pengiriman_menolak_permintaan_keempat(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $jawaban = $this->jawabanTantangan();
            $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
                ->post('/kontak', [
                    'nama' => "Pengirim {$i}",
                    'email' => "pengirim{$i}@example.com",
                    'subjek' => "Subjek {$i}",
                    'pesan' => "Isi pesan valid ke-{$i} dengan panjang lebih dari 20 karakter.",
                    'verifikasi' => (string) $jawaban,
                ])->assertRedirect('/kontak');
        }

        $jawaban = $this->jawabanTantangan();
        $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
            ->post('/kontak', [
                'nama' => 'Pengirim 4',
                'email' => 'pengirim4@example.com',
                'subjek' => 'Subjek 4',
                'pesan' => 'Isi pesan ke-4 yang melebihi batas rate limit 3 kali per jam.',
                'verifikasi' => (string) $jawaban,
            ])->assertStatus(429);

        $this->assertSame(3, DB::table('pesan_kontak')->count());
    }

    public function test_admin_dan_super_admin_dapat_melihat_mencari_ubah_status_dan_menghapus_pesan(): void
    {
        $admin = $this->akun('admin');
        $superAdmin = $this->akun('super_admin');

        $id1 = (int) DB::table('pesan_kontak')->insertGetId([
            'nama' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'subjek' => 'Informasi Beasiswa',
            'pesan' => 'Mohon informasi mengenai peluang beasiswa S1 Informatika.',
            'status' => 'baru',
            'created_at' => now()->subHours(2),
            'updated_at' => now()->subHours(2),
        ]);
        $id2 = (int) DB::table('pesan_kontak')->insertGetId([
            'nama' => 'Siti Rahma',
            'email' => 'siti@campus.ac.id',
            'subjek' => 'Kerja Sama Industri',
            'pesan' => 'Kami ingin mengajukan kerja sama magang mahasiswa.',
            'status' => 'baru',
            'created_at' => now()->subHour(),
            'updated_at' => now()->subHour(),
        ]);

        // REQ-FU-149: daftar pesan & KPI untuk Admin Prodi dan Super Admin
        $this->actingAs($admin)->get('/admin/pesan')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->component('Admin/Pesan/Index')
            ->has('pesan', 2)
            ->where('kpi.total', 2)
            ->where('kpi.baru', 2)
            ->where('paginasi.total', 2)
        );
        $this->actingAs($superAdmin)->get('/admin/pesan')->assertOk();

        // REQ-FU-151: pencarian berdasarkan pengirim (nama/email) & subjek (case-insensitive)
        $this->actingAs($admin)->get('/admin/pesan?q=wijaya')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('paginasi.total', 1)
            ->where('pesan.0.id', $id1)
        );
        $this->actingAs($admin)->get('/admin/pesan?q=kerja%20sama')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('paginasi.total', 1)
            ->where('pesan.0.id', $id2)
        );

        // REQ-FU-150: buka rincian pesan dan tandai sebagai Dibaca lalu Selesai
        $this->actingAs($admin)->get("/admin/pesan?lihat={$id1}")->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('detail.id', $id1)
            ->where('detail.status', 'baru')
        );

        $this->actingAs($admin)->post("/admin/pesan/{$id1}/status", ['status' => 'dibaca'])
            ->assertSessionHasNoErrors()
            ->assertRedirect("/admin/pesan?lihat={$id1}");
        $this->assertDatabaseHas('pesan_kontak', [
            'id' => $id1,
            'status' => 'dibaca',
            'ditangani_oleh' => $admin->id,
        ]);
        $this->assertNotNull(DB::table('pesan_kontak')->where('id', $id1)->value('dibaca_pada'));

        $this->actingAs($superAdmin)->post("/admin/pesan/{$id1}/status", ['status' => 'selesai'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pesan_kontak', [
            'id' => $id1,
            'status' => 'selesai',
            'ditangani_oleh' => $superAdmin->id,
        ]);
        $this->assertDatabaseHas('log_aktivitas', [
            'modul' => 'pesan_kontak',
            'entitas_id' => $id1,
            'aksi' => 'ubah',
        ]);

        // Status tidak valid ditolak
        $this->actingAs($admin)->post("/admin/pesan/{$id1}/status", ['status' => 'baru'])
            ->assertSessionHasErrors('status');

        // Filter status
        $this->actingAs($admin)->get('/admin/pesan?status=selesai')->assertOk()->assertInertia(fn (Halaman $h) => $h
            ->where('paginasi.total', 1)
            ->where('pesan.0.id', $id1)
        );

        // REQ-FU-152: hapus pesan
        $this->actingAs($admin)->delete("/admin/pesan/{$id2}")
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/pesan');
        $this->assertDatabaseMissing('pesan_kontak', ['id' => $id2]);
        $this->assertDatabaseHas('log_aktivitas', [
            'modul' => 'pesan_kontak',
            'entitas_id' => $id2,
            'aksi' => 'hapus',
        ]);
        $this->actingAs($admin)->delete('/admin/pesan/999999')->assertNotFound();
    }

    public function test_hak_akses_kotak_masuk_hanya_admin_prodi_dan_super_admin(): void
    {
        $id = (int) DB::table('pesan_kontak')->insertGetId([
            'nama' => 'Tamu',
            'email' => 'tamu@example.com',
            'subjek' => 'Uji Akses',
            'pesan' => 'Pesan untuk menguji pembatasan hak akses peran lain.',
            'status' => 'baru',
        ]);

        // Tamu diarahkan ke login
        $this->get('/admin/pesan')->assertRedirect('/login?next=%2Fadmin%2Fpesan');

        foreach (['editor', 'dosen', 'reviewer'] as $peran) {
            $user = $this->akun($peran);
            $this->actingAs($user)->get('/admin/pesan')->assertForbidden();
            $this->actingAs($user)->post("/admin/pesan/{$id}/status", ['status' => 'dibaca'])->assertForbidden();
            $this->actingAs($user)->delete("/admin/pesan/{$id}")->assertForbidden();
        }
    }
}
