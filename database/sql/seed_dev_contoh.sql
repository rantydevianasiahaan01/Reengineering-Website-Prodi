-- =====================================================================
-- SEED DATA CONTOH (OPSIONAL · hanya untuk development / uji)
-- Jalankan SEKALI setelah V1 dan V2 sukses. Jangan dipakai di produksi.
-- Semua akun dosen/editor memakai password awal yang sama dengan admin:
--   Admin#Prodi2026   (bcrypt) -> ganti sebelum dipakai bersama.
-- Catatan teknis: kolom bertipe non-teks di dalam VALUES subquery diberi
-- cast eksplisit (mis. DATE '...') agar tidak ditolak PostgreSQL.
-- =====================================================================

BEGIN;

-- 1. Akun dosen & editor ------------------------------------------------
INSERT INTO users (nama, email, password_hash, role_id)
SELECT v.nama, v.email,
       '$2y$12$JDrrYNvO6w4Tfczr8Bxb8Ouyj0VfyC1NtI1Nx6hU/kYd5yDFqnGbu',
       r.id
  FROM (VALUES
         ('Budi Santoso', 'budi.santoso@prodi.example.ac.id', 'dosen'),
         ('Siti Rahma',   'siti.rahma@prodi.example.ac.id',   'dosen'),
         ('Andi Pratama', 'andi.pratama@prodi.example.ac.id', 'editor')
       ) AS v (nama, email, role_kode)
  JOIN roles r ON r.kode = v.role_kode
ON CONFLICT DO NOTHING;

-- 2. Berkas (foto JPG/PNG, bukti PDF) ------------------------------------
INSERT INTO berkas (nama_asli, nama_tersimpan, path_penyimpanan, jenis, mime_type,
                    ekstensi, ukuran_byte, checksum_sha256, diunggah_oleh)
