<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Label;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Halaman panel admin — SEMUA angka & tabel dibaca dari database (skema SQL V0–V2).
 * Bila tabel masih kosong, view menampilkan 0 / "Belum ada data" (partials.kosong).
 * Penyimpanan formulir (tambah/ubah) dikerjakan terpisah per modul.
 */
class HalamanController extends Controller
{
    /** Jalankan SELECT dan kembalikan Collection of stdClass. */
    private function q(string $sql, array $b = []): Collection
    {
        return collect(DB::select($sql, $b));
    }

    /** Satu angka (kolom pertama baris pertama), 0 bila kosong/NULL. */
    private function n(string $sql, array $b = []): float|int
    {
        $row = DB::selectOne($sql, $b);
        $v = $row ? array_values((array) $row)[0] : 0;
        return $v === null ? 0 : (is_numeric($v) ? $v + 0 : 0);
    }

    private function kelompokKeahlian(): Collection
    {
        return $this->q('SELECT id, kode, nama FROM kelompok_keahlian ORDER BY nama');
    }

    private function daftarDosen(): Collection
    {
        return $this->q("SELECT id, concat_ws(' ', gelar_depan, nama) || COALESCE(', ' || gelar_belakang, '') AS nama
                           FROM dosen WHERE aktif ORDER BY nama");
    }

    /* ------------------------------------------------------------------ */
    /** PB-26 · Dashboard kelengkapan data akreditasi & aktivitas terbaru (hanya untuk peran Admin / Super Admin). */
    public function dashboard()
    {
        $peranKode = request()->user()?->role?->kode;
        $adalahAdmin = in_array($peranKode, ['super_admin', 'admin'], true);

        if (! $adalahAdmin) {
            return \Inertia\Inertia::render('Admin/Dashboard', [
                'adalahAdmin' => false,
                'kpi' => [],
                'tindakan' => [],
                'kelengkapan' => [],
                'belumLengkap' => [],
                'totalBelumLengkap' => 0,
                'aktivitas' => [],
                'peran' => [],
                'urls' => [],
            ]);
        }

        $th = (int) date('Y');
        $kpi = [
            'dosen_tetap' => $this->n("SELECT count(*) FROM dosen WHERE aktif AND status_kepegawaian = 'tetap'"),
            'mhs_aktif' => $this->n("SELECT count(*) FROM mahasiswa WHERE status = 'aktif'"),
            'penelitian' => $this->n("SELECT count(*) FROM penelitian WHERE status = 'disetujui' AND tahun = ?", [$th]),
            'publikasi' => $this->n("SELECT count(*) FROM publikasi WHERE status = 'disetujui' AND tahun = ?", [$th]),
            'kegiatan_bulan' => $this->n("SELECT count(*) FROM kegiatan WHERE status <> 'arsip'
                                           AND date_trunc('month', mulai) = date_trunc('month', now())"),
            'alumni' => $this->n('SELECT count(*) FROM alumni'),
        ];

        // Hanya item yang benar-benar ada (> 0) yang ditampilkan
        $tindakan = collect([
            ['DATA', 'badge-warn', $this->n("SELECT count(*) FROM dosen WHERE aktif AND sinta_id IS NULL AND scopus_id IS NULL"),
                'dosen belum mengisi ID SINTA / Scopus', route('admin.dosen')],
            ['REVIEW', 'badge-info', $this->n("SELECT count(*) FROM kegiatan WHERE status = 'review'"),
                'kegiatan menunggu review', route('admin.kegiatan')],
            ['REVIEW', 'badge-info', $this->n("SELECT count(*) FROM v_pengajuan_dosen WHERE status = 'menunggu'"),
                'pengajuan riset/publikasi/PkM/HKI menunggu verifikasi', route('admin.riset')],
            ['REVIEW', 'badge-info', $this->n("SELECT count(*) FROM prestasi WHERE status = 'menunggu'"),
                'prestasi mahasiswa menunggu validasi', route('admin.mahasiswa')],
            ['REVIEW', 'badge-info', $this->n("SELECT count(*) FROM pengajuan_perubahan_dosen WHERE status = 'menunggu'"),
                'pengajuan perubahan profil dosen', route('admin.dosen')],
            ['LAYANAN', 'badge-info', $this->n("SELECT count(*) FROM pengajuan_layanan WHERE status = 'baru'"),
                'formulir layanan baru belum ditangani', route('admin.layanan')],
            ['MUTU', 'badge-warn', $this->n('SELECT count(*) FROM v_pengingat_akreditasi'),
                'akreditasi akan berakhir dalam 6 bulan', route('admin.profil') . '#akreditasi'],
        ])->filter(fn ($t) => $t[2] > 0)->values();

        $ruteModul = fn (string $kode): string => match ($kode) {
            'dosen_profil', 'dosen_pendidikan', 'dosen_jabatan' => route('admin.dosen'),
            'dosen_penelitian' => route('admin.riset', ['tab' => 'penelitian']),
            'dosen_publikasi' => route('admin.riset', ['tab' => 'publikasi']),
            'dosen_pkm' => route('admin.riset', ['tab' => 'pkm']),
            'mahasiswa_data' => route('admin.mahasiswa'),
            'alumni_tracer' => route('admin.alumni', ['tab' => 'tracer']),
            default => route('admin.dashboard'),
        };

        $kelengkapan = $this->q('SELECT kode, nama, total, lengkap, belum_lengkap, persen_lengkap, rute_halaman
                                   FROM v_dashboard_kelengkapan ORDER BY urutan')
            ->map(fn ($k) => [
                'kode' => $k->kode,
                'nama' => $k->nama,
                'total' => (int) $k->total,
                'lengkap' => (int) $k->lengkap,
                'belum_lengkap' => (int) $k->belum_lengkap,
                'persen_lengkap' => (float) $k->persen_lengkap,
                'url' => $ruteModul($k->kode),
            ]);

        // PB-26 #2 · Rincian data yang belum lengkap + tautan langsung ke halaman terkait
        $dosenBelum = $this->q('SELECT dosen_id, nama, kode_modul, nama_modul FROM v_dosen_belum_lengkap ORDER BY nama, kode_modul')
            ->map(function ($d) {
                $url = match ($d->kode_modul) {
                    'dosen_profil', 'dosen_pendidikan', 'dosen_jabatan' => route('admin.dosen', ['edit' => $d->dosen_id]) . '#form',
                    'dosen_penelitian' => route('admin.riset', ['tab' => 'penelitian']) . '#form-penelitian',
                    'dosen_publikasi' => route('admin.riset', ['tab' => 'publikasi']) . '#form-publikasi',
                    'dosen_pkm' => route('admin.riset', ['tab' => 'pkm']) . '#form-pkm',
                    default => route('admin.dosen'),
                };
                return [
                    'kategori' => 'Dosen',
                    'kode_modul' => $d->kode_modul,
                    'judul' => $d->nama,
                    'keterangan' => $d->nama_modul . ' belum lengkap',
                    'url' => $url,
                ];
            });

        $mhsBelum = $this->q("SELECT id, nim, nama, (dosen_wali_id IS NULL) AS tanpa_wali, (peminatan_id IS NULL) AS tanpa_peminatan
                                FROM mahasiswa
                               WHERE status = 'aktif' AND (dosen_wali_id IS NULL OR peminatan_id IS NULL)
                               ORDER BY angkatan DESC, nim LIMIT 20")
            ->map(function ($m) {
                $ket = match (true) {
                    $m->tanpa_wali && $m->tanpa_peminatan => 'Dosen wali & peminatan belum diisi',
                    (bool) $m->tanpa_wali => 'Dosen wali belum diisi',
                    default => 'Peminatan belum diisi',
                };
                return [
                    'kategori' => 'Mahasiswa',
                    'kode_modul' => 'mahasiswa_data',
                    'judul' => "{$m->nim} · {$m->nama}",
                    'keterangan' => $ket,
                    'url' => route('admin.mahasiswa', ['edit' => $m->id]) . '#form-data',
                ];
            });

        $alumniBelumTracer = (int) $this->n("SELECT count(*) FROM alumni WHERE status_tracer <> 'sudah_isi'");
        $alumniBelum = $alumniBelumTracer > 0 ? collect([[
            'kategori' => 'Alumni',
            'kode_modul' => 'alumni_tracer',
            'judul' => "{$alumniBelumTracer} alumni belum mengisi tracer study",
            'keterangan' => 'Pengisian Tracer Alumni',
            'url' => route('admin.alumni', ['tab' => 'tracer']),
        ]]) : collect();

        $semuaBelumLengkap = $dosenBelum->concat($mhsBelum)->concat($alumniBelum)->values();
        $totalBelumLengkap = $semuaBelumLengkap->count();

        // PB-26 #3 · Aktivitas terbaru (10 entri terakhir)
        $aktivitas = $this->q('SELECT l.id, l.aksi, l.modul, l.deskripsi, l.created_at,
                                      COALESCE(u.nama, \'(pengguna dihapus)\') AS nama
                                 FROM log_aktivitas l LEFT JOIN users u ON u.id = l.user_id
                                ORDER BY l.created_at DESC, l.id DESC LIMIT 10')
            ->map(function ($a) {
                $waktu = \Illuminate\Support\Carbon::parse($a->created_at)->locale('id');
                $a->waktu_relatif = $waktu->diffForHumans();
                $a->waktu_teks = $waktu->translatedFormat('j M Y, H.i');
                return $a;
            });

        $peran = $this->q('SELECT nama, deskripsi FROM roles ORDER BY id');

        // PB-27 · Pengingat akreditasi: muncul mulai 6 bulan sebelum berlaku_sampai dan TETAP tampil
        // (juga setelah lewat) sampai data akreditasi diperbarui (view v_pengingat_akreditasi).
        $label = ['unggul' => 'Unggul', 'baik_sekali' => 'Baik Sekali', 'baik' => 'Baik', 'A' => 'A', 'B' => 'B', 'C' => 'C'];
        $pengingatAkreditasi = $this->q('SELECT * FROM v_pengingat_akreditasi ORDER BY berlaku_sampai')
            ->map(fn ($a) => [
                'peringkat' => $label[$a->peringkat] ?? $a->peringkat,
                'lembaga' => $a->lembaga,
                'nomor_sk' => $a->nomor_sk,
                'berlaku_sampai' => $a->berlaku_sampai,
                'sisa_hari' => (int) $a->sisa_hari,
                'url' => route('admin.profil') . '#akreditasi',
            ])->values();

        $jadwalPengingatAkreditasi = null;
        if ($pengingatAkreditasi->isEmpty()) {
            $akrJadwal = DB::selectOne('SELECT peringkat, lembaga, nomor_sk, berlaku_sampai, pengingat_aktif FROM akreditasi WHERE aktif = true');
            if ($akrJadwal && $akrJadwal->pengingat_aktif && $akrJadwal->berlaku_sampai) {
                $jadwalPengingatAkreditasi = [
                    'peringkat' => $label[$akrJadwal->peringkat] ?? $akrJadwal->peringkat,
                    'lembaga' => $akrJadwal->lembaga,
                    'nomor_sk' => $akrJadwal->nomor_sk,
                    'berlaku_sampai' => $akrJadwal->berlaku_sampai,
                    'tanggal_pengingat' => \Illuminate\Support\Carbon::parse($akrJadwal->berlaku_sampai)->subMonthsNoOverflow(6)->toDateString(),
                    'url' => route('admin.profil') . '#akreditasi',
                ];
            }
        }

        return \Inertia\Inertia::render('Admin/Dashboard', [
            'adalahAdmin' => true,
            'pengingatAkreditasi' => $pengingatAkreditasi,
            'jadwalPengingatAkreditasi' => $jadwalPengingatAkreditasi,
            'kpi' => $kpi,
            'tindakan' => $tindakan->values(),
            'kelengkapan' => $kelengkapan->values(),
            'belumLengkap' => $semuaBelumLengkap->take(30)->values(),
            'totalBelumLengkap' => $totalBelumLengkap,
            'aktivitas' => $aktivitas->values(),
            'peran' => $peran->values(),
            'urls' => [
                'dosen' => route('admin.dosen'),
                'mahasiswa' => route('admin.mahasiswa'),
                'riset' => route('admin.riset'),
                'kegiatan' => route('admin.kegiatan'),
                'alumni' => route('admin.alumni'),
                'profil' => route('admin.profil'),
            ],
        ]);
    }

    /* ------------------------------------------------------------------ */
    public function profil()
    {
        // Formulir memuat versi TERBARU (bisa berupa draf); versi aktif ditandai di riwayat
        $vmts = DB::selectOne('SELECT v.*, u.nama AS pengubah, b.nama_asli AS sk_nama
                                 FROM vmts_versi v JOIN users u ON u.id = v.dibuat_oleh
                                 LEFT JOIN berkas b ON b.id = v.sk_visi_berkas_id
                                ORDER BY v.nomor_versi DESC LIMIT 1');
        if ($vmts) {
            $vmts->sk_visi_url = $vmts->sk_visi_berkas_id ? route('admin.berkas.unduh', $vmts->sk_visi_berkas_id) : null;
        }
        $misi = $vmts ? $this->q('SELECT teks FROM vmts_misi WHERE versi_id = ? ORDER BY urutan', [$vmts->id]) : collect();
        $sasaran = $vmts ? $this->q('SELECT sasaran, indikator, target FROM vmts_sasaran WHERE versi_id = ? ORDER BY urutan', [$vmts->id]) : collect();
        $struktur = $this->q('SELECT id, jabatan, dosen_id, tendik_id FROM struktur_organisasi ORDER BY urutan, id')->groupBy('jabatan');
        $akreditasi = DB::selectOne('SELECT a.*, b.nama_asli AS sertifikat_nama FROM akreditasi a
                                       LEFT JOIN berkas b ON b.id = a.sertifikat_berkas_id WHERE a.aktif');
        if ($akreditasi && $akreditasi->pengingat_aktif && $akreditasi->berlaku_sampai) {
            $akreditasi->tanggal_pengingat = \Illuminate\Support\Carbon::parse($akreditasi->berlaku_sampai)
                ->subMonthsNoOverflow(6)
                ->toDateString();
        }
        $riwayat = $this->q('SELECT * FROM v_riwayat_vmts ORDER BY nomor_versi DESC LIMIT 10')
            ->map(function ($r) {
                $r->url_pulihkan = route('admin.profil.pulihkan', $r->id);
                return $r;
            });
        $pejabat = $this->daftarDosen()->map(fn ($d) => (object) ['nilai' => "dosen:{$d->id}", 'nama' => $d->nama])
            ->concat($this->q("SELECT id, nama FROM tendik WHERE aktif ORDER BY nama")
                ->map(fn ($t) => (object) ['nilai' => "tendik:{$t->id}", 'nama' => $t->nama . ' (tendik)']));

        return \Inertia\Inertia::render('Admin/Profil', [
            'vmts' => $vmts,
            'misi' => $misi->values(),
            'sasaran' => $sasaran->values(),
            'struktur' => $struktur,
            'akreditasi' => $akreditasi,
            'riwayat' => $riwayat->values(),
            'pejabat' => $pejabat->values(),
            'jabatanStruktur' => ProfilController::JABATAN,
            'jabatanMulti' => ProfilController::JABATAN_MULTI,
            'urlSimpan' => route('admin.profil.simpan'),
        ]);
    }

    /* ------------------------------------------------------------------ */
    public function dosen()
    {
        $kpi = [
            'tetap' => $this->n("SELECT count(*) FROM dosen WHERE aktif AND status_kepegawaian = 'tetap'"),
            'tidak_tetap' => $this->n("SELECT count(*) FROM dosen WHERE aktif AND status_kepegawaian IN ('tidak_tetap','luar_biasa')"),
            'tugas_belajar' => $this->n("SELECT count(*) FROM dosen WHERE aktif AND status_kepegawaian = 'tugas_belajar'"),
            's3' => $this->n("SELECT count(DISTINCT dosen_id) FROM riwayat_pendidikan_dosen r
                               JOIN dosen d ON d.id = r.dosen_id WHERE d.aktif AND r.jenjang = 'S3'"),
            'belum_lengkap' => $this->n('SELECT count(*) FROM v_persen_kelengkapan_dosen WHERE persen_kelengkapan < 100'),
        ];

        $dosen = $this->q("
            SELECT d.id, d.nama, d.gelar_depan, d.gelar_belakang, d.nidn, d.aktif,
                   d.status_kepegawaian, d.sertifikasi_dosen, k.nama AS kelompok,
                   (SELECT j.jabatan FROM riwayat_jabatan_fungsional j WHERE j.dosen_id = d.id
                     ORDER BY j.tmt DESC LIMIT 1) AS jafung,
                   (SELECT r.jenjang FROM riwayat_pendidikan_dosen r WHERE r.dosen_id = d.id
                     ORDER BY CASE r.jenjang WHEN 'S3' THEN 1 WHEN 'S2' THEN 2 WHEN 'S1' THEN 3 ELSE 4 END
                     LIMIT 1) AS pendidikan,
                   pk.persen_kelengkapan
              FROM dosen d
              LEFT JOIN kelompok_keahlian k ON k.id = d.kelompok_keahlian_id
              LEFT JOIN v_persen_kelengkapan_dosen pk ON pk.dosen_id = d.id
             ORDER BY d.aktif DESC, d.nama");

        $kelompokKeahlian = $this->kelompokKeahlian();

        // Mode edit: /admin/dosen?edit=ID -> formulir terisi data dosen tsb.
        // Hak akses: URL aksi hanya dikirim bila peran diizinkan (config/prodi.php 'access').
        // Dosen hanya melihat daftar; tambah/ubah/hapus/impor/sinkron hanya admin.
        $peran = (string) request()->user()?->peran;
        $boleh = fn (string $rute, array $param = []) => \App\Support\Access::allows($peran, $rute) ? route($rute, $param) : null;
        $bolehKelola = \App\Support\Access::allows($peran, 'admin.dosen.simpan');
        abort_if(!$bolehKelola && (request()->filled('edit') || request()->boolean('tambah')), 403);

        $edit = null;
        if ($idEdit = request()->integer('edit')) {
            $edit = DB::selectOne('SELECT d.*, u.aktif AS login_aktif, f.path_penyimpanan AS foto_path
                                     FROM dosen d
                                     LEFT JOIN users u  ON u.id = d.user_id
                                     LEFT JOIN berkas f ON f.id = d.foto_id
                                    WHERE d.id = ?', [$idEdit]);
            abort_if(!$edit, 404);
            $edit->pendidikan = $this->q('SELECT jenjang, institusi, program_studi, tahun_lulus, ijazah_berkas_id
                                            FROM riwayat_pendidikan_dosen WHERE dosen_id = ?', [$idEdit])->keyBy('jenjang');
            $edit->jafung = DB::selectOne('SELECT jabatan, tmt FROM riwayat_jabatan_fungsional
                                            WHERE dosen_id = ? ORDER BY tmt DESC LIMIT 1', [$idEdit]);
            $edit->sinta_diperbarui_pada = DB::table('metrik_penulis')
                ->where('dosen_id', $idEdit)
                ->where('sumber', 'sinta')
                ->value('diperbarui_pada');
        }

        $adalahAdmin = in_array(request()->user()?->peran, ['super_admin', 'admin'], true);
        $pengajuanPerubahan = $adalahAdmin
            ? $this->q("SELECT * FROM v_pengajuan_perubahan_dosen WHERE status = 'menunggu' ORDER BY created_at DESC")
                ->map(function ($p) {
                    $p->data_perubahan = json_decode((string) $p->data_perubahan, true) ?: [];
                    $p->data_sebelumnya = json_decode((string) $p->data_sebelumnya, true) ?: [];
                    $p->url_verifikasi = route('admin.dosen.pengajuan.verifikasi', $p->id);
                    return $p;
                })
            : collect();

        // React (Inertia): kirim data siap pakai -> resources/js/Pages/Admin/Dosen/Index.jsx
        $foto = fn (?string $p) => $p && \Illuminate\Support\Facades\Storage::disk('public')->exists($p) ? asset('storage/' . $p) : null;
        return \Inertia\Inertia::render('Admin/Dosen/Index', [
            'kpi' => $kpi,
            'adalahAdmin' => $adalahAdmin,
            'pengajuanPerubahan' => $pengajuanPerubahan->values(),
            'dosen' => $dosen->map(fn ($d) => [
                'id' => $d->id,
                'nama_lengkap' => Label::namaDosen($d),
                'inisial' => Label::inisial($d->nama),
                'nidn' => $d->nidn,
                'jafung' => $d->jafung,
                'pendidikan' => $d->pendidikan,
                'kelompok' => $d->kelompok,
                'serdos' => (bool) $d->sertifikasi_dosen,
                'aktif' => (bool) $d->aktif,
                'status_kepegawaian' => $d->status_kepegawaian,
                'persen' => $d->persen_kelengkapan !== null ? (int) $d->persen_kelengkapan : null,
                'url_edit' => $bolehKelola ? route('admin.dosen', ['edit' => $d->id]) . '#form' : null,
                'url_hapus' => $boleh('admin.dosen.hapus', ['id' => $d->id]),
                'url_publik' => route('public.dosen_profil', $d->id),
            ])->values(),
            'kelompokKeahlian' => $kelompokKeahlian->map(fn ($k) => ['id' => $k->id, 'nama' => $k->nama])->values(),
            'edit' => $edit ? [
                'id' => $edit->id,
                'nama_lengkap' => Label::namaDosen($edit),
                'nama' => $edit->nama, 'gelar_depan' => $edit->gelar_depan, 'gelar_belakang' => $edit->gelar_belakang,
                'jenis_kelamin' => $edit->jenis_kelamin ?? null, 'email' => $edit->email, 'no_telepon' => $edit->no_telepon ?? null,
                'nidn' => $edit->nidn, 'nip' => $edit->nip, 'status_kepegawaian' => $edit->status_kepegawaian,
                'jafung' => $edit->jafung?->jabatan, 'tmt_jabatan' => $edit->jafung?->tmt,
                'sertifikasi_dosen' => (bool) $edit->sertifikasi_dosen,
                'kelompok_keahlian_id' => $edit->kelompok_keahlian_id, 'bidang_keahlian' => $edit->bidang_keahlian,
                'sinta_id' => $edit->sinta_id, 'scopus_id' => $edit->scopus_id,
                'sinta_diperbarui_pada' => $edit->sinta_diperbarui_pada,
                'google_scholar' => $edit->google_scholar ?? $edit->tautan_google_scholar ?? null,
                'orcid' => $edit->orcid, 'garuda_id' => $edit->garuda_id ?? null, 'biografi' => $edit->biografi,
                'tampil_publik' => (bool) $edit->tampil_publik, 'tampil_email' => (bool) $edit->tampil_email,
                'akses_login' => (bool) ($edit->user_id && $edit->login_aktif), 'aktif' => (bool) $edit->aktif,
                'foto_url' => $foto($edit->foto_path),
                'pendidikan' => $edit->pendidikan->map(fn ($p) => [
                    'institusi' => $p->institusi, 'program_studi' => $p->program_studi, 'tahun_lulus' => $p->tahun_lulus,
                ]),
                'punya_ijazah' => $edit->pendidikan->map(fn ($p) => (bool) $p->ijazah_berkas_id),
            ] : null,
            'modeTambah' => $bolehKelola && request()->boolean('tambah') && !$edit,
            'url' => [
                'simpan' => $boleh('admin.dosen.simpan'),
                'daftar' => route('admin.dosen'),
                'tambah' => $bolehKelola ? route('admin.dosen', ['tambah' => 1]) : null,
                'kosong' => route('admin.dosen') . '#form',
                'templat' => $boleh('admin.dosen.templat'),
                'impor' => $boleh('admin.dosen.impor'),
                'sinkron_cis' => $boleh('admin.dosen.sinkron_cis'),
                'sinkronisasi' => $boleh('admin.sinkronisasi.jalankan'),   // SINTA: hanya admin
            ],
        ]);
    }

    /* ------------------------------------------------------------------ */
    public function mahasiswa()
    {
        $th = (int) date('Y');
        $kpi = [
            'aktif' => $this->n("SELECT count(*) FROM mahasiswa WHERE status = 'aktif'"),
            'cuti' => $this->n("SELECT count(*) FROM mahasiswa WHERE status = 'cuti'"),
            'nonaktif' => $this->n("SELECT count(*) FROM mahasiswa WHERE status = 'nonaktif'"),
            'ta' => $this->n("SELECT count(*) FROM tugas_akhir WHERE status = 'berjalan'"),
            'prestasi' => $this->n("SELECT count(*) FROM prestasi WHERE status = 'disetujui'
                                     AND COALESCE(tahun, EXTRACT(YEAR FROM COALESCE(tanggal, created_at))::int) = ?", [$th]),
        ];

        // PB-12: pencarian (NIM/nama) + filter angkatan/status/dosen wali + paginasi 20 baris
        $req = request();
        $filter = [
            'q' => trim(mb_substr((string) $req->query('q', ''), 0, 100)),
            'angkatan' => $req->integer('angkatan') ?: null,
            'status' => in_array($req->query('status'), MahasiswaController::STATUS, true) ? $req->query('status') : null,
            'wali' => $req->integer('wali') ?: null,
        ];
        $where = ['TRUE'];
        $b = [];
        if ($filter['q'] !== '') {
            $where[] = '(m.nim ILIKE ? OR m.nama ILIKE ?)';
            $b[] = '%' . addcslashes($filter['q'], '%_\\') . '%';
            $b[] = end($b);
        }
        foreach (['angkatan' => 'm.angkatan', 'status' => 'm.status', 'wali' => 'm.dosen_wali_id'] as $k => $kol) {
            if ($filter[$k] !== null) {
                $where[] = "{$kol} = ?";
                $b[] = $filter[$k];
            }
        }
        $kondisi = implode(' AND ', $where);
        $perHalaman = 20;
        $totalMhs = (int) $this->n("SELECT count(*) FROM mahasiswa m WHERE {$kondisi}", $b);
        $halaman = min(max(1, $req->integer('halaman') ?: 1), max(1, (int) ceil($totalMhs / $perHalaman)));
        $mahasiswa = $this->q("
            SELECT m.id, m.nim, m.nama, m.angkatan, m.semester, m.ipk, m.sks_lulus, m.status,
                   p.nama AS peminatan, d.nama AS dosen_wali
              FROM mahasiswa m
              LEFT JOIN peminatan p ON p.id = m.peminatan_id
              LEFT JOIN dosen d     ON d.id = m.dosen_wali_id
             WHERE {$kondisi}
             ORDER BY m.angkatan DESC, m.nama
             LIMIT {$perHalaman} OFFSET " . (($halaman - 1) * $perHalaman), $b);
        $paginasi = ['halaman' => $halaman, 'total' => $totalMhs, 'per' => $perHalaman,
                     'terakhir' => max(1, (int) ceil($totalMhs / $perHalaman))];
        $riwayatImpor = $this->q('SELECT l.*, u.nama AS pengimpor FROM impor_mahasiswa_log l
                                    JOIN users u ON u.id = l.diimpor_oleh ORDER BY l.created_at DESC LIMIT 5');   // PB-13
        $editMhs = ($id = $req->integer('edit')) ? DB::selectOne('SELECT * FROM mahasiswa WHERE id = ?', [$id]) : null;
        abort_if($req->integer('edit') && !$editMhs, 404);

        // PB-14 · prestasi (menunggu di atas) + mode edit ?edit_prestasi=
        $prestasi = $this->q("
            SELECT p.*, COALESCE(p.tahun, EXTRACT(YEAR FROM COALESCE(p.tanggal, p.created_at))::int) AS tahun, d.nama AS pembimbing,
                   (SELECT string_agg(m.nama, ', ' ORDER BY m.nama) FROM prestasi_mahasiswa pm
                      JOIN mahasiswa m ON m.id = pm.mahasiswa_id WHERE pm.prestasi_id = p.id) AS nama_mahasiswa,
                   (SELECT string_agg(m.nim, ', ' ORDER BY m.nim) FROM prestasi_mahasiswa pm
                      JOIN mahasiswa m ON m.id = pm.mahasiswa_id WHERE pm.prestasi_id = p.id) AS nim_anggota
                   , f.path_penyimpanan AS foto_path
              FROM prestasi p
              LEFT JOIN dosen d ON d.id = p.pembimbing_id
              LEFT JOIN berkas f ON f.id = p.foto_berkas_id
             ORDER BY (p.status = 'menunggu') DESC, COALESCE(p.tahun, EXTRACT(YEAR FROM COALESCE(p.tanggal, p.created_at))::int) DESC,
                      p.tanggal DESC NULLS LAST, p.created_at DESC");
        $editPrestasi = ($pid = $req->integer('edit_prestasi')) ? $prestasi->firstWhere('id', $pid) : null;
        abort_if($req->integer('edit_prestasi') && !$editPrestasi, 404);

        // PB-15 · tugas akhir: cari (NIM/nama/judul) + filter angkatan & status/tahap (server)
        $filterTa = [
            'q' => trim((string) $req->query('ta_q', '')),
            'angkatan' => $req->integer('ta_angkatan') ?: null,
            'status' => in_array($req->query('ta_status'), ['berjalan', 'lulus', 'tidak_lulus'], true) ? $req->query('ta_status') : null,
            'tahap' => in_array($req->query('ta_tahap'), ['pengajuan_judul', 'proposal', 'seminar_hasil', 'sidang', 'revisi', 'selesai'], true) ? $req->query('ta_tahap') : null,
        ];
        $syarat = ['TRUE'];
        $ikat = [];
        if ($filterTa['q'] !== '') {
            $syarat[] = '(m.nim ILIKE ? OR m.nama ILIKE ? OR t.judul ILIKE ?)';
            array_push($ikat, ...array_fill(0, 3, '%' . addcslashes($filterTa['q'], '%_\\') . '%'));
        }
        foreach (['angkatan' => 'm.angkatan', 'status' => 't.status', 'tahap' => 't.tahap'] as $k => $kolom) {
            if ($filterTa[$k] !== null) {
                $syarat[] = "{$kolom} = ?";
                $ikat[] = $filterTa[$k];
            }
        }
        $tugasAkhir = $this->q('
            SELECT t.*, m.nim, m.nama, m.angkatan, d1.nama AS pembimbing1, d2.nama AS pembimbing2
              FROM tugas_akhir t
              JOIN mahasiswa m   ON m.id = t.mahasiswa_id
              JOIN dosen d1      ON d1.id = t.pembimbing1_id
              LEFT JOIN dosen d2 ON d2.id = t.pembimbing2_id
             WHERE ' . implode(' AND ', $syarat) . '
             ORDER BY t.updated_at DESC', $ikat);
        $editTa = ($tid = $req->integer('edit_ta'))
            ? DB::selectOne('SELECT t.*, m.nim FROM tugas_akhir t JOIN mahasiswa m ON m.id = t.mahasiswa_id WHERE t.id = ?', [$tid]) : null;
        abort_if($req->integer('edit_ta') && !$editTa, 404);

        $daftarNim = $this->q("SELECT nim, nama FROM mahasiswa WHERE status <> 'do' ORDER BY nim DESC LIMIT 2000");
        $peminatan = $this->q('SELECT id, nama FROM peminatan ORDER BY nama');
        $daftarDosen = $this->daftarDosen();
        $angkatan = $this->q('SELECT DISTINCT angkatan FROM mahasiswa ORDER BY angkatan DESC')->pluck('angkatan');

        $filterAktif = array_filter($filter);
        $mahasiswa = $mahasiswa->map(function ($x) use ($filterAktif) {
            $x->url_edit = route('admin.mahasiswa', $filterAktif + ['edit' => $x->id]) . '#form-data';
            $x->url_hapus = route('admin.mahasiswa.hapus', $x->id);
            return $x;
        });
        $prestasi = $prestasi->map(function ($x) {
            $x->foto_url = $x->foto_path ? \App\Support\Berkas::urlFoto($x->foto_path) : null;
            $x->url_bukti = $x->bukti_berkas_id ? route('admin.berkas.unduh', $x->bukti_berkas_id) : null;
            $x->url_edit = route('admin.mahasiswa', ['tab' => 'prestasi', 'edit_prestasi' => $x->id]) . '#form-prestasi';
            $x->url_hapus = route('admin.prestasi.hapus', $x->id);
            $x->url_verifikasi = route('admin.prestasi.verifikasi', $x->id);
            return $x;
        });
        if ($editPrestasi) {
            $editPrestasi->foto_url = $editPrestasi->foto_path ? \App\Support\Berkas::urlFoto($editPrestasi->foto_path) : null;
        }
        $tugasAkhir = $tugasAkhir->map(function ($x) {
            $x->url_naskah = $x->naskah_berkas_id ? route('admin.berkas.unduh', $x->naskah_berkas_id) : null;
            $x->url_edit = route('admin.mahasiswa', ['tab' => 'ta', 'edit_ta' => $x->id]) . '#form-ta';
            $x->url_hapus = route('admin.ta.hapus', $x->id);
            return $x;
        });

        // Karya & proyek mahasiswa
        $karya = $this->q("
            SELECT k.id, k.judul, k.jenis, k.ringkasan, k.tahun, k.tautan, k.tautan_repo, k.pembimbing_id, k.status,
                   k.gambar_berkas_id, g.path_penyimpanan AS gambar_path, d.nama AS pembimbing,
                   (SELECT string_agg(m.nim, ', ' ORDER BY m.nim) FROM karya_mahasiswa_anggota ka JOIN mahasiswa m ON m.id = ka.mahasiswa_id WHERE ka.karya_id = k.id) AS nim_anggota,
                   (SELECT string_agg(m.nama, ', ' ORDER BY m.nama) FROM karya_mahasiswa_anggota ka JOIN mahasiswa m ON m.id = ka.mahasiswa_id WHERE ka.karya_id = k.id) AS nama_anggota
              FROM karya_mahasiswa k
              LEFT JOIN berkas g ON g.id = k.gambar_berkas_id
              LEFT JOIN dosen d ON d.id = k.pembimbing_id
             ORDER BY k.tahun DESC, k.id DESC")
            ->map(function ($x) {
                $x->gambar_url = \App\Support\Berkas::urlFoto($x->gambar_path);
                unset($x->gambar_path);
                $x->url_edit = route('admin.mahasiswa', ['tab' => 'karya', 'edit_karya' => $x->id]) . '#form-karya';
                $x->url_hapus = route('admin.karya.hapus', $x->id);
                return $x;
            });
        $editKarya = ($kid = $req->integer('edit_karya')) ? $karya->firstWhere('id', $kid) : null;
        abort_if($req->integer('edit_karya') && !$editKarya, 404);

        $tambahParam = (string) $req->query('tambah', '');
        $modeTambah = !$editMhs && !$editPrestasi && !$editTa && !$editKarya && in_array($tambahParam, ['data', 'prestasi', 'ta', 'karya'], true)
            ? $tambahParam
            : null;

        return \Inertia\Inertia::render('Admin/Mahasiswa/Index', [
            'kpi' => $kpi,
            'mahasiswa' => $mahasiswa->values(),
            'prestasi' => $prestasi->values(),
            'tugasAkhir' => $tugasAkhir->values(),
            'karya' => $karya->values(),
            'editKarya' => $editKarya,
            'jenisKarya' => \App\Http\Controllers\Admin\KaryaController::JENIS,
            'peminatan' => $peminatan->values(),
            'daftarDosen' => $daftarDosen->values(),
            'angkatan' => $angkatan->values(),
            'filter' => $filter,
            'paginasi' => $paginasi,
            'editMhs' => $editMhs,
            'riwayatImpor' => $riwayatImpor->values(),
            'editPrestasi' => $editPrestasi,
            'filterTa' => $filterTa,
            'editTa' => $editTa,
            'modeTambah' => $modeTambah,
            'daftarNim' => $daftarNim->values(),
            'statusPilihan' => MahasiswaController::STATUS,
            'jalurPilihan' => MahasiswaController::JALUR,
            'tabAwal' => (string) $req->query('tab', 'data'),
            'hariIni' => date('Y-m-d'),
            'url' => [
                'dasar' => route('admin.mahasiswa'),
                'tambah_mhs' => route('admin.mahasiswa', ['tambah' => 'data']),
                'tambah_prestasi' => route('admin.mahasiswa', ['tab' => 'prestasi', 'tambah' => 'prestasi']),
                'tambah_ta' => route('admin.mahasiswa', ['tab' => 'ta', 'tambah' => 'ta']),
                'templat' => route('admin.mahasiswa.templat'),
                'impor' => route('admin.mahasiswa.impor'),
                'sinkron_siakad' => route('admin.mahasiswa.sinkron_siakad'),
                'simpan_mhs' => route('admin.mahasiswa.simpan'),
                'simpan_prestasi' => route('admin.prestasi.simpan'),
                // impor Excel/CSV prestasi: hanya peran yang diizinkan
                'impor_prestasi' => \App\Support\Access::allows((string) request()->user()?->peran, 'admin.prestasi.impor') ? route('admin.prestasi.impor') : null,
                'templat_prestasi' => \App\Support\Access::allows((string) request()->user()?->peran, 'admin.prestasi.templat') ? route('admin.prestasi.templat') : null,
                'simpan_ta' => route('admin.ta.simpan'),
                'tambah_karya' => route('admin.mahasiswa', ['tab' => 'karya', 'tambah' => 'karya']),
                'simpan_karya' => route('admin.karya.simpan'),
                'karya_publik' => route('public.mahasiswa') . '#karya',
            ],
        ]);
    }

    /** Daftar mahasiswa bimbingan wali khusus peran Dosen (REQ-FU-69..72). */
    public function mahasiswaBimbingan(\Illuminate\Http\Request $request)
    {
        $dosen = DB::table('dosen')->where('user_id', $request->user()->id)->first();
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 100));

        $bimbingan = collect();
        if ($dosen) {
            $where = ['m.dosen_wali_id = ?'];
            $bind = [$dosen->id];
            if ($q !== '') {
                $where[] = '(m.nim ILIKE ? OR m.nama ILIKE ?)';
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $bind[] = $like;
                $bind[] = $like;
            }
            $bimbingan = $this->q(
                'SELECT m.id, m.nim, m.nama, m.angkatan, m.status, m.semester, m.ipk, p.nama AS peminatan
                   FROM mahasiswa m
                   LEFT JOIN peminatan p ON p.id = m.peminatan_id
                  WHERE ' . implode(' AND ', $where) . '
                  ORDER BY m.angkatan DESC, m.nama',
                $bind
            );
        }

        return \Inertia\Inertia::render('Admin/MahasiswaBimbingan', [
            'dosen' => $dosen ? ['id' => $dosen->id, 'nama_lengkap' => Label::namaDosen($dosen)] : null,
            'mahasiswa' => $bimbingan->values(),
            'filter' => ['q' => $q],
            'urlDasar' => route('admin.mahasiswa_bimbingan'),
        ]);
    }

    /* ------------------------------------------------------------------ */
    /**
     * PB-17/18/19 · Riset. Dosen hanya melihat & mengelola pengajuannya sendiri (beserta status & alasan penolakan);
     * Admin melihat semua + antrean verifikasi + roadmap.
     */
    public function riset()
    {
        $req = request();
        $peran = $req->user()?->role?->kode;
        $dosenSaya = RisetController::dosenSaya($req);
        $modeDosen = $peran === 'dosen';
        $milik = $modeDosen ? ' WHERE x.dosen_id = ' . (int) $dosenSaya : '';

        $th = (int) date('Y');
        $kpi = [
            'penelitian' => $this->n("SELECT count(*) FROM penelitian x" . ($milik ?: ' WHERE TRUE') . " AND status = 'disetujui' AND tahun = ?", [$th]),
            'dana' => $this->n("SELECT COALESCE(sum(jumlah_dana), 0) FROM penelitian x" . ($milik ?: ' WHERE TRUE') . " AND status = 'disetujui' AND tahun = ?", [$th]),
            'publikasi' => $this->n("SELECT count(*) FROM publikasi x" . ($milik ?: ' WHERE TRUE') . " AND status = 'disetujui' AND tahun = ?", [$th]),
            'pkm' => $this->n("SELECT count(*) FROM pkm x" . ($milik ?: ' WHERE TRUE') . " AND status = 'disetujui' AND tahun = ?", [$th]),
            'menunggu' => $this->n("SELECT count(*) FROM v_pengajuan_dosen x" . ($milik ?: ' WHERE TRUE') . " AND status = 'menunggu'"),
        ];

        $data = [];
        foreach (array_keys(RisetController::JENIS) as $jenis) {
            $data[$jenis] = $this->q("
                SELECT x.*, d.nama AS nama_dosen, k.nama AS kelompok, k.id AS kk_id
                  FROM {$jenis} x
                  JOIN dosen d ON d.id = x.dosen_id
                  LEFT JOIN kelompok_keahlian k ON k.id = d.kelompok_keahlian_id
                 {$milik}
                 ORDER BY (x.status = 'menunggu') DESC, x.tahun DESC, x.id DESC")
                ->map(function ($x) use ($jenis) {
                    $x->url_bukti = $x->bukti_berkas_id ? route('admin.berkas.unduh', $x->bukti_berkas_id) : null;
                    $x->url_edit = route('admin.riset', ['tab' => $jenis, 'edit' => "{$jenis}:{$x->id}"]) . "#form-{$jenis}";
                    $x->url_hapus = route('admin.riset.hapus', [$jenis, $x->id]);
                    $x->url_verifikasi = route('admin.riset.verifikasi', [$jenis, $x->id]);
                    return $x;
                });
        }

        // ?edit=penelitian:12  -> formulir terisi (dosen hanya miliknya)
        $edit = null;
        if (preg_match('/^(penelitian|publikasi|pkm|hki):(\d+)$/', (string) $req->query('edit'), $m)) {
            $edit = ['jenis' => $m[1], 'data' => $data[$m[1]]->firstWhere('id', (int) $m[2]) ?? abort(404)];
        }

        $antrean = $modeDosen ? collect() : $this->q("SELECT * FROM v_pengajuan_dosen WHERE status = 'menunggu' ORDER BY created_at")
            ->map(function ($a) {
                $a->url_edit = route('admin.riset', ['tab' => $a->jenis, 'edit' => "{$a->jenis}:{$a->id}"]) . "#form-{$a->jenis}";
                $a->url_verifikasi = route('admin.riset.verifikasi', [$a->jenis, $a->id]);
                return $a;
            });
        $roadmap = $this->q('SELECT r.*, k.nama AS kelompok FROM roadmap_penelitian r
                               LEFT JOIN kelompok_keahlian k ON k.id = r.kelompok_keahlian_id ORDER BY r.urutan, r.tahun_mulai')
            ->map(function ($r) {
                $r->url_edit = route('admin.riset', ['tab' => 'roadmap', 'edit_roadmap' => $r->id]) . '#form-roadmap';
                $r->url_hapus = route('admin.riset.roadmap.hapus', $r->id);
                return $r;
            });
        $editRoadmap = ($rid = $req->integer('edit_roadmap')) ? ($roadmap->firstWhere('id', $rid) ?? abort(404)) : null;
        $kelompokKeahlian = $this->kelompokKeahlian();
        $daftarDosen = $this->daftarDosen();

        $jenisConfig = collect(RisetController::JENIS)->map(fn ($j, $jenis) => $j + [
            'url_simpan' => route('admin.riset.simpan', $jenis),
            'url_tambah' => route('admin.riset', ['tab' => $jenis, 'tambah' => $jenis]),
        ])->all();
        $tambahParam = (string) $req->query('tambah', '');
        $validTambah = array_merge(array_keys(RisetController::JENIS), $modeDosen ? [] : ['roadmap']);
        $modeTambah = !$edit && !$editRoadmap && in_array($tambahParam, $validTambah, true) ? $tambahParam : null;
        $tabAwal = (string) $req->query('tab', $modeDosen ? 'penelitian' : ($antrean->isNotEmpty() ? 'antrean' : 'penelitian'));

        return \Inertia\Inertia::render('Admin/Riset/Index', [
            'kpi' => $kpi,
            'data' => collect($data)->map->values()->all(),
            'edit' => $edit,
            'antrean' => $antrean->values(),
            'roadmap' => $roadmap->values(),
            'editRoadmap' => $editRoadmap,
            'modeTambah' => $modeTambah,
            'kelompokKeahlian' => $kelompokKeahlian->values(),
            'daftarDosen' => $daftarDosen->values(),
            'modeDosen' => $modeDosen,
            'dosenSaya' => $dosenSaya,
            'jenisConfig' => $jenisConfig,
            'tabAwal' => $tabAwal,
            'tahunSekarang' => $th,
            'url' => [
                'dasar' => route('admin.riset'),
                'simpan_roadmap' => route('admin.riset.roadmap.simpan'),
                'tambah_roadmap' => route('admin.riset', ['tab' => 'roadmap', 'tambah' => 'roadmap']),
                'ekspor_akreditasi' => route('admin.riset.ekspor_akreditasi'),
                // SINTA: hanya peran yang diizinkan (dosen tidak)
                'sinkronisasi' => \App\Support\Access::allows((string) request()->user()?->peran, 'admin.sinkronisasi.jalankan')
                    ? route('admin.sinkronisasi.jalankan') : null,
            ],
        ]);
    }

    /* ------------------------------------------------------------------ */
    /** PB-20 alur Draf-Review-Terbit · PB-21 pendaftar · PB-22 galeri */
    public function kegiatan()
    {
        $req = request();
        $peran = $req->user()?->role?->kode;
        $hak = [
            'tulis' => in_array($peran, ['super_admin', 'admin', 'editor'], true),
            'review' => in_array($peran, ['super_admin', 'admin', 'reviewer'], true),
            'admin' => in_array($peran, ['super_admin', 'admin'], true),
            'editor' => $peran === 'editor',
        ];
        $th = (int) date('Y');
        $kpi = [
            'tahun_ini' => $this->n("SELECT count(*) FROM kegiatan WHERE status <> 'arsip' AND EXTRACT(YEAR FROM mulai) = ?", [$th]),
            'mendatang' => $this->n("SELECT count(*) FROM kegiatan WHERE status = 'terbit' AND mulai > now()"),
            'review' => $this->n("SELECT count(*) FROM kegiatan WHERE status = 'review'"),
            'peserta' => $this->n("SELECT count(*) FROM peserta_kegiatan WHERE status <> 'batal'"),
            'foto' => $this->n('SELECT count(*) FROM foto'),
        ];

        $filterStatus = in_array($req->query('status'), ['draf', 'review', 'terbit', 'arsip'], true) ? $req->query('status')
            : ($peran === 'reviewer' && !$req->has('status') ? 'review' : null);   // reviewer langsung melihat antrean review
        $kegiatan = $this->q("
            SELECT k.id, k.judul, k.kategori, k.mulai, k.lokasi_tautan, k.status, k.catatan_review, k.kuota, k.buka_pendaftaran,
                   d.nama AS penanggung_jawab, u.nama AS pembuat,
                   (SELECT count(*) FROM peserta_kegiatan p WHERE p.kegiatan_id = k.id AND p.status <> 'batal') AS peserta,
                   (SELECT count(*) FROM foto f JOIN album a ON a.id = f.album_id WHERE a.kegiatan_id = k.id) AS foto
              FROM kegiatan k LEFT JOIN dosen d ON d.id = k.penanggung_jawab_id JOIN users u ON u.id = k.dibuat_oleh
             " . ($filterStatus ? 'WHERE k.status = ?' : '') . "
             ORDER BY (k.status = 'review') DESC, k.mulai DESC", $filterStatus ? [$filterStatus] : [])
            ->map(function ($x) {
                $x->url_peserta = route('admin.kegiatan', ['tab' => 'daftar', 'peserta_kegiatan' => $x->id]);
                $x->url_edit = route('admin.kegiatan', ['edit' => $x->id]) . '#form-keg';
                return $x;
            });

        $editKeg = ($eid = $req->integer('edit')) ? DB::selectOne('SELECT * FROM kegiatan WHERE id = ?', [$eid]) : null;
        abort_if($req->integer('edit') && !$editKeg, 404);
        if ($editKeg) {
            $editKeg->url_status = route('admin.kegiatan.status', $editKeg->id);
            $editKeg->url_hapus = route('admin.kegiatan.hapus', $editKeg->id);
            $editKeg->url_publik = route('public.kegiatan_lihat', $editKeg->id);
        }
        $riwayat = $editKeg ? $this->q('SELECT r.*, u.nama AS oleh_nama FROM kegiatan_riwayat_status r JOIN users u ON u.id = r.oleh
                                         WHERE r.kegiatan_id = ? ORDER BY r.waktu DESC, r.id DESC', [$editKeg->id]) : collect();

        $pesertaKeg = $req->integer('peserta_kegiatan') ?: null;
        $peserta = $this->q("
            SELECT p.id, p.nama, p.nim_instansi, p.email, p.hp, p.waktu_daftar, p.hadir, p.nomor_sertifikat,
                   p.status, p.kode_pendaftaran, k.judul AS kegiatan, k.id AS kegiatan_id
              FROM peserta_kegiatan p JOIN kegiatan k ON k.id = p.kegiatan_id
             " . ($pesertaKeg ? 'WHERE p.kegiatan_id = ?' : '') . "
             ORDER BY p.waktu_daftar DESC LIMIT 500", $pesertaKeg ? [$pesertaKeg] : [])
            ->map(function ($p) {
                $p->url_ubah = route('admin.kegiatan.peserta.ubah', $p->id);
                return $p;
            });

        $album = $this->q("
            SELECT a.*, u.nama AS pengunggah, COALESCE(k.judul, ka.judul) AS kegiatan,
                   (SELECT count(*) FROM foto f WHERE f.album_id = a.id) AS jumlah_foto
              FROM album a
              JOIN users u ON u.id = a.diunggah_oleh
              LEFT JOIN kegiatan k         ON k.id = a.kegiatan_id
              LEFT JOIN kegiatan_alumni ka ON ka.id = a.kegiatan_alumni_id
             ORDER BY a.created_at DESC")
            ->map(function ($a) {
                $a->url_kelola = route('admin.kegiatan', ['tab' => 'galeri', 'album' => $a->id]) . '#album-foto';
                $a->url_hapus = route('admin.galeri.album.hapus', $a->id);
                return $a;
            });
        $albumAktif = ($aid = $req->integer('album')) ? ($album->firstWhere('id', $aid) ?? abort(404)) : null;
        $fotoAlbum = $albumAktif ? $this->q('SELECT f.*, b.path_penyimpanan AS path FROM foto f JOIN berkas b ON b.id = f.berkas_id
                                              WHERE f.album_id = ? ORDER BY f.urutan, f.id', [$albumAktif->id])
            ->map(function ($f) {
                $f->url_gambar = asset('storage/' . $f->path);
                $f->url_ubah = route('admin.galeri.foto.ubah', $f->id);
                $f->url_hapus = route('admin.galeri.foto.hapus', $f->id);
                return $f;
            }) : collect();

        $daftarKegiatan = $this->q("SELECT id, judul FROM kegiatan WHERE status <> 'arsip' ORDER BY mulai DESC");
        $daftarDosen = $this->daftarDosen();
        $tambahParam = (string) $req->query('tambah', '');
        $validTambah = array_values(array_filter([$hak['tulis'] ? 'keg' : null, 'galeri']));
        $modeTambah = !$editKeg && !$albumAktif && in_array($tambahParam, $validTambah, true) ? $tambahParam : null;

        return \Inertia\Inertia::render('Admin/Kegiatan/Index', [
            'kpi' => $kpi,
            'kegiatan' => $kegiatan->values(),
            'peserta' => $peserta->values(),
            'album' => $album->values(),
            'daftarKegiatan' => $daftarKegiatan->values(),
            'daftarDosen' => $daftarDosen->values(),
            'hak' => $hak,
            'filterStatus' => $filterStatus,
            'editKeg' => $editKeg,
            'riwayat' => $riwayat->values(),
            'pesertaKeg' => $pesertaKeg,
            'albumAktif' => $albumAktif,
            'fotoAlbum' => $fotoAlbum->values(),
            'modeTambah' => $modeTambah,
            'kategoriPilihan' => KegiatanController::KATEGORI,
            'sasaranPilihan' => KegiatanController::SASARAN,
            'maksFoto' => GaleriController::MAKS_FOTO,
            'tabAwal' => (string) $req->query('tab', 'keg'),
            'tahunSekarang' => $th,
            'url' => [
                'dasar' => route('admin.kegiatan'),
                'simpan_kegiatan' => route('admin.kegiatan.simpan'),
                'tambah_kegiatan' => route('admin.kegiatan', ['tambah' => 'keg']),
                'ekspor_peserta' => $pesertaKeg ? route('admin.kegiatan.peserta.ekspor', $pesertaKeg) : null,
                'simpan_album' => route('admin.galeri.album.simpan'),
                'tambah_album' => route('admin.kegiatan', ['tab' => 'galeri', 'tambah' => 'galeri']),
            ],
        ]);
    }

    /* ------------------------------------------------------------------ */
    public function alumni()
    {
        $req = request();
        // PB-25 · cadangan bila scheduler belum berjalan: arsipkan lowongan kedaluwarsa setiap halaman ini dibuka
        DB::selectOne('SELECT arsipkan_lowongan_kedaluwarsa() AS n');

        $kpi = [
            'alumni' => $this->n('SELECT count(*) FROM alumni'),
            'respons' => $this->n('SELECT count(*) FROM tracer_respons'),
            'masa_tunggu' => $this->n('SELECT round(avg(masa_tunggu_bulan), 1) FROM alumni WHERE masa_tunggu_bulan IS NOT NULL'),
            'sesuai' => $this->n("SELECT round(100.0 * count(*) FILTER (WHERE kesesuaian_bidang IN ('sangat_sesuai','sesuai'))
                                    / NULLIF(count(kesesuaian_bidang), 0)) FROM alumni"),
            'lowongan' => $this->n('SELECT count(*) FROM v_lowongan_publik'),
        ];

        $alumni = $this->q('SELECT a.id, a.nim, a.nama, a.tahun_lulus, a.tanggal_yudisium, a.ipk_akhir, a.email_pribadi,
                                   a.hp, a.linkedin, a.instansi, a.jenis_instansi, a.jabatan, a.masa_tunggu_bulan,
                                   a.kesesuaian_bidang, a.kota, a.testimoni, a.tampil_cerita, a.status_kerja, a.status_tracer,
                                   t.judul AS judul_skripsi
                              FROM alumni a
                              LEFT JOIN tugas_akhir t ON t.mahasiswa_id = a.mahasiswa_id
                             ORDER BY a.tahun_lulus DESC, a.nama')
            ->map(function ($x) {
                $x->url_edit = route('admin.alumni', ['tab' => 'data', 'edit_alumni' => $x->id]) . '#form-data';
                return $x;
            });
        $editAlumni = ($aid = $req->integer('edit_alumni')) ? ($alumni->firstWhere('id', $aid) ?? abort(404)) : null;

        $kegiatanAlumni = $this->q("
            SELECT k.id, k.judul, k.jenis, k.tanggal, k.lokasi_tautan, k.jumlah_peserta, k.deskripsi, k.status,
                   (SELECT count(*) FROM kegiatan_alumni_peserta p WHERE p.kegiatan_alumni_id = k.id) AS alumni_terlibat,
                   (SELECT count(*) FROM foto f JOIN album a ON a.id = f.album_id WHERE a.kegiatan_alumni_id = k.id) AS foto
              FROM kegiatan_alumni k ORDER BY k.tanggal DESC")
            ->map(function ($x) {
                $x->url_edit = route('admin.alumni', ['tab' => 'keg', 'edit_kegiatan' => $x->id]) . '#form-keg';
                $x->url_hapus = route('admin.alumni.kegiatan.hapus', $x->id);
                return $x;
            });
        $editKegiatan = ($kid = $req->integer('edit_kegiatan')) ? ($kegiatanAlumni->firstWhere('id', $kid) ?? abort(404)) : null;

        $tracer = $this->q("
            SELECT r.*, p.laporan_berkas_id, p.tanggal_buka, p.tanggal_tutup,
                   (SELECT count(*) FROM survei_pengguna s WHERE s.periode_id = r.periode_id) AS survei
              FROM v_rekap_tracer r JOIN tracer_periode p ON p.id = r.periode_id
             ORDER BY r.tahun_lulus_sampai DESC, r.periode_id DESC")
            ->map(function ($x) {
                $x->url_rekap = route('admin.alumni', ['tab' => 'tracer', 'periode' => $x->periode_id]) . '#rekap-tracer';
                $x->url_ekspor = route('admin.tracer.ekspor', $x->periode_id);
                $x->url_hapus = route('admin.tracer.hapus', $x->periode_id);
                return $x;
            });

        // PB-24 · ?periode=ID -> rekap rinci + formulir terisi
        $periodeAktif = ($pid = $req->integer('periode')) ? DB::selectOne('SELECT * FROM tracer_periode WHERE id = ?', [$pid]) : null;
        abort_if($req->integer('periode') && !$periodeAktif, 404);
        $rekap = $periodeAktif ? $tracer->firstWhere('periode_id', $periodeAktif->id) : null;
        $rekapGaji = $periodeAktif ? $this->q('SELECT rentang_gaji, count(*) AS n FROM tracer_respons
                                                 WHERE periode_id = ? AND rentang_gaji IS NOT NULL GROUP BY 1', [$periodeAktif->id])->pluck('n', 'rentang_gaji') : collect();
        $responTerbaru = $periodeAktif ? $this->q('SELECT a.nim, a.nama, a.tahun_lulus, r.diisi_pada, r.status_kerja FROM tracer_respons r
                                                     JOIN alumni a ON a.id = r.alumni_id WHERE r.periode_id = ? ORDER BY r.diisi_pada DESC LIMIT 10', [$periodeAktif->id]) : collect();

        // PB-25 · admin tetap melihat lowongan arsip; saring ?loker_status=tayang|arsip
        $lokerStatus = in_array($req->query('loker_status'), ['tayang', 'arsip'], true) ? $req->query('loker_status') : null;
        $lowongan = $this->q('SELECT id, posisi, perusahaan, jenis, lokasi, tanggal_tutup, sumber, jumlah_klik, status
                                FROM lowongan' . ($lokerStatus ? ' WHERE status = ?' : '') . " ORDER BY (status = 'tayang') DESC, tanggal_tutup DESC",
            $lokerStatus ? [$lokerStatus] : [])
            ->map(function ($x) {
                $x->url_edit = route('admin.alumni', ['tab' => 'loker', 'edit_loker' => $x->id]) . '#form-loker';
                $x->url_hapus = route('admin.lowongan.hapus', $x->id);
                return $x;
            });
        $editLoker = ($lid = $req->integer('edit_loker')) ? DB::selectOne('SELECT * FROM lowongan WHERE id = ?', [$lid]) : null;
        abort_if($req->integer('edit_loker') && !$editLoker, 404);

        $tahunLulus = $this->q('SELECT DISTINCT tahun_lulus FROM alumni ORDER BY tahun_lulus DESC')->pluck('tahun_lulus');
        $tambahParam = (string) $req->query('tambah', '');
        $modeTambah = !$editAlumni && !$editKegiatan && !$periodeAktif && !$editLoker && in_array($tambahParam, ['keg', 'tracer', 'loker'], true)
            ? $tambahParam
            : null;

        return \Inertia\Inertia::render('Admin/Alumni/Index', [
            'kpi' => $kpi,
            'alumni' => $alumni->values(),
            'kegiatanAlumni' => $kegiatanAlumni->values(),
            'tracer' => $tracer->values(),
            'lowongan' => $lowongan->values(),
            'tahunLulus' => $tahunLulus->values(),
            'periodeAktif' => $periodeAktif,
            'rekap' => $rekap,
            'rekapGaji' => $rekapGaji,
            'responTerbaru' => $responTerbaru->values(),
            'lokerStatus' => $lokerStatus,
            'editAlumni' => $editAlumni,
            'editKegiatan' => $editKegiatan,
            'editLoker' => $editLoker,
            'modeTambah' => $modeTambah,
            'statusKerja' => TracerController::STATUS_KERJA,
            'kesesuaianPilihan' => TracerController::KESESUAIAN,
            'jenisInstansiPilihan' => TracerController::JENIS_INSTANSI,
            'jenisKegiatanAlumni' => AlumniController::JENIS_KEGIATAN,
            'gajiPilihan' => TracerController::GAJI,
            'pertanyaanBawaanCount' => count(TracerController::PERTANYAAN_BAWAAN),
            'jenisLoker' => LowonganController::JENIS,
            'sumberLoker' => LowonganController::SUMBER,
            'tabAwal' => (string) $req->query('tab', 'data'),
            'tahunSekarang' => (int) date('Y'),
            'url' => [
                'dasar' => route('admin.alumni'),
                'simpan_alumni' => route('admin.alumni.simpan'),
                'templat_kelulusan' => route('admin.alumni.templat_kelulusan'),
                'impor_kelulusan' => route('admin.alumni.impor_kelulusan'),
                'simpan_kegiatan' => route('admin.alumni.kegiatan.simpan'),
                'tambah_kegiatan' => route('admin.alumni', ['tab' => 'keg', 'tambah' => 'keg']),
                'simpan_tracer' => route('admin.tracer.simpan'),
                'tambah_tracer' => route('admin.alumni', ['tab' => 'tracer', 'tambah' => 'tracer']),
                'kirim_undangan' => route('admin.tracer.undangan'),
                'impor_tracer' => route('admin.tracer.impor'),
                'simpan_lowongan' => route('admin.lowongan.simpan'),
                'tambah_loker' => route('admin.alumni', ['tab' => 'loker', 'tambah' => 'loker']),
                'tracer_publik' => route('public.tracer'),
            ],
        ]);
    }
}
