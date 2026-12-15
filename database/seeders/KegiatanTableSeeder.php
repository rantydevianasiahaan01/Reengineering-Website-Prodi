<?php

namespace Database\Seeders;

class KegiatanTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('kegiatan', array (
            0 => 
            array (
                'id' => 1,
                'judul' => 'Webinar AI',
                'slug' => 'webinar-ai',
                'kategori' => 'seminar',
                'mulai' => '2026-12-07 15:29:00+07',
                'selesai' => '2026-12-10 15:29:00+07',
                'mode' => NULL,
                'lokasi_tautan' => NULL,
                'penyelenggara' => NULL,
                'penanggung_jawab_id' => NULL,
                'pembicara' => NULL,
                'mitra' => NULL,
                'sasaran' => '{mahasiswa,dosen}',
                'kuota' => 121,
                'jumlah_hadir' => 100,
                'poster_berkas_id' => NULL,
                'laporan_berkas_id' => NULL,
                'tautan_rekaman' => NULL,
                'deskripsi' => 'Webinar Keahlian',
                'tampil_beranda' => true,
                'buka_pendaftaran' => true,
                'batas_pendaftaran' => '2026-12-04 15:31:00+07',
                'e_sertifikat' => true,
                'status' => 'terbit',
                'catatan_review' => NULL,
                'dibuat_oleh' => 1,
                'diterbitkan_oleh' => 1,
                'diterbitkan_pada' => '2026-12-03 08:31:02.843717+07',
                'created_at' => '2026-12-03 08:29:47.705597+07',
                'updated_at' => '2026-12-03 08:34:51.965621+07',
            ),
            1 => 
            array (
                'id' => 2,
                'judul' => 'Workshop Fullstack Web: Laravel, Inertia, dan React',
                'slug' => 'workshop-fullstack-web-laravel-inertia-dan-react',
                'kategori' => 'workshop',
                'mulai' => '2026-12-08 14:00:00+07',
                'selesai' => '2026-12-08 22:00:00+07',
                'mode' => 'daring',
                'lokasi_tautan' => 'Labolatorium Komputer, Kampus IT Del',
                'penyelenggara' => 'Program Studi Informatika IT DEL',
                'penanggung_jawab_id' => 1,
                'pembicara' => 'Dr.Budi',
                'mitra' => NULL,
                'sasaran' => '{mahasiswa}',
                'kuota' => 50,
                'jumlah_hadir' => NULL,
                'poster_berkas_id' => NULL,
                'laporan_berkas_id' => NULL,
                'tautan_rekaman' => NULL,
                'deskripsi' => 'Workshop praktik membangun aplikasi web modern dengan Laravel, Inertia, dan React. Peserta akan membuat satu aplikasi sederhana dari awal: routing, komponen React, hingga pengiriman data dari controller ke halaman.

Yang perlu disiapkan: laptop dengan PHP, Composer, Node.js, dan editor kode sudah terpasang. Pengetahuan dasar HTML, CSS, dan JavaScript akan sangat membantu.

Kuota terbatas 40 peserta. Peserta yang hadir mendapat e-sertifikat.',
                'tampil_beranda' => false,
                'buka_pendaftaran' => true,
                'batas_pendaftaran' => NULL,
                'e_sertifikat' => true,
                'status' => 'terbit',
                'catatan_review' => NULL,
                'dibuat_oleh' => 1,
                'diterbitkan_oleh' => 2,
                'diterbitkan_pada' => '2026-12-15 10:28:02.218984+07',
                'created_at' => '2026-12-05 15:31:38.311641+07',
                'updated_at' => '2026-12-15 10:28:02.218984+07',
            ),
        ));
        
        
    }
}