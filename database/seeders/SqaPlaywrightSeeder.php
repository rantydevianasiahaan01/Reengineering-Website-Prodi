<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Seeder khusus pengujian Playwright E2E pada database uji lokal (prodi_informatika_test).
 * Idempoten dan tidak boleh dijalankan di production.
 */
class SqaPlaywrightSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('SqaPlaywrightSeeder tidak dijalankan di production.');

            return;
        }

        $password = 'Prodi#2026';
        $roleSuper = Role::where('kode', 'super_admin')->value('id');
        $roleAdmin = Role::where('kode', 'admin')->value('id');
        $roleDosen = Role::where('kode', 'dosen')->value('id');

        $admin = $this->upsertUser('Admin Prodi Uji', 'adminprodi@prodi.test', $roleAdmin, true, $password);
        $this->upsertUser('Super Admin Uji', 'superadmin@prodi.test', $roleSuper, true, $password);
        $userDosen01 = $this->upsertUser('Dosen Uji 01', 'dosen01@uji.test', $roleDosen, true, $password);
        $userDosen02 = $this->upsertUser('Dosen Uji 02', 'dosen02@uji.test', $roleDosen, true, $password);
        $this->upsertUser('Akun Nonaktif Uji', 'nonaktif@uji.test', $roleAdmin, false, $password);

        $kkRpl = DB::table('kelompok_keahlian')->where('kode', 'RPL')->value('id');
        $kkKcd = DB::table('kelompok_keahlian')->where('kode', 'KCD')->value('id');
        $kkJks = DB::table('kelompok_keahlian')->where('kode', 'JKS')->value('id');

        $dosen01Id = $this->upsertDosen([
            'nidn' => '0101000001',
            'user_id' => $userDosen01->id,
            'nama' => 'Dosen Uji 01',
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'S.Kom., M.T.',
            'jenis_kelamin' => 'L',
            'status_kepegawaian' => 'tetap',
            'email' => 'dosen01@uji.test',
            'no_telepon' => '081234567890',
            'kelompok_keahlian_id' => $kkRpl,
            'bidang_keahlian' => 'Rekayasa Perangkat Lunak',
            'biografi' => 'Dosen pengajar Rekayasa Perangkat Lunak dan Pengujian Sistem.',
            'sinta_id' => '6891719',
            'scopus_id' => '57200000001',
            'url_sinta' => 'https://sinta.kemdiktisaintek.go.id/authors/profile/6891719',
            'url_scopus' => 'https://www.scopus.com/authid/detail.uri?authorId=57200000001',
            'google_scholar' => 'https://scholar.google.com/citations?user=uji01',
            'orcid' => '0000-0001-2345-6789',
            'aktif' => true,
            'tampil_publik' => true,
            'tampil_email' => true,
            'dibuat_oleh' => $admin->id,
        ]);

        $dosen02Id = $this->upsertDosen([
            'nidn' => '0101000002',
            'user_id' => $userDosen02->id,
            'nama' => 'Dosen Uji 02',
            'gelar_depan' => null,
            'gelar_belakang' => 'M.T.',
            'jenis_kelamin' => 'P',
            'status_kepegawaian' => 'tetap',
            'email' => 'dosen02@uji.test',
            'no_telepon' => '081234567891',
            'kelompok_keahlian_id' => $kkKcd,
            'bidang_keahlian' => 'Kecerdasan Buatan & Sains Data',
            'biografi' => 'Dosen riset kecerdasan buatan terapan.',
            'aktif' => true,
            'tampil_publik' => false,
            'tampil_email' => false,
            'dibuat_oleh' => $admin->id,
        ]);

        $this->upsertDosen([
            'nidn' => '0101000003',
            'user_id' => null,
            'nama' => 'Dosen OIDC Uji',
            'gelar_depan' => null,
            'gelar_belakang' => 'M.Kom.',
            'jenis_kelamin' => 'L',
            'status_kepegawaian' => 'tetap',
            'email' => 'dosen.oidc@del.ac.id',
            'kelompok_keahlian_id' => $kkJks,
            'bidang_keahlian' => 'Keamanan Jaringan',
            'aktif' => true,
            'tampil_publik' => true,
            'tampil_email' => false,
            'dibuat_oleh' => $admin->id,
        ]);

        $this->upsertJafung($dosen01Id, 'Lektor', '2023-01-01');
        $this->upsertJafung($dosen02Id, 'Lektor Kepala', '2022-01-01');

        DB::table('riwayat_pendidikan_dosen')->updateOrInsert(
            ['dosen_id' => $dosen01Id, 'jenjang' => 'S3', 'program_studi' => 'Ilmu Komputer', 'institusi' => 'ITB'],
            ['negara' => 'Indonesia', 'tahun_masuk' => 2018, 'tahun_lulus' => 2022]
        );
        DB::table('riwayat_pendidikan_dosen')->updateOrInsert(
            ['dosen_id' => $dosen02Id, 'jenjang' => 'S2', 'program_studi' => 'Informatika', 'institusi' => 'ITB'],
            ['negara' => 'Indonesia', 'tahun_masuk' => 2015, 'tahun_lulus' => 2017]
        );

        // Mahasiswa & Alumni
        $pemRpl = DB::table('peminatan')->where('kode', 'RPL')->value('id');
        $this->upsertMahasiswa([
            'nim' => '11S23001',
            'nama' => 'Budi Santoso',
            'email' => '11s23001@students.del.ac.id',
            'angkatan' => 2023,
            'status' => 'aktif',
            'ipk' => 3.72,
            'dosen_wali_id' => $dosen01Id,
            'peminatan_id' => $pemRpl,
            'sumber_data' => 'manual',
        ]);
        $this->upsertMahasiswa([
            'nim' => '11S24001',
            'nama' => 'Siti Aminah',
            'email' => '11s24001@students.del.ac.id',
            'angkatan' => 2024,
            'status' => 'aktif',
            'ipk' => 3.65,
            'dosen_wali_id' => $dosen02Id,
            'peminatan_id' => $pemRpl,
            'sumber_data' => 'manual',
        ]);
        $this->upsertMahasiswa([
            'nim' => '11S22001',
            'nama' => 'Rizky Pratama',
            'email' => '11s22001@students.del.ac.id',
            'angkatan' => 2022,
            'status' => 'aktif',
            'ipk' => 3.55,
            'dosen_wali_id' => $dosen01Id,
            'peminatan_id' => $pemRpl,
            'sumber_data' => 'manual',
        ]);
        $this->upsertMahasiswa([
            'nim' => '11S21002',
            'nama' => 'Lama SIAKAD',
            'email' => null,
            'angkatan' => 2021,
            'status' => 'aktif',
            'ipk' => 3.40,
            'dosen_wali_id' => $dosen01Id,
            'peminatan_id' => $pemRpl,
            'sumber_data' => 'siakad',
        ]);
        $mhsLulusId = $this->upsertMahasiswa([
            'nim' => '11S21001',
            'nama' => 'Alumni Uji 01',
            'email' => '11s21001@students.del.ac.id',
            'angkatan' => 2021,
            'status' => 'lulus',
            'ipk' => 3.50,
            'dosen_wali_id' => $dosen01Id,
            'peminatan_id' => $pemRpl,
            'sumber_data' => 'manual',
        ]);
        DB::table('alumni')->where('mahasiswa_id', $mhsLulusId)->update([
            'tahun_lulus' => 2026,
            'email_pribadi' => 'alumni01@uji.test',
            'instansi' => 'PT Teknologi Del',
            'jenis_instansi' => 'swasta_nasional',
            'jabatan' => 'Software Engineer',
            'ipk_akhir' => 3.50,
        ]);

        // Profil VMTS & Akreditasi
        if (!DB::table('vmts_versi')->where('is_aktif', true)->exists()) {
            $vId = DB::table('vmts_versi')->insertGetId([
                'nomor_versi' => 1,
                'is_aktif' => true,
                'visi' => 'Menjadi program studi informatika unggul di kawasan Danau Toba.',
                'sk_visi_nomor' => 'SK-VMTS-001/2026',
                'tujuan' => "Menghasilkan lulusan kompeten.\nMengembangkan riset berdampak.",
                'sejarah' => 'Program Studi S1 Informatika berdiri tahun 2014 di Institut Teknologi Del.',
                'sambutan_kaprodi' => 'Selamat datang di Program Studi S1 Informatika IT Del.',
                'dibuat_oleh' => $admin->id,
                'catatan_perubahan' => 'Versi awal SQA',
            ]);
            DB::table('vmts_misi')->insert([
                ['versi_id' => $vId, 'urutan' => 1, 'teks' => 'Menyelenggarakan pendidikan informatika bermutu.'],
                ['versi_id' => $vId, 'urutan' => 2, 'teks' => 'Melaksanakan penelitian dan pengabdian kepada masyarakat.'],
            ]);
            DB::table('vmts_sasaran')->insert([
                ['versi_id' => $vId, 'urutan' => 1, 'sasaran' => 'Lulusan tepat waktu', 'indikator' => 'Masa studi <= 4 tahun', 'target' => '85%'],
            ]);
        }

        if (!DB::table('akreditasi')->where('aktif', true)->exists()) {
            DB::table('akreditasi')->insert([
                'peringkat' => 'unggul',
                'lembaga' => 'LAM INFOKOM',
                'nomor_sk' => 'SK-AKRED-SQA-2026',
                'berlaku_mulai' => '2022-12-31',
                'berlaku_sampai' => '2027-12-31',
                'aktif' => true,
                'pengingat_aktif' => true,
            ]);
        }

        // Dokumen Mutu (1 publik, 1 internal)
        $pdfSample = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n3 0 obj<</Type/Page/MediaBox[0 0 200 200]/Parent 2 0 R>>endobj\nxref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000052 00000 n \n0000000101 00000 n \ntrailer<</Size 4/Root 1 0 R>>\nstartxref\n171\n%%EOF";

        Storage::disk('public')->put('publik/dokumen-mutu/spmi-publik-sqa.pdf', $pdfSample);
        $berkasPubId = $this->upsertBerkas('SPMI-Publik-SQA.pdf', 'spmi-publik-sqa.pdf', 'publik/dokumen-mutu/spmi-publik-sqa.pdf', 'dokumen', 'application/pdf', 'pdf', $pdfSample, $admin->id);

        Storage::disk('local')->put('dokumen-mutu/spmi-internal-sqa.pdf', $pdfSample);
        $berkasIntId = $this->upsertBerkas('SPMI-Internal-SQA.pdf', 'spmi-internal-sqa.pdf', 'dokumen-mutu/spmi-internal-sqa.pdf', 'dokumen', 'application/pdf', 'pdf', $pdfSample, $admin->id);

        DB::table('dokumen_mutu')->updateOrInsert(
            ['nomor_dokumen' => 'SPMI-IF/SOP/SQA-PUB'],
            [
                'judul' => 'SOP Mutu Akademik Publik SQA',
                'kategori' => 'sop',
                'versi' => '1.0',
                'tanggal_berlaku' => '2026-01-15',
                'berkas_id' => $berkasPubId,
                'is_publik' => true,
                'status' => 'terbit',
                'diunggah_oleh' => $admin->id,
            ]
        );
        DB::table('dokumen_mutu')->updateOrInsert(
            ['nomor_dokumen' => 'SPMI-IF/MAN/SQA-INT'],
            [
                'judul' => 'Manual Audit Internal Rahasia SQA',
                'kategori' => 'manual',
                'versi' => '1.0',
                'tanggal_berlaku' => '2026-01-15',
                'berkas_id' => $berkasIntId,
                'is_publik' => false,
                'status' => 'terbit',
                'diunggah_oleh' => $admin->id,
            ]
        );

        // Berita & Pengumuman
        DB::table('berita')->updateOrInsert(
            ['slug' => 'berita-sqa-unggulan-2026'],
            [
                'judul' => 'Mahasiswa Informatika IT Del Raih Prestasi Nasional',
                'kategori' => 'prestasi',
                'ringkasan' => 'Tim Informatika memenangkan kompetisi rekayasa perangkat lunak tingkat nasional.',
                'isi' => 'Prestasi membanggakan diraih oleh mahasiswa S1 Informatika IT Del.',
                'status' => 'terbit',
                'diterbitkan_pada' => now(),
                'penulis_id' => $admin->id,
            ]
        );
        DB::table('pengumuman')->updateOrInsert(
            ['slug' => 'pengumuman-sqa-kalender-2026'],
            [
                'judul' => 'Jadwal Pengisian KRS Semester Genap 2026',
                'isi' => 'Pengisian KRS dilaksanakan sesuai jadwal akademik program studi.',
                'penting' => true,
                'status' => 'terbit',
                'diterbitkan_pada' => now(),
                'penulis_id' => $admin->id,
            ]
        );

        // Riset: 1 disetujui (dengan abstrak & jumlah_dana), 1 menunggu (untuk verifikasi ekspor)
        if (!DB::table('penelitian')->where('judul', 'Riset Kecerdasan Buatan Terapan SQA')->exists()) {
            DB::table('penelitian')->insert([
                'dosen_id' => $dosen01Id,
                'judul' => 'Riset Kecerdasan Buatan Terapan SQA',
                'skema' => 'hibah_nasional',
                'sumber_dana' => 'Kemdiktisaintek',
                'jumlah_dana' => 150000000,
                'tahun' => 2026,
                'peran' => 'ketua',
                'abstrak' => 'Abstrak penelitian SQA tentang otomasi pengujian perangkat lunak berbasis AI.',
                'status' => 'disetujui',
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_pada' => now(),
                'dibuat_oleh' => $userDosen01->id,
            ]);
        }
        if (!DB::table('penelitian')->where('judul', 'Riset Menunggu Verifikasi SQA')->exists()) {
            DB::table('penelitian')->insert([
                'dosen_id' => $dosen01Id,
                'judul' => 'Riset Menunggu Verifikasi SQA',
                'skema' => 'internal',
                'jumlah_dana' => 25000000,
                'tahun' => 2026,
                'peran' => 'ketua',
                'abstrak' => 'Abstrak riset yang belum diverifikasi tidak boleh diekspor.',
                'status' => 'menunggu',
                'dibuat_oleh' => $userDosen01->id,
            ]);
        }
        if (!DB::table('publikasi')->where('judul', 'Publikasi Terverifikasi SQA 2026')->exists()) {
            DB::table('publikasi')->insert([
                'dosen_id' => $dosen01Id,
                'judul' => 'Publikasi Terverifikasi SQA 2026',
                'jenis' => 'jurnal',
                'nama_media' => 'Jurnal Rekayasa Perangkat Lunak',
                'tahun' => 2026,
                'indeksasi' => 'scopus',
                'kuartil' => 'Q2',
                'jumlah_sitasi' => 12,
                'sumber' => 'manual',
                'status' => 'disetujui',
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_pada' => now(),
                'dibuat_oleh' => $userDosen01->id,
            ]);
        }
        if (!DB::table('pkm')->where('judul', 'PkM Literasi Digital SQA')->exists()) {
            DB::table('pkm')->insert([
                'dosen_id' => $dosen01Id,
                'judul' => 'PkM Literasi Digital SQA',
                'mitra' => 'SMAN 1 Laguboti',
                'lokasi' => 'Toba',
                'jumlah_dana' => 25000000,
                'tahun' => 2026,
                'peran' => 'ketua',
                'status' => 'disetujui',
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_pada' => now(),
                'dibuat_oleh' => $userDosen01->id,
            ]);
        }
        DB::table('hki')->updateOrInsert(
            ['dosen_id' => $dosen01Id, 'jenis' => 'hak_cipta', 'nomor_pendaftaran' => 'EC-SQA-BASE-01'],
            [
                'judul' => 'Modul Pengujian Otomatis SQA',
                'tahun' => 2026,
                'tahap' => 'terdaftar',
                'status' => 'disetujui',
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_pada' => now(),
                'dibuat_oleh' => $userDosen01->id,
            ]
        );

        // Kegiatan & Galeri Foto
        $kegId = DB::table('kegiatan')->where('slug', 'workshop-pengujian-terbuka-sqa')->value('id');
        if (!$kegId) {
            $kegId = DB::table('kegiatan')->insertGetId([
                'judul' => 'Workshop Pengujian Terbuka SQA',
                'slug' => 'workshop-pengujian-terbuka-sqa',
                'kategori' => 'workshop',
                'mulai' => now()->addDays(14)->setTime(9, 0),
                'selesai' => now()->addDays(14)->setTime(12, 0),
                'mode' => 'luring',
                'lokasi_tautan' => 'Auditorium IT Del',
                'pembicara' => 'Dr. Dosen Uji 01',
                'kuota' => 50,
                'deskripsi' => 'Workshop pengujian perangkat lunak modern.',
                'tampil_beranda' => true,
                'buka_pendaftaran' => true,
                'batas_pendaftaran' => now()->addDays(13),
                'e_sertifikat' => true,
                'status' => 'terbit',
                'dibuat_oleh' => $admin->id,
                'diterbitkan_oleh' => $admin->id,
                'diterbitkan_pada' => now(),
            ]);
        }

        $png1x1 = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        Storage::disk('public')->put('galeri/sqa-kegiatan-foto.png', $png1x1);
        $fotoBerkasId = $this->upsertBerkas('sqa-kegiatan-foto.png', 'sqa-kegiatan-foto.png', 'galeri/sqa-kegiatan-foto.png', 'foto', 'image/png', 'png', $png1x1, $admin->id);

        $albumId = DB::table('album')->where('nama', 'Album Dokumentasi SQA 2026')->value('id');
        if (!$albumId) {
            $albumId = DB::table('album')->insertGetId([
                'nama' => 'Album Dokumentasi SQA 2026',
                'kegiatan_id' => $kegId,
                'alt_text_umum' => 'Dokumentasi Workshop SQA di Auditorium IT Del',
                'kredit' => 'Tim Dokumentasi Prodi',
                'status' => 'terbit',
                'diunggah_oleh' => $admin->id,
            ]);
            DB::table('foto')->insert([
                'album_id' => $albumId,
                'berkas_id' => $fotoBerkasId,
                'alt_text' => 'Foto suasana Workshop Pengujian Terbuka SQA di Auditorium IT Del',
                'keterangan' => 'Peserta mengikuti sesi praktik Playwright E2E',
                'urutan' => 1,
            ]);
        }

        // Tracer Periode Aktif
        $periodeId = DB::table('tracer_periode')->where('nama', 'Tracer Study SQA 2026')->value('id');
        if (!$periodeId) {
            $periodeId = DB::table('tracer_periode')->insertGetId([
                'nama' => 'Tracer Study SQA 2026',
                'tahun_lulus_dari' => 2020,
                'tahun_lulus_sampai' => 2026,
                'tanggal_buka' => now()->subDay()->toDateString(),
                'tanggal_tutup' => now()->addMonth()->toDateString(),
                'status' => 'aktif',
                'dibuat_oleh' => $admin->id,
            ]);
            foreach ([
                [1, 'Seberapa besar kompetensi prodi membantu pekerjaan Anda?', 'skala', null, true],
                [2, 'Kesesuaian pekerjaan saat ini dengan bidang Informatika', 'pilihan', ['Sangat sesuai', 'Sesuai', 'Kurang sesuai', 'Tidak sesuai'], true],
                [3, 'Posisi / jabatan saat ini dan nama instansi', 'teks', null, false],
                [4, 'Saran perbaikan kurikulum dan layanan prodi', 'teks', null, false],
            ] as [$urutan, $teks, $tipe, $opsi, $wajib]) {
                DB::table('tracer_pertanyaan')->updateOrInsert(
                    ['periode_id' => $periodeId, 'urutan' => $urutan],
                    [
                        'teks' => $teks,
                        'tipe' => $tipe,
                        'opsi' => $opsi ? json_encode($opsi) : null,
                        'wajib' => $wajib,
                    ]
                );
            }
        }

        $this->command?->info('SqaPlaywrightSeeder selesai.');
    }

    private function upsertUser(string $nama, string $email, int $roleId, bool $aktif, string $password): User
    {
        $u = User::whereRaw('lower(email) = ?', [strtolower($email)])
            ->where('auth_provider', 'local')
            ->first();
        if ($u) {
            $u->forceFill([
                'nama' => $nama,
                'role_id' => $roleId,
                'aktif' => $aktif,
            ])->save();

            return $u;
        }

        return User::forceCreate([
            'nama' => $nama,
            'email' => $email,
            'password_hash' => $password,
            'role_id' => $roleId,
            'aktif' => $aktif,
            'auth_provider' => 'local',
        ]);
    }

    private function upsertDosen(array $data): int
    {
        $existing = DB::table('dosen')->where('nidn', $data['nidn'])->first();
        if ($existing) {
            DB::table('dosen')->where('id', $existing->id)->update($data);

            return (int) $existing->id;
        }

        return (int) DB::table('dosen')->insertGetId($data);
    }

    private function upsertJafung(int $dosenId, string $jabatan, string $tmt): void
    {
        DB::table('riwayat_jabatan_fungsional')->updateOrInsert(
            ['dosen_id' => $dosenId, 'jabatan' => $jabatan],
            ['tmt' => $tmt]
        );
    }

    private function upsertMahasiswa(array $data): int
    {
        $existing = DB::table('mahasiswa')->where('nim', $data['nim'])->first();
        if ($existing) {
            DB::table('mahasiswa')->where('id', $existing->id)->update($data);

            return (int) $existing->id;
        }

        return (int) DB::table('mahasiswa')->insertGetId($data);
    }

    private function upsertBerkas(
        string $namaAsli,
        string $namaTersimpan,
        string $path,
        string $jenis,
        string $mime,
        string $ekstensi,
        string $isi,
        int $userId
    ): int {
        $existing = DB::table('berkas')->where('path_penyimpanan', $path)->first();
        if ($existing) {
            return (int) $existing->id;
        }

        return (int) DB::table('berkas')->insertGetId([
            'nama_asli' => $namaAsli,
            'nama_tersimpan' => $namaTersimpan,
            'path_penyimpanan' => $path,
            'jenis' => $jenis,
            'mime_type' => $mime,
            'ekstensi' => $ekstensi,
            'ukuran_byte' => strlen($isi),
            'checksum_sha256' => hash('sha256', $isi),
            'diunggah_oleh' => $userId,
        ]);
    }
}
