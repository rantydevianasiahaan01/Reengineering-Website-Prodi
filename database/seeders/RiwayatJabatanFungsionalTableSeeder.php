<?php

namespace Database\Seeders;

class RiwayatJabatanFungsionalTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('riwayat_jabatan_fungsional', array (
            0 => 
            array (
                'id' => 1,
                'dosen_id' => 1,
                'jabatan' => 'Lektor',
                'nomor_sk' => 'SK-045/2022',
                'tmt' => '2022-03-01',
                'angka_kredit' => '300.00',
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-01 05:36:54.095877+07',
            ),
            1 => 
            array (
                'id' => 2,
                'dosen_id' => 1,
                'jabatan' => 'Asisten Ahli',
                'nomor_sk' => 'SK-001/2018',
                'tmt' => '2018-03-01',
                'angka_kredit' => '150.00',
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-01 05:36:54.095877+07',
            ),
            2 => 
            array (
                'id' => 3,
                'dosen_id' => 2,
                'jabatan' => 'Asisten Ahli',
                'nomor_sk' => 'SK-017/2020',
                'tmt' => '2020-09-01',
                'angka_kredit' => '150.00',
                'created_at' => '2026-12-01 05:36:54.095877+07',
                'updated_at' => '2026-12-01 05:36:54.095877+07',
            ),
            3 => 
            array (
                'id' => 12,
                'dosen_id' => 12,
                'jabatan' => 'Asisten Ahli',
                'nomor_sk' => NULL,
                'tmt' => '2004-01-01',
                'angka_kredit' => NULL,
                'created_at' => '2026-12-13 12:07:39.000302+07',
                'updated_at' => '2026-12-13 12:45:15.628971+07',
            ),
            4 => 
            array (
                'id' => 31,
                'dosen_id' => 7,
                'jabatan' => 'Asisten Ahli',
                'nomor_sk' => NULL,
                'tmt' => '2023-08-16',
                'angka_kredit' => NULL,
                'created_at' => '2026-12-13 12:45:10.681139+07',
                'updated_at' => '2026-12-13 13:50:48.715928+07',
            ),
            5 => 
            array (
                'id' => 30,
                'dosen_id' => 15,
                'jabatan' => 'Asisten Ahli',
                'nomor_sk' => NULL,
                'tmt' => '2014-01-07',
                'angka_kredit' => NULL,
                'created_at' => '2026-12-13 12:32:01.172044+07',
                'updated_at' => '2026-12-13 13:53:08.861262+07',
            ),
            6 => 
            array (
                'id' => 7,
                'dosen_id' => 10,
                'jabatan' => 'Asisten Ahli',
                'nomor_sk' => NULL,
                'tmt' => '2015-07-01',
                'angka_kredit' => NULL,
                'created_at' => '2026-12-13 12:03:29.829783+07',
                'updated_at' => '2026-12-13 13:57:23.552798+07',
            ),
            7 => 
            array (
                'id' => 6,
                'dosen_id' => 9,
                'jabatan' => 'Lektor',
                'nomor_sk' => NULL,
                'tmt' => '2013-09-19',
                'angka_kredit' => NULL,
                'created_at' => '2026-12-13 12:03:27.596078+07',
                'updated_at' => '2026-12-13 13:58:28.892295+07',
            ),
            8 => 
            array (
                'id' => 4,
                'dosen_id' => 8,
                'jabatan' => 'Lektor Kepala',
                'nomor_sk' => NULL,
                'tmt' => '2002-11-29',
                'angka_kredit' => NULL,
                'created_at' => '2026-12-13 11:58:06.34945+07',
                'updated_at' => '2026-12-13 14:00:37.75967+07',
            ),
            9 => 
            array (
                'id' => 21,
                'dosen_id' => 14,
                'jabatan' => 'Lektor',
                'nomor_sk' => NULL,
                'tmt' => '2022-08-30',
                'angka_kredit' => NULL,
                'created_at' => '2026-12-13 12:20:29.635454+07',
                'updated_at' => '2026-12-13 14:02:23.874327+07',
            ),
            10 => 
            array (
                'id' => 13,
                'dosen_id' => 12,
                'jabatan' => 'Lektor',
                'nomor_sk' => NULL,
                'tmt' => '2012-01-01',
                'angka_kredit' => NULL,
                'created_at' => '2026-12-13 12:07:39.000302+07',
                'updated_at' => '2026-12-13 14:08:07.040463+07',
            ),
            11 => 
            array (
                'id' => 11,
                'dosen_id' => 11,
                'jabatan' => 'Asisten Ahli',
                'nomor_sk' => NULL,
                'tmt' => '2002-12-02',
                'angka_kredit' => NULL,
                'created_at' => '2026-12-13 12:07:38.696358+07',
                'updated_at' => '2026-12-13 14:09:50.876368+07',
            ),
            12 => 
            array (
                'id' => 20,
                'dosen_id' => 13,
                'jabatan' => 'Asisten Ahli',
                'nomor_sk' => NULL,
                'tmt' => '2024-03-25',
                'angka_kredit' => NULL,
                'created_at' => '2026-12-13 12:20:27.943759+07',
                'updated_at' => '2026-12-13 14:10:17.72754+07',
            ),
        ));
        
        
    }
}