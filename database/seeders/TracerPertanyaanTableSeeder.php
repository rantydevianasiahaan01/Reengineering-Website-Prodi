<?php

namespace Database\Seeders;

class TracerPertanyaanTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('tracer_pertanyaan', array (
            0 => 
            array (
                'id' => 1,
                'periode_id' => 1,
                'urutan' => 1,
                'teks' => 'Nama instansi / perusahaan tempat bekerja atau studi',
                'tipe' => 'teks',
                'opsi' => NULL,
                'wajib' => false,
            ),
            1 => 
            array (
                'id' => 2,
                'periode_id' => 1,
                'urutan' => 2,
                'teks' => 'Jabatan / posisi',
                'tipe' => 'teks',
                'opsi' => NULL,
                'wajib' => false,
            ),
            2 => 
            array (
                'id' => 3,
                'periode_id' => 1,
                'urutan' => 3,
            'teks' => 'Seberapa bermanfaat kurikulum prodi untuk pekerjaan Anda? (1 = tidak, 5 = sangat)',
                'tipe' => 'skala',
                'opsi' => NULL,
                'wajib' => true,
            ),
            3 => 
            array (
                'id' => 4,
                'periode_id' => 1,
                'urutan' => 4,
                'teks' => 'Saran untuk Program Studi Informatika',
                'tipe' => 'teks',
                'opsi' => NULL,
                'wajib' => false,
            ),
            4 => 
            array (
                'id' => 5,
                'periode_id' => 2,
                'urutan' => 1,
                'teks' => 'Nama instansi / perusahaan tempat bekerja atau studi',
                'tipe' => 'teks',
                'opsi' => NULL,
                'wajib' => false,
            ),
            5 => 
            array (
                'id' => 6,
                'periode_id' => 2,
                'urutan' => 2,
                'teks' => 'Jabatan / posisi',
                'tipe' => 'teks',
                'opsi' => NULL,
                'wajib' => false,
            ),
            6 => 
            array (
                'id' => 7,
                'periode_id' => 2,
                'urutan' => 3,
            'teks' => 'Seberapa bermanfaat kurikulum prodi untuk pekerjaan Anda? (1 = tidak, 5 = sangat)',
                'tipe' => 'skala',
                'opsi' => NULL,
                'wajib' => true,
            ),
            7 => 
            array (
                'id' => 8,
                'periode_id' => 2,
                'urutan' => 4,
                'teks' => 'Saran untuk Program Studi Informatika',
                'tipe' => 'teks',
                'opsi' => NULL,
                'wajib' => false,
            ),
        ));
        
        
    }
}