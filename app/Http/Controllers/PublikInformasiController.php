<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman publik Galeri, Kontak, dan Kalender Akademik (desain Figma Sprint 3).
 * Berita, Pengumuman, Kurikulum, dan Beranda ditangani InformasiController (PB-30) — tidak diduplikasi di sini.
 *
 * Membaca struktur database yang sudah ada, tanpa model dan tanpa migrasi baru:
 *   - album / foto / berkas : galeri (hanya album berstatus 'terbit')
 *   - pengaturan_situs      : alamat, email, telepon, jam layanan (baris id = 1)
 *   - v_kalender_publik     : kalender akademik berstatus 'terbit'
 * Path berkas ditampilkan sebagai /storage/<path_penyimpanan>, sama seperti halaman Kegiatan.
 */
class PublikInformasiController extends Controller
{
    private const PER_HALAMAN_FOTO = 12;

    /** GET /galeri?album=<id>&halaman= — foto dari album berstatus 'terbit'. */
    public function galeri(Request $request): Response
    {
        $albumTerbit = DB::table('album as a')
            ->where('a.status', 'terbit')
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('foto as f')->whereColumn('f.album_id', 'a.id'))
            ->orderBy('a.nama')
            ->get(['a.id', 'a.nama']);

        $album = (int) $request->query('album', 0);
        if (! $albumTerbit->contains('id', $album)) {
            $album = 0;
        }

        $foto = DB::table('foto as f')
            ->join('album as a', 'a.id', '=', 'f.album_id')
            ->join('berkas as b', 'b.id', '=', 'f.berkas_id')
            ->where('a.status', 'terbit')
            ->when($album > 0, fn ($q) => $q->where('a.id', $album))
            ->orderByDesc('f.created_at')
            ->orderBy('f.urutan')
            ->select('f.id', 'f.alt_text', 'f.keterangan', 'f.created_at', 'a.id as album_id', 'a.nama as album', 'a.kredit', 'b.path_penyimpanan as file')
            ->paginate(self::PER_HALAMAN_FOTO, ['*'], 'halaman')
            ->withQueryString();

