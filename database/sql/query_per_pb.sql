-- =====================================================================
-- QUERY PER PB (acuan untuk backend) · jalankan SETELAH V1, V2, dan
-- seed_dev_contoh.sql.
-- Cara pakai di pgAdmin: blok-blok di bawah dijalankan SATU PER SATU
-- (blok pilih -> F5 "Run selected"). Blok DML diapit BEGIN ... ROLLBACK
-- sehingga data uji tidak berubah. Jika sebuah blok error, jalankan
-- ROLLBACK; lalu lanjut.
-- Di backend ganti nilai literal dengan parameter ($1, $2, ...) --
-- jangan pernah menyusun SQL dari string input pengguna.
-- =====================================================================


-- #####################################################################
-- PB-03 · LOGIN & MANAJEMEN PERAN
-- #####################################################################

-- 3.1 Cari akun untuk login (password dibandingkan di backend dengan bcrypt)
SELECT u.id, u.nama, u.email, u.password_hash, u.aktif, r.kode AS peran
  FROM users u
  JOIN roles r ON r.id = u.role_id
 WHERE lower(u.email) = lower('admin@prodi.example.ac.id');
-- Akun tidak ada / aktif = false / bcrypt tidak cocok -> backend balas
-- "Email atau password salah" dan TIDAK membuat sesi.

