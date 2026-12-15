<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Memasukkan seluruh data awal prodi (hasil ekspor database lokal `prodi_informatika`)
 * lewat Seeder, sehingga deployment tidak perlu import file .sql manual:
 *
 *   php artisan migrate --force          (migrasi *_seed_data_awal_prodi memanggil seeder ini)
 *   php artisan db:seed --force          (opsional, aman diulang)
 *
 * - Urutan di TABEL mengikuti foreign key: tabel induk lebih dulu, tabel anak sesudahnya.
 * - Setiap seeder meng-UPSERT per primary key, jadi aman dijalankan berulang (tidak menggandakan data).
 * - Trigger milik aplikasi dinonaktifkan sementara supaya data tidak diubah/digandakan
 *   (log aktivitas, notifikasi, pembuatan alumni otomatis, dsb.); diaktifkan lagi sesudahnya.
 * - Semua dalam satu transaksi: gagal di tengah = tidak ada data setengah jadi.
 * - Sequence IDENTITY di-reset ke MAX(id) agar input baru di server tidak bentrok.
 *
 * Tidak diekspor (data runtime): sesi_login dan log_aktivitas.
 * Seeder lama (ContohDataSeeder, DosenInformatikaSeeder, dst.) tidak lagi dipanggil dari sini.
 */
class DatabaseSeeder extends Seeder
{
    /** Mencegah seeding ganda dalam satu proses (mis. `migrate --seed` + migrasi seed data awal). */
    private static bool $sudahJalan = false;

    /** tabel => seeder, terurut induk -> anak (foreign key). */
    public const TABEL = [
        'kelompok_keahlian' => KelompokKeahlianTableSeeder::class,
        'modul_akreditasi' => ModulAkreditasiTableSeeder::class,
        'peminatan' => PeminatanTableSeeder::class,
        'permissions' => PermissionsTableSeeder::class,
        'roles' => RolesTableSeeder::class,
        'tautan_eksternal' => TautanEksternalTableSeeder::class,
        'users' => UsersTableSeeder::class,
        'batch_unggah' => BatchUnggahTableSeeder::class,
        'berkas' => BerkasTableSeeder::class,
        'dosen' => DosenTableSeeder::class,
        'hki' => HkiTableSeeder::class,
        'impor_mahasiswa_log' => ImporMahasiswaLogTableSeeder::class,
        'karya_mahasiswa' => KaryaMahasiswaTableSeeder::class,
        'kegiatan' => KegiatanTableSeeder::class,
        'kegiatan_riwayat_status' => KegiatanRiwayatStatusTableSeeder::class,
        'kurikulum' => KurikulumTableSeeder::class,
        'lowongan' => LowonganTableSeeder::class,
        'mahasiswa' => MahasiswaTableSeeder::class,
        'mata_kuliah' => MataKuliahTableSeeder::class,
        'metrik_penulis' => MetrikPenulisTableSeeder::class,
        'mitra' => MitraTableSeeder::class,
        'notifikasi' => NotifikasiTableSeeder::class,
        'pengampu' => PengampuTableSeeder::class,
        'pengaturan_situs' => PengaturanSitusTableSeeder::class,
        'pengumuman' => PengumumanTableSeeder::class,
        'pesan_kontak' => PesanKontakTableSeeder::class,
        'pkm' => PkmTableSeeder::class,
        'prestasi' => PrestasiTableSeeder::class,
        'prestasi_mahasiswa' => PrestasiMahasiswaTableSeeder::class,
        'publikasi' => PublikasiTableSeeder::class,
        'riwayat_jabatan_fungsional' => RiwayatJabatanFungsionalTableSeeder::class,
        'riwayat_pendidikan_dosen' => RiwayatPendidikanDosenTableSeeder::class,
        'roadmap_penelitian' => RoadmapPenelitianTableSeeder::class,
        'role_permissions' => RolePermissionsTableSeeder::class,
        'sinkronisasi_eksternal' => SinkronisasiEksternalTableSeeder::class,
        'tracer_periode' => TracerPeriodeTableSeeder::class,
        'tracer_pertanyaan' => TracerPertanyaanTableSeeder::class,
        'vmts_versi' => VmtsVersiTableSeeder::class, // self-FK dipulihkan_dari: diisi NULL dulu, di-UPDATE sesudahnya
        'akreditasi' => AkreditasiTableSeeder::class,
        'album' => AlbumTableSeeder::class,
        'alumni' => AlumniTableSeeder::class,
        'batch_unggah_item' => BatchUnggahItemTableSeeder::class,
        'berita' => BeritaTableSeeder::class,
        'buku' => BukuTableSeeder::class,
        'foto' => FotoTableSeeder::class,
        'impor_mahasiswa_gagal' => ImporMahasiswaGagalTableSeeder::class,
        'karya_mahasiswa_anggota' => KaryaMahasiswaAnggotaTableSeeder::class,
        'kurikulum_mk' => KurikulumMkTableSeeder::class,
        'penelitian' => PenelitianTableSeeder::class,
        'struktur_organisasi' => StrukturOrganisasiTableSeeder::class,
        'tracer_respons' => TracerResponsTableSeeder::class,
        'vmts_misi' => VmtsMisiTableSeeder::class,
        'vmts_sasaran' => VmtsSasaranTableSeeder::class,
        'tracer_jawaban' => TracerJawabanTableSeeder::class,
    ];

