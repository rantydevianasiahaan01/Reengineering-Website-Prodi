<?php

namespace App\Http\Controllers;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Halaman publik yang membaca database (skema SQL V0–V2).
 * Hanya data yang boleh tampil ke publik yang diambil:
 *   - dosen: aktif + tampil_publik (lewat v_dosen_publik), email hanya bila tampil_email
 *   - riset/publikasi/PkM/HKI: hanya yang sudah 'disetujui'
 * Bentuk objek disesuaikan dengan nama field yang dipakai view publik.
 */
class PublikController extends Controller
{
    private function q(string $sql, array $b = []): Collection
    {
        return collect(DB::select($sql, $b));
    }

    /** Path foto hanya dikirim bila filenya benar-benar ada (mencegah gambar rusak). */
    private function foto(?string $path): ?string
    {
        return $path && Storage::disk('public')->exists($path) ? $path : null;
    }

    /** Label jabatan fungsional untuk tampilan publik. */
    private function jafung(?string $j): ?string
    {
        return $j === 'Profesor' ? 'Guru Besar' : $j;
    }

    private function kelompok(?int $id, ?string $nama, ?string $kode): ?object
    {
        return $id ? (object) ['id' => $id, 'nama' => $nama, 'kode' => $kode] : null;
    }

    private function strukturalDosen(): Collection
    {
        return $this->q('SELECT dosen_id, jabatan FROM struktur_organisasi WHERE dosen_id IS NOT NULL')
            ->groupBy('dosen_id')->map(fn ($g) => $g->pluck('jabatan')->implode(', '));
    }