-- 3.2 Login berhasil: buat sesi 8 jam (simpan HASH token, bukan token mentah)
BEGIN;
INSERT INTO sesi_login (user_id, token_hash, ip_address, user_agent, kedaluwarsa_pada)
VALUES ((SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id'),
        encode(sha256(convert_to('token-contoh-123', 'UTF8')), 'hex'),
        '127.0.0.1', 'pgAdmin', now() + interval '8 hours');
UPDATE users SET terakhir_login = now()
 WHERE lower(email) = 'admin@prodi.example.ac.id';
INSERT INTO log_aktivitas (user_id, aksi, modul, deskripsi)
VALUES ((SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id'),
        'login', 'users', 'Login berhasil');
SELECT id, user_id, kedaluwarsa_pada FROM sesi_login ORDER BY id DESC LIMIT 1;
ROLLBACK;

-- 3.3 Menu & hak akses sesuai peran (frontend memetakan kode izin -> menu)
SELECT p.modul, p.kode, p.nama
  FROM users u
  JOIN role_permissions rp ON rp.role_id = u.role_id
  JOIN permissions p       ON p.id = rp.permission_id
 WHERE lower(u.email) = 'budi.santoso@prodi.example.ac.id'
 ORDER BY p.modul, p.kode;

-- 3.4 Logout: cabut sesi (hasilnya 1 = sesi dicabut, 0 = tidak ada/sudah dicabut)
BEGIN;
INSERT INTO sesi_login (user_id, token_hash, kedaluwarsa_pada)
VALUES ((SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id'),
        encode(sha256(convert_to('token-logout', 'UTF8')), 'hex'),
        now() + interval '8 hours');
SELECT fn_logout(encode(sha256(convert_to('token-logout', 'UTF8')), 'hex')) AS sesi_dicabut;
SELECT fn_sesi_valid(encode(sha256(convert_to('token-logout', 'UTF8')), 'hex')) AS user_id_setelah_logout; -- NULL
ROLLBACK;


-- #####################################################################
-- PB-04 · PROTEKSI HALAMAN ADMIN
-- #####################################################################

-- 4.1 Validasi token di setiap request: user_id bila valid, NULL bila tidak
--     ada / kedaluwarsa / sudah logout -> backend balas 401 (arahkan ke login)
BEGIN;
INSERT INTO sesi_login (user_id, token_hash, kedaluwarsa_pada)
VALUES ((SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id'),
        encode(sha256(convert_to('token-valid', 'UTF8')), 'hex'),
        now() + interval '1 hour');
SELECT fn_sesi_valid(encode(sha256(convert_to('token-valid', 'UTF8')), 'hex'))   AS token_valid,
       fn_sesi_valid(encode(sha256(convert_to('token-ngawur', 'UTF8')), 'hex'))  AS token_tidak_dikenal;
ROLLBACK;

-- 4.2 Cek peran berwenang (backend balas 403 bila FALSE)
SELECT fn_punya_izin((SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id'),
                     'dashboard.lihat') AS admin_boleh_dashboard,
       fn_punya_izin((SELECT id FROM users WHERE lower(email) = 'budi.santoso@prodi.example.ac.id'),
                     'dashboard.lihat') AS dosen_boleh_dashboard;

-- 4.3 Bersihkan sesi lama (jadwalkan harian)
SELECT fn_bersihkan_sesi(30) AS sesi_dihapus;


-- #####################################################################
-- PB-05 · CRUD DATA DOSEN
-- #####################################################################

-- 5.1 Daftar dosen untuk admin (termasuk nonaktif)
SELECT d.id, d.nidn, d.nama, d.aktif, k.nama AS kelompok_keahlian
  FROM dosen d
  LEFT JOIN kelompok_keahlian k ON k.id = d.kelompok_keahlian_id
 ORDER BY d.nama;

-- 5.2 Tambah dosen beserta riwayat pendidikan & jabatan, lalu ubah, lalu hapus
BEGIN;
INSERT INTO dosen (nidn, nama, gelar_belakang, email, kelompok_keahlian_id, dibuat_oleh)
VALUES ('0044059204', 'Dewi Lestari', 'M.Kom.', 'dewi.lestari@prodi.example.ac.id',
        (SELECT id FROM kelompok_keahlian WHERE kode = 'SIT'),
        (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id'));
INSERT INTO riwayat_pendidikan_dosen (dosen_id, jenjang, program_studi, institusi, tahun_masuk, tahun_lulus)
VALUES ((SELECT id FROM dosen WHERE nidn = '0044059204'),
        'S2', 'Sistem Informasi', 'Universitas Contoh A', 2014, 2016);
INSERT INTO riwayat_jabatan_fungsional (dosen_id, jabatan, nomor_sk, tmt)
VALUES ((SELECT id FROM dosen WHERE nidn = '0044059204'),
        'Asisten Ahli', 'SK-099/2023', DATE '2023-01-01');
UPDATE dosen SET no_telepon = '+62 812-0000-1111'
 WHERE nidn = '0044059204';
DELETE FROM dosen WHERE nidn = '0044059204';          -- UI wajib konfirmasi sebelum ini
SELECT count(*) AS sisa_riwayat_pendidikan_yatim       -- 0 (ON DELETE CASCADE)
  FROM riwayat_pendidikan_dosen WHERE dosen_id NOT IN (SELECT id FROM dosen);
ROLLBACK;

-- 5.3 Validasi di database:
--   * NIDN duplikat   -> error 23505 (unique_violation), tangkap di backend
--   * NIDN bukan 10 digit / field wajib kosong -> error 23514 (check_violation)
--   Contoh (hapus tanda komentar untuk mencoba; lalu jalankan ROLLBACK;):
--   INSERT INTO dosen (nidn, nama) VALUES ('0011028801', 'Duplikat');
--   INSERT INTO dosen (nidn, nama) VALUES ('123', 'NIDN Pendek');


-- #####################################################################
-- PB-06 · PENCARIAN & FILTER DOSEN (publik)
-- #####################################################################

-- 6.1 Cari nama + filter kelompok keahlian + pagination (12 per halaman)
--     Backend: ($1::text IS NULL OR nama ILIKE '%' || $1 || '%')
--          AND ($2::bigint IS NULL OR kelompok_keahlian_id = $2)
--     (escape karakter % dan _ pada input pencarian)
SELECT id, nama_lengkap, jabatan_fungsional, kelompok_keahlian, foto_path
  FROM v_dosen_publik
 WHERE nama ILIKE '%' || 'budi' || '%'
   AND kelompok_keahlian_id = (SELECT id FROM kelompok_keahlian WHERE kode = 'RPL')
 ORDER BY nama
 LIMIT 12 OFFSET 0;

-- 6.2 Tanpa hasil -> 0 baris: UI menampilkan "Dosen tidak ditemukan".
SELECT count(*) AS jumlah_hasil
  FROM v_dosen_publik
 WHERE nama ILIKE '%' || 'tidak-ada-nama-ini' || '%';

-- 6.3 Isi dropdown filter kelompok keahlian (+ jumlah dosen aktif)
SELECT k.id, k.kode, k.nama, count(d.id) AS jumlah_dosen
  FROM kelompok_keahlian k
  LEFT JOIN dosen d ON d.kelompok_keahlian_id = k.id AND d.aktif
 GROUP BY k.id
 ORDER BY k.nama;


-- #####################################################################
-- PB-07 · PROFIL DETAIL DOSEN (publik)
-- #####################################################################

-- 7.1 Data diri + foto + tautan SINTA/Scopus (tautan NULL = jangan ditampilkan)
SELECT nama_lengkap, nidn, email, jabatan_fungsional, kelompok_keahlian,
       bidang_keahlian, foto_path, sinta_id, scopus_id, tautan_sinta, tautan_scopus,
       skor_sinta_keseluruhan, sinta_diperbarui_pada,
       scopus_h_index, scopus_diperbarui_pada
  FROM v_dosen_publik
 WHERE id = (SELECT id FROM dosen WHERE nidn = '0011028801');

-- 7.2 Isi semua tab rekam jejak. Tab yang tidak muncul di hasil = kosong
--     -> UI menampilkan "Belum ada data".
SELECT tab, judul, keterangan, tahun
  FROM v_rekam_jejak_dosen
 WHERE dosen_id = (SELECT id FROM dosen WHERE nidn = '0011028801')
 ORDER BY tab, tahun DESC, judul;


-- #####################################################################
-- PB-08 · EDIT PROFIL DOSEN MANDIRI
-- #####################################################################

-- 8.1 Otorisasi: TRUE hanya untuk profil milik sendiri (atau admin)
SELECT fn_dosen_boleh_ubah(u.id, d_sendiri.id) AS boleh_ubah_profil_sendiri,
       fn_dosen_boleh_ubah(u.id, d_lain.id)    AS boleh_ubah_profil_orang_lain,
       fn_dosen_boleh_ubah(a.id, d_lain.id)    AS admin_boleh_ubah_siapa_saja
  FROM users u,
       users a,
       (SELECT id FROM dosen WHERE nidn = '0011028801') d_sendiri,
       (SELECT id FROM dosen WHERE nidn = '0022039002') d_lain
 WHERE lower(u.email) = 'budi.santoso@prodi.example.ac.id'
   AND lower(a.email) = 'admin@prodi.example.ac.id';

-- 8.2 Simpan perubahan profil sendiri (kondisi user_id mengunci ke pemilik)
BEGIN;
UPDATE dosen
   SET bidang_keahlian = 'Rekayasa perangkat lunak, DevOps',
       biografi        = 'Dosen RPL dengan minat pada otomasi pengujian.',
       no_telepon      = '+62 812-3456-7890'
 WHERE user_id = (SELECT id FROM users WHERE lower(email) = 'budi.santoso@prodi.example.ac.id')
RETURNING id, nama, bidang_keahlian, updated_at;
ROLLBACK;

-- 8.3 Ganti foto: hanya berkas berjenis 'foto' (JPG/PNG <= 2 MB) yang diterima.
--     Mengarahkan foto_id ke PDF -> error 23514 dari trigger.
--   UPDATE dosen SET foto_id = (SELECT id FROM berkas WHERE jenis = 'dokumen' LIMIT 1)
--    WHERE nidn = '0011028801';


-- #####################################################################
-- PB-17 · PENGAJUAN RISET, PUBLIKASI, PkM, HKI (oleh dosen)
-- #####################################################################

-- 17.1 Dosen mengajukan penelitian baru -> otomatis 'menunggu'
BEGIN;
INSERT INTO penelitian (dosen_id, judul, skema, tahun, dibuat_oleh, bukti_berkas_id)
VALUES ((SELECT id FROM dosen WHERE nidn = '0011028801'),
        'Observabilitas pada Layanan Mikro', 'internal', 2025,
        (SELECT id FROM users WHERE lower(email) = 'budi.santoso@prodi.example.ac.id'),
        (SELECT id FROM berkas WHERE nama_tersimpan = 'a1b2c3d4-0003.pdf'));
SELECT jenis, judul, status FROM v_pengajuan_dosen
 WHERE dosen_id = (SELECT id FROM dosen WHERE nidn = '0011028801')
 ORDER BY created_at DESC, id DESC;
ROLLBACK;

-- 17.2 Dosen melihat status semua pengajuannya (+ alasan bila ditolak)
SELECT jenis, judul, tahun, status, catatan_penolakan, diverifikasi_pada
  FROM v_pengajuan_dosen
 WHERE dosen_id = (SELECT id FROM dosen WHERE nidn = '0022039002')
 ORDER BY created_at DESC, id DESC;

-- 17.3 Field wajib: judul kosong / skema di luar daftar / tahun di luar rentang
--      -> error 23514. Contoh (hapus komentar untuk mencoba, lalu ROLLBACK;):
--   INSERT INTO penelitian (dosen_id, judul, skema, tahun, dibuat_oleh)
--   VALUES (1, '', 'internal', 2025, 1);


-- #####################################################################
-- PB-18 · VERIFIKASI PENGAJUAN DOSEN (admin)
-- #####################################################################

-- 18.1 Antrean menunggu verifikasi (terlama dulu)
SELECT jenis, id, nama_dosen, judul, tahun, created_at
  FROM v_pengajuan_dosen
 WHERE status = 'menunggu'
 ORDER BY created_at, id;

-- 18.2 Tolak (catatan wajib) lalu dosen mengajukan ulang -> kembali 'menunggu'
BEGIN;
SELECT fn_verifikasi_pengajuan(
         'publikasi',
         (SELECT id FROM publikasi WHERE status = 'menunggu' ORDER BY id LIMIT 1),
         (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id'),
         'ditolak', 'Bukti publikasi belum terlampir.') AS berhasil_ditolak;
SELECT jenis, judul, status, catatan_penolakan, diverifikasi_pada
  FROM v_pengajuan_dosen WHERE jenis = 'publikasi' AND status = 'ditolak';
UPDATE publikasi SET status = 'menunggu' WHERE status = 'ditolak'
   AND judul LIKE 'Klasifikasi Teks%';                 -- pengajuan ulang oleh dosen
SELECT status, catatan_penolakan, diverifikasi_oleh
  FROM publikasi WHERE judul LIKE 'Klasifikasi Teks%';
ROLLBACK;

-- 18.3 Setujui -> langsung muncul di view publik (PB-19) & profil dosen (PB-07)
BEGIN;
SELECT fn_verifikasi_pengajuan(
         'publikasi',
         (SELECT id FROM publikasi WHERE status = 'menunggu' ORDER BY id LIMIT 1),
         (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id'),
         'disetujui') AS berhasil_disetujui;
SELECT judul, nama_dosen, tahun FROM v_publikasi_publik ORDER BY tahun DESC;
ROLLBACK;
-- Menolak TANPA catatan -> error 23514 'Catatan penolakan wajib diisi'.
-- Pengguna tanpa izin riset.verifikasi -> error 42501.


-- #####################################################################
-- PB-19 · HALAMAN RISET PUBLIK
-- #####################################################################

-- 19.1 Roadmap penelitian prodi
SELECT r.tema, r.deskripsi, r.tahun_mulai, r.tahun_selesai, k.nama AS kelompok_keahlian
  FROM roadmap_penelitian r
  LEFT JOIN kelompok_keahlian k ON k.id = r.kelompok_keahlian_id
 WHERE r.aktif
 ORDER BY r.tahun_mulai, r.urutan;

-- 19.2 Penelitian terverifikasi, filter tahun ATAU kelompok keahlian
--      Backend: ($1::int IS NULL OR tahun = $1)
--           AND ($2::bigint IS NULL OR kelompok_keahlian_id = $2)
SELECT judul, nama_dosen, tahun, kelompok_keahlian
  FROM v_penelitian_publik
 WHERE tahun = 2024
 ORDER BY tahun DESC, judul;

SELECT judul, nama_dosen, tahun, indeksasi, nama_media
  FROM v_publikasi_publik
 WHERE kelompok_keahlian_id = (SELECT id FROM kelompok_keahlian WHERE kode = 'RPL')
 ORDER BY tahun DESC, judul;

-- 19.3 Pilihan tahun untuk dropdown filter
SELECT DISTINCT tahun FROM v_penelitian_publik
UNION
SELECT DISTINCT tahun FROM v_publikasi_publik
 ORDER BY tahun DESC;


-- #####################################################################
-- PB-26 · DASHBOARD KELENGKAPAN DATA (admin saja)
-- #####################################################################

-- 26.0 Otorisasi: backend cek dulu fn_punya_izin(user, 'dashboard.lihat')

-- 26.1 Persentase kelengkapan per modul pendukung akreditasi
SELECT kode, nama, total, lengkap, belum_lengkap, persen_lengkap, rute_halaman
  FROM v_dashboard_kelengkapan
 ORDER BY urutan;

-- 26.2 Data yang belum lengkap + tautan ke halaman terkait
SELECT nama AS dosen, nama_modul, rute_halaman || '/' || dosen_id AS tautan
  FROM v_dosen_belum_lengkap
 ORDER BY nama, nama_modul;

-- 26.3 Aktivitas terbaru
SELECT l.created_at, COALESCE(u.nama, '(pengguna dihapus)') AS pengguna,
       l.aksi, l.modul, l.deskripsi
  FROM log_aktivitas l
  LEFT JOIN users u ON u.id = l.user_id
 ORDER BY l.created_at DESC, l.id DESC
 LIMIT 10;


-- #####################################################################
-- PB-28 · UNGGAH FILE DENGAN VALIDASI
-- #####################################################################

-- 28.1 Simpan metadata file valid (nama disimpan = hasil sanitasi/UUID dari backend)
BEGIN;
INSERT INTO berkas (nama_asli, nama_tersimpan, path_penyimpanan, jenis, mime_type,
                    ekstensi, ukuran_byte, checksum_sha256, diunggah_oleh)
VALUES ('Foto Profil Saya (1).JPG', 'f47ac10b-58cc-4372-a567-0e02b2c3d479.jpg',
        'uploads/foto/f47ac10b-58cc-4372-a567-0e02b2c3d479.jpg', 'foto', 'image/jpeg',
        'jpg', 500000, repeat('d', 64),
        (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id'))
RETURNING id, nama_asli, nama_tersimpan, ukuran_byte;
ROLLBACK;

-- 28.2 Penolakan otomatis oleh database (backend tetap cek dulu agar pesan jelas):
--   * foto > 2 MB, PDF > 5 MB, atau format selain JPG/PNG/PDF -> 23514 (ck_berkas_foto/dokumen)
--   * nama_tersimpan memuat '/' atau '..' (path traversal)   -> 23514
--   Contoh (hapus komentar, lalu ROLLBACK;):
--   INSERT INTO berkas (nama_asli, nama_tersimpan, path_penyimpanan, jenis, mime_type,
--                       ekstensi, ukuran_byte)
--   VALUES ('besar.jpg', 'x1.jpg', 'uploads/foto/x1.jpg', 'foto', 'image/jpeg', 'jpg', 3000000);

-- 28.3 File dapat dilihat / diunduh kembali
SELECT nama_asli AS nama_unduhan, path_penyimpanan, mime_type, ukuran_byte
  FROM berkas
 WHERE id = (SELECT id FROM berkas WHERE nama_tersimpan = 'a1b2c3d4-0003.pdf');


-- #####################################################################
-- PB-31 · PEMBARUAN DATA SINTA & SCOPUS
-- #####################################################################

-- 31.1 Dosen yang punya ID untuk disinkronkan
SELECT id, nama, sinta_id, scopus_id
  FROM dosen
 WHERE aktif AND (sinta_id IS NOT NULL OR scopus_id IS NOT NULL)
 ORDER BY nama;

-- 31.2 Sinkronisasi BERHASIL: upsert skor + upsert publikasi + catat riwayat
BEGIN;
INSERT INTO metrik_penulis (dosen_id, sumber, skor_keseluruhan, skor_3_tahun,
                            jumlah_dokumen, jumlah_sitasi, diperbarui_pada)
VALUES ((SELECT id FROM dosen WHERE nidn = '0011028801'), 'sinta', 1300.00, 450.00, 19, 40, now())
ON CONFLICT (dosen_id, sumber) DO UPDATE
   SET skor_keseluruhan = EXCLUDED.skor_keseluruhan,
       skor_3_tahun     = EXCLUDED.skor_3_tahun,
       jumlah_dokumen   = EXCLUDED.jumlah_dokumen,
       jumlah_sitasi    = EXCLUDED.jumlah_sitasi,
       diperbarui_pada  = EXCLUDED.diperbarui_pada;

INSERT INTO publikasi (dosen_id, judul, jenis, nama_media, tahun, indeksasi, jumlah_sitasi,
                       sumber, id_eksternal, disinkronkan_pada, status,
                       diverifikasi_oleh, diverifikasi_pada, dibuat_oleh)
VALUES ((SELECT id FROM dosen WHERE nidn = '0011028801'),
        'Model Prediksi Kelulusan Mahasiswa dengan Pohon Keputusan', 'prosiding',
        'Prosiding Seminar Informatika Contoh', 2022, 'sinta_4', 5,
        'sinta', 'GAR-7001', now(), 'disetujui',
        (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id'), now(),
        (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id'))
ON CONFLICT (dosen_id, sumber, id_eksternal) DO UPDATE
   SET jumlah_sitasi = EXCLUDED.jumlah_sitasi, disinkronkan_pada = EXCLUDED.disinkronkan_pada;

INSERT INTO sinkronisasi_eksternal (dosen_id, sumber, status, publikasi_baru, publikasi_diperbarui,
                                    dijalankan_oleh, selesai_pada)
VALUES ((SELECT id FROM dosen WHERE nidn = '0011028801'), 'sinta', 'berhasil', 0, 1,
        (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id'), now());

SELECT skor_sinta_keseluruhan, sinta_diperbarui_pada FROM v_dosen_publik
 WHERE nidn = '0011028801';                               -- tampil di profil dosen
ROLLBACK;

-- 31.3 Sinkronisasi GAGAL (ID tidak valid / sumber down): hanya catat riwayat,
--      data lama di metrik_penulis & publikasi TIDAK disentuh.
BEGIN;
INSERT INTO sinkronisasi_eksternal (dosen_id, sumber, status, jenis_galat, pesan_error,
                                    dijalankan_oleh, selesai_pada)
VALUES ((SELECT id FROM dosen WHERE nidn = '0011028801'), 'scopus', 'gagal', 'sumber_tidak_tersedia',
        'Layanan Scopus tidak dapat diakses (timeout).',
        (SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id'), now());
SELECT s.status, s.pesan_error, m.h_index AS h_index_lama_tetap_ada, m.diperbarui_pada
  FROM sinkronisasi_eksternal s
  JOIN metrik_penulis m ON m.dosen_id = s.dosen_id AND m.sumber = s.sumber
 WHERE s.dosen_id = (SELECT id FROM dosen WHERE nidn = '0011028801')
   AND s.sumber = 'scopus'
 ORDER BY s.id DESC LIMIT 1;
ROLLBACK;

-- 31.4 Riwayat sinkronisasi terakhir per dosen/sumber (untuk pesan error di UI)
SELECT DISTINCT ON (s.dosen_id, s.sumber)
       d.nama, s.sumber, s.status, s.jenis_galat, s.pesan_error, s.mulai_pada
  FROM sinkronisasi_eksternal s
  JOIN dosen d ON d.id = s.dosen_id
 ORDER BY s.dosen_id, s.sumber, s.mulai_pada DESC, s.id DESC;


-- #####################################################################
-- PB-32 · UNGGAH BANYAK FILE SEKALIGUS
-- #####################################################################

-- 32.1 Mulai batch + daftar file (semua 'menunggu'), lalu tiap file diproses
--      sendiri-sendiri; kegagalan satu file tidak menghentikan yang lain.
BEGIN;
INSERT INTO batch_unggah (diunggah_oleh)
VALUES ((SELECT id FROM users WHERE lower(email) = 'admin@prodi.example.ac.id'));

INSERT INTO batch_unggah_item (batch_id, nama_asli, mime_type, ukuran_byte)
SELECT (SELECT max(id) FROM batch_unggah), v.nama, v.mime, v.ukuran
  FROM (VALUES ('a.jpg', 'image/jpeg', 100000),
               ('b.exe', 'application/x-msdownload', 200000),
               ('c.pdf', 'application/pdf', 300000)) AS v (nama, mime, ukuran);

UPDATE batch_unggah_item SET status = 'berhasil'
 WHERE batch_id = (SELECT max(id) FROM batch_unggah) AND nama_asli = 'a.jpg';
UPDATE batch_unggah_item SET status = 'gagal',
       pesan_error = 'Format file tidak diizinkan.'
 WHERE batch_id = (SELECT max(id) FROM batch_unggah) AND nama_asli = 'b.exe';
UPDATE batch_unggah_item SET status = 'berhasil'
 WHERE batch_id = (SELECT max(id) FROM batch_unggah) AND nama_asli = 'c.pdf';
UPDATE batch_unggah SET selesai_pada = now() WHERE id = (SELECT max(id) FROM batch_unggah);

-- 32.2 Progres + daftar berhasil/gagal
SELECT * FROM v_batch_unggah_ringkasan WHERE batch_id = (SELECT max(id) FROM batch_unggah);
SELECT nama_asli, status, pesan_error FROM batch_unggah_item
 WHERE batch_id = (SELECT max(id) FROM batch_unggah) ORDER BY id;
ROLLBACK;


-- #####################################################################
-- PB-33 · REKAM JEJAK BUKU DOSEN
-- #####################################################################

-- 33.1 Tambah, ubah, hapus buku milik sendiri (filter dosen_id dari sesi, bukan dari input)
BEGIN;
INSERT INTO buku (dosen_id, judul, penerbit, tahun, isbn)
VALUES ((SELECT id FROM dosen WHERE user_id =
          (SELECT id FROM users WHERE lower(email) = 'siti.rahma@prodi.example.ac.id')),
        'Pengantar Pembelajaran Mesin', 'Penerbit Contoh', 2024, '9786021234574');
UPDATE buku SET penerbit = 'Penerbit Contoh Nusantara'
 WHERE judul = 'Pengantar Pembelajaran Mesin'
   AND dosen_id = (SELECT id FROM dosen WHERE nidn = '0022039002');
SELECT tab, judul, keterangan, tahun FROM v_rekam_jejak_dosen        -- tampil di profil (PB-07)
 WHERE tab = 'buku' AND dosen_id = (SELECT id FROM dosen WHERE nidn = '0022039002');
DELETE FROM buku WHERE judul = 'Pengantar Pembelajaran Mesin'
   AND dosen_id = (SELECT id FROM dosen WHERE nidn = '0022039002');
ROLLBACK;

-- 33.2 Validasi: judul/penerbit/tahun wajib; ISBN harus 10 atau 13 digit
--      (boleh tanda hubung/spasi); ISBN ganda untuk dosen yang sama ditolak.
--   INSERT INTO buku (dosen_id, judul, penerbit, tahun, isbn)
--   VALUES (1, 'Judul', 'Penerbit', 2024, '12345');          -- 23514
