<?php

namespace Database\Seeders;

class MitraTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('mitra', array (
            0 => 
            array (
                'id' => 3,
                'kategori' => 'industri',
                'nama' => 'Bank Mandiri',
                'bentuk_kerja_sama' => 'Program Campus Hiring, rencana beasiswa, dan integrasi MBKM.',
                'tautan' => NULL,
                'logo_berkas_id' => NULL,
                'urutan' => 3,
                'tampil' => true,
                'dibuat_oleh' => NULL,
                'created_at' => '2026-12-15 11:16:01.010266+07',
                'updated_at' => '2026-12-15 11:16:01.010266+07',
                'logo_statis' => NULL,
            ),
            1 => 
            array (
                'id' => 4,
                'kategori' => 'industri',
                'nama' => 'Mitra industri & teknologi lainnya',
                'bentuk_kerja_sama' => 'Termasuk Astra / Astra Otoparts, Huawei, IBM Watson, PT Pertamina, dan Mayora untuk rekrutmen, magang/kerja praktik, dan kolaborasi.',
                'tautan' => NULL,
                'logo_berkas_id' => NULL,
                'urutan' => 4,
                'tampil' => true,
                'dibuat_oleh' => NULL,
                'created_at' => '2026-12-15 11:16:01.010266+07',
                'updated_at' => '2026-12-15 11:16:01.010266+07',
                'logo_statis' => NULL,
            ),
            2 => 
            array (
                'id' => 7,
                'kategori' => 'perguruan_tinggi',
                'nama' => 'IAKN Tarutung',
            'bentuk_kerja_sama' => 'Penguatan Tridharma, berbagi pengetahuan/penyusunan RPS, serta pengajaran mata kuliah bidang TI (Cloud Computing, Internet of Things, Data Mining, Kecerdasan Buatan, Pemrograman Mobile, dan Keamanan Komputer dan Jaringan) serta pengembangan prodi terkait.',
                'tautan' => NULL,
                'logo_berkas_id' => NULL,
                'urutan' => 3,
                'tampil' => true,
                'dibuat_oleh' => NULL,
                'created_at' => '2026-12-15 11:16:01.010266+07',
                'updated_at' => '2026-12-15 11:16:01.010266+07',
                'logo_statis' => NULL,
            ),
            3 => 
            array (
                'id' => 8,
                'kategori' => 'perguruan_tinggi',
                'nama' => 'Mitra luar negeri & konsorsium',
            'bentuk_kerja_sama' => 'Studi lanjut/pertukaran dosen atau riset dengan KTH Royal Institute, Weizmann Institute of Science, Afeka College, serta konsorsium EASTEM (melibatkan Uppsala University, Vilnius University, Chiang Mai University, Mahidol University, Prince of Songkla University, Ho Chi Minh City University of Technology and Education, dan Hue University of Sciences).',
                'tautan' => NULL,
                'logo_berkas_id' => NULL,
                'urutan' => 4,
                'tampil' => true,
                'dibuat_oleh' => NULL,
                'created_at' => '2026-12-15 11:16:01.010266+07',
                'updated_at' => '2026-12-15 11:16:01.010266+07',
                'logo_statis' => NULL,
            ),
            4 => 
            array (
                'id' => 1,
                'kategori' => 'industri',
                'nama' => 'PT Telkomsel',
            'bentuk_kerja_sama' => 'Pendirian Innovation Hub (Toba Digital Valley / TDV) di lingkungan kampus IT Del.',
                'tautan' => NULL,
                'logo_berkas_id' => NULL,
                'urutan' => 1,
                'tampil' => true,
                'dibuat_oleh' => NULL,
                'created_at' => '2026-12-15 11:16:01.010266+07',
                'updated_at' => '2026-12-15 11:16:01.150105+07',
                'logo_statis' => '/assets/img/mitra/telkom.png',
            ),
            5 => 
            array (
                'id' => 2,
                'kategori' => 'industri',
                'nama' => 'Capital A / Air Asia Academy',
                'bentuk_kerja_sama' => 'Beasiswa mahasiswa, pelatihan & sertifikasi internasional, MBKM, riset bersama, dan rekrutmen alumni.',
                'tautan' => NULL,
                'logo_berkas_id' => NULL,
                'urutan' => 2,
                'tampil' => true,
                'dibuat_oleh' => NULL,
                'created_at' => '2026-12-15 11:16:01.010266+07',
                'updated_at' => '2026-12-15 11:16:01.150105+07',
                'logo_statis' => '/assets/img/mitra/airasia-academy.png',
            ),
            6 => 
            array (
                'id' => 5,
                'kategori' => 'perguruan_tinggi',
            'nama' => 'STEI ITB (Institut Teknologi Bandung)',
                'bentuk_kerja_sama' => 'Kerja sama program jalur sarjana–magister, kolaborasi riset, pertukaran pengajar, dan pengembangan kurikulum berbasis kompetensi, serta kemitraan jangka panjang ITB–IT Del.',
                'tautan' => NULL,
                'logo_berkas_id' => NULL,
                'urutan' => 1,
                'tampil' => true,
                'dibuat_oleh' => NULL,
                'created_at' => '2026-12-15 11:16:01.010266+07',
                'updated_at' => '2026-12-15 11:16:01.150105+07',
                'logo_statis' => '/assets/img/mitra/stei-itb.png',
            ),
            7 => 
            array (
                'id' => 6,
                'kategori' => 'perguruan_tinggi',
            'nama' => 'Universitas Gadjah Mada (UGM)',
            'bentuk_kerja_sama' => 'Kerja sama Tridharma Perguruan Tinggi (pendidikan, penelitian, dan pengabdian kepada masyarakat).',
                'tautan' => NULL,
                'logo_berkas_id' => NULL,
                'urutan' => 2,
                'tampil' => true,
                'dibuat_oleh' => NULL,
                'created_at' => '2026-12-15 11:16:01.010266+07',
                'updated_at' => '2026-12-15 11:16:01.150105+07',
                'logo_statis' => '/assets/img/mitra/ugm.png',
            ),
            8 => 
            array (
                'id' => 9,
                'kategori' => 'riset',
            'nama' => 'BRIN (Badan Riset dan Inovasi Nasional)',
                'bentuk_kerja_sama' => 'Kerja sama bidang riset dan inovasi.',
                'tautan' => NULL,
                'logo_berkas_id' => NULL,
                'urutan' => 1,
                'tampil' => true,
                'dibuat_oleh' => NULL,
                'created_at' => '2026-12-15 11:16:01.010266+07',
                'updated_at' => '2026-12-15 11:16:01.150105+07',
                'logo_statis' => '/assets/img/mitra/brin.png',
            ),
            9 => 
            array (
                'id' => 10,
                'kategori' => 'riset',
            'nama' => 'Poltek SSN (Politeknik Siber dan Sandi Negara)',
                'bentuk_kerja_sama' => 'Penjajakan pembentukan konsorsium penelitian cyber security Indonesia bersama sejumlah perguruan tinggi mitra untuk riset, pengembangan, dan penguatan talenta keamanan siber.',
                'tautan' => NULL,
                'logo_berkas_id' => NULL,
                'urutan' => 2,
                'tampil' => true,
                'dibuat_oleh' => NULL,
                'created_at' => '2026-12-15 11:16:01.010266+07',
                'updated_at' => '2026-12-15 11:16:01.150105+07',
                'logo_statis' => '/assets/img/mitra/poltek-ssn.png',
            ),
        ));
        
        
    }
}