SELECT v.nama_asli, v.nama_tersimpan, v.jalur, v.jenis, v.mime,
       v.ekstensi, v.ukuran, repeat(v.pola, 64), u.id
  FROM (VALUES
         ('foto budi.jpg',           'a1b2c3d4-0001.jpg', 'uploads/foto/a1b2c3d4-0001.jpg',
          'foto',    'image/jpeg',      'jpg', 184320, 'a'),
         ('foto siti.png',           'a1b2c3d4-0002.png', 'uploads/foto/a1b2c3d4-0002.png',
          'foto',    'image/png',       'png', 256000, 'b'),
         ('bukti sk penelitian.pdf', 'a1b2c3d4-0003.pdf', 'uploads/dokumen/a1b2c3d4-0003.pdf',
          'dokumen', 'application/pdf', 'pdf', 524288, 'c')
       ) AS v (nama_asli, nama_tersimpan, jalur, jenis, mime, ekstensi, ukuran, pola)
 CROSS JOIN (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id') u
ON CONFLICT DO NOTHING;

-- 3. Dosen ----------------------------------------------------------------
INSERT INTO dosen (user_id, nidn, nama, gelar_depan, gelar_belakang, email,
                   kelompok_keahlian_id, bidang_keahlian, sinta_id, scopus_id, dibuat_oleh)
VALUES
 ((SELECT id FROM users WHERE lower(email) = 'budi.santoso@prodi.example.ac.id'),
  '0011028801', 'Budi Santoso', 'Dr.', 'M.Kom.', 'budi.santoso@prodi.example.ac.id',
  (SELECT id FROM kelompok_keahlian WHERE kode = 'RPL'),
  'Rekayasa perangkat lunak, arsitektur sistem', '6012345', '57200000001',
  (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id')),
 ((SELECT id FROM users WHERE lower(email) = 'siti.rahma@prodi.example.ac.id'),
  '0022039002', 'Siti Rahma', NULL, 'M.T.', 'siti.rahma@prodi.example.ac.id',
  (SELECT id FROM kelompok_keahlian WHERE kode = 'KCD'),
  'Pembelajaran mesin, analitik data', '6023456', '00000',
  (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id')),
 (NULL,
  '0033049103', 'Rina Marlina', NULL, 'M.Cs.', NULL,
  NULL, NULL, NULL, NULL,
  (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id'))
ON CONFLICT (nidn) DO NOTHING;

UPDATE dosen SET foto_id = (SELECT id FROM berkas WHERE nama_tersimpan = 'a1b2c3d4-0001.jpg')
 WHERE nidn = '0011028801';
UPDATE dosen SET foto_id = (SELECT id FROM berkas WHERE nama_tersimpan = 'a1b2c3d4-0002.png')
 WHERE nidn = '0022039002';

INSERT INTO riwayat_pendidikan_dosen (dosen_id, jenjang, program_studi, institusi, tahun_masuk, tahun_lulus)
SELECT d.id, v.jenjang, v.prodi, v.institusi, v.masuk, v.lulus
  FROM (VALUES
         ('0011028801', 'S1', 'Teknik Informatika',  'Universitas Contoh A', 2006, 2010),
         ('0011028801', 'S2', 'Ilmu Komputer',       'Universitas Contoh B', 2011, 2013),
         ('0011028801', 'S3', 'Ilmu Komputer',       'Universitas Contoh B', 2016, 2021),
         ('0022039002', 'S1', 'Sistem Informasi',    'Universitas Contoh C', 2008, 2012),
         ('0022039002', 'S2', 'Teknik Informatika',  'Universitas Contoh A', 2013, 2015)
       ) AS v (nidn, jenjang, prodi, institusi, masuk, lulus)
  JOIN dosen d ON d.nidn = v.nidn
ON CONFLICT DO NOTHING;

INSERT INTO riwayat_jabatan_fungsional (dosen_id, jabatan, nomor_sk, tmt, angka_kredit)
SELECT d.id, v.jabatan, v.nomor_sk, v.tmt, v.kredit
  FROM (VALUES
         ('0011028801', 'Asisten Ahli', 'SK-001/2018', DATE '2018-03-01', 150.00),
         ('0011028801', 'Lektor',       'SK-045/2022', DATE '2022-03-01', 300.00),
         ('0022039002', 'Asisten Ahli', 'SK-017/2020', DATE '2020-09-01', 150.00)
       ) AS v (nidn, jabatan, nomor_sk, tmt, kredit)
  JOIN dosen d ON d.nidn = v.nidn
ON CONFLICT DO NOTHING;

-- 4. Roadmap & riset -----------------------------------------------------
INSERT INTO roadmap_penelitian (tema, deskripsi, tahun_mulai, tahun_selesai,
                                kelompok_keahlian_id, urutan, dibuat_oleh)
SELECT v.tema, v.deskripsi, v.mulai, v.selesai, k.id, v.urutan, a.id
  FROM (VALUES
         ('Sistem Cerdas untuk Layanan Akademik',  'Pemanfaatan AI pada layanan kampus', 2024, 2026, 'KCD', 1),
         ('Rekayasa Perangkat Lunak Andal & Aman', 'Kualitas dan keamanan perangkat lunak', 2024, 2027, 'RPL', 2),
         ('Keamanan dan Tata Kelola Infrastruktur','Infrastruktur TI yang tangguh', 2025, 2028, 'JKS', 3)
       ) AS v (tema, deskripsi, mulai, selesai, kode_kelompok, urutan)
  JOIN kelompok_keahlian k ON k.kode = v.kode_kelompok
 CROSS JOIN (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id') a;

-- Penelitian: satu disetujui, satu menunggu, satu ditolak
INSERT INTO penelitian (dosen_id, roadmap_id, judul, skema, sumber_dana, jumlah_dana, tahun,
                        status, diverifikasi_oleh, diverifikasi_pada, dibuat_oleh)
SELECT d.id,
       (SELECT id FROM roadmap_penelitian WHERE urutan = 2),
       'Pengujian Otomatis pada Aplikasi Web Akademik', 'internal', 'Dana internal prodi',
       15000000, 2024, 'disetujui', a.id, now(), COALESCE(d.user_id, a.id)
  FROM dosen d
 CROSS JOIN (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id') a
 WHERE d.nidn = '0011028801';

INSERT INTO penelitian (dosen_id, roadmap_id, judul, skema, tahun, dibuat_oleh, bukti_berkas_id)
SELECT d.id,
       (SELECT id FROM roadmap_penelitian WHERE urutan = 1),
       'Chatbot Layanan Akademik Berbasis Retrieval', 'mandiri', 2025, COALESCE(d.user_id, a.id),
       (SELECT id FROM berkas WHERE nama_tersimpan = 'a1b2c3d4-0003.pdf')
  FROM dosen d
 CROSS JOIN (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id') a
 WHERE d.nidn = '0022039002';

INSERT INTO penelitian (dosen_id, judul, skema, tahun, status, catatan_penolakan,
                        diverifikasi_oleh, diverifikasi_pada, dibuat_oleh)
SELECT d.id, 'Analisis Sentimen Ulasan Aplikasi', 'mandiri', 2023, 'ditolak',
       'Lampiran bukti belum menyertakan SK penelitian.',
       a.id, now(), COALESCE(d.user_id, a.id)
  FROM dosen d
 CROSS JOIN (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id') a
 WHERE d.nidn = '0022039002';

-- Publikasi: manual disetujui, impor SINTA, manual menunggu
INSERT INTO publikasi (dosen_id, judul, jenis, nama_media, penerbit, tahun, volume, nomor, halaman,
                       doi, issn, indeksasi, jumlah_sitasi, status, diverifikasi_oleh,
                       diverifikasi_pada, dibuat_oleh)
SELECT d.id, 'Evaluasi Arsitektur Layanan Mikro pada Sistem Akademik', 'jurnal',
       'Jurnal Teknologi Informasi Contoh', 'Penerbit Contoh', 2023, '10', '2', '101-112',
       '10.1234/jti.2023.001', '1234-5678', 'sinta_2', 4, 'disetujui', a.id, now(),
       COALESCE(d.user_id, a.id)
  FROM dosen d
 CROSS JOIN (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id') a
 WHERE d.nidn = '0011028801';

INSERT INTO publikasi (dosen_id, judul, jenis, nama_media, tahun, indeksasi, jumlah_sitasi,
                       sumber, id_eksternal, disinkronkan_pada, status,
                       diverifikasi_oleh, diverifikasi_pada, dibuat_oleh)
SELECT d.id, 'Model Prediksi Kelulusan Mahasiswa dengan Pohon Keputusan', 'prosiding',
       'Prosiding Seminar Informatika Contoh', 2022, 'sinta_4', 2,
       'sinta', 'GAR-7001', now(), 'disetujui', a.id, now(), a.id
  FROM dosen d
 CROSS JOIN (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id') a
 WHERE d.nidn = '0011028801';

INSERT INTO publikasi (dosen_id, judul, jenis, nama_media, tahun, indeksasi, dibuat_oleh, bukti_berkas_id)
SELECT d.id, 'Klasifikasi Teks Bahasa Indonesia dengan Transformer', 'jurnal',
       'Jurnal Kecerdasan Buatan Contoh', 2025, 'sinta_3', COALESCE(d.user_id, a.id),
       (SELECT id FROM berkas WHERE nama_tersimpan = 'a1b2c3d4-0003.pdf')
  FROM dosen d
 CROSS JOIN (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id') a
 WHERE d.nidn = '0022039002';

-- PkM (disetujui) dan HKI (ditolak)
INSERT INTO pkm (dosen_id, judul, mitra, lokasi, tahun, status, diverifikasi_oleh,
                 diverifikasi_pada, dibuat_oleh)
SELECT d.id, 'Pelatihan Literasi Digital untuk UMKM', 'Dinas Koperasi dan UMKM Contoh',
       'Kabupaten Contoh', 2024, 'disetujui', a.id, now(), COALESCE(d.user_id, a.id)
  FROM dosen d
 CROSS JOIN (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id') a
 WHERE d.nidn = '0022039002';

INSERT INTO hki (dosen_id, judul, jenis, nomor_pendaftaran, tahun, status, catatan_penolakan,
                 diverifikasi_oleh, diverifikasi_pada, dibuat_oleh)
SELECT d.id, 'Aplikasi Manajemen Tugas Akhir', 'hak_cipta', 'EC00202412345', 2024, 'ditolak',
       'Nomor pendaftaran tidak terbaca pada lampiran, mohon unggah ulang.',
       a.id, now(), COALESCE(d.user_id, a.id)
  FROM dosen d
 CROSS JOIN (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id') a
 WHERE d.nidn = '0011028801';

-- 5. Buku ---------------------------------------------------------------
INSERT INTO buku (dosen_id, judul, penerbit, tahun, isbn)
SELECT d.id, 'Dasar-Dasar Rekayasa Perangkat Lunak', 'Penerbit Contoh', 2021, '978-602-1234-56-7'
  FROM dosen d WHERE d.nidn = '0011028801';

-- 6. SINTA & Scopus -----------------------------------------------------
INSERT INTO metrik_penulis (dosen_id, sumber, skor_keseluruhan, skor_3_tahun, jumlah_dokumen, jumlah_sitasi)
SELECT d.id, 'sinta', 1250.50, 430.25, 18, 35
  FROM dosen d WHERE d.nidn = '0011028801';

INSERT INTO metrik_penulis (dosen_id, sumber, h_index, i10_index, jumlah_dokumen, jumlah_sitasi)
SELECT d.id, 'scopus', 3, 2, 12, 40
  FROM dosen d WHERE d.nidn = '0011028801';

INSERT INTO sinkronisasi_eksternal (dosen_id, sumber, status, publikasi_baru, publikasi_diperbarui,
                                    dijalankan_oleh, selesai_pada)
SELECT d.id, 'sinta', 'berhasil', 1, 0, a.id, now()
  FROM dosen d
 CROSS JOIN (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id') a
 WHERE d.nidn = '0011028801';

INSERT INTO sinkronisasi_eksternal (dosen_id, sumber, status, jenis_galat, pesan_error,
                                    dijalankan_oleh, selesai_pada)
SELECT d.id, 'scopus', 'gagal', 'id_tidak_valid',
       'ID Scopus 00000 tidak ditemukan di sumber data.', a.id, now()
  FROM dosen d
 CROSS JOIN (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id') a
 WHERE d.nidn = '0022039002';

-- 7. Unggah banyak file (1 berhasil, 1 gagal, 1 menunggu) -----------------
INSERT INTO batch_unggah (diunggah_oleh)
SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id';

INSERT INTO batch_unggah_item (batch_id, nama_asli, mime_type, ukuran_byte, status, berkas_id)
SELECT b.id, 'foto budi.jpg', 'image/jpeg', 184320, 'berhasil',
       (SELECT id FROM berkas WHERE nama_tersimpan = 'a1b2c3d4-0001.jpg')
  FROM (SELECT max(id) AS id FROM batch_unggah) b;

INSERT INTO batch_unggah_item (batch_id, nama_asli, mime_type, ukuran_byte, status, pesan_error)
SELECT b.id, 'animasi.gif', 'image/gif', 90000, 'gagal',
       'Format file tidak diizinkan (hanya JPG/PNG untuk foto, PDF untuk dokumen).'
  FROM (SELECT max(id) AS id FROM batch_unggah) b;

INSERT INTO batch_unggah_item (batch_id, nama_asli, mime_type, ukuran_byte, status)
SELECT b.id, 'laporan.pdf', 'application/pdf', 1048576, 'menunggu'
  FROM (SELECT max(id) AS id FROM batch_unggah) b;

COMMIT;
