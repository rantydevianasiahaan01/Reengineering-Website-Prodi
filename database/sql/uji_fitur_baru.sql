-- Uji fitur baru (dijalankan dalam transaksi lalu ROLLBACK)
\set ON_ERROR_STOP 1
BEGIN;

-- Mahasiswa + akun, prestasi diajukan -> notifikasi admin
INSERT INTO users (nama, email, password_hash, role_id)
SELECT 'Mhs Uji', 'mhs@uji.id', repeat('x',60), id FROM roles WHERE kode='mahasiswa';
INSERT INTO mahasiswa (nim, user_id, nama, email, angkatan)
VALUES ('11S22001', (SELECT id FROM users WHERE email='mhs@uji.id'), 'Mhs Uji', 'mhs@uji.id', 2022);
INSERT INTO prestasi (nama_kegiatan, tingkat, peringkat, tautan_portofolio, dibuat_oleh)
VALUES ('Gemastik', 'nasional', 'Juara 2', 'https://contoh.id/porto',
        (SELECT id FROM users WHERE email='mhs@uji.id'));
SELECT 'notif admin prestasi' AS uji, count(*) AS n FROM notifikasi WHERE judul LIKE 'Pengajuan baru%';

SELECT fn_verifikasi_pengajuan('prestasi', (SELECT id FROM prestasi LIMIT 1),
       (SELECT id FROM users WHERE email='admin@prodi.example.ac.id'), 'disetujui');
SELECT 'notif mhs disetujui' AS uji, judul FROM notifikasi
 WHERE user_id = (SELECT id FROM users WHERE email='mhs@uji.id');
SELECT 'prestasi publik' AS uji, count(*) FROM v_prestasi_publik;

-- Mahasiswa lulus -> alumni otomatis 'belum_isi'
UPDATE mahasiswa SET status='lulus' WHERE nim='11S22001';
SELECT 'alumni otomatis' AS uji, nim, status_tracer FROM alumni;
UPDATE alumni SET tahun_lulus = 2026 WHERE nim='11S22001';

-- Tracer: periode aktif, verifikasi NIM+tahun, isi respons
INSERT INTO tracer_periode (nama, tahun_lulus_dari, tahun_lulus_sampai, tanggal_buka, tanggal_tutup, status, dibuat_oleh)
VALUES ('Tracer 2026', 2025, 2026, CURRENT_DATE - 1, CURRENT_DATE + 30, 'aktif',
        (SELECT id FROM users WHERE email='admin@prodi.example.ac.id'));
SELECT 'cari alumni' AS uji, fn_cari_alumni_tracer('11S22001', 2026::smallint) IS NOT NULL AS ketemu;
INSERT INTO tracer_respons (periode_id, alumni_id, status_kerja, masa_tunggu_bulan, kesesuaian_bidang)
VALUES ((SELECT id FROM tracer_periode LIMIT 1), (SELECT id FROM alumni LIMIT 1), 'bekerja', 3, 'sesuai');
SELECT 'status tracer' AS uji, status_tracer, status_kerja FROM alumni;
SELECT 'rekap' AS uji, jumlah_sasaran, jumlah_responden, bekerja, rata_masa_tunggu_bulan FROM v_rekap_tracer;

-- Survei pengguna
INSERT INTO survei_pengguna (periode_id, alumni_id, nama_instansi, nama_penilai, email_penilai)
VALUES ((SELECT id FROM tracer_periode LIMIT 1), (SELECT id FROM alumni LIMIT 1), 'PT Uji', 'Bu HRD', 'hrd@pt.id');
INSERT INTO survei_pengguna_nilai SELECT (SELECT id FROM survei_pengguna LIMIT 1), a, 4
  FROM unnest(ARRAY['etika','komunikasi']) a;
SELECT 'survei' AS uji, aspek, rata_skor FROM v_rekap_survei_pengguna;

-- Kegiatan: daftar -> kode, hadir -> nomor sertifikat
INSERT INTO kegiatan (judul, slug, kategori, mulai, buka_pendaftaran, e_sertifikat, status, kuota, dibuat_oleh)
VALUES ('Kuliah Tamu', 'kuliah-tamu', 'kuliah_tamu', now() + interval '7 day', TRUE, TRUE, 'terbit', 1,
        (SELECT id FROM users WHERE email='admin@prodi.example.ac.id'));