    public function run(): void
    {
        if (self::$sudahJalan) {
            $this->command?->info('Data awal prodi sudah dimasukkan pada proses ini; dilewati.');
            return;
        }
        if (DB::getDriverName() !== 'pgsql') {
            throw new \RuntimeException('Seeder data awal prodi hanya untuk PostgreSQL.');
        }

        DB::transaction(function () {
            $dinonaktifkan = $this->nonaktifkanTrigger();
            try {
                $this->call(array_values(self::TABEL));
            } finally {
                foreach ($dinonaktifkan as $tabel) {
                    DB::statement('ALTER TABLE "' . $tabel . '" ENABLE TRIGGER USER');
                }
            }
            $this->resetSequence();
        });

        $this->call(BerkasFisikSeeder::class);

        self::$sudahJalan = true;
    }

    /**
     * Nonaktifkan trigger buatan aplikasi (bukan trigger FK) pada tabel yang di-seed.
     * Butuh kepemilikan tabel (pemilik = user yang menjalankan migrate, jadi terpenuhi).
     *
     * @return list<string> tabel yang triggernya dinonaktifkan
     */
    private function nonaktifkanTrigger(): array
    {
        $hasil = [];
        foreach (array_keys(self::TABEL) as $tabel) {
            $pemilik = DB::selectOne(
                "select pg_has_role(current_user, relowner, 'USAGE') as ok from pg_class where oid = ?::regclass",
                ['public.' . $tabel]
            );
            if ($pemilik && $pemilik->ok) {
                DB::statement('ALTER TABLE "' . $tabel . '" DISABLE TRIGGER USER');
                $hasil[] = $tabel;
            } else {
                $this->command?->warn("Tidak bisa menonaktifkan trigger pada {$tabel} (bukan pemilik tabel).");
            }
        }

        return $hasil;
    }

    /** Samakan semua sequence IDENTITY dengan MAX(id) agar insert berikutnya tidak bentrok. */
    private function resetSequence(): void
    {
        $kolom = DB::select(
            "select table_name, column_name from information_schema.columns
             where table_schema = 'public' and is_identity = 'YES'"
        );
        foreach ($kolom as $k) {
            $t = '"' . $k->table_name . '"';
            $c = '"' . $k->column_name . '"';
            DB::statement(
                "select setval(pg_get_serial_sequence('public.{$k->table_name}', '{$k->column_name}'),
                               coalesce(max({$c}), 1), max({$c}) is not null) from {$t}"
            );
        }
    }
}
