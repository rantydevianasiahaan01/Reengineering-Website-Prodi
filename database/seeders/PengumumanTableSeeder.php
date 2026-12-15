<?php

namespace Database\Seeders;

class PengumumanTableSeeder extends SnapshotSeeder
{

    /**
     * Auto generated seed file
     *
     * @return void
     */
    public function run()
    {
        

        // Upsert per primary key (aman dijalankan ulang) - lihat SnapshotSeeder::semai()
        
        $this->semai('pengumuman', array (
            0 => 
            array (
                'id' => 1,
                'judul' => 'LIBUR NATAL 2026, TAHUN BARU 2027, DAN LIBUR SEMESTER GASAL T.A. 2026/2027',
                'slug' => 'libur-natal-2026-tahun-baru-2027-dan-libur-semester-gasal-ta-20262027',
                'isi' => 'Sehubungan dengan Surat Edaran Wakil Rektor Bidang Akademik dan Kemahasiswaan Nomor 100/IT Del/WR1/SE/Adm/XII/26 tentang Libur Natal 2026, Tahun Baru 2027, dan Libur Semester Gasal T.A. 2026/2027, bersama ini disampaikan beberapa informasi penting sebagai berikut:

1. Libur Natal 2026 dan Tahun Baru 2027

Mahasiswa meninggalkan kampus dan asrama pada 19 Desember 2026, pukul 13.00–16.00 WIB.
Mahasiswa kembali ke asrama (re-entry) pada 6 Januari 2027, pukul 08.00–15.00 WIB.
2. Ujian Akhir Semester (UAS)

Dilaksanakan pada 11–15 Januari 2027 sesuai jadwal ujian.
3. Libur Semester Gasal T.A. 2026/2027

Mahasiswa meninggalkan kampus dan asrama pada 17 Januari 2027, pukul 08.00–15.00 WIB.
Mahasiswa kembali ke kampus (re-entry) pada 5 Februari 2027, pukul 08.00–16.00 WIB.
4. Perkuliahan Semester Genap

Perwalian dan pengisian KRS: 8–12 Februari 2027.
Grand Opening Semester Genap T.A. 2026/2027: 12 Februari 2027, pukul 08.00–12.00 WIB.
5. Hal-Hal yang Perlu Diperhatikan

Mahasiswa wajib membawa seluruh perlengkapan pribadi saat meninggalkan asrama, seperti pakaian, peralatan mandi, ember, selimut, seprai, dan perlengkapan lainnya.
Barang pribadi yang tertinggal di asrama bukan menjadi tanggung jawab IT Del dan akan dihibahkan kepada yang membutuhkan.
Pada saat re-entry, mahasiswa wajib membawa perlengkapan sesuai ketentuan yang berlaku dan langsung menuju asrama masing-masing untuk pemeriksaan oleh Pembina Asrama.
Informasi perlengkapan mahasiswa dapat dilihat melalui tautan: https://bit.ly/Perlengkapan_MahasiswaITDel
Terdapat beberapa pengecualian jadwal libur semester bagi mahasiswa yang sedang melaksanakan Tugas Akhir, Penelitian, atau kegiatan akademik tertentu sebagaimana tercantum dalam surat edaran.
Demikian pengumuman ini disampaikan. Mohon seluruh mahasiswa memperhatikan dan mengikuti jadwal serta ketentuan yang telah ditetapkan.

Surat Edaran lengkap (terlampir) dapat dibaca sebagai pedoman pelaksanaan kegiatan tersebut.

Terima kasih.',
                'lampiran_berkas_id' => 30,
                'penting' => true,
                'berlaku_sampai' => '2027-01-06',
                'status' => 'terbit',
                'diterbitkan_pada' => '2026-12-15 11:45:46.404539+07',
                'penulis_id' => 2,
                'created_at' => '2026-12-15 11:45:46.404539+07',
                'updated_at' => '2026-12-15 11:45:46.404539+07',
            ),
        ));
        
        
    }
}