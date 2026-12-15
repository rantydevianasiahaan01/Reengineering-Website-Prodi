<?php

namespace Database\Seeders;

class AkreditasiTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('akreditasi', array (
            0 => 
            array (
                'id' => 1,
                'peringkat' => 'baik_sekali',
                'lembaga' => 'LAM INFOKOM',
                'nomor_sk' => '7809766-876',
                'berlaku_mulai' => '2026-12-08',
                'berlaku_sampai' => '2028-10-30',
                'sertifikat_berkas_id' => 11,
                'aktif' => false,
                'pengingat_aktif' => true,
                'created_at' => '2026-12-09 22:04:24.931819+07',
                'updated_at' => '2026-12-15 06:42:47.085828+07',
            ),
            1 => 
            array (
                'id' => 2,
                'peringkat' => 'baik_sekali',
                'lembaga' => 'LAM INFOKOM',
                'nomor_sk' => 'LAM INFOKOM No. 236/SK/LAM-INFOKOM/Ak/S/XII/2024',
                'berlaku_mulai' => '2024-12-17',
                'berlaku_sampai' => '2029-12-17',
                'sertifikat_berkas_id' => 21,
                'aktif' => true,
                'pengingat_aktif' => true,
                'created_at' => '2026-12-15 06:42:47.085828+07',
                'updated_at' => '2026-12-15 07:00:06.754785+07',
            ),
        ));
        
        
    }
}