<?php

namespace Database\Seeders;

class BeritaTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('berita', array (
            0 => 
            array (
                'id' => 1,
                'judul' => 'Pengabdian Kepada Masyarakat di SMK Negeri 1 Sigumpar',
                'slug' => 'pengabdian-kepada-masyarakat-di-smk-negeri-1-sigumpar',
                'kategori' => 'kerja_sama',
                'ringkasan' => 'HIMASTI Melakukan Kegiatan PKM di SMK Negeri 1 Sigumpar',
            'isi' => 'Pada 7 Oktober 2026, dosen, staf, dan mahasiswa Informatika Institut Teknologi Del melaksanakan Program Kemitraan Masyarakat (PkM) di SMK Negeri 1 Sigumpar melalui pelatihan dan diseminasi Sistem Informasi Sekolah (SIS) berbasis web.

Dalam kegiatan ini, tim memperkenalkan berbagai fitur aplikasi serta mendampingi guru dan staf sekolah dalam menggunakan sistem yang dirancang untuk mendukung pengelolaan akademik dan administrasi secara digital dan terintegrasi.

Melalui kegiatan ini, mahasiswa turut menerapkan ilmu yang diperoleh di perkuliahan untuk menjawab kebutuhan nyata masyarakat. Semoga kolaboangkah nyata menuju pendidikan yang lebih inovatif dan adaptif terhadap perkembangan teknologi! ✨',
            'gambar_berkas_id' => 29,
            'status' => 'terbit',
            'diterbitkan_pada' => '2026-12-15 11:41:46.109811+07',
            'penulis_id' => 2,
            'created_at' => '2026-12-15 11:41:46.109811+07',
            'updated_at' => '2026-12-15 11:41:46.109811+07',
        ),
    ));
        
        
    }
}