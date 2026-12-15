<?php

namespace Database\Seeders;

class PkmTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('pkm', array (
            0 => 
            array (
                'id' => 1,
                'dosen_id' => 2,
                'judul' => 'Pelatihan Literasi Digital untuk UMKM',
                'mitra' => 'Dinas Koperasi dan UMKM Contoh',
                'lokasi' => 'Kabupaten Contoh',
                'sumber_dana' => NULL,
                'jumlah_dana' => NULL,
                'tahun' => 2024,
                'peran' => 'ketua',
                'anggota_lain' => NULL,
                'deskripsi' => NULL,
                'tautan' => NULL,
                'bukti_berkas_id' => NULL,
                'status' => 'disetujui',
                'catatan_penolakan' => NULL,
                'diverifikasi_oleh' => 1,
                'diverifikasi_pada' => '2026-12-01 05:36:54.095877+07',
                'dibuat_oleh' => 7,
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-01 05:36:54.095877+07',
            ),
            1 => 
            array (
                'id' => 2,
                'dosen_id' => 9,
                'judul' => 'Re-Engineering dan Pelatihan Website SMA Negeri 1 Balige',
                'mitra' => 'SMA Negeri 1 Balige',
                'lokasi' => 'Balige',
                'sumber_dana' => 'LPPM IT Del',
                'jumlah_dana' => NULL,
                'tahun' => 2024,
                'peran' => 'ketua',
                'anggota_lain' => NULL,
                'deskripsi' => NULL,
                'tautan' => NULL,
                'bukti_berkas_id' => NULL,
                'status' => 'disetujui',
                'catatan_penolakan' => NULL,
                'diverifikasi_oleh' => 2,
                'diverifikasi_pada' => '2026-12-13 12:45:11+07',
                'dibuat_oleh' => 2,
                'created_at' => '2026-12-13 12:03:27.596078+07',
                'updated_at' => '2026-12-13 12:45:12.368024+07',
            ),
            2 => 
            array (
                'id' => 3,
                'dosen_id' => 9,
                'judul' => 'Sosialisasi dan Penyuluhan Pengelolaan Website Desa Pardinggaran',
                'mitra' => 'Pemerintah Desa Pardinggaran',
                'lokasi' => 'Desa Pardinggaran',
                'sumber_dana' => 'IT Del',
                'jumlah_dana' => NULL,
                'tahun' => 2023,
                'peran' => 'ketua',
                'anggota_lain' => NULL,
                'deskripsi' => NULL,
                'tautan' => NULL,
                'bukti_berkas_id' => NULL,
                'status' => 'disetujui',
                'catatan_penolakan' => NULL,
                'diverifikasi_oleh' => 2,
                'diverifikasi_pada' => '2026-12-13 12:45:11+07',
                'dibuat_oleh' => 2,
                'created_at' => '2026-12-13 12:03:27.596078+07',
                'updated_at' => '2026-12-13 12:45:12.368024+07',
            ),
            3 => 
            array (
                'id' => 4,
                'dosen_id' => 9,
                'judul' => 'Development of Swadesain DiTenun x Kaldera Merchandise using Agile Scrum',
                'mitra' => 'DiTenun x Kaldera',
                'lokasi' => NULL,
                'sumber_dana' => 'Matching Fund Kedaireka',
                'jumlah_dana' => NULL,
                'tahun' => 2022,
                'peran' => 'ketua',
                'anggota_lain' => NULL,
                'deskripsi' => NULL,
                'tautan' => NULL,
                'bukti_berkas_id' => NULL,
                'status' => 'disetujui',
                'catatan_penolakan' => NULL,
                'diverifikasi_oleh' => 2,
                'diverifikasi_pada' => '2026-12-13 12:45:11+07',
                'dibuat_oleh' => 2,
                'created_at' => '2026-12-13 12:03:27.596078+07',
                'updated_at' => '2026-12-13 12:45:12.368024+07',
            ),
            4 => 
            array (
                'id' => 5,
                'dosen_id' => 9,
                'judul' => 'Pembinaan Pengguna Aplikasi DiTenun di Kabupaten Humbang Hasundutan',
                'mitra' => 'Pengguna Aplikasi DiTenun',
                'lokasi' => 'Kabupaten Humbang Hasundutan',
                'sumber_dana' => 'DiTenun',
                'jumlah_dana' => NULL,
                'tahun' => 2021,
                'peran' => 'ketua',
                'anggota_lain' => NULL,
                'deskripsi' => NULL,
                'tautan' => NULL,
                'bukti_berkas_id' => NULL,
                'status' => 'disetujui',
                'catatan_penolakan' => NULL,
                'diverifikasi_oleh' => 2,
                'diverifikasi_pada' => '2026-12-13 12:45:11+07',
                'dibuat_oleh' => 2,
                'created_at' => '2026-12-13 12:03:27.596078+07',
                'updated_at' => '2026-12-13 12:45:12.368024+07',
            ),
            5 => 
            array (
                'id' => 6,
                'dosen_id' => 9,
                'judul' => 'Pelatihan TIK bagi Aparatur Pemerintahan Desa Sigumpar Barat',
                'mitra' => 'Pemerintahan Desa Sigumpar Barat',
                'lokasi' => 'Desa Sigumpar Barat',
                'sumber_dana' => 'Hibah Internal IT Del',
                'jumlah_dana' => NULL,
                'tahun' => 2019,
                'peran' => 'ketua',
                'anggota_lain' => NULL,
                'deskripsi' => NULL,
                'tautan' => NULL,
                'bukti_berkas_id' => NULL,
                'status' => 'disetujui',
                'catatan_penolakan' => NULL,
                'diverifikasi_oleh' => 2,
                'diverifikasi_pada' => '2026-12-13 12:45:11+07',
                'dibuat_oleh' => 2,
                'created_at' => '2026-12-13 12:03:27.596078+07',
                'updated_at' => '2026-12-13 12:45:12.368024+07',
            ),
            6 => 
            array (
                'id' => 7,
                'dosen_id' => 9,
                'judul' => 'Pelatihan Pemanfaatan TIK bagi Perangkat Desa se-Kab. Toba Samosir',
                'mitra' => 'Perangkat Desa se-Kab. Toba Samosir',
                'lokasi' => 'Kabupaten Toba Samosir',
                'sumber_dana' => 'Hibah Internal IT Del',
                'jumlah_dana' => NULL,
                'tahun' => 2016,
                'peran' => 'ketua',
                'anggota_lain' => NULL,
                'deskripsi' => NULL,
                'tautan' => NULL,
                'bukti_berkas_id' => NULL,
                'status' => 'disetujui',
                'catatan_penolakan' => NULL,
                'diverifikasi_oleh' => 2,
                'diverifikasi_pada' => '2026-12-13 12:45:11+07',
                'dibuat_oleh' => 2,
                'created_at' => '2026-12-13 12:03:27.596078+07',
                'updated_at' => '2026-12-13 12:45:12.368024+07',
            ),
        ));
        
        
    }
}