    /* ------------------------------------------------------------------ */
    /**
     * Halaman Mahasiswa publik.
     *  PB-16 · rekap per angkatan (hanya angka agregat, TANPA nama/NIM/kontak), dihitung langsung dari tabel mahasiswa.
     *  PB-14 · prestasi dari view v_prestasi_publik (hanya yang disetujui).
     */
    public function mahasiswa()
    {
        $r = DB::selectOne("
            SELECT count(*) FILTER (WHERE status = 'aktif') AS aktif,
                   CASE WHEN count(ipk) FILTER (WHERE status = 'aktif') >= 5 THEN avg(ipk) FILTER (WHERE status = 'aktif') END AS ipk,
                   count(*) FILTER (WHERE status = 'aktif' AND beasiswa <> 'tidak') AS beasiswa,
                   (SELECT count(*) FROM dosen WHERE aktif) AS dosen,
                   (SELECT count(*) FROM v_prestasi_publik WHERE EXTRACT(YEAR FROM tanggal) = EXTRACT(YEAR FROM CURRENT_DATE)) AS prestasi,
                   (SELECT round(avg((tahun_lulus - angkatan) * 12)) FROM alumni WHERE tahun_lulus >= angkatan) AS masa_studi
              FROM mahasiswa");
        $statMahasiswa = array_filter([
            'aktif' => $r->aktif ?: null,
            'ipk' => $r->ipk !== null ? number_format((float) $r->ipk, 2, ',', '') : null,
            'rasio' => $r->aktif && $r->dosen ? (int) round($r->aktif / $r->dosen) : null,
            'prestasi' => $r->prestasi ?: null,
            'masa_studi' => $r->masa_studi ? (int) $r->masa_studi : null,
            'beasiswa' => $r->beasiswa ?: null,
        ], fn ($v) => $v !== null);

        $perAngkatan = $this->q("
            SELECT angkatan, count(*) AS diterima,
                   count(*) FILTER (WHERE status = 'aktif') AS aktif,
                   count(*) FILTER (WHERE status = 'cuti')  AS cuti,
                   count(*) FILTER (WHERE status = 'lulus') AS lulus,
                   CASE WHEN count(ipk) >= 5 THEN round(avg(ipk), 2) END AS rata_ipk   -- < 5 orang: disembunyikan (cegah IPK perorangan terbaca)
              FROM mahasiswa GROUP BY angkatan ORDER BY angkatan DESC");

        $prestasi = $this->q('SELECT * FROM v_prestasi_publik ORDER BY tanggal DESC NULLS LAST, id DESC LIMIT 60')
            ->map(function ($p) {
                $p->foto = $this->foto($p->foto_path ?? null);   // null bila tidak ada / file hilang
                return $p;
            });

        $karya = $this->q("
            SELECT k.judul, k.jenis, k.ringkasan AS deskripsi, k.tautan AS tautan_demo, NULL AS tautan_repo,
                   d.nama, d.gelar_depan, d.gelar_belakang, d.id AS pembimbing_id
              FROM karya_mahasiswa k LEFT JOIN dosen d ON d.id = k.pembimbing_id
             WHERE k.status = 'terbit' ORDER BY k.tahun DESC, k.id DESC LIMIT 12")
            ->map(function ($k) {
                $k->pembimbing = $k->pembimbing_id ? (object) ['nama' => $k->nama, 'gelar_depan' => $k->gelar_depan, 'gelar_belakang' => $k->gelar_belakang] : null;
                return $k;
            });

        return \Inertia\Inertia::render('Publik/Mahasiswa', [
            'statMahasiswa' => $statMahasiswa,
            'perAngkatan' => $perAngkatan->values(),
            'prestasi' => $prestasi->values(),
            'karya' => $karya->values(),
        ]);
    }

    /* ------------------------------------------------------------------ */
    /**
     * PB-19 · Halaman Riset publik (tanpa login): roadmap + penelitian/publikasi/PkM/HKI yang SUDAH DISETUJUI,
     * dapat disaring per tahun & kelompok keahlian (?tahun=2025&kk=2).
     */
    public function riset(\Illuminate\Http\Request $request)
    {
        $jenis = in_array($request->query('jenis'), ['jurnal', 'prosiding', 'majalah', 'lainnya'], true)
            ? $request->query('jenis')
            : null;
        $filter = ['tahun' => $request->integer('tahun') ?: null, 'kk' => $request->integer('kk') ?: null, 'jenis' => $jenis];
        $syarat = ' WHERE TRUE';
        $ikat = [];
        if ($filter['tahun']) {
            $syarat .= ' AND x.tahun = ?';
            $ikat[] = $filter['tahun'];
        }
        if ($filter['kk']) {
            $syarat .= ' AND d.kelompok_keahlian_id = ?';
            $ikat[] = $filter['kk'];
        }
        $ambil = fn (string $view, string $urut) => $this->q("SELECT x.*, d.kelompok_keahlian_id AS kk FROM {$view} x
            JOIN dosen d ON d.id = x.dosen_id{$syarat} ORDER BY {$urut}", $ikat);

        $penelitian = $ambil('v_penelitian_publik', 'x.tahun DESC, x.judul');
        $publikasi = $ambil('v_publikasi_publik', 'x.tahun DESC, x.judul')
            ->when($jenis, fn ($c) => $c->where('jenis', $jenis)->values());
        $pkm = $ambil('v_pkm_publik', 'x.tahun DESC, x.judul');
        $hki = $this->q("SELECT h.id, h.judul, h.jenis, h.tahun, d.nama AS nama_dosen FROM hki h JOIN dosen d ON d.id = h.dosen_id
            WHERE h.status = 'disetujui'" . str_replace(['WHERE TRUE', 'x.'], ['', 'h.'], $syarat) . ' ORDER BY h.tahun DESC', $ikat);

        $roadmap = $this->q('SELECT r.*, k.nama AS kelompok,
                (SELECT count(*) FROM penelitian p WHERE p.roadmap_id = r.id AND p.status = \'disetujui\') AS jumlah_penelitian
              FROM roadmap_penelitian r LEFT JOIN kelompok_keahlian k ON k.id = r.kelompok_keahlian_id
             WHERE r.aktif ORDER BY r.urutan, r.tahun_mulai');
        $stat = (array) DB::selectOne("SELECT
              (SELECT count(*) FROM v_penelitian_publik) AS penelitian, (SELECT count(*) FROM v_publikasi_publik) AS publikasi,
              (SELECT count(*) FROM v_publikasi_publik WHERE indeksasi = 'scopus') AS scopus,
              (SELECT count(*) FROM v_pkm_publik) AS pkm, (SELECT count(*) FROM hki WHERE status = 'disetujui') AS hki");
        $daftarTahun = $this->q("SELECT DISTINCT tahun FROM (SELECT tahun FROM v_penelitian_publik UNION SELECT tahun FROM v_publikasi_publik
            UNION SELECT tahun FROM v_pkm_publik) t ORDER BY tahun DESC")->pluck('tahun');
        $kelompokKeahlian = $this->q('SELECT id, nama FROM kelompok_keahlian ORDER BY nama');

        return \Inertia\Inertia::render('Publik/Riset', [
            'filter' => $filter,
            'penelitian' => $penelitian->values(),
            'publikasi' => $publikasi->values(),
            'pkm' => $pkm->values(),
            'hki' => $hki->values(),
            'roadmap' => $roadmap->values(),
            'stat' => $stat,
            'daftarTahun' => $daftarTahun->values(),
            'kelompokKeahlian' => $kelompokKeahlian->values(),
            'urlDasar' => route('public.riset'),
        ]);
    }

    /* ------------------------------------------------------------------ */
    /** PB-20 #4 · hanya kegiatan TERBIT (v_kegiatan_publik) · PB-22 #4 · galeri album terbit */
    public function kegiatan()
    {
        $KAT = \App\Http\Controllers\Admin\KegiatanController::KATEGORI;
        $semua = $this->q('SELECT v.*, k.jumlah_hadir FROM v_kegiatan_publik v JOIN kegiatan k ON k.id = v.id ORDER BY v.mulai')
            ->map(function ($k) use ($KAT) {
                $k->kategori_kode = $k->kategori;
                $k->kategori = $KAT[$k->kategori] ?? $k->kategori;
                $k->poster = $this->foto($k->poster_path);
                $k->buka_pendaftaran = (bool) $k->pendaftaran_dibuka && ($k->sisa_kuota === null || $k->sisa_kuota > 0);
                return $k;
            });
        $sekarang = now();
        $agenda = $semua->filter(fn ($k) => \Illuminate\Support\Carbon::parse($k->selesai ?? $k->mulai)->gte($sekarang))->values();
        $kegiatan = $semua->filter(fn ($k) => \Illuminate\Support\Carbon::parse($k->selesai ?? $k->mulai)->lt($sekarang))->sortByDesc('mulai')->values();
        $foto = $this->q("SELECT b.path_penyimpanan AS file, f.alt_text, f.keterangan
                            FROM foto f JOIN album a ON a.id = f.album_id JOIN berkas b ON b.id = f.berkas_id
                           WHERE a.status = 'terbit' AND (a.kegiatan_id IS NULL OR a.kegiatan_id IN (SELECT id FROM kegiatan WHERE status IN ('terbit','arsip')))
                           ORDER BY f.created_at DESC LIMIT 24")
            ->filter(fn ($f) => $this->foto($f->file))->values();

        return \Inertia\Inertia::render('Publik/Kegiatan/Index', [
            'agenda' => $agenda->values(),
            'kegiatan' => $kegiatan->values(),
            'foto' => $foto->values(),
            'kategoriPilihan' => array_values($KAT),
            'urlEkspor' => route('public.kegiatan_ekspor'),
            'urlSertifikat' => route('public.kegiatan_sertifikat'),
        ]);
    }

    /** Ekspor daftar kegiatan publik terbit (CSV atau ICS) sesuai filter kategori opsional. */
    public function kegiatanEkspor(\Illuminate\Http\Request $request)
    {
        $KAT = \App\Http\Controllers\Admin\KegiatanController::KATEGORI;
        $filter = trim((string) $request->query('kategori', ''));
        $format = strtolower((string) $request->query('format', 'csv')) === 'ics' ? 'ics' : 'csv';

        $semua = $this->q('SELECT v.* FROM v_kegiatan_publik v ORDER BY v.mulai')
            ->filter(function ($k) use ($KAT, $filter) {
                if ($filter === '' || $filter === 'semua') {
                    return true;
                }
                $label = $KAT[$k->kategori] ?? $k->kategori;
                return $k->kategori === $filter || \Illuminate\Support\Str::slug($label) === \Illuminate\Support\Str::slug($filter);
            })
            ->values();

        $akhiran = ($filter !== '' && $filter !== 'semua') ? '-' . \Illuminate\Support\Str::slug($filter) : '';

        if ($format === 'ics') {
            $esc = fn (?string $s) => str_replace(["\\", "\r\n", "\n", "\r", ',', ';'], ["\\\\", '\n', '\n', '\n', '\,', '\;'], (string) $s);
            $baris = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Prodi S1 Informatika IT Del//Kegiatan//ID', 'CALSCALE:GREGORIAN'];
            $nowUtc = now('UTC')->format('Ymd\THis\Z');
            foreach ($semua as $k) {
                $mulai = \Illuminate\Support\Carbon::parse($k->mulai)->utc()->format('Ymd\THis\Z');
                $selesai = \Illuminate\Support\Carbon::parse($k->selesai ?? $k->mulai)->utc()->format('Ymd\THis\Z');
                $katLabel = $KAT[$k->kategori] ?? $k->kategori;
                $baris[] = 'BEGIN:VEVENT';
                $baris[] = "UID:kegiatan-{$k->id}@if.del.ac.id";
                $baris[] = "DTSTAMP:{$nowUtc}";
                $baris[] = "DTSTART:{$mulai}";
                $baris[] = "DTEND:{$selesai}";
                $baris[] = 'SUMMARY:' . $esc($k->judul);
                $baris[] = 'CATEGORIES:' . $esc($katLabel);
                if (!empty($k->lokasi_tautan)) {
                    $baris[] = 'LOCATION:' . $esc($k->lokasi_tautan);
                }
                if (!empty($k->deskripsi)) {
                    $baris[] = 'DESCRIPTION:' . $esc(\Illuminate\Support\Str::limit($k->deskripsi, 300));
                }
                $baris[] = 'END:VEVENT';
            }
            $baris[] = 'END:VCALENDAR';

            return response(implode("\r\n", $baris) . "\r\n", 200, [
                'Content-Type' => 'text/calendar; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="kegiatan-prodi' . $akhiran . '.ics"',
            ]);
        }

        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, ['Judul', 'Kategori', 'Mulai', 'Selesai', 'Mode', 'Lokasi / Tautan', 'Pembicara', 'Penyelenggara'], ';', '"', '');
        foreach ($semua as $k) {
            fputcsv($f, [
                $k->judul,
                $KAT[$k->kategori] ?? $k->kategori,
                $k->mulai,
                $k->selesai ?? '',
                $k->mode ?? '',
                $k->lokasi_tautan ?? '',
                $k->pembicara ?? '',
                $k->penyelenggara ?? '',
            ], ';', '"', '');
        }
        rewind($f);

        return response(stream_get_contents($f), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="kegiatan-prodi' . $akhiran . '.csv"',
        ]);
    }

    /** Detail kegiatan + formulir pendaftaran (PB-21). Kegiatan draf/review/arsip -> 404. */
    public function kegiatanLihat(int $id)
    {
        $k = DB::selectOne('SELECT v.*, k.buka_pendaftaran AS buka FROM v_kegiatan_publik v JOIN kegiatan k ON k.id = v.id WHERE v.id = ?', [$id]) ?? abort(404);
        $k->kategori_label = \App\Http\Controllers\Admin\KegiatanController::KATEGORI[$k->kategori] ?? $k->kategori;
        $k->poster = $this->foto($k->poster_path);
        $k->bisa_daftar = (bool) $k->pendaftaran_dibuka && ($k->sisa_kuota === null || $k->sisa_kuota > 0);
        $k->alasan_tutup = !$k->bisa_daftar && $k->buka
            ? ($k->sisa_kuota === 0 ? 'Kuota pendaftaran sudah penuh.' : 'Batas waktu pendaftaran sudah lewat.') : null;
        $fotoKegiatan = $this->q("SELECT b.path_penyimpanan AS file, f.alt_text, f.keterangan FROM foto f
                                    JOIN album a ON a.id = f.album_id JOIN berkas b ON b.id = f.berkas_id
                                   WHERE a.kegiatan_id = ? AND a.status = 'terbit' ORDER BY f.urutan, f.id", [$id])
            ->filter(fn ($f) => $this->foto($f->file))->values();

        return \Inertia\Inertia::render('Publik/Kegiatan/Detail', [
            'kegiatan' => $k,
            'fotoKegiatan' => $fotoKegiatan->values(),
            'urlDaftar' => route('public.kegiatan_daftar', $k->id),
            'urlSemua' => route('public.kegiatan'),
            'urlSertifikat' => route('public.kegiatan_sertifikat'),
        ]);
    }

    /** Halaman cek & unduh e-sertifikat kegiatan berdasarkan kode pendaftaran. */
    public function sertifikat(\Illuminate\Http\Request $request)
    {
        return \Inertia\Inertia::render('Publik/Kegiatan/Sertifikat', [
            'kodeAwal' => (string) $request->query('kode', ''),
            'urlUnduh' => route('public.kegiatan_sertifikat_unduh'),
            'urlKegiatan' => route('public.kegiatan'),
        ]);
    }

    /** Unduh e-sertifikat PDF berdasarkan kode pendaftaran (hanya jika peserta hadir & e-sertifikat aktif). */
    public function unduhSertifikat(\Illuminate\Http\Request $request)
    {
        $v = $request->validate([
            'kode' => ['required', 'string', 'max:40'],
        ], ['kode.required' => 'Masukkan kode pendaftaran terlebih dahulu.']);

        $kode = strtoupper(trim($v['kode']));
        $p = DB::selectOne(
            'SELECT pk.id, pk.kode_pendaftaran, pk.nama, pk.status, pk.hadir, pk.nomor_sertifikat,
                    pk.sertifikat_berkas_id, k.judul AS judul_kegiatan, k.mulai, k.e_sertifikat,
                    b.path_penyimpanan AS sertifikat_path, b.jenis AS berkas_jenis
               FROM peserta_kegiatan pk
               JOIN kegiatan k ON k.id = pk.kegiatan_id
               LEFT JOIN berkas b ON b.id = pk.sertifikat_berkas_id
              WHERE upper(pk.kode_pendaftaran) = ?',
            [$kode]
        );

        if (!$p) {
            return redirect()->route('public.kegiatan_sertifikat')
                ->withInput()
                ->withErrors(['kode' => 'Kode pendaftaran tidak ditemukan.']);
        }

        if (!$p->e_sertifikat) {
            return redirect()->route('public.kegiatan_sertifikat')
                ->withInput()
                ->withErrors(['kode' => 'Kegiatan ini tidak menerbitkan e-sertifikat.']);
        }

        if (!$p->hadir || $p->status === 'batal' || !$p->nomor_sertifikat) {
            return redirect()->route('public.kegiatan_sertifikat')
                ->withInput()
                ->withErrors(['kode' => 'Peserta belum terverifikasi hadir; e-sertifikat tidak tersedia.']);
        }

        $pdf = null;
        if ($p->sertifikat_path) {
            $disk = \App\Support\Berkas::disk($p->berkas_jenis ?? 'dokumen', $p->sertifikat_path);
            if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($p->sertifikat_path)) {
                $pdf = \Illuminate\Support\Facades\Storage::disk($disk)->get($p->sertifikat_path);
            }
        }
        $pdf ??= \App\Support\SertifikatPdf::buat($p->nama, $p->nomor_sertifikat, $p->judul_kegiatan, $p->mulai);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="e-sertifikat-' . \Illuminate\Support\Str::slug($p->kode_pendaftaran) . '.pdf"',
        ]);
    }

    /**
     * PB-21 · Pendaftaran online. Aturan buka/kuota/batas waktu dijaga TRIGGER database
     * (PD001 tidak dibuka, PD002 lewat batas, PD003 kuota penuh) -> aman walau dua orang mendaftar bersamaan.
     */
    public function daftarKegiatan(\Illuminate\Http\Request $request, int $id)
    {
        abort_unless(DB::selectOne('SELECT 1 AS ada FROM v_kegiatan_publik WHERE id = ?', [$id]), 404);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'nim_instansi' => ['nullable', 'string', 'max:150'],
            'hp' => ['nullable', 'regex:/^[+]?[0-9 -]{8,24}$/'],
            'setuju' => ['accepted'],
        ], [
            'required' => ':attribute wajib diisi.', 'email' => 'Format email tidak valid.',
            'hp.regex' => 'Nomor HP hanya angka (8–24 digit).', 'setuju.accepted' => 'Centang persetujuan penggunaan data.',
        ], ['nama' => 'Nama', 'email' => 'Email']);
        unset($data['setuju']);
        $data['email'] = strtolower($data['email']);

        if (DB::table('peserta_kegiatan')->where('kegiatan_id', $id)->where('email', $data['email'])->where('status', '<>', 'batal')->exists()) {
            return back()->withInput()->withErrors(['email' => 'Email ini sudah terdaftar pada kegiatan ini.']);
        }
        try {
            // transaksi = savepoint: bila trigger menolak, koneksi tetap bersih
            $pid = DB::transaction(fn () => DB::table('peserta_kegiatan')->insertGetId($data + ['kegiatan_id' => $id]));
        } catch (\Illuminate\Database\QueryException $e) {
            $pesan = match ($e->getCode()) {
                'PD001' => 'Pendaftaran kegiatan ini tidak dibuka.',
                'PD002' => 'Maaf, batas waktu pendaftaran sudah lewat.',
                'PD003' => 'Maaf, kuota pendaftaran sudah penuh.',
                default => throw $e,
            };
            return back()->withInput()->withErrors(['daftar' => $pesan]);
        }
        $kode = DB::table('peserta_kegiatan')->where('id', $pid)->value('kode_pendaftaran');

        return redirect()->route('public.kegiatan_lihat', $id)->with('pendaftaran', ['kode' => $kode, 'nama' => $data['nama'], 'email' => $data['email']]);
    }

    /* ------------------------------------------------------------------ */
    /** Halaman Alumni: rekap tracer terbit (PB-24), cerita alumni, lowongan aktif (PB-25). */
    public function alumni()
    {
        $r = DB::selectOne('SELECT t.*, p.laporan_berkas_id FROM v_tracer_publik t JOIN tracer_periode p ON p.id = t.periode_id');
        $tracer = null;
        if ($r && $r->jumlah_responden > 0) {
            $n = (int) $r->jumlah_responden;
            $laporan = $r->laporan_berkas_id ? DB::selectOne('SELECT path_penyimpanan FROM berkas WHERE id = ?', [$r->laporan_berkas_id])?->path_penyimpanan : null;
            $tracer = [
                'periode' => $r->periode, 'responden' => $n, 'angkatan' => "{$r->tahun_lulus_dari}–{$r->tahun_lulus_sampai}",
                'masa_tunggu' => $r->rata_masa_tunggu_bulan !== null ? str_replace('.', ',', (string) $r->rata_masa_tunggu_bulan) : null,
                'sesuai' => (int) round(100 * $r->sesuai_bidang / $n),
                'bekerja' => (int) round(100 * ($r->bekerja + $r->wirausaha + $r->studi_lanjut) / $n),
                'bidang' => collect(\App\Http\Controllers\Admin\TracerController::STATUS_KERJA)
                    ->mapWithKeys(fn ($l, $k) => [$l => (int) round(100 * $r->$k / $n)])->filter()->all(),
                'laporan' => $laporan && str_starts_with($laporan, 'publik/') ? $laporan : null,
            ];
        }
        $cerita = $this->q('SELECT * FROM v_alumni_publik ORDER BY tahun_lulus DESC LIMIT 6')
            ->map(function ($c) {
                $c->mahasiswa = (object) ['nama' => $c->nama, 'angkatan' => $c->angkatan];
                return $c;
            });
        $kegiatanAlumni = $this->q("SELECT judul, jenis, tanggal, lokasi_tautan AS lokasi, NULL AS foto, deskripsi
                                      FROM kegiatan_alumni WHERE status = 'terbit' ORDER BY tanggal DESC LIMIT 8");
        $J = \App\Http\Controllers\Admin\LowonganController::JENIS;
        $lowongan = $this->q('SELECT * FROM v_lowongan_publik ORDER BY tanggal_tutup')
            ->map(function ($l) use ($J) {
                $l->jenis = $J[$l->jenis] ?? $l->jenis;
                $l->tutup = $l->tanggal_tutup;
                $l->tautan = $l->tautan_lamaran;
                return $l;
            });
        $tracerAktif = DB::selectOne('SELECT id FROM v_tracer_aktif LIMIT 1') !== null;

        return \Inertia\Inertia::render('Publik/Alumni', [
            'tracer' => $tracer,
            'cerita' => $cerita->values(),
            'kegiatanAlumni' => $kegiatanAlumni->values(),
            'lowongan' => $lowongan->values(),
            'tracerAktif' => $tracerAktif,
            'urlTracer' => route('public.tracer'),
            'urlJaringanAlumni' => route('public.formulir_isi', 'jaringan-alumni'),
        ]);
    }

    /** PB-24 #2 · Formulir tracer: hanya tampil selama ada periode aktif (status aktif & dalam tanggal buka–tutup). */
    public function tracer()
    {
        $periode = DB::selectOne('SELECT * FROM v_tracer_aktif ORDER BY tanggal_tutup LIMIT 1');
        $pertanyaan = $periode ? $this->q('SELECT * FROM tracer_pertanyaan WHERE periode_id = ? ORDER BY urutan', [$periode->id]) : collect();

        $T = \App\Http\Controllers\Admin\TracerController::class;
        return \Inertia\Inertia::render('Publik/Tracer', [
            'periode' => $periode,
            'pertanyaan' => $pertanyaan->values(),
            'statusKerja' => $T::STATUS_KERJA,
            'kesesuaian' => $T::KESESUAIAN,
            'gaji' => $T::GAJI,
            'tahunSekarang' => (int) date('Y'),
            'urlKirim' => route('public.tracer.kirim'),
            'urlAlumni' => route('public.alumni'),
        ]);
    }

    /**
     * Simpan jawaban tracer. Alumni diverifikasi dengan NIM + tahun lulus (fn_cari_alumni_tracer).
     * Sekali per periode: UNIQUE (periode_id, alumni_id). Periode/ sasaran dijaga trigger TR001/TR002.
     */
    public function kirimTracer(\Illuminate\Http\Request $request)
    {
        $periode = DB::selectOne('SELECT * FROM v_tracer_aktif WHERE id = ?', [$request->integer('periode_id')]);
        if (!$periode) {
            return redirect()->route('public.tracer')->withErrors(['tracer' => 'Periode tracer study sedang tidak dibuka.']);
        }
        $T = \App\Http\Controllers\Admin\TracerController::class;
        $pertanyaan = $this->q('SELECT * FROM tracer_pertanyaan WHERE periode_id = ? ORDER BY urutan', [$periode->id]);
        $aturan = [
            'nim' => ['required', 'string', 'max:20'],
            'tahun_lulus' => ['required', 'integer', 'between:2000,2100'],
            'status_kerja' => ['required', \Illuminate\Validation\Rule::in(array_keys($T::STATUS_KERJA))],
            'masa_tunggu_bulan' => ['nullable', 'required_if:status_kerja,bekerja,wirausaha', 'integer', 'between:0,120'],
            'kesesuaian_bidang' => ['nullable', 'required_if:status_kerja,bekerja,wirausaha', \Illuminate\Validation\Rule::in(array_keys($T::KESESUAIAN))],
            'rentang_gaji' => ['nullable', \Illuminate\Validation\Rule::in(array_keys($T::GAJI))],
            'setuju' => ['accepted'],
        ];
        $nama = ['nim' => 'NIM', 'tahun_lulus' => 'Tahun lulus', 'status_kerja' => 'Status saat ini',
            'masa_tunggu_bulan' => 'Masa tunggu', 'kesesuaian_bidang' => 'Kesesuaian bidang'];
        foreach ($pertanyaan as $q) {
            $aturan["jawaban.{$q->id}"] = array_merge([$q->wajib ? 'required' : 'nullable'], match ($q->tipe) {
                'skala' => ['integer', 'between:1,5'],
                'angka' => ['numeric'],
                'pilihan' => [\Illuminate\Validation\Rule::in(json_decode($q->opsi ?? '[]', true) ?: [])],
                default => ['string', 'max:2000'],
            });
            $nama["jawaban.{$q->id}"] = '"' . \Illuminate\Support\Str::limit($q->teks, 60) . '"';
        }
        $data = $request->validate($aturan, [
            'required' => ':attribute wajib diisi.',
            'required_if' => ':attribute wajib diisi bila Anda bekerja / berwirausaha.',
            'setuju.accepted' => 'Centang persetujuan penggunaan data.',
        ], $nama);

        $alumniId = DB::selectOne('SELECT fn_cari_alumni_tracer(?, ?::smallint) AS id', [strtoupper(trim($data['nim'])), $data['tahun_lulus']])->id;
        if (!$alumniId) {
            return back()->withInput()->withErrors(['nim' => 'Data alumni dengan NIM dan tahun lulus tersebut tidak ditemukan. Periksa kembali atau hubungi admin prodi.']);
        }
        if (DB::selectOne('SELECT 1 AS ada FROM tracer_respons WHERE periode_id = ? AND alumni_id = ?', [$periode->id, $alumniId])) {
            return back()->withInput()->withErrors(['nim' => 'Anda sudah mengisi tracer study untuk periode ini. Terima kasih!']);
        }

        try {
            DB::transaction(function () use ($periode, $alumniId, $data, $pertanyaan) {
                $rid = DB::table('tracer_respons')->insertGetId([
                    'periode_id' => $periode->id, 'alumni_id' => $alumniId, 'status_kerja' => $data['status_kerja'],
                    'masa_tunggu_bulan' => $data['masa_tunggu_bulan'] ?? null, 'kesesuaian_bidang' => $data['kesesuaian_bidang'] ?? null,
                    'rentang_gaji' => $data['rentang_gaji'] ?? null,
                ]);
                foreach ($pertanyaan as $q) {
                    $v = $data['jawaban'][$q->id] ?? null;
                    if ($v !== null && $v !== '') {
                        DB::table('tracer_jawaban')->insert(['respons_id' => $rid, 'pertanyaan_id' => $q->id, 'nilai' => (string) $v]);
                    }
                }
            });
        } catch (\Illuminate\Database\QueryException $e) {
            $pesan = match ($e->getCode()) {
                'TR001' => 'Periode tracer study sedang tidak dibuka.',
                'TR002' => "Periode ini untuk lulusan tahun {$periode->tahun_lulus_dari}–{$periode->tahun_lulus_sampai}.",
                '23505' => 'Anda sudah mengisi tracer study untuk periode ini. Terima kasih!',
                default => throw $e,
            };
            return back()->withInput()->withErrors(['nim' => $pesan]);
        }

        return redirect()->route('public.tracer')->with('tracer_ok', true);
    }

    /* ------------------------------------------------------------------ */
    /** PB-10 · Profil prodi dari versi VMTS yang AKTIF (draf tidak pernah tampil). */
    public function profil()
    {
        $v = DB::selectOne('SELECT * FROM v_vmts_aktif');
        $profil = $v ? (object) [
            'visi' => $v->visi, 'sk_visi' => $v->sk_visi_nomor, 'tujuan' => $v->tujuan,
            'sejarah' => $v->sejarah, 'sambutan_kaprodi' => $v->sambutan_kaprodi,
        ] : null;
        $misi = $v ? $this->q('SELECT urutan, teks FROM vmts_misi WHERE versi_id = ? ORDER BY urutan', [$v->id]) : collect();
        $sasaran = $v ? $this->q('SELECT sasaran, indikator, target FROM vmts_sasaran WHERE versi_id = ? ORDER BY urutan', [$v->id]) : collect();

        $struktur = $this->q('SELECT s.jabatan, s.urutan, s.dosen_id, d.nama, d.gelar_depan, d.gelar_belakang,
                                     COALESCE(t.nama, s.tendik_nama) AS tendik_nama
                                FROM struktur_organisasi s
                                LEFT JOIN dosen d  ON d.id = s.dosen_id
                                LEFT JOIN tendik t ON t.id = s.tendik_id
                               ORDER BY s.urutan, s.jabatan')
            ->map(fn ($r) => (object) [
                'jabatan' => $r->jabatan, 'urutan' => $r->urutan, 'tendik_nama' => $r->tendik_nama,
                'dosen' => $r->dosen_id ? (object) ['nama' => $r->nama, 'gelar_depan' => $r->gelar_depan, 'gelar_belakang' => $r->gelar_belakang] : null,
            ]);

        $label = ['unggul' => 'Unggul', 'baik_sekali' => 'Baik Sekali', 'baik' => 'Baik'];
        $akreditasi = $this->q('SELECT a.peringkat, a.lembaga, a.nomor_sk, a.berlaku_mulai, a.berlaku_sampai, a.aktif,
                                       b.path_penyimpanan
                                  FROM akreditasi a LEFT JOIN berkas b ON b.id = a.sertifikat_berkas_id
                                 ORDER BY a.berlaku_mulai DESC')
            ->map(fn ($a) => (object) [
                'peringkat' => $label[$a->peringkat] ?? $a->peringkat, 'lembaga' => $a->lembaga, 'nomor_sk' => $a->nomor_sk,
                'berlaku_mulai' => $a->berlaku_mulai, 'berlaku_sampai' => $a->berlaku_sampai, 'aktif' => (bool) $a->aktif,
                // hanya dokumen publik (folder publik/) yang boleh ditautkan
                'file_sertifikat' => $a->path_penyimpanan && str_starts_with($a->path_penyimpanan, 'publik/') ? $this->foto($a->path_penyimpanan) : null,
            ]);

        return \Inertia\Inertia::render('Publik/Profil', [
            'profil' => $profil,
            'misi' => $misi->values(),
            'sasaran' => $sasaran->values(),
            'struktur' => $struktur->values(),
            'akreditasi' => $akreditasi->values(),
        ]);
    }

    /* ------------------------------------------------------------------ */
    public function dosen(\Illuminate\Http\Request $request)
    {
        // PB-06: kata kunci (nama/NIDN/bidang keahlian), kelompok keahlian (kode), jabatan fungsional
        $filter = [
            'q' => trim(mb_substr((string) $request->query('q', ''), 0, 100)),
            'kk' => strtolower(trim((string) $request->query('kk', ''))),
            'jafung' => trim((string) $request->query('jafung', '')),
        ];
        $struktural = $this->strukturalDosen();
        $pendidikan = $this->q('SELECT dosen_id, jenjang FROM riwayat_pendidikan_dosen')->groupBy('dosen_id');

        $dosen = $this->q("
            SELECT v.id, v.nidn, v.nama, d.gelar_depan, d.gelar_belakang, d.status_kepegawaian, v.bidang_keahlian, v.sinta_id,
                   v.jabatan_fungsional, v.foto_path, v.kelompok_keahlian_id, k.nama AS kk_nama, k.kode AS kk_kode
              FROM v_dosen_publik v
              JOIN dosen d ON d.id = v.id
              LEFT JOIN kelompok_keahlian k ON k.id = v.kelompok_keahlian_id
             ORDER BY v.nama")
            ->map(fn ($r) => (object) [
                'id' => $r->id,
                'nidn' => $r->nidn,
                'nama' => $r->nama,
                'gelar_depan' => $r->gelar_depan,
                'gelar_belakang' => $r->gelar_belakang,
                'status_kepegawaian' => $r->status_kepegawaian,
                'bidang_keahlian' => $r->bidang_keahlian,
                'sinta_id' => $r->sinta_id,
                'jabatan_fungsional' => $this->jafung($r->jabatan_fungsional),
                'jabatan_struktural' => $struktural[$r->id] ?? null,
                'foto' => $this->foto($r->foto_path),
                'kelompokKeahlian' => $this->kelompok($r->kelompok_keahlian_id, $r->kk_nama, $r->kk_kode),
                'pendidikan' => ($pendidikan[$r->id] ?? collect())->values()->all(),
            ]);

        $kelompokKeahlian = $this->q('SELECT id, kode, nama FROM kelompok_keahlian ORDER BY nama');
        $tendik = $this->q('SELECT nama, jabatan AS tugas FROM tendik WHERE aktif ORDER BY urutan, nama');

        $semua = $dosen;
        $cari = mb_strtolower($filter['q']);
        $dosen = $semua->filter(function ($d) use ($filter, $cari) {
            if ($cari !== '' && !str_contains(mb_strtolower($d->nama . ' ' . $d->nidn . ' ' . $d->bidang_keahlian), $cari)) {
                return false;
            }
            if ($filter['kk'] !== '' && strtolower($d->kelompokKeahlian?->kode ?? '') !== $filter['kk']) {
                return false;
            }
            return $filter['jafung'] === '' || $d->jabatan_fungsional === $filter['jafung'];
        })->values();

        // React (Inertia) -> resources/js/Pages/Publik/Dosen/Index.jsx.
        // Statistik dihitung di server dari SEMUA dosen; ke browser hanya dikirim dosen hasil filter.
        $jafung = fn ($j) => $semua->where('jabatan_fungsional', $j)->count();
        return \Inertia\Inertia::render('Publik/Dosen/Index', [
            'dosen' => $dosen->map(fn ($d) => [
                'id' => $d->id,
                'nama_lengkap' => \App\Support\Fmt::namaDosen($d),
                'inisial' => \App\Support\Fmt::inisial($d->nama),
                'nidn' => $d->nidn,
                'sinta_id' => $d->sinta_id,
                'kk_nama' => $d->kelompokKeahlian?->nama,
                'jabatan_fungsional' => $d->jabatan_fungsional,
                'jabatan_struktural' => $d->jabatan_struktural,
                'jenjang' => collect($d->pendidikan)->pluck('jenjang')->sort()->last(),
                'bidang_keahlian' => $d->bidang_keahlian,
                'foto_url' => $d->foto ? asset('storage/' . $d->foto) : null,
                'url' => route('public.dosen_profil', $d->id),
            ])->values(),
            'statistik' => [
                'total' => $semua->count(),
                'tetap' => $semua->where('status_kepegawaian', 'tetap')->count(),
                'guru_besar' => $jafung('Guru Besar'),
                'lektor_kepala' => $jafung('Lektor Kepala'),
                'lektor' => $jafung('Lektor'),
                's3' => $semua->filter(fn ($d) => collect($d->pendidikan)->contains('jenjang', 'S3'))->count(),
            ],
            'kelompokKeahlian' => $kelompokKeahlian->map(fn ($k) => ['kode' => strtolower($k->kode), 'nama' => $k->nama])->values(),
            'tendik' => $tendik->values(),
            'filter' => $filter,
            'jafungPilihan' => ['Guru Besar', 'Lektor Kepala', 'Lektor', 'Asisten Ahli', 'Tenaga Pengajar'],
            'urlDasar' => route('public.dosen'),
        ]);
    }

    /* ------------------------------------------------------------------ */
    public function dosenProfil(int $id)
    {
        $r = DB::selectOne("
            SELECT v.*, d.gelar_depan, d.gelar_belakang, d.nip, d.sertifikasi_dosen, d.tampil_email,
                   k.kode AS kk_kode
              FROM v_dosen_publik v
              JOIN dosen d ON d.id = v.id
              LEFT JOIN kelompok_keahlian k ON k.id = v.kelompok_keahlian_id
             WHERE v.id = ?", [$id]);
        abort_if(!$r, 404);   // tidak ada / tidak aktif / disembunyikan dari publik

        $dosen = (object) [
            'id' => $r->id,
            'nidn' => $r->nidn,
            'nip_nik' => null,                       // NIP tidak ditampilkan ke publik
            'nama' => $r->nama,
            'gelar_depan' => $r->gelar_depan,
            'gelar_belakang' => $r->gelar_belakang,
            'email' => $r->email,                    // view sudah NULL-kan bila tampil_email = false
            'tampil_email' => (bool) $r->tampil_email,
            'bidang_keahlian' => $r->bidang_keahlian,
            'biografi' => $r->biografi,
            'foto' => $this->foto($r->foto_path),
            'jabatan_fungsional' => $this->jafung($r->jabatan_fungsional),
            'jabatan_struktural' => $this->strukturalDosen()[$r->id] ?? null,
            'kelompokKeahlian' => $this->kelompok($r->kelompok_keahlian_id, $r->kelompok_keahlian, $r->kk_kode),
            'serdos' => (bool) $r->sertifikasi_dosen,
            'no_serdos' => null,
            'sinta_id' => $r->sinta_id,
            'scopus_id' => $r->scopus_id,
            'orcid' => $r->orcid,
            'scholar_url' => $r->tautan_google_scholar,
            'ruang' => null,
            'jam_konsultasi' => null,

            'pendidikan' => $this->q("
                SELECT jenjang, institusi AS perguruan_tinggi, program_studi AS prodi, tahun_lulus
                  FROM riwayat_pendidikan_dosen WHERE dosen_id = ?
                 ORDER BY tahun_lulus DESC", [$id])->all(),

            'riwayatJafung' => $this->q('SELECT jabatan, tmt FROM riwayat_jabatan_fungsional
                                          WHERE dosen_id = ? ORDER BY tmt DESC', [$id])
                ->map(fn ($j) => (object) ['jabatan' => $this->jafung($j->jabatan), 'tmt' => $j->tmt])->all(),

            'pengampu' => $this->q('SELECT mk.kode, mk.nama, mk.sks, p.tahun_akademik, p.periode
                                      FROM pengampu p JOIN mata_kuliah mk ON mk.id = p.mata_kuliah_id
                                     WHERE p.dosen_id = ? ORDER BY p.tahun_akademik DESC, mk.kode', [$id])
                ->map(fn ($a) => (object) [
                    'semester' => ucfirst($a->periode) . ' ' . $a->tahun_akademik,
                    'mataKuliah' => (object) ['kode' => $a->kode, 'nama' => $a->nama, 'sks' => $a->sks],
                ])->all(),

            'penelitian' => $this->q("
                SELECT judul, skema, sumber_dana, jumlah_dana AS dana, make_date(tahun, 1, 1) AS mulai
                  FROM penelitian WHERE dosen_id = ? AND status = 'disetujui'
                 ORDER BY tahun DESC, id DESC", [$id])
                ->map(function ($x) { $x->skema = $x->skema ? ucfirst(str_replace('_', ' ', $x->skema)) : null; return $x; })->all(),

            'publikasi' => $this->q("
                SELECT judul, jenis, tahun, doi, nama_media AS nama_forum,
                       NULLIF(concat_ws(', ', CASE WHEN volume IS NOT NULL THEN 'Vol. ' || volume END,
                                              CASE WHEN nomor  IS NOT NULL THEN 'No. ' || nomor END,
                                              CASE WHEN halaman IS NOT NULL THEN 'hlm. ' || halaman END), '') AS volume_hal,
                       CASE WHEN indeksasi = 'tidak_terindeks' THEN NULL
                            ELSE upper(replace(indeksasi, '_', ' ')) END AS indeks
                  FROM publikasi WHERE dosen_id = ? AND status = 'disetujui'
                 ORDER BY tahun DESC, id DESC", [$id])
                ->map(function ($x) { $x->jenis = ucfirst($x->jenis); return $x; })->all(),

            'pkm' => $this->q("
                SELECT judul, lokasi, mitra, make_date(tahun, 1, 1) AS tanggal
                  FROM pkm WHERE dosen_id = ? AND status = 'disetujui'
                 ORDER BY tahun DESC, id DESC", [$id])->all(),

            // PB-33 · buku dosen
            'buku' => $this->q('SELECT judul, penerbit, tahun, isbn, tautan FROM buku WHERE dosen_id = ? ORDER BY tahun DESC, id DESC', [$id])->all(),

            'hki' => $this->q("
                SELECT judul, jenis, COALESCE(nomor_sertifikat, nomor_pendaftaran) AS nomor
                  FROM hki WHERE dosen_id = ? AND status = 'disetujui'
                 ORDER BY tahun DESC, id DESC", [$id])
                ->map(function ($x) { $x->jenis = ucfirst(str_replace('_', ' ', $x->jenis)); return $x; })->all(),
        ];

        // React (Inertia) -> resources/js/Pages/Publik/Dosen/Profil.jsx
        $info = array_values(array_filter([
            ['NIDN', $dosen->nidn, true],
            ['Jabatan', $dosen->jabatan_struktural, false],
            ['Jabatan fungsional', $dosen->jabatan_fungsional, false],
            ['Email', $dosen->tampil_email ? $dosen->email : null, false],
            ['Serdos', $dosen->serdos ? 'Ya' : null, false],
            ['SINTA ID', $dosen->sinta_id, true],
            ['Scopus ID', $dosen->scopus_id, true],
        ], fn ($x) => filled($x[1])));
        $tautan = array_values(array_filter([
            ['SINTA', $dosen->sinta_id ? 'https://sinta.kemdiktisaintek.go.id/authors/profile/' . $dosen->sinta_id : null],
            ['Google Scholar', $dosen->scholar_url],
            ['Scopus', $dosen->scopus_id ? 'https://www.scopus.com/authid/detail.uri?authorId=' . $dosen->scopus_id : null],
            ['ORCID', $dosen->orcid ? 'https://orcid.org/' . $dosen->orcid : null],
        ], fn ($x) => filled($x[1])));

        return \Inertia\Inertia::render('Publik/Dosen/Profil', [
            'dosen' => [
                'nama' => $dosen->nama,
                'nama_lengkap' => \App\Support\Fmt::namaDosen($dosen),
                'inisial' => \App\Support\Fmt::inisial($dosen->nama),
                'foto_url' => $dosen->foto ? asset('storage/' . $dosen->foto) : null,
                'jabatan_fungsional' => $dosen->jabatan_fungsional,
                'jabatan_struktural' => $dosen->jabatan_struktural,
                'kk_nama' => $dosen->kelompokKeahlian?->nama,
                'biografi' => $dosen->biografi,
                'bidang_keahlian' => $dosen->bidang_keahlian,
                'pendidikan' => collect($dosen->pendidikan)->sortByDesc('jenjang')->values(),
                'riwayatJafung' => collect($dosen->riwayatJafung)->values(),
                'pengampu' => collect($dosen->pengampu)->map(fn ($a) => [
                    'kode' => $a->mataKuliah->kode, 'nama' => $a->mataKuliah->nama, 'sks' => $a->mataKuliah->sks, 'semester' => $a->semester,
                ])->values(),
                'penelitian' => collect($dosen->penelitian)->values(),
                'publikasi' => collect($dosen->publikasi)->values(),
                'pkm' => collect($dosen->pkm)->values(),
                'hki' => collect($dosen->hki)->values(),
                'buku' => collect($dosen->buku)->values(),
            ],
            'info' => $info,
            'tautan' => $tautan,
            // PB-31 · metrik terbaru hasil pembaruan SINTA & Scopus (beserta tanggal pembaruan)
            'metrik' => [
                'sinta' => $r->sinta_diperbarui_pada ? [
                    'skor' => $r->skor_sinta_keseluruhan !== null ? (float) $r->skor_sinta_keseluruhan : null,
                    'skor_3_tahun' => $r->skor_sinta_3_tahun !== null ? (float) $r->skor_sinta_3_tahun : null,
                    'diperbarui_pada' => $r->sinta_diperbarui_pada,
                ] : null,
                'scopus' => $r->scopus_diperbarui_pada ? [
                    'h_index' => $r->scopus_h_index,
                    'dokumen' => $r->scopus_jumlah_dokumen,
                    'sitasi' => $r->scopus_jumlah_sitasi,
                    'diperbarui_pada' => $r->scopus_diperbarui_pada,
                ] : null,
            ],
            'urlDaftar' => route('public.dosen'),
        ]);
    }
}