        return Inertia::render('Publik/Galeri', [
            'foto' => collect($foto->items())->map(fn ($f) => [
                'id' => (int) $f->id,
                'file' => $f->file,
                'alt_text' => $f->alt_text,
                'keterangan' => $f->keterangan,
                'album' => $f->album,
                'kredit' => $f->kredit,
                'tanggal' => $f->created_at,
            ])->values(),
            'albumPilihan' => $albumTerbit->map(fn ($a) => ['nilai' => (int) $a->id, 'label' => $a->nama])->values(),
            'filter' => ['album' => $album ?: null],
            'paginasi' => [
                'total' => $foto->total(),
                'halaman' => $foto->currentPage(),
                'terakhir' => $foto->lastPage(),
                'dari' => $foto->firstItem() ?? 0,
                'sampai' => $foto->lastItem() ?? 0,
            ],
            'urlDasar' => route('public.galeri'),
        ]);
    }

    /** Buat tantangan penjumlahan acak anti-spam untuk formulir Kontak. */
    private function buatTantanganKontak(Request $request): string
    {
        $a = random_int(1, 9);
        $b = random_int(1, 9);
        $request->session()->put('kontak_verifikasi_jawaban', $a + $b);

        return "berapa {$a} + {$b}?";
    }

    /** GET /kontak — info kontak dari pengaturan_situs + tantangan anti-spam. */
    public function kontak(Request $request): Response
    {
        $s = DB::table('pengaturan_situs')->where('id', 1)->first();

        return Inertia::render('Publik/Kontak', [
            'info' => [
                'alamat' => $s?->alamat,
                'email' => $s?->email_kontak,
                'telepon' => $s?->telepon,
                'jam_layanan' => $s?->jam_layanan,
            ],
            'verifikasiSoal' => $this->buatTantanganKontak($request),
            'urlKirim' => route('public.kontak.kirim'),
        ]);
    }

    /** POST /kontak — validasi, perlindungan anti-spam, dan simpan pesan dengan status 'baru'. */
    public function kirimKontak(Request $request): RedirectResponse
    {
        if (trim((string) $request->input('website', '')) !== '') {
            $this->buatTantanganKontak($request);

            return back()
                ->withErrors(['verifikasi' => 'Permintaan terdeteksi sebagai kiriman otomatis.'])
                ->withInput($request->except('verifikasi', 'website'));
        }

        $masukan = [
            'nama' => trim((string) $request->input('nama', '')),
            'email' => trim((string) $request->input('email', '')),
            'subjek' => trim((string) $request->input('subjek', '')),
            'pesan' => trim((string) $request->input('pesan', '')),
            'verifikasi' => trim((string) $request->input('verifikasi', '')),
        ];

        $validator = Validator::make($masukan, [
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email:rfc', 'regex:/^[^@\s]+@[^@\s]+\.[^@\s]+$/', 'max:190'],
            'subjek' => ['required', 'string', 'max:200'],
            'pesan' => ['required', 'string', 'min:20', 'max:5000'],
            'verifikasi' => ['required', 'numeric'],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'nama.max' => 'Nama maksimal 150 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid. Contoh: nama@email.com',
            'email.regex' => 'Format email tidak valid. Contoh: nama@email.com',
            'email.max' => 'Email maksimal 190 karakter.',
            'subjek.required' => 'Subjek wajib diisi.',
            'subjek.max' => 'Subjek maksimal 200 karakter.',
            'pesan.required' => 'Isi pesan wajib diisi.',
            'pesan.min' => 'Isi pesan minimal 20 karakter.',
            'pesan.max' => 'Isi pesan maksimal 5000 karakter.',
            'verifikasi.required' => 'Jawaban verifikasi wajib diisi.',
            'verifikasi.numeric' => 'Jawaban verifikasi salah.',
        ]);

        if ($validator->fails()) {
            $this->buatTantanganKontak($request);

            return back()
                ->withErrors($validator)
                ->withInput($request->except('verifikasi', 'website'));
        }

        $data = $validator->validated();
        $jawabanBenar = $request->session()->get('kontak_verifikasi_jawaban');
        if ($jawabanBenar === null || (int) $data['verifikasi'] !== (int) $jawabanBenar) {
            $this->buatTantanganKontak($request);

            return back()
                ->withErrors(['verifikasi' => 'Jawaban verifikasi salah.'])
                ->withInput($request->except('verifikasi', 'website'));
        }

        $emailBersih = mb_strtolower($data['email']);
        $waktu = now();
        DB::table('pesan_kontak')->insert([
            'nama' => $data['nama'],
            'email' => $emailBersih,
            'subjek' => $data['subjek'],
            'pesan' => $data['pesan'],
            'status' => 'baru',
            'ip_address' => $request->ip(),
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);

        $this->buatTantanganKontak($request);

        return redirect()->route('public.kontak')->with('kontak_ok', [
            'nama' => $data['nama'],
            'email' => $emailBersih,
            'subjek' => $data['subjek'],
        ]);
    }

    /** GET /kalender — kalender tahun akademik terbaru dari v_kalender_publik. */
    public function kalender(): Response
    {
        $tahun = DB::table('v_kalender_publik')->max('tahun_akademik');
        $acara = $tahun ? DB::table('v_kalender_publik')->where('tahun_akademik', $tahun)
            ->orderBy('tanggal_mulai')->get(['id', 'periode', 'judul', 'kategori', 'tanggal_mulai', 'tanggal_selesai', 'keterangan']) : collect();

        return Inertia::render('Publik/Kalender', [
            'tahunAkademik' => $tahun,
            'acara' => $acara->map(fn ($a) => array_merge((array) $a, ['id' => (int) $a->id]))->values(),
        ]);
    }

    /** POST /formulir/{slug} — validasi & simpan pengajuan layanan publik ke tabel pengajuan_layanan. */
    public function kirimFormulir(Request $request, string $slug): RedirectResponse
    {
        $f = config("formulir.{$slug}") ?? abort(404);

        if ($slug === 'tracer-study') {
            return redirect()->route('public.tracer')->with('ok', 'Silakan lengkapi Tracer Study melalui formulir resmi terverifikasi NIM & tahun lulus ini.');
        }
        if ($slug === 'daftar-kegiatan') {
            return redirect()->route('public.kegiatan')->with('ok', 'Pilih kegiatan yang sedang membuka pendaftaran di bawah ini.');
        }

        $jenisLayanan = ['jaringan-alumni', 'kerja-sama', 'layanan-surat', 'minat-pmb', 'helpdesk', 'saran-pengaduan'];
        abort_unless(in_array($slug, $jenisLayanan, true), 404);

        $aturan = [];
        $pesan = [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format email tidak valid. Contoh: nama@del.ac.id',
            'url' => ':attribute harus berupa tautan http:// atau https://.',
            'in' => ':attribute tidak valid.',
        ];
        $label = [];
        $masukan = [];

        foreach ($f['kolom'] as [$judulKolom, $name, $tipe, $wajib, $opsi]) {
            $nilai = trim((string) $request->input($name, ''));
            $masukan[$name] = $nilai;
            $label[$name] = $judulKolom;
            $r = [$wajib ? 'required' : 'nullable'];
            if ($tipe === 'email') {
                $r = array_merge($r, ['string', 'email:rfc', 'regex:/^[^@\s]+@[^@\s]+\.[^@\s]+$/', 'max:190']);
            } elseif ($tipe === 'url') {
                $r = array_merge($r, ['string', 'url:http,https', 'max:255']);
            } elseif ($tipe === 'tel') {
                $r = array_merge($r, ['string', 'regex:/^[+]?[0-9 -]{8,24}$/']);
                $pesan["{$name}.regex"] = 'Nomor telepon hanya boleh angka (8–24 digit).';
            } elseif ($tipe === 'select' && is_array($opsi)) {
                $r = array_merge($r, ['string', Rule::in($opsi)]);
            } else {
                $r = array_merge($r, ['string', $tipe === 'textarea' ? 'max:5000' : 'max:250']);
            }
            $aturan[$name] = $r;
        }

        $data = Validator::make($masukan, $aturan, $pesan, $label)->validate();

        $nama = trim((string) ($data['nama'] ?? $data['narahubung'] ?? ''));
        if ($nama === '') {
            $nama = 'Anonim';
        }
        $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
        if ($email === '') {
            $email = 'anonim@if.del.ac.id';
        }
        $hp = trim((string) ($data['whatsapp'] ?? $data['hp'] ?? '')) ?: null;
        $instansi = trim((string) ($data['instansi'] ?? $data['sekolah'] ?? $data['nim'] ?? '')) ?: null;

        $id = DB::table('pengajuan_layanan')->insertGetId([
            'jenis' => $slug,
            'nama' => mb_substr($nama, 0, 150),
            'email' => mb_substr($email, 0, 190),
            'hp' => $hp ? mb_substr($hp, 0, 25) : null,
            'instansi' => $instansi ? mb_substr($instansi, 0, 190) : null,
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'status' => 'baru',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $tiket = DB::table('pengajuan_layanan')->where('id', $id)->value('nomor_tiket');

        return redirect()->route('public.formulir_isi', $slug)->with('formulir_ok', [
            'tiket' => $tiket,
            'slug' => $slug,
        ]);
    }
}
