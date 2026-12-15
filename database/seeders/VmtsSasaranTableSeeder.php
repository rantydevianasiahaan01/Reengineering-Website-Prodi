<?php

namespace Database\Seeders;

class VmtsSasaranTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('vmts_sasaran', array (
            0 => 
            array (
                'id' => 1,
                'versi_id' => 11,
                'urutan' => 1,
                'sasaran' => 'Menghasilkan lulusan yang kompeten dan profesional di bidang Computer Science, Software Engineering, Cybersecurity, dan Data Science/AI, serta berdaya saing di tingkat nasional.',
                'indikator' => 'Mahasiswa menguasai perancangan algoritma, pengembangan perangkat lunak multi-platform, manajemen proyek perangkat lunak, pengelolaan basis data, desain UI/UX, hingga penerapan keamanan siber dan kecerdasan buatan.',
                'target' => NULL,
            ),
            1 => 
            array (
                'id' => 2,
                'versi_id' => 11,
                'urutan' => 2,
            'sasaran' => 'Menghasilkan produk dan inovasi perangkat lunak maupun riset terapan yang memanfaatkan teknologi untuk mengembangkan potensi lokal (khususnya di kawasan Danau Toba dan Sumatera Utara) bagi kemajuan bangsa.',
                'indikator' => 'Lulusan terserap di industri teknologi informasi dengan profil spesifik seperti Software Engineer, AI Engineer, Cybersecurity Practitioner, Data Scientist, maupun UI/UX Designer.',
                'target' => NULL,
            ),
            2 => 
            array (
                'id' => 3,
                'versi_id' => 11,
                'urutan' => 3,
                'sasaran' => 'Menerapkan keilmuan teknik informatika untuk menyelesaikan permasalahan nyata di masyarakat melalui kerja sama dengan pemerintah maupun industri.',
            'indikator' => 'Terciptanya purwarupa (prototype) perangkat lunak, publikasi ilmiah bertaraf nasional/internasional, serta hak kekayaan intelektual (HKI/paten) yang relevan dengan kebutuhan lokal.',
                'target' => NULL,
            ),
            3 => 
            array (
                'id' => 4,
                'versi_id' => 11,
                'urutan' => 4,
            'sasaran' => 'Meraih dan mempertahankan pengakuan mutu pendidikan tinggi (akreditasi) dari lembaga akreditasi nasional (BAN-PT / LAM INFOKOM).',
            'indikator' => 'Peningkatan status akreditasi program studi menuju predikat Unggul (saat ini terakreditasi Baik Sekali).',
                'target' => NULL,
            ),
        ));
        
        
    }
}