-- =====================================================================
-- V2 · FUNGSI, TRIGGER, VIEW, SEED (PostgreSQL 16/17)
-- Gabungan V2 modul inti (akun/dosen/riset) + V2 modul lain
-- (mahasiswa/alumni/kegiatan/...) + tambahan dari ERD & SRS (UC-01..UC-12).
-- Tidak butuh DELIMITER; bisa dijalankan utuh di pgAdmin Query Tool
-- SETELAH V0__inti_akun_dosen_riset.sql DAN V1__tabel_modul.sql sukses.
--
-- Kode galat khusus (backend memetakan ke HTTP 409/422):
--   PD001 pendaftaran tidak dibuka   PD002 batas waktu lewat   PD003 kuota penuh
--   TR001 periode tracer tidak aktif TR002 alumni bukan sasaran periode
--   DS001 kolom perubahan profil dosen tidak diizinkan
-- =====================================================================

BEGIN;

-- ---------------------------------------------------------------------
-- 1. UTILITAS UMUM · updated_at otomatis
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_set_updated_at() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  NEW.updated_at := now();
  RETURN NEW;
END;
$$;

-- Dipasang otomatis ke SEMUA tabel yang punya kolom updated_at (V0 + V1),
-- jadi tabel baru tidak perlu didaftarkan manual.
DO $$
DECLARE t text;
BEGIN
  FOR t IN
    SELECT c.table_name
      FROM information_schema.columns c
      JOIN information_schema.tables tb
        ON tb.table_schema = c.table_schema AND tb.table_name = c.table_name
     WHERE c.table_schema = current_schema()
       AND c.column_name = 'updated_at'
       AND tb.table_type = 'BASE TABLE'
  LOOP
    EXECUTE format(
      'CREATE TRIGGER trg_%1$s_bu_updated BEFORE UPDATE ON %1$I
         FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at()', t);
  END LOOP;
END $$;

-- ---------------------------------------------------------------------
-- 2. PB-03 / PB-04 · Hak akses & sesi
--    Dipakai backend di setiap endpoint admin: token valid + peran berwenang.
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_punya_izin(p_user_id BIGINT, p_kode_izin VARCHAR)
RETURNS BOOLEAN
LANGUAGE sql STABLE AS $$
  SELECT EXISTS (
    SELECT 1
      FROM users u
      JOIN role_permissions rp ON rp.role_id = u.role_id
      JOIN permissions p       ON p.id = rp.permission_id
     WHERE u.id = p_user_id
       AND u.aktif
       AND p.kode = p_kode_izin
  );
$$;

-- Mengembalikan user_id bila token (hash SHA-256 hex) valid, selain itu NULL.
CREATE OR REPLACE FUNCTION fn_sesi_valid(p_token_hash VARCHAR)
RETURNS BIGINT
LANGUAGE sql STABLE AS $$
  SELECT s.user_id
    FROM sesi_login s
    JOIN users u ON u.id = s.user_id
   WHERE s.token_hash = p_token_hash
     AND s.dicabut_pada IS NULL
     AND s.kedaluwarsa_pada > now()
     AND u.aktif;
$$;

-- Logout: mencabut sesi. Mengembalikan jumlah sesi yang dicabut (0 atau 1).
CREATE OR REPLACE FUNCTION fn_logout(p_token_hash VARCHAR) RETURNS INTEGER
LANGUAGE plpgsql AS $$
DECLARE
  v_n INTEGER;
BEGIN
  UPDATE sesi_login
     SET dicabut_pada = now()
   WHERE token_hash = p_token_hash
     AND dicabut_pada IS NULL;
  GET DIAGNOSTICS v_n = ROW_COUNT;
  RETURN v_n;
END;
$$;

-- Pembersihan berkala sesi lama (kedaluwarsa/dicabut > p_hari hari).
CREATE OR REPLACE FUNCTION fn_bersihkan_sesi(p_hari INTEGER DEFAULT 30) RETURNS INTEGER
LANGUAGE plpgsql AS $$
DECLARE
  v_n INTEGER;
BEGIN
  DELETE FROM sesi_login
   WHERE COALESCE(dicabut_pada, kedaluwarsa_pada) < now() - make_interval(days => p_hari);
  GET DIAGNOSTICS v_n = ROW_COUNT;
  RETURN v_n;
END;
$$;

-- ---------------------------------------------------------------------
-- 3. PB-08 · Dosen hanya boleh mengubah profilnya sendiri
--    TRUE bila: punya izin dosen.kelola (admin)
--           ATAU punya dosen.ubah_sendiri DAN dosen.user_id = pengguna itu.
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_dosen_boleh_ubah(p_user_id BIGINT, p_dosen_id BIGINT)
RETURNS BOOLEAN
LANGUAGE sql STABLE AS $$
  SELECT fn_punya_izin(p_user_id, 'dosen.kelola')
      OR (fn_punya_izin(p_user_id, 'dosen.ubah_sendiri')
          AND EXISTS (SELECT 1 FROM dosen d
                       WHERE d.id = p_dosen_id AND d.user_id = p_user_id));
$$;

-- ---------------------------------------------------------------------
-- 4. PB-07 / PB-08 / PB-28 · foto dosen wajib berkas berjenis 'foto'
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_validasi_foto_dosen() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.foto_id IS NOT NULL THEN
    PERFORM 1 FROM berkas WHERE id = NEW.foto_id AND jenis = 'foto';
    IF NOT FOUND THEN
      RAISE EXCEPTION 'foto_id % bukan berkas berjenis foto (hanya JPG/PNG)', NEW.foto_id
        USING ERRCODE = 'check_violation';
    END IF;
  END IF;
  RETURN NEW;
END;
$$;

CREATE TRIGGER trg_dosen_biu_foto
  BEFORE INSERT OR UPDATE OF foto_id ON dosen
  FOR EACH ROW EXECUTE FUNCTION fn_validasi_foto_dosen();

-- ---------------------------------------------------------------------
-- 5. PB-17 / PB-18 · Alur verifikasi pengajuan dosen
--    Dipasang di penelitian, publikasi, pkm, hki, prestasi (UC-07) dan
--    pengajuan_perubahan_dosen (UC-03) — kolomnya seragam.
--    - Status berubah -> diverifikasi_pada = now()
--    - Kembali ke 'menunggu' (diajukan ulang) -> catatan & verifikator dikosongkan
--    - Disetujui -> catatan penolakan dikosongkan
--    (catatan wajib saat 'ditolak' dijaga CHECK ck_<tabel>_tolak)
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_atur_verifikasi() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.status IS DISTINCT FROM OLD.status THEN
    IF NEW.status = 'menunggu' THEN
      NEW.catatan_penolakan := NULL;
      NEW.diverifikasi_oleh := NULL;
      NEW.diverifikasi_pada := NULL;
    ELSE
      NEW.diverifikasi_pada := now();
      IF NEW.status = 'disetujui' THEN
        NEW.catatan_penolakan := NULL;
      END IF;
    END IF;
  END IF;
  RETURN NEW;
END;
$$;

CREATE TRIGGER trg_penelitian_bu_verifikasi
  BEFORE UPDATE ON penelitian FOR EACH ROW EXECUTE FUNCTION fn_atur_verifikasi();
CREATE TRIGGER trg_publikasi_bu_verifikasi
  BEFORE UPDATE ON publikasi  FOR EACH ROW EXECUTE FUNCTION fn_atur_verifikasi();
CREATE TRIGGER trg_pkm_bu_verifikasi
  BEFORE UPDATE ON pkm        FOR EACH ROW EXECUTE FUNCTION fn_atur_verifikasi();
CREATE TRIGGER trg_hki_bu_verifikasi
  BEFORE UPDATE ON hki        FOR EACH ROW EXECUTE FUNCTION fn_atur_verifikasi();
CREATE TRIGGER trg_prestasi_bu_verifikasi
  BEFORE UPDATE ON prestasi   FOR EACH ROW EXECUTE FUNCTION fn_atur_verifikasi();
CREATE TRIGGER trg_ppd_bu_verifikasi
  BEFORE UPDATE ON pengajuan_perubahan_dosen FOR EACH ROW EXECUTE FUNCTION fn_atur_verifikasi();

-- Catat aktivitas (PB-26 butir 3) + notifikasi (UC-12):
--  - pengajuan baru  -> log 'ajukan' + notifikasi ke semua pemegang izin verifikasi
--  - hasil verifikasi -> log 'verifikasi' + notifikasi ke pengaju (dibuat_oleh)
-- Judul diambil generik: kolom judul, nama_kegiatan (prestasi), atau "#id".
-- TG_ARGV[0] = kode izin verifikator, TG_ARGV[1] = rute admin untuk tautan.
CREATE OR REPLACE FUNCTION fn_log_pengajuan() RETURNS trigger
LANGUAGE plpgsql AS $$
DECLARE
  v_judul text := left(COALESCE(to_jsonb(NEW) ->> 'judul',
                                to_jsonb(NEW) ->> 'nama_kegiatan',
                                'perubahan profil #' || NEW.id), 200);
  v_label text := replace(TG_TABLE_NAME, '_', ' ');
BEGIN
  IF TG_OP = 'INSERT' THEN
    IF NEW.status = 'menunggu' THEN
      INSERT INTO log_aktivitas (user_id, aksi, modul, entitas_id, deskripsi)
      VALUES (NEW.dibuat_oleh, 'ajukan', TG_TABLE_NAME, NEW.id,
              left('Pengajuan ' || v_label || ': ' || v_judul, 300));
      INSERT INTO notifikasi (user_id, jenis, judul, pesan, tautan)
      SELECT u.id, 'verifikasi', 'Pengajuan baru menunggu verifikasi',
             left('Pengajuan ' || v_label || ': ' || v_judul, 500),
             TG_ARGV[1] || '/' || NEW.id
        FROM users u
       WHERE u.aktif AND fn_punya_izin(u.id, TG_ARGV[0]);
    END IF;
  ELSIF NEW.status IS DISTINCT FROM OLD.status AND NEW.status <> 'menunggu' THEN
    INSERT INTO log_aktivitas (user_id, aksi, modul, entitas_id, deskripsi)
    VALUES (NEW.diverifikasi_oleh, 'verifikasi', TG_TABLE_NAME, NEW.id,
            left('Pengajuan ' || v_label || ' ' || NEW.status || ': ' || v_judul, 300));
    INSERT INTO notifikasi (user_id, jenis, judul, pesan, tautan)
    VALUES (NEW.dibuat_oleh, 'verifikasi',
            CASE NEW.status WHEN 'disetujui' THEN 'Pengajuan disetujui' ELSE 'Pengajuan ditolak' END,
            left(v_judul || COALESCE(' — Catatan: ' || NEW.catatan_penolakan, ''), 500),
            NULL);
  END IF;
  RETURN NULL;
END;
$$;

CREATE TRIGGER trg_penelitian_aiu_log
  AFTER INSERT OR UPDATE OF status ON penelitian FOR EACH ROW
  EXECUTE FUNCTION fn_log_pengajuan('riset.verifikasi', '/admin/penelitian');
CREATE TRIGGER trg_publikasi_aiu_log
  AFTER INSERT OR UPDATE OF status ON publikasi  FOR EACH ROW
  EXECUTE FUNCTION fn_log_pengajuan('riset.verifikasi', '/admin/publikasi');
CREATE TRIGGER trg_pkm_aiu_log
  AFTER INSERT OR UPDATE OF status ON pkm        FOR EACH ROW
  EXECUTE FUNCTION fn_log_pengajuan('riset.verifikasi', '/admin/pkm');
CREATE TRIGGER trg_hki_aiu_log
  AFTER INSERT OR UPDATE OF status ON hki        FOR EACH ROW
  EXECUTE FUNCTION fn_log_pengajuan('riset.verifikasi', '/admin/hki');
CREATE TRIGGER trg_prestasi_aiu_log
  AFTER INSERT OR UPDATE OF status ON prestasi   FOR EACH ROW
  EXECUTE FUNCTION fn_log_pengajuan('prestasi.verifikasi', '/admin/prestasi');
CREATE TRIGGER trg_ppd_aiu_log
  AFTER INSERT OR UPDATE OF status ON pengajuan_perubahan_dosen FOR EACH ROW
  EXECUTE FUNCTION fn_log_pengajuan('dosen.kelola', '/admin/pengajuan-dosen');

-- Setujui / tolak satu pengajuan.
-- p_jenis: penelitian | publikasi | pkm | hki | prestasi | perubahan_dosen
-- Mengembalikan TRUE bila tepat satu baris diperbarui.
CREATE OR REPLACE FUNCTION fn_verifikasi_pengajuan(
  p_jenis     VARCHAR,
  p_id        BIGINT,
  p_admin_id  BIGINT,
  p_status    VARCHAR,
  p_catatan   VARCHAR DEFAULT NULL
) RETURNS BOOLEAN
LANGUAGE plpgsql AS $$
DECLARE
  v_n INTEGER;
BEGIN
  IF NOT fn_punya_izin(p_admin_id,
           CASE p_jenis WHEN 'prestasi'        THEN 'prestasi.verifikasi'
                        WHEN 'perubahan_dosen' THEN 'dosen.kelola'
                        ELSE 'riset.verifikasi' END) THEN
    RAISE EXCEPTION 'Pengguna % tidak berwenang memverifikasi pengajuan', p_admin_id
      USING ERRCODE = 'insufficient_privilege';
  END IF;
  IF p_status NOT IN ('disetujui','ditolak') THEN
    RAISE EXCEPTION 'Status verifikasi harus disetujui atau ditolak, bukan %', p_status
      USING ERRCODE = 'invalid_parameter_value';
  END IF;
  IF p_status = 'ditolak' AND COALESCE(btrim(p_catatan), '') = '' THEN
    RAISE EXCEPTION 'Catatan penolakan wajib diisi'
      USING ERRCODE = 'check_violation';
  END IF;

  IF p_jenis = 'penelitian' THEN
    UPDATE penelitian SET status = p_status, catatan_penolakan = p_catatan,
           diverifikasi_oleh = p_admin_id WHERE id = p_id;
  ELSIF p_jenis = 'publikasi' THEN
    UPDATE publikasi  SET status = p_status, catatan_penolakan = p_catatan,
           diverifikasi_oleh = p_admin_id WHERE id = p_id;
  ELSIF p_jenis = 'pkm' THEN
    UPDATE pkm        SET status = p_status, catatan_penolakan = p_catatan,
           diverifikasi_oleh = p_admin_id WHERE id = p_id;
  ELSIF p_jenis = 'hki' THEN
    UPDATE hki        SET status = p_status, catatan_penolakan = p_catatan,
           diverifikasi_oleh = p_admin_id WHERE id = p_id;
  ELSIF p_jenis = 'prestasi' THEN
    UPDATE prestasi   SET status = p_status, catatan_penolakan = p_catatan,
           diverifikasi_oleh = p_admin_id WHERE id = p_id;
  ELSIF p_jenis = 'perubahan_dosen' THEN
    UPDATE pengajuan_perubahan_dosen SET status = p_status, catatan_penolakan = p_catatan,
           diverifikasi_oleh = p_admin_id WHERE id = p_id AND status = 'menunggu';
  ELSE
    RAISE EXCEPTION 'Jenis pengajuan tidak dikenal: %', p_jenis
      USING ERRCODE = 'invalid_parameter_value';
  END IF;

  GET DIAGNOSTICS v_n = ROW_COUNT;
  RETURN v_n = 1;
END;
$$;

-- ---------------------------------------------------------------------
-- 5b. UC-03 · Pengajuan perubahan profil dosen
--     - Saat diajukan: hanya kolom dalam daftar putih yang boleh diubah
--       (DS001), dan nilai lama disimpan di data_sebelumnya.
--     - Saat disetujui: perubahan diterapkan ke tabel dosen.
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_ppd_kolom_boleh() RETURNS text[]
LANGUAGE sql IMMUTABLE AS $$
  SELECT ARRAY['nama','gelar_depan','gelar_belakang','jenis_kelamin','email','no_telepon',
               'kelompok_keahlian_id','bidang_keahlian','biografi','foto_id',
               'sinta_id','scopus_id','url_sinta','url_scopus','google_scholar',
               'orcid','garuda_id','tampil_email']::text[];
$$;

CREATE OR REPLACE FUNCTION fn_ppd_sebelum_ajukan() RETURNS trigger
LANGUAGE plpgsql AS $$
DECLARE
  v_salah text[];
BEGIN
  SELECT array_agg(k) INTO v_salah
    FROM jsonb_object_keys(NEW.data_perubahan) k
   WHERE k <> ALL (fn_ppd_kolom_boleh());
  IF v_salah IS NOT NULL THEN
    RAISE EXCEPTION 'Kolom tidak boleh diubah lewat pengajuan: %', array_to_string(v_salah, ', ')
      USING ERRCODE = 'DS001';
  END IF;

  SELECT jsonb_object_agg(k, to_jsonb(d) -> k) INTO NEW.data_sebelumnya
    FROM dosen d, jsonb_object_keys(NEW.data_perubahan) k
   WHERE d.id = NEW.dosen_id;
  RETURN NEW;
END;
$$;

CREATE TRIGGER trg_ppd_bi_ajukan
  BEFORE INSERT ON pengajuan_perubahan_dosen
  FOR EACH ROW EXECUTE FUNCTION fn_ppd_sebelum_ajukan();

CREATE OR REPLACE FUNCTION fn_ppd_terapkan() RETURNS trigger
LANGUAGE plpgsql AS $$
DECLARE
  r dosen%ROWTYPE;
BEGIN
  -- gabungkan baris dosen saat ini dengan JSON perubahan
  SELECT (jsonb_populate_record(d, NEW.data_perubahan)).* INTO r
    FROM dosen d WHERE d.id = NEW.dosen_id;

  UPDATE dosen SET
    nama = r.nama, gelar_depan = r.gelar_depan, gelar_belakang = r.gelar_belakang,
    jenis_kelamin = r.jenis_kelamin, email = r.email, no_telepon = r.no_telepon,
    kelompok_keahlian_id = r.kelompok_keahlian_id, bidang_keahlian = r.bidang_keahlian,
    biografi = r.biografi, foto_id = r.foto_id, sinta_id = r.sinta_id, scopus_id = r.scopus_id,
    url_sinta = r.url_sinta, url_scopus = r.url_scopus, google_scholar = r.google_scholar,
    orcid = r.orcid, garuda_id = r.garuda_id, tampil_email = r.tampil_email
  WHERE id = NEW.dosen_id;
  RETURN NULL;
END;
$$;

CREATE TRIGGER trg_ppd_au_terapkan
  AFTER UPDATE OF status ON pengajuan_perubahan_dosen
  FOR EACH ROW WHEN (NEW.status = 'disetujui' AND OLD.status = 'menunggu')
  EXECUTE FUNCTION fn_ppd_terapkan();

-- ---------------------------------------------------------------------
-- 6. VIEW · halaman publik dosen (PB-06, PB-07, PB-31)
--    Tanpa data pribadi (NIP, telepon tidak ditampilkan).
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_dosen_publik AS
SELECT d.id,
       d.nidn,
       d.nama,
       concat(CASE WHEN d.gelar_depan    IS NOT NULL THEN d.gelar_depan || ' ' END,
              d.nama,
              CASE WHEN d.gelar_belakang IS NOT NULL THEN ', ' || d.gelar_belakang END) AS nama_lengkap,
       CASE WHEN d.tampil_email THEN d.email END AS email,   -- hanya bila diizinkan
       d.jenis_kelamin,
       d.bidang_keahlian,
       d.biografi,
       d.kelompok_keahlian_id,
       k.nama              AS kelompok_keahlian,
       jf.jabatan          AS jabatan_fungsional,
       f.path_penyimpanan  AS foto_path,
       d.sinta_id,
       d.scopus_id,
       d.url_sinta         AS tautan_sinta,
       d.url_scopus        AS tautan_scopus,
       d.google_scholar    AS tautan_google_scholar,
       d.orcid,
       ms.skor_keseluruhan AS skor_sinta_keseluruhan,
       ms.skor_3_tahun     AS skor_sinta_3_tahun,
       ms.diperbarui_pada  AS sinta_diperbarui_pada,
       mc.h_index          AS scopus_h_index,
       mc.jumlah_dokumen   AS scopus_jumlah_dokumen,
       mc.jumlah_sitasi    AS scopus_jumlah_sitasi,
       mc.diperbarui_pada  AS scopus_diperbarui_pada
  FROM dosen d
  LEFT JOIN kelompok_keahlian k ON k.id = d.kelompok_keahlian_id
  LEFT JOIN berkas f            ON f.id = d.foto_id
  LEFT JOIN LATERAL (
        SELECT j.jabatan
          FROM riwayat_jabatan_fungsional j
         WHERE j.dosen_id = d.id
         ORDER BY j.tmt DESC, j.id DESC
         LIMIT 1
       ) jf ON TRUE
  LEFT JOIN metrik_penulis ms ON ms.dosen_id = d.id AND ms.sumber = 'sinta'
  LEFT JOIN metrik_penulis mc ON mc.dosen_id = d.id AND mc.sumber = 'scopus'
 WHERE d.aktif AND d.tampil_publik;

-- Rekam jejak profil dosen. Kolom `tab` = pengelompokan tab di profil:
-- pendidikan | jabatan | penelitian | publikasi | pkm | hki | buku
-- Hanya data berstatus 'disetujui' yang muncul (pendidikan, jabatan, buku: semua).
CREATE OR REPLACE VIEW v_rekam_jejak_dosen AS
SELECT r.dosen_id, 'pendidikan'::text AS tab, r.id AS sumber_id,
       (r.jenjang || ' ' || r.program_studi)::text AS judul,
       r.institusi::text AS keterangan,
       r.tahun_lulus AS tahun
  FROM riwayat_pendidikan_dosen r
UNION ALL
SELECT j.dosen_id, 'jabatan'::text, j.id,
       j.jabatan::text,
       j.nomor_sk::text,
       EXTRACT(YEAR FROM j.tmt)::smallint
  FROM riwayat_jabatan_fungsional j
UNION ALL
SELECT p.dosen_id, 'penelitian'::text, p.id,
       p.judul::text,
       p.skema::text,
       p.tahun
  FROM penelitian p WHERE p.status = 'disetujui'
UNION ALL
SELECT p.dosen_id, 'publikasi'::text, p.id,
       p.judul::text,
       p.nama_media::text,
       p.tahun
  FROM publikasi p WHERE p.status = 'disetujui'
UNION ALL
SELECT p.dosen_id, 'pkm'::text, p.id,
       p.judul::text,
       p.mitra::text,
       p.tahun
  FROM pkm p WHERE p.status = 'disetujui'
UNION ALL
SELECT h.dosen_id, 'hki'::text, h.id,
       h.judul::text,
       (h.jenis || ' ' || h.nomor_pendaftaran)::text,
       h.tahun
  FROM hki h WHERE h.status = 'disetujui'
UNION ALL
SELECT b.dosen_id, 'buku'::text, b.id,
       b.judul::text,
       b.penerbit::text,
       b.tahun
  FROM buku b;

-- ---------------------------------------------------------------------
-- 7. VIEW · riset publik & antrean verifikasi (PB-18, PB-19)
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_penelitian_publik AS
SELECT p.id, p.judul, p.skema, p.tahun, p.abstrak, p.tautan, p.roadmap_id,
       p.dosen_id, d.nama AS nama_dosen,
       d.kelompok_keahlian_id, k.nama AS kelompok_keahlian
  FROM penelitian p
  JOIN dosen d                  ON d.id = p.dosen_id
  LEFT JOIN kelompok_keahlian k ON k.id = d.kelompok_keahlian_id
 WHERE p.status = 'disetujui';

CREATE OR REPLACE VIEW v_pkm_publik AS
SELECT p.id, p.judul, p.mitra, p.lokasi, p.tahun, p.deskripsi, p.tautan,
       p.dosen_id, d.nama AS nama_dosen
  FROM pkm p
  JOIN dosen d ON d.id = p.dosen_id
 WHERE p.status = 'disetujui';

-- Anggota tim (UC-05) untuk ditampilkan di detail penelitian / PkM
CREATE OR REPLACE VIEW v_anggota_riset AS
SELECT a.id, a.penelitian_id, a.pkm_id, a.peran, a.urutan,
       COALESCE(d.nama, m.nama, a.nama_luar) AS nama,
       CASE WHEN a.dosen_id IS NOT NULL THEN 'dosen'
            WHEN a.mahasiswa_id IS NOT NULL THEN 'mahasiswa'
            ELSE 'luar' END AS jenis_anggota
  FROM anggota_riset a
  LEFT JOIN dosen d     ON d.id = a.dosen_id
  LEFT JOIN mahasiswa m ON m.id = a.mahasiswa_id;

CREATE OR REPLACE VIEW v_publikasi_publik AS
SELECT p.id, p.judul, p.jenis, p.nama_media, p.penerbit, p.tahun, p.doi, p.tautan,
       p.indeksasi, p.kuartil, p.jumlah_sitasi, p.sumber, p.disinkronkan_pada,
       p.dosen_id, d.nama AS nama_dosen,
       d.kelompok_keahlian_id, k.nama AS kelompok_keahlian
  FROM publikasi p
  JOIN dosen d                  ON d.id = p.dosen_id
  LEFT JOIN kelompok_keahlian k ON k.id = d.kelompok_keahlian_id
 WHERE p.status = 'disetujui';

-- Semua pengajuan dosen (semua status). Antrean admin: WHERE status = 'menunggu'.
-- Dosen melihat status & alasan penolakan miliknya: WHERE dosen_id = ...
CREATE OR REPLACE VIEW v_pengajuan_dosen AS
SELECT 'penelitian'::text AS jenis, p.id, p.dosen_id, d.nama AS nama_dosen,
       p.judul::text AS judul, p.tahun, p.status, p.catatan_penolakan,
       p.diverifikasi_oleh, p.diverifikasi_pada, p.dibuat_oleh, p.created_at
  FROM penelitian p JOIN dosen d ON d.id = p.dosen_id
UNION ALL
SELECT 'publikasi'::text, p.id, p.dosen_id, d.nama,
       p.judul::text, p.tahun, p.status, p.catatan_penolakan,
       p.diverifikasi_oleh, p.diverifikasi_pada, p.dibuat_oleh, p.created_at
  FROM publikasi p JOIN dosen d ON d.id = p.dosen_id
UNION ALL
SELECT 'pkm'::text, p.id, p.dosen_id, d.nama,
       p.judul::text, p.tahun, p.status, p.catatan_penolakan,
       p.diverifikasi_oleh, p.diverifikasi_pada, p.dibuat_oleh, p.created_at
  FROM pkm p JOIN dosen d ON d.id = p.dosen_id
UNION ALL
SELECT 'hki'::text, p.id, p.dosen_id, d.nama,
       p.judul::text, p.tahun, p.status, p.catatan_penolakan,
       p.diverifikasi_oleh, p.diverifikasi_pada, p.dibuat_oleh, p.created_at
  FROM hki p JOIN dosen d ON d.id = p.dosen_id;

-- Antrean pengajuan perubahan profil dosen (UC-03)
CREATE OR REPLACE VIEW v_pengajuan_perubahan_dosen AS
SELECT p.id, p.dosen_id, d.nama AS nama_dosen, d.nidn,
       p.data_perubahan, p.data_sebelumnya, p.alasan,
       p.status, p.catatan_penolakan, p.diverifikasi_oleh, p.diverifikasi_pada,
       p.created_at
  FROM pengajuan_perubahan_dosen p
  JOIN dosen d ON d.id = p.dosen_id;

-- ---------------------------------------------------------------------
-- 8. VIEW · progres unggah banyak file (PB-32)
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_batch_unggah_ringkasan AS
SELECT b.id AS batch_id,
       b.diunggah_oleh,
       b.created_at,
       b.selesai_pada,
       count(i.id)                                              AS total_file,
       count(i.id) FILTER (WHERE i.status = 'berhasil')         AS berhasil,
       count(i.id) FILTER (WHERE i.status = 'gagal')            AS gagal,
       count(i.id) FILTER (WHERE i.status IN ('menunggu','diproses')) AS belum_selesai,
       CASE WHEN count(i.id) = 0 THEN 0
            ELSE round(100.0 * count(i.id) FILTER (WHERE i.status IN ('berhasil','gagal'))
                       / count(i.id), 0)
       END AS progres_persen
  FROM batch_unggah b
  LEFT JOIN batch_unggah_item i ON i.batch_id = b.id
 GROUP BY b.id;

-- ---------------------------------------------------------------------
-- 9. VIEW · dashboard kelengkapan data (PB-26)
--    Definisi "lengkap" (per dosen aktif):
--      dosen_profil     : email, kelompok keahlian, foto, bidang keahlian terisi
--      dosen_pendidikan : >= 1 riwayat pendidikan
--      dosen_jabatan    : >= 1 riwayat jabatan fungsional
--      dosen_penelitian / dosen_publikasi / dosen_pkm : >= 1 data 'disetujui'
--    Modul PB lain (mahasiswa, prestasi, tugas akhir, alumni, dst.) ditambahkan
--    dengan satu SELECT lagi di CTE `hitung` + satu baris di modul_akreditasi.
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_kelengkapan_dosen AS
SELECT d.id   AS dosen_id,
       d.nama AS nama,
       (d.email IS NOT NULL
        AND d.kelompok_keahlian_id IS NOT NULL
        AND d.foto_id IS NOT NULL
        AND NULLIF(btrim(d.bidang_keahlian), '') IS NOT NULL) AS profil_lengkap,
       EXISTS (SELECT 1 FROM riwayat_pendidikan_dosen x WHERE x.dosen_id = d.id)   AS punya_pendidikan,
       EXISTS (SELECT 1 FROM riwayat_jabatan_fungsional x WHERE x.dosen_id = d.id) AS punya_jabatan,
       EXISTS (SELECT 1 FROM penelitian x WHERE x.dosen_id = d.id AND x.status = 'disetujui') AS punya_penelitian,
       EXISTS (SELECT 1 FROM publikasi  x WHERE x.dosen_id = d.id AND x.status = 'disetujui') AS punya_publikasi,
       EXISTS (SELECT 1 FROM pkm        x WHERE x.dosen_id = d.id AND x.status = 'disetujui') AS punya_pkm
  FROM dosen d
 WHERE d.aktif;

-- Persentase kelengkapan per dosen (ERD: dosen.persentase_kelengkapan,
-- UC-02). Dihitung, tidak disimpan, supaya tidak pernah basi.
CREATE OR REPLACE VIEW v_persen_kelengkapan_dosen AS
SELECT k.*,
       round(100.0 * ( k.profil_lengkap::int + k.punya_pendidikan::int + k.punya_jabatan::int
                     + k.punya_penelitian::int + k.punya_publikasi::int + k.punya_pkm::int) / 6, 0)
         AS persen_kelengkapan
  FROM v_kelengkapan_dosen k;

CREATE OR REPLACE VIEW v_dashboard_kelengkapan AS
WITH hitung AS (
  SELECT 'dosen_profil'::text AS kode, count(*) AS total,
         count(*) FILTER (WHERE profil_lengkap)    AS lengkap FROM v_kelengkapan_dosen
  UNION ALL
  SELECT 'dosen_pendidikan'::text, count(*),
         count(*) FILTER (WHERE punya_pendidikan)  FROM v_kelengkapan_dosen
  UNION ALL
  SELECT 'dosen_jabatan'::text, count(*),
         count(*) FILTER (WHERE punya_jabatan)     FROM v_kelengkapan_dosen
  UNION ALL
  SELECT 'dosen_penelitian'::text, count(*),
         count(*) FILTER (WHERE punya_penelitian)  FROM v_kelengkapan_dosen
  UNION ALL
  SELECT 'dosen_publikasi'::text, count(*),
         count(*) FILTER (WHERE punya_publikasi)   FROM v_kelengkapan_dosen
  UNION ALL
  SELECT 'dosen_pkm'::text, count(*),
         count(*) FILTER (WHERE punya_pkm)         FROM v_kelengkapan_dosen
  UNION ALL
  -- mahasiswa aktif: dosen wali & peminatan terisi
  SELECT 'mahasiswa_data'::text, count(*),
         count(*) FILTER (WHERE dosen_wali_id IS NOT NULL AND peminatan_id IS NOT NULL)
    FROM mahasiswa WHERE status = 'aktif'
  UNION ALL
  -- alumni yang sudah mengisi tracer (periode terakhir)
  SELECT 'alumni_tracer'::text, count(*),
         count(*) FILTER (WHERE status_tracer = 'sudah_isi')  FROM alumni
)
SELECT m.kode,
       m.nama,
       m.rute_halaman,
       m.urutan,
       h.total,
       h.lengkap,
       (h.total - h.lengkap) AS belum_lengkap,
       CASE WHEN h.total = 0 THEN 0
            ELSE round(100.0 * h.lengkap / h.total, 2)
       END AS persen_lengkap
  FROM modul_akreditasi m
  JOIN hitung h ON h.kode = m.kode
 WHERE m.aktif;

-- Data yang BELUM lengkap, per dosen per modul. Frontend membuat tautan dari
-- rute_halaman + dosen_id (mis. /admin/dosen/{dosen_id}).
CREATE OR REPLACE VIEW v_dosen_belum_lengkap AS
SELECT k.dosen_id,
       k.nama,
       m.kode         AS kode_modul,
       m.nama         AS nama_modul,
       m.rute_halaman
  FROM v_kelengkapan_dosen k
 CROSS JOIN LATERAL (VALUES
        ('dosen_profil',     k.profil_lengkap),
        ('dosen_pendidikan', k.punya_pendidikan),
        ('dosen_jabatan',    k.punya_jabatan),
        ('dosen_penelitian', k.punya_penelitian),
        ('dosen_publikasi',  k.punya_publikasi),
        ('dosen_pkm',        k.punya_pkm)
       ) AS c (kode, lengkap)
  JOIN modul_akreditasi m ON m.kode = c.kode AND m.aktif
 WHERE NOT c.lengkap;

-- =====================================================================
-- 10. MODUL MAHASISWA, ALUMNI, KEGIATAN, LOWONGAN (dari V2 modul)
-- =====================================================================
-- ---------------------------------------------------------------------
-- PB-23 · Auto-buat alumni saat status mahasiswa menjadi 'lulus'
-- Idempoten: ON CONFLICT DO NOTHING menahan alumni ganda (UNIQUE
-- mahasiswa_id & nim). tahun_lulus default tahun berjalan; admin dapat
-- mengoreksinya di form alumni. Jika status dikembalikan dari 'lulus',
-- data alumni TIDAK dihapus (agar data tracer tidak hilang).
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_buat_alumni() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  INSERT INTO alumni (mahasiswa_id, nim, nama, angkatan, tahun_lulus, ipk_akhir)
  VALUES (NEW.id, NEW.nim, NEW.nama, NEW.angkatan,
          EXTRACT(YEAR FROM CURRENT_DATE)::smallint, NEW.ipk)
  ON CONFLICT DO NOTHING;
  RETURN NULL;
END $$;

CREATE TRIGGER trg_mahasiswa_ai_alumni
  AFTER INSERT ON mahasiswa
  FOR EACH ROW WHEN (NEW.status = 'lulus')
  EXECUTE FUNCTION fn_buat_alumni();

CREATE TRIGGER trg_mahasiswa_au_alumni
  AFTER UPDATE OF status ON mahasiswa
  FOR EACH ROW WHEN (NEW.status = 'lulus' AND OLD.status IS DISTINCT FROM 'lulus')
  EXECUTE FUNCTION fn_buat_alumni();

-- ---------------------------------------------------------------------
-- PB-21 · Pendaftaran ditolak bila tidak dibuka / batas waktu lewat /
-- kuota penuh. Baris kegiatan dikunci (FOR UPDATE) sehingga dua pendaftar
-- bersamaan tidak sama-sama lolos pada kuota terakhir.
-- SQLSTATE khusus agar backend mudah memetakan ke HTTP 409:
--   PD001 = pendaftaran tidak dibuka   PD002 = batas waktu lewat
--   PD003 = kuota penuh
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_validasi_pendaftaran() RETURNS trigger
LANGUAGE plpgsql AS $$
DECLARE
  v_status text;
  v_buka   boolean;
  v_kuota  integer;
  v_batas  timestamptz;
  v_terisi integer;
BEGIN
  SELECT k.status, k.buka_pendaftaran, k.kuota, COALESCE(k.batas_pendaftaran, k.mulai)
    INTO v_status, v_buka, v_kuota, v_batas
    FROM kegiatan k WHERE k.id = NEW.kegiatan_id
     FOR UPDATE;

  IF NOT FOUND THEN
    RETURN NEW;   -- biarkan FK yang menolak kegiatan tidak ada
  END IF;

  IF v_status <> 'terbit' OR NOT v_buka THEN
    RAISE EXCEPTION 'Pendaftaran kegiatan tidak dibuka' USING ERRCODE = 'PD001';
  END IF;

  IF now() > v_batas THEN
    RAISE EXCEPTION 'Batas waktu pendaftaran sudah lewat' USING ERRCODE = 'PD002';
  END IF;

  IF v_kuota IS NOT NULL THEN
    SELECT count(*) INTO v_terisi
      FROM peserta_kegiatan p
     WHERE p.kegiatan_id = NEW.kegiatan_id AND p.status <> 'batal';
    IF v_terisi >= v_kuota THEN
      RAISE EXCEPTION 'Kuota pendaftaran sudah penuh' USING ERRCODE = 'PD003';
    END IF;
  END IF;

  RETURN NEW;
END $$;

CREATE TRIGGER trg_peserta_bi_validasi
  BEFORE INSERT ON peserta_kegiatan
  FOR EACH ROW EXECUTE FUNCTION fn_validasi_pendaftaran();

-- ---------------------------------------------------------------------
-- PB-25 · Auto-arsip lowongan lewat tanggal tutup.
-- PostgreSQL tidak punya EVENT bawaan. Pilih salah satu:
--   (a) pg_cron:  SELECT cron.schedule('arsip-lowongan','5 0 * * *',
--                   'SELECT arsipkan_lowongan_kedaluwarsa()');
--   (b) cron di backend (mis. node-cron) memanggil fungsi ini tiap hari.
-- Tanpa keduanya halaman publik TETAP benar, karena v_lowongan_publik
-- juga memfilter tanggal_tutup >= CURRENT_DATE.
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION arsipkan_lowongan_kedaluwarsa() RETURNS integer
LANGUAGE plpgsql AS $$
DECLARE n integer;
BEGIN
  UPDATE lowongan SET status = 'arsip'
   WHERE status = 'tayang' AND tanggal_tutup < CURRENT_DATE;
  GET DIAGNOSTICS n = ROW_COUNT;
  RETURN n;
END $$;

-- =====================================================================
-- VIEW (hanya kolom aman untuk publik; tanpa NIM/IPK/kontak)
-- =====================================================================

-- PB-16 · Statistik mahasiswa per angkatan
CREATE OR REPLACE VIEW v_statistik_angkatan AS
SELECT angkatan,
       count(*)                                  AS total,
       count(*) FILTER (WHERE status = 'aktif')  AS aktif,
       count(*) FILTER (WHERE status = 'lulus')  AS lulus
  FROM mahasiswa
 GROUP BY angkatan;

-- PB-35 · Ringkasan jumlah mahasiswa aktif & alumni
CREATE OR REPLACE VIEW v_statistik_ringkasan AS
SELECT (SELECT count(*) FROM mahasiswa WHERE status = 'aktif') AS mahasiswa_aktif,
       (SELECT count(*) FROM alumni)                           AS total_alumni;

-- PB-35 · Kepakaran dosen per kelompok keahlian
CREATE OR REPLACE VIEW v_statistik_kepakaran AS
SELECT kk.id, kk.kode, kk.nama, count(d.id) AS jumlah_dosen
  FROM kelompok_keahlian kk
  LEFT JOIN dosen d ON d.kelompok_keahlian_id = kk.id AND d.aktif AND d.tampil_publik
 GROUP BY kk.id, kk.kode, kk.nama;

-- PB-14 · Prestasi yang boleh tampil publik (hanya yang disetujui)
CREATE OR REPLACE VIEW v_prestasi_publik AS
SELECT p.id, p.nama_kegiatan, p.penyelenggara, p.tingkat, p.kategori,
       p.peringkat, p.tanggal, p.tautan_portofolio,
       (SELECT string_agg(m.nama, ', ' ORDER BY m.nama)
          FROM prestasi_mahasiswa pm
          JOIN mahasiswa m ON m.id = pm.mahasiswa_id
         WHERE pm.prestasi_id = p.id) AS nama_mahasiswa
  FROM prestasi p
 WHERE p.status = 'disetujui';

-- PB-25 · Lowongan aktif untuk publik
CREATE OR REPLACE VIEW v_lowongan_publik AS
SELECT id, posisi, perusahaan, logo_berkas_id, jenis, lokasi,
       tanggal_tutup, tautan_lamaran, sumber, deskripsi
  FROM lowongan
 WHERE status = 'tayang' AND tanggal_tutup >= CURRENT_DATE;

-- PB-24 · Periode tracer yang sedang bisa diisi
CREATE OR REPLACE VIEW v_tracer_aktif AS
SELECT *
  FROM tracer_periode
 WHERE status = 'aktif' AND CURRENT_DATE BETWEEN tanggal_buka AND tanggal_tutup;

-- PB-27 · Pengingat akreditasi: muncul 6 bulan sebelum berakhir dan
-- tetap muncul selama akreditasi aktif belum diganti/diperbarui.
CREATE OR REPLACE VIEW v_pengingat_akreditasi AS
SELECT id, peringkat, lembaga, nomor_sk, berlaku_sampai,
       (berlaku_sampai - CURRENT_DATE) AS sisa_hari
  FROM akreditasi
 WHERE aktif AND pengingat_aktif
   AND CURRENT_DATE >= (berlaku_sampai - INTERVAL '6 months')::date;

-- PB-09/10 · Versi VMTS yang sedang aktif (halaman publik)
CREATE OR REPLACE VIEW v_vmts_aktif AS
SELECT * FROM vmts_versi WHERE is_aktif;

-- =====================================================================
-- 11. TAMBAHAN DARI ERD & SRS
-- =====================================================================

-- ---------------------------------------------------------------------
-- 11.1 UC-01 · Aktifkan / pulihkan versi VMTS dalam satu panggilan
--      (memindahkan flag is_aktif; dua UPDATE dalam satu transaksi).
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_aktifkan_vmts(p_versi_id BIGINT) RETURNS BOOLEAN
LANGUAGE plpgsql AS $$
BEGIN
  PERFORM 1 FROM vmts_versi WHERE id = p_versi_id;
  IF NOT FOUND THEN
    RETURN FALSE;
  END IF;
  UPDATE vmts_versi SET is_aktif = FALSE WHERE is_aktif AND id <> p_versi_id;
  UPDATE vmts_versi SET is_aktif = TRUE  WHERE id = p_versi_id;
  RETURN TRUE;
END $$;

-- Riwayat versi untuk halaman admin (siapa mengubah, kapan)
CREATE OR REPLACE VIEW v_riwayat_vmts AS
SELECT v.id, v.nomor_versi, v.is_aktif, v.catatan_perubahan,
       v.dibuat_pada, u.nama AS diubah_oleh, v.dipulihkan_dari
  FROM vmts_versi v
  JOIN users u ON u.id = v.dibuat_oleh;

-- Struktur organisasi dengan nama pejabat yang sudah di-resolve
CREATE OR REPLACE VIEW v_struktur_organisasi AS
SELECT s.id, s.jabatan, s.urutan,
       COALESCE(CASE WHEN d.id IS NOT NULL THEN
                  concat_ws(' ', d.gelar_depan, d.nama) || COALESCE(', ' || d.gelar_belakang, '')
                END,
                t.nama, s.tendik_nama) AS nama_pejabat,
       s.dosen_id, s.tendik_id,
       COALESCE(fd.path_penyimpanan, ft.path_penyimpanan) AS foto_path
  FROM struktur_organisasi s
  LEFT JOIN dosen d   ON d.id = s.dosen_id
  LEFT JOIN tendik t  ON t.id = s.tendik_id
  LEFT JOIN berkas fd ON fd.id = d.foto_id
  LEFT JOIN berkas ft ON ft.id = t.foto_id;

-- ---------------------------------------------------------------------
-- 11.2 UC-06 · Kode pendaftaran & e-sertifikat otomatis
--   kode_pendaftaran : REG-<yymmdd>-<id 5 digit>       (saat daftar)
--   nomor_sertifikat : <id>/SERT/IF-DEL/KEG-<kegiatan>/<tahun>
--                      (saat hadir = TRUE DAN kegiatan.e_sertifikat)
--   File PDF dibuat backend lalu disimpan di sertifikat_berkas_id.
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_kode_pendaftaran() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.kode_pendaftaran IS NULL THEN
    NEW.kode_pendaftaran := 'REG-' || to_char(now(), 'YYMMDD') || '-' || lpad(NEW.id::text, 5, '0');
  END IF;
  RETURN NEW;
END $$;

CREATE TRIGGER trg_peserta_bi_kode
  BEFORE INSERT ON peserta_kegiatan
  FOR EACH ROW EXECUTE FUNCTION fn_kode_pendaftaran();

CREATE OR REPLACE FUNCTION fn_kehadiran_peserta() RETURNS trigger
LANGUAGE plpgsql AS $$
DECLARE
  v_esert boolean;
  v_mulai timestamptz;
BEGIN
  IF NEW.hadir AND NOT OLD.hadir THEN
    NEW.waktu_hadir := COALESCE(NEW.waktu_hadir, now());
    IF NEW.status = 'terdaftar' THEN
      NEW.status := 'terverifikasi';
    END IF;
    SELECT k.e_sertifikat, k.mulai INTO v_esert, v_mulai
      FROM kegiatan k WHERE k.id = NEW.kegiatan_id;
    IF v_esert AND NEW.nomor_sertifikat IS NULL THEN
      NEW.nomor_sertifikat := lpad(NEW.id::text, 5, '0') || '/SERT/IF-DEL/KEG-'
                              || NEW.kegiatan_id || '/' || to_char(v_mulai, 'YYYY');
    END IF;
  END IF;
  RETURN NEW;
END $$;

CREATE TRIGGER trg_peserta_bu_hadir
  BEFORE UPDATE OF hadir ON peserta_kegiatan
  FOR EACH ROW EXECUTE FUNCTION fn_kehadiran_peserta();

-- Notifikasi ke pembuat kegiatan saat ada pendaftar baru
CREATE OR REPLACE FUNCTION fn_notif_pendaftar() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  INSERT INTO notifikasi (user_id, jenis, judul, pesan, tautan)
  SELECT k.dibuat_oleh, 'pendaftaran', 'Pendaftar baru',
         left(NEW.nama || ' mendaftar ' || k.judul, 500),
         '/admin/kegiatan/' || k.id || '/peserta'
    FROM kegiatan k WHERE k.id = NEW.kegiatan_id;
  RETURN NULL;
END $$;

CREATE TRIGGER trg_peserta_ai_notif
  AFTER INSERT ON peserta_kegiatan
  FOR EACH ROW EXECUTE FUNCTION fn_notif_pendaftar();

-- Tanggal terbit otomatis saat status menjadi 'terbit'
CREATE OR REPLACE FUNCTION fn_set_diterbitkan() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.status = 'terbit' AND NEW.diterbitkan_pada IS NULL THEN
    NEW.diterbitkan_pada := now();
  END IF;
  RETURN NEW;
END $$;

CREATE TRIGGER trg_kegiatan_biu_terbit
  BEFORE INSERT OR UPDATE OF status ON kegiatan   FOR EACH ROW EXECUTE FUNCTION fn_set_diterbitkan();
CREATE TRIGGER trg_berita_biu_terbit
  BEFORE INSERT OR UPDATE OF status ON berita     FOR EACH ROW EXECUTE FUNCTION fn_set_diterbitkan();
CREATE TRIGGER trg_pengumuman_biu_terbit
  BEFORE INSERT OR UPDATE OF status ON pengumuman FOR EACH ROW EXECUTE FUNCTION fn_set_diterbitkan();

-- Kegiatan publik + sisa kuota (halaman Kegiatan & Detail Kegiatan)
CREATE OR REPLACE VIEW v_kegiatan_publik AS
SELECT k.id, k.judul, k.slug, k.kategori, k.mulai, k.selesai, k.mode,
       k.lokasi_tautan, k.penyelenggara, k.pembicara, k.mitra, k.sasaran,
       k.deskripsi, k.tautan_rekaman, k.tampil_beranda, k.e_sertifikat,
       p.path_penyimpanan AS poster_path,
       k.kuota,
       (SELECT count(*) FROM peserta_kegiatan x
         WHERE x.kegiatan_id = k.id AND x.status <> 'batal') AS jumlah_pendaftar,
       CASE WHEN k.kuota IS NULL THEN NULL
            ELSE GREATEST(k.kuota - (SELECT count(*) FROM peserta_kegiatan x
                                      WHERE x.kegiatan_id = k.id AND x.status <> 'batal'), 0)
       END AS sisa_kuota,
       (k.buka_pendaftaran
        AND now() <= COALESCE(k.batas_pendaftaran, k.mulai)) AS pendaftaran_dibuka,
       k.diterbitkan_pada
  FROM kegiatan k
  LEFT JOIN berkas p ON p.id = k.poster_berkas_id
 WHERE k.status = 'terbit';

-- Cek e-sertifikat oleh peserta (cari dengan kode pendaftaran / nomor sertifikat)
CREATE OR REPLACE VIEW v_sertifikat_peserta AS
SELECT pk.kode_pendaftaran, pk.nomor_sertifikat, pk.nama, k.judul AS kegiatan,
       k.mulai, b.path_penyimpanan AS sertifikat_path
  FROM peserta_kegiatan pk
  JOIN kegiatan k     ON k.id = pk.kegiatan_id
  LEFT JOIN berkas b  ON b.id = pk.sertifikat_berkas_id
 WHERE pk.nomor_sertifikat IS NOT NULL;

-- ---------------------------------------------------------------------
-- 11.3 UC-09 · Tracer study
--   - Verifikasi alumni: NIM + tahun lulus -> alumni_id (NULL bila tidak cocok)
--   - Respons hanya diterima di periode aktif & untuk alumni sasaran
--   - Setelah mengisi: alumni.status_tracer = 'sudah_isi', undangan = 'diisi',
--     dan ringkasan karier alumni diperbarui dari jawaban terbaru
--   - Periode baru diaktifkan -> alumni sasaran kembali 'belum_isi'
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_cari_alumni_tracer(p_nim VARCHAR, p_tahun_lulus SMALLINT)
RETURNS BIGINT
LANGUAGE sql STABLE AS $$
  SELECT a.id FROM alumni a
   WHERE a.nim = btrim(p_nim) AND a.tahun_lulus = p_tahun_lulus;
$$;

CREATE OR REPLACE FUNCTION fn_validasi_respons_tracer() RETURNS trigger
LANGUAGE plpgsql AS $$
DECLARE
  v_dari  smallint;
  v_sampai smallint;
  v_lulus smallint;
BEGIN
  SELECT p.tahun_lulus_dari, p.tahun_lulus_sampai INTO v_dari, v_sampai
    FROM v_tracer_aktif p WHERE p.id = NEW.periode_id;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'Periode tracer study tidak sedang dibuka' USING ERRCODE = 'TR001';
  END IF;

  SELECT a.tahun_lulus INTO v_lulus FROM alumni a WHERE a.id = NEW.alumni_id;
  IF v_lulus IS NULL OR v_lulus NOT BETWEEN v_dari AND v_sampai THEN
    RAISE EXCEPTION 'Alumni bukan sasaran periode ini (lulusan % - %)', v_dari, v_sampai
      USING ERRCODE = 'TR002';
  END IF;
  RETURN NEW;
END $$;

CREATE TRIGGER trg_tracer_respons_bi_validasi
  BEFORE INSERT ON tracer_respons
  FOR EACH ROW EXECUTE FUNCTION fn_validasi_respons_tracer();

CREATE OR REPLACE FUNCTION fn_setelah_isi_tracer() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  UPDATE alumni
     SET status_tracer       = 'sudah_isi',
         terakhir_isi_tracer = NEW.diisi_pada,
         status_kerja        = COALESCE(NEW.status_kerja, status_kerja),
         masa_tunggu_bulan   = COALESCE(NEW.masa_tunggu_bulan, masa_tunggu_bulan),
         kesesuaian_bidang   = COALESCE(NEW.kesesuaian_bidang, kesesuaian_bidang)
   WHERE id = NEW.alumni_id;

  UPDATE tracer_undangan SET status = 'diisi'
   WHERE periode_id = NEW.periode_id AND alumni_id = NEW.alumni_id;
  RETURN NULL;
END $$;

CREATE TRIGGER trg_tracer_respons_ai_status
  AFTER INSERT ON tracer_respons
  FOR EACH ROW EXECUTE FUNCTION fn_setelah_isi_tracer();

CREATE OR REPLACE FUNCTION fn_buka_periode_tracer() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  UPDATE alumni a
     SET status_tracer = 'belum_isi'
   WHERE a.tahun_lulus BETWEEN NEW.tahun_lulus_dari AND NEW.tahun_lulus_sampai
     AND NOT EXISTS (SELECT 1 FROM tracer_respons r
                      WHERE r.periode_id = NEW.id AND r.alumni_id = a.id);
  RETURN NULL;
END $$;

CREATE TRIGGER trg_tracer_periode_aiu_aktif
  AFTER INSERT OR UPDATE OF status ON tracer_periode
  FOR EACH ROW WHEN (NEW.status = 'aktif')
  EXECUTE FUNCTION fn_buka_periode_tracer();

-- Rekap per periode (UC-09 "rekap & ekspor"). Gaji hanya agregat.
CREATE OR REPLACE VIEW v_rekap_tracer AS
SELECT p.id AS periode_id, p.nama AS periode, p.status,
       p.tahun_lulus_dari, p.tahun_lulus_sampai,
       (SELECT count(*) FROM alumni a
         WHERE a.tahun_lulus BETWEEN p.tahun_lulus_dari AND p.tahun_lulus_sampai) AS jumlah_sasaran,
       count(r.id)                                                     AS jumlah_responden,
       round(avg(r.masa_tunggu_bulan), 1)                              AS rata_masa_tunggu_bulan,
       count(r.id) FILTER (WHERE r.status_kerja = 'bekerja')           AS bekerja,
       count(r.id) FILTER (WHERE r.status_kerja = 'wirausaha')         AS wirausaha,
       count(r.id) FILTER (WHERE r.status_kerja = 'studi_lanjut')      AS studi_lanjut,
       count(r.id) FILTER (WHERE r.status_kerja = 'mencari_kerja')     AS mencari_kerja,
       count(r.id) FILTER (WHERE r.kesesuaian_bidang IN ('sangat_sesuai','sesuai')) AS sesuai_bidang,
       count(r.id) FILTER (WHERE r.masa_tunggu_bulan <= 6)             AS tunggu_maks_6_bulan
  FROM tracer_periode p
  LEFT JOIN tracer_respons r ON r.periode_id = p.id
 GROUP BY p.id;

-- Data mentah untuk ekspor Excel/CSV: satu baris per jawaban
CREATE OR REPLACE VIEW v_ekspor_tracer AS
SELECT r.periode_id, a.nim, a.nama, a.angkatan, a.tahun_lulus,
       r.diisi_pada, r.status_kerja, r.masa_tunggu_bulan, r.kesesuaian_bidang, r.rentang_gaji,
       q.urutan AS no_pertanyaan, q.teks AS pertanyaan, j.nilai AS jawaban
  FROM tracer_respons r
  JOIN alumni a              ON a.id = r.alumni_id
  LEFT JOIN tracer_jawaban j ON j.respons_id = r.id
  LEFT JOIN tracer_pertanyaan q ON q.id = j.pertanyaan_id;

-- Angka untuk halaman publik Alumni (periode terbaru yang diterbitkan)
CREATE OR REPLACE VIEW v_tracer_publik AS
SELECT * FROM v_rekap_tracer
 WHERE status = 'diterbitkan'
 ORDER BY tahun_lulus_sampai DESC
 LIMIT 1;

-- Cerita alumni untuk halaman publik (tanpa kontak/IPK/NIM)
CREATE OR REPLACE VIEW v_alumni_publik AS
SELECT a.id, a.nama, a.angkatan, a.tahun_lulus, a.instansi, a.jabatan, a.kota,
       a.testimoni, a.linkedin, f.path_penyimpanan AS foto_path
  FROM alumni a
  LEFT JOIN berkas f ON f.id = a.foto_id
 WHERE a.tampil_cerita AND a.testimoni IS NOT NULL;

-- ---------------------------------------------------------------------
-- 11.4 UC-10 · Rekap survei pengguna lulusan per aspek
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_rekap_survei_pengguna AS
SELECT s.periode_id, n.aspek,
       count(*)                                  AS jumlah_penilai,
       round(avg(n.skor), 2)                     AS rata_skor,
       count(*) FILTER (WHERE n.skor = 4)        AS sangat_baik,
       count(*) FILTER (WHERE n.skor = 3)        AS baik,
       count(*) FILTER (WHERE n.skor = 2)        AS cukup,
       count(*) FILTER (WHERE n.skor = 1)        AS kurang
  FROM survei_pengguna s
  JOIN survei_pengguna_nilai n ON n.survei_id = s.id
 GROUP BY s.periode_id, n.aspek;

-- ---------------------------------------------------------------------
-- 11.5 Formulir layanan · nomor tiket LYN-<yymmdd>-<id 5 digit>
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_nomor_tiket() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  IF NEW.nomor_tiket IS NULL THEN
    NEW.nomor_tiket := 'LYN-' || to_char(now(), 'YYMMDD') || '-' || lpad(NEW.id::text, 5, '0');
  END IF;
  RETURN NEW;
END $$;

CREATE TRIGGER trg_layanan_bi_tiket
  BEFORE INSERT ON pengajuan_layanan
  FOR EACH ROW EXECUTE FUNCTION fn_nomor_tiket();

CREATE OR REPLACE FUNCTION fn_notif_layanan() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
  INSERT INTO notifikasi (user_id, jenis, judul, pesan, tautan)
  SELECT u.id, 'info', 'Formulir layanan baru',
         left(NEW.nomor_tiket || ' · ' || NEW.jenis || ' dari ' || NEW.nama, 500),
         '/admin/layanan/' || NEW.id
    FROM users u
   WHERE u.aktif AND fn_punya_izin(u.id, 'layanan.kelola');
  RETURN NULL;
END $$;

CREATE TRIGGER trg_layanan_ai_notif
  AFTER INSERT ON pengajuan_layanan
  FOR EACH ROW EXECUTE FUNCTION fn_notif_layanan();

-- ---------------------------------------------------------------------
-- 11.6 VIEW publik lain: kurikulum aktif, pengampu, kalender, dokumen mutu,
--      karya mahasiswa, berita & pengumuman
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_kurikulum_aktif AS
SELECT k.id AS kurikulum_id, k.nama AS kurikulum, k.tahun_berlaku,
       km.semester, mk.id AS mata_kuliah_id, mk.kode, mk.nama, mk.sks, mk.sifat,
       mk.deskripsi, r.path_penyimpanan AS rps_path
  FROM kurikulum k
  JOIN kurikulum_mk km ON km.kurikulum_id = k.id
  JOIN mata_kuliah mk  ON mk.id = km.mata_kuliah_id
  LEFT JOIN berkas r   ON r.id = mk.rps_berkas_id
 WHERE k.aktif;

CREATE OR REPLACE VIEW v_pengampu_dosen AS
SELECT p.dosen_id, p.tahun_akademik, p.periode, p.koordinator,
       mk.id AS mata_kuliah_id, mk.kode, mk.nama, mk.sks
  FROM pengampu p
  JOIN mata_kuliah mk ON mk.id = p.mata_kuliah_id;

CREATE OR REPLACE VIEW v_kalender_publik AS
SELECT id, tahun_akademik, periode, judul, kategori,
       tanggal_mulai, tanggal_selesai, keterangan
  FROM kalender_akademik
 WHERE status = 'terbit';

CREATE OR REPLACE VIEW v_dokumen_mutu_publik AS
SELECT d.id, d.nomor_dokumen, d.judul, d.kategori, d.versi, d.tanggal_berlaku,
       b.path_penyimpanan AS file_path, b.ukuran_byte
  FROM dokumen_mutu d
  JOIN berkas b ON b.id = d.berkas_id
 WHERE d.status = 'terbit' AND d.is_publik;

CREATE OR REPLACE VIEW v_karya_publik AS
SELECT k.id, k.judul, k.jenis, k.ringkasan, k.tahun, k.tautan,
       g.path_penyimpanan AS gambar_path,
       (SELECT string_agg(m.nama, ', ' ORDER BY m.nama)
          FROM karya_mahasiswa_anggota ka
          JOIN mahasiswa m ON m.id = ka.mahasiswa_id
         WHERE ka.karya_id = k.id) AS nama_mahasiswa
  FROM karya_mahasiswa k
  LEFT JOIN berkas g ON g.id = k.gambar_berkas_id
 WHERE k.status = 'terbit';

CREATE OR REPLACE VIEW v_berita_publik AS
SELECT b.id, b.judul, b.slug, b.kategori, b.ringkasan, b.isi, b.diterbitkan_pada,
       g.path_penyimpanan AS gambar_path, u.nama AS penulis
  FROM berita b
  JOIN users u       ON u.id = b.penulis_id
  LEFT JOIN berkas g ON g.id = b.gambar_berkas_id
 WHERE b.status = 'terbit';

CREATE OR REPLACE VIEW v_pengumuman_publik AS
SELECT p.id, p.judul, p.slug, p.isi, p.penting, p.berlaku_sampai, p.diterbitkan_pada,
       l.path_penyimpanan AS lampiran_path
  FROM pengumuman p
  LEFT JOIN berkas l ON l.id = p.lampiran_berkas_id
 WHERE p.status = 'terbit'
   AND (p.berlaku_sampai IS NULL OR p.berlaku_sampai >= CURRENT_DATE);

-- ---------------------------------------------------------------------
-- 12. SEED REFERENSI (idempoten)
-- ---------------------------------------------------------------------
INSERT INTO roles (kode, nama, deskripsi) VALUES
  ('super_admin','Super Admin','Mengelola seluruh data, pengguna, dan pengaturan situs'),
  ('admin',    'Admin Prodi', 'Mengelola data prodi dan verifikasi'),
  ('editor',   'Editor',      'Mengelola konten dan kegiatan'),
  ('reviewer', 'Reviewer',    'Menelaah dan menerbitkan kegiatan'),
  ('dosen',    'Dosen',       'Mengelola profil dan rekam jejak sendiri'),
  ('mahasiswa','Mahasiswa',   'Mengajukan prestasi dan melihat status validasi')
ON CONFLICT (kode) DO NOTHING;

INSERT INTO permissions (kode, nama, modul, deskripsi) VALUES
  ('dashboard.lihat',        'Lihat dashboard admin',          'dashboard',    'Akses dashboard kelengkapan data'),
  ('pengguna.kelola',        'Kelola pengguna',                'pengguna',     'Tambah/ubah/nonaktifkan akun'),
  ('dosen.kelola',           'Kelola data dosen',              'dosen',        'CRUD seluruh data dosen'),
  ('dosen.ubah_sendiri',     'Ubah profil dosen sendiri',      'dosen',        'Edit profil milik sendiri'),
  ('riset.ajukan',           'Ajukan riset/publikasi/PkM/HKI', 'riset',        'Pengajuan oleh dosen'),
  ('riset.verifikasi',       'Verifikasi pengajuan dosen',     'riset',        'Setujui/tolak pengajuan'),
  ('riset.roadmap_kelola',   'Kelola roadmap penelitian',      'riset',        'CRUD roadmap penelitian prodi'),
  ('buku.kelola_sendiri',    'Kelola buku sendiri',            'buku',         'CRUD buku milik sendiri'),
  ('berkas.unggah',          'Unggah berkas',                  'berkas',       'Unggah foto/PDF tunggal'),
  ('berkas.unggah_massal',   'Unggah banyak berkas',           'berkas',       'Unggah banyak file sekaligus'),
  ('sinta_scopus.sinkron',   'Perbarui data SINTA & Scopus',   'sinta_scopus', 'Jalankan sinkronisasi'),
  ('log.lihat',              'Lihat log aktivitas',            'log',          'Aktivitas terbaru di dashboard'),
  ('dosen.ajukan_perubahan', 'Ajukan perubahan profil',        'dosen',        'UC-03: perubahan lewat persetujuan admin'),
  ('profil.kelola',          'Kelola profil prodi & VMTS',     'profil',       'UC-01: VMTS, struktur, akreditasi'),
  ('pengaturan.kelola',      'Kelola pengaturan situs',        'pengaturan',   'Kontak, sosial media, tautan'),
  ('dokumen_mutu.kelola',    'Kelola dokumen mutu',            'dokumen_mutu', 'Unggah & terbitkan dokumen SPMI'),
  ('konten.kelola',          'Kelola berita & pengumuman',     'konten',       'CRUD berita, pengumuman, galeri'),
  ('kurikulum.kelola',       'Kelola kurikulum & kalender',    'kurikulum',    'Mata kuliah, RPS, pengampu, kalender'),
  ('mahasiswa.kelola',       'Kelola data mahasiswa',          'mahasiswa',    'UC-04: CRUD, impor CSV, sinkron SIAKAD'),
  ('prestasi.ajukan',        'Ajukan prestasi',                'prestasi',     'UC-07: oleh mahasiswa'),
  ('prestasi.verifikasi',    'Validasi prestasi',              'prestasi',     'UC-07: setujui/tolak prestasi'),
  ('kegiatan.kelola',        'Kelola kegiatan',                'kegiatan',     'UC-06: buat/ubah kegiatan & peserta'),
  ('kegiatan.review',        'Review & terbitkan kegiatan',    'kegiatan',     'Alur draf -> review -> terbit'),
  ('alumni.kelola',          'Kelola alumni & lowongan',       'alumni',       'UC-08: data alumni, lowongan'),
  ('tracer.kelola',          'Kelola tracer study',            'tracer',       'UC-09/10: periode, undangan, rekap'),
  ('layanan.kelola',         'Tangani formulir layanan',       'layanan',      'Helpdesk, surat, kerja sama, dst.')
ON CONFLICT (kode) DO NOTHING;

INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
  FROM (VALUES
        ('admin',  'dashboard.lihat'),
        ('admin',  'pengguna.kelola'),
        ('admin',  'dosen.kelola'),
        ('admin',  'riset.verifikasi'),
        ('admin',  'riset.roadmap_kelola'),
        ('admin',  'berkas.unggah'),
        ('admin',  'berkas.unggah_massal'),
        ('admin',  'sinta_scopus.sinkron'),
        ('admin',  'log.lihat'),
        ('admin',  'profil.kelola'),
        ('admin',  'pengaturan.kelola'),
        ('admin',  'dokumen_mutu.kelola'),
        ('admin',  'konten.kelola'),
        ('admin',  'kurikulum.kelola'),
        ('admin',  'mahasiswa.kelola'),
        ('admin',  'prestasi.verifikasi'),
        ('admin',  'kegiatan.kelola'),
        ('admin',  'kegiatan.review'),
        ('admin',  'alumni.kelola'),
        ('admin',  'tracer.kelola'),
        ('admin',  'layanan.kelola'),
        ('dosen',  'dosen.ajukan_perubahan'),
        ('editor', 'konten.kelola'),
        ('editor', 'kegiatan.kelola'),
        ('reviewer','kegiatan.review'),
        ('mahasiswa','prestasi.ajukan'),
        ('mahasiswa','berkas.unggah'),
        ('dosen',  'dosen.ubah_sendiri'),
        ('dosen',  'riset.ajukan'),
        ('dosen',  'buku.kelola_sendiri'),
        ('dosen',  'berkas.unggah'),
        ('editor', 'berkas.unggah')
       ) AS m (role_kode, izin_kode)
  JOIN roles r       ON r.kode = m.role_kode
  JOIN permissions p ON p.kode = m.izin_kode
ON CONFLICT DO NOTHING;

INSERT INTO kelompok_keahlian (kode, nama, deskripsi) VALUES
  ('RPL', 'Rekayasa Perangkat Lunak',        'Pengembangan, arsitektur, dan pengujian perangkat lunak'),
  ('KCD', 'Kecerdasan Buatan & Data Science', 'Pembelajaran mesin, pengolahan data, dan analitik'),
  ('JKS', 'Jaringan & Keamanan Siber',        'Infrastruktur jaringan, IoT, dan keamanan informasi'),
  ('SIT', 'Sistem Informasi & Tata Kelola TI','Sistem informasi, basis data, dan tata kelola TI')
ON CONFLICT (kode) DO NOTHING;

INSERT INTO modul_akreditasi (kode, nama, rute_halaman, urutan) VALUES
  ('dosen_profil',     'Profil Dosen',              '/admin/dosen',     1),
  ('dosen_pendidikan', 'Riwayat Pendidikan Dosen',  '/admin/dosen',     2),
  ('dosen_jabatan',    'Jabatan Fungsional Dosen',  '/admin/dosen',     3),
  ('dosen_penelitian', 'Penelitian Dosen',          '/admin/penelitian',4),
  ('dosen_publikasi',  'Publikasi Dosen',           '/admin/publikasi', 5),
  ('dosen_pkm',        'Pengabdian Masyarakat',     '/admin/pkm',       6),
  ('mahasiswa_data',   'Data Mahasiswa Aktif',      '/admin/mahasiswa', 7),
  ('alumni_tracer',    'Pengisian Tracer Alumni',   '/admin/tracer',    8)
ON CONFLICT (kode) DO NOTHING;

-- Akun admin awal (PB-03). Password awal: Admin#Prodi2026 (bcrypt cost 12).
-- WAJIB diganti setelah login pertama / sebelum deploy ke server bersama.
-- Super Admin (PB-03) mendapat SEMUA izin, termasuk izin yang ditambahkan nanti
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p
 WHERE r.kode = 'super_admin'
ON CONFLICT DO NOTHING;

-- Akun awal = Super Admin. GANTI kata sandi setelah login pertama.
INSERT INTO users (nama, email, password_hash, role_id)
SELECT 'Super Admin', 'admin@prodi.example.ac.id',
       '$2y$12$JDrrYNvO6w4Tfczr8Bxb8Ouyj0VfyC1NtI1Nx6hU/kYd5yDFqnGbu',
       r.id
  FROM roles r
 WHERE r.kode = 'super_admin'
ON CONFLICT DO NOTHING;

INSERT INTO peminatan (kode, nama) VALUES
  ('AI',     'AI & Sains Data'),
  ('RPL',    'Rekayasa Perangkat Lunak'),
  ('JARKOM', 'Jaringan & Keamanan'),
  ('IOT',    'Sistem Cerdas & IoT')
ON CONFLICT (kode) DO UPDATE SET nama = EXCLUDED.nama;

-- PB-34 · URL HIMASTI: GANTI dengan alamat resmi sebelum rilis
INSERT INTO tautan_eksternal (kode, label, url, tampil_di, buka_tab_baru, urutan) VALUES
  ('himasti', 'HIMASTI', 'https://example.org/himasti-ganti-url',
   ARRAY['menu','footer']::text[], TRUE, 10)
ON CONFLICT (kode) DO UPDATE SET label = EXCLUDED.label;

-- Pengaturan situs: satu baris awal (ubah lewat halaman admin)
INSERT INTO pengaturan_situs (id, alamat)
VALUES (1, 'Jl. Sisingamangaraja, Sitoluama, Laguboti, Toba, Sumatera Utara')
ON CONFLICT (id) DO NOTHING;

COMMIT;