INSERT INTO peserta_kegiatan (kegiatan_id, nama, email) VALUES ((SELECT id FROM kegiatan LIMIT 1), 'Peserta A', 'a@x.id');
UPDATE peserta_kegiatan SET hadir = TRUE;
SELECT 'peserta' AS uji, kode_pendaftaran, status, nomor_sertifikat FROM peserta_kegiatan;
SELECT 'kegiatan publik' AS uji, jumlah_pendaftar, sisa_kuota, diterbitkan_pada IS NOT NULL AS terbit FROM v_kegiatan_publik;

-- Formulir layanan -> nomor tiket + notifikasi
INSERT INTO pengajuan_layanan (jenis, nama, email, data)
VALUES ('helpdesk', 'Tamu', 't@x.id', '{"topik":"akun","pesan":"lupa password"}');
SELECT 'layanan' AS uji, nomor_tiket FROM pengajuan_layanan;

-- Pengajuan perubahan profil dosen
INSERT INTO pengajuan_perubahan_dosen (dosen_id, data_perubahan, dibuat_oleh)
VALUES ((SELECT id FROM dosen WHERE nidn='0011028801'),
        '{"bidang_keahlian":"Arsitektur perangkat lunak","tampil_email":true}',
        (SELECT user_id FROM dosen WHERE nidn='0011028801'));
SELECT 'ppd sebelum' AS uji, data_sebelumnya FROM pengajuan_perubahan_dosen;
SELECT fn_verifikasi_pengajuan('perubahan_dosen', (SELECT id FROM pengajuan_perubahan_dosen LIMIT 1),
       (SELECT id FROM users WHERE email='admin@prodi.example.ac.id'), 'disetujui');
SELECT 'ppd diterapkan' AS uji, bidang_keahlian, tampil_email FROM dosen WHERE nidn='0011028801';
SELECT 'email publik' AS uji, email FROM v_dosen_publik WHERE nidn='0011028801';

-- Struktur organisasi, kelengkapan, dashboard
INSERT INTO tendik (nama, jabatan) VALUES ('Tendik Uji', 'Admin Prodi');
INSERT INTO struktur_organisasi (jabatan, dosen_id, urutan) VALUES ('Ketua Prodi', (SELECT id FROM dosen WHERE nidn='0011028801'), 1);
INSERT INTO struktur_organisasi (jabatan, tendik_id, urutan) VALUES ('Staf', (SELECT id FROM tendik LIMIT 1), 2);
SELECT 'struktur' AS uji, jabatan, nama_pejabat FROM v_struktur_organisasi ORDER BY urutan;
SELECT 'kelengkapan' AS uji, nama, persen_kelengkapan FROM v_persen_kelengkapan_dosen;
SELECT 'dashboard' AS uji, kode, persen_lengkap FROM v_dashboard_kelengkapan ORDER BY urutan;
SELECT 'kepakaran' AS uji, kode, jumlah_dosen FROM v_statistik_kepakaran ORDER BY kode;
SELECT 'trigger updated_at' AS uji, count(*) FROM pg_trigger WHERE tgname LIKE '%_bu_updated';

ROLLBACK;

-- Uji penolakan (masing-masing harus GAGAL dengan kode yang benar)
\set ON_ERROR_STOP 0
BEGIN;
INSERT INTO kegiatan (judul, slug, kategori, mulai, buka_pendaftaran, status, kuota, dibuat_oleh)
VALUES ('K', 'k', 'seminar', now() + interval '1 day', TRUE, 'terbit', 1, 1);
INSERT INTO peserta_kegiatan (kegiatan_id, nama, email) VALUES ((SELECT id FROM kegiatan WHERE slug='k'), 'A', 'a@x.id');
\echo '--- harus PD003 (kuota penuh):'
INSERT INTO peserta_kegiatan (kegiatan_id, nama, email) VALUES ((SELECT id FROM kegiatan WHERE slug='k'), 'B', 'b@x.id');
ROLLBACK;
\echo '--- harus DS001 (kolom nidn tidak boleh):'
INSERT INTO pengajuan_perubahan_dosen (dosen_id, data_perubahan, dibuat_oleh) VALUES (1, '{"nidn":"1"}', 1);
\echo '--- harus TR001 (tidak ada periode aktif):'
INSERT INTO tracer_respons (periode_id, alumni_id) VALUES (999, 999);
\echo '--- harus gagal ck_struktur_pejabat (dua pejabat):'
INSERT INTO struktur_organisasi (jabatan, dosen_id, tendik_nama) VALUES ('X', 1, 'Y');
