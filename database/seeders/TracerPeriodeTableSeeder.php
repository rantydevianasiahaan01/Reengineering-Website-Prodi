<?php

namespace Database\Seeders;

class TracerPeriodeTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('tracer_periode', array (
            0 => 
            array (
                'id' => 2,
                'nama' => 'Tracer Study Informatika IT Del 2026',
                'tahun_lulus_dari' => 2024,
                'tahun_lulus_sampai' => 2025,
                'tanggal_buka' => '2026-07-12',
                'tanggal_tutup' => '2027-03-01',
                'tautan_kuesioner' => NULL,
                'pengingat' => 'mingguan',
                'pesan_undangan' => 'Yth. Alumni S1 Informatika Institut Teknologi Del,

Program Studi S1 Informatika sedang melaksanakan Tracer Study untuk mengetahui perjalanan karier lulusan setelah menyelesaikan studi. Masukan Anda sangat berarti untuk meningkatkan mutu kurikulum dan pembelajaran bagi adik-adik tingkat Anda.

Pengisian hanya membutuhkan waktu sekitar 5-10 menit. Silakan buka halaman /alumni/tracer, lalu isi formulir yang tersedia sebelum periode survei berakhir.

Jawaban Anda dijaga kerahasiaannya dan hanya digunakan untuk keperluan evaluasi dan pengembangan program studi.

Terima kasih atas waktu dan partisipasinya.

Hormat kami,
Program Studi S1 Informatika
Institut Teknologi Del',
                'laporan_berkas_id' => NULL,
                'status' => 'draf',
                'dibuat_oleh' => 1,
                'created_at' => '2026-12-05 15:18:15.806531+07',
                'updated_at' => '2026-12-05 15:18:44+07',
            ),
            1 => 
            array (
                'id' => 1,
                'nama' => 'Tracer Study 2026',
                'tahun_lulus_dari' => 2019,
                'tahun_lulus_sampai' => 2025,
                'tanggal_buka' => '2026-12-03',
                'tanggal_tutup' => '2026-12-23',
                'tautan_kuesioner' => NULL,
                'pengingat' => 'tidak',
                'pesan_undangan' => 'Odeonfoeano',
                'laporan_berkas_id' => 8,
                'status' => 'diterbitkan',
                'dibuat_oleh' => 1,
                'created_at' => '2026-12-03 09:16:44.855962+07',
                'updated_at' => '2026-12-09 21:56:43.761142+07',
            ),
        ));
        
        
    }
}