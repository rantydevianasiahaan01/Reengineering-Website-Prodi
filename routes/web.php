<?php

use App\Http\Controllers\Admin\AlumniController;
use App\Http\Controllers\Admin\BerkasController;
use App\Http\Controllers\Admin\BukuController;
use App\Http\Controllers\Admin\DokumenMutuController;
use App\Http\Controllers\Admin\DosenController;
use App\Http\Controllers\Admin\GaleriController;
use App\Http\Controllers\Admin\HalamanController;
use App\Http\Controllers\Admin\KalenderAkademikController;
use App\Http\Controllers\Admin\KegiatanController;
use App\Http\Controllers\Admin\KontenController;
use App\Http\Controllers\Admin\KurikulumController;
use App\Http\Controllers\Admin\LayananController;
use App\Http\Controllers\Admin\LogAktivitasController;
use App\Http\Controllers\Admin\LowonganController;
use App\Http\Controllers\Admin\MahasiswaController;
use App\Http\Controllers\Admin\PengaturanSitusController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\PesanKontakController;
use App\Http\Controllers\Admin\PrestasiController;
use App\Http\Controllers\Admin\ProfilController;
use App\Http\Controllers\Admin\ProfilSayaController;
use App\Http\Controllers\Admin\RisetController;
use App\Http\Controllers\Admin\SinkronisasiController;
use App\Http\Controllers\Admin\TracerController;
use App\Http\Controllers\Admin\TugasAkhirController;
use App\Http\Controllers\Admin\UnggahMassalController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OidcController;
use App\Http\Controllers\InformasiController;
use App\Http\Controllers\PublikController;
use App\Http\Controllers\PublikInformasiController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/* ---------- Publik ---------- */
Route::post('/bahasa/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['id', 'en'], true), 404);
    session(['locale' => $locale]);
    return back()->withCookie(cookie('locale', $locale, 60 * 24 * 30));
})->where('locale', 'id|en')->name('public.bahasa');

Route::get('/', [InformasiController::class, 'beranda'])->name('public.index');   // PB-30: berita & pengumuman terbaru
Route::get('/profil', [PublikController::class, 'profil'])->name('public.profil');   // PB-10
Route::get('/dosen', [PublikController::class, 'dosen'])->name('public.dosen');
// Halaman profil dosen. Tanpa data, tampil "Profil dosen belum tersedia".
Route::get('/dosen/detail', fn () => Inertia::render('Publik/Dosen/Detail', [
    'urlDaftar' => route('public.dosen'),
]))->name('public.dosen_detail');
// PB-07: profil dosen dari database (404 bila tidak ada / tidak tampil publik)
Route::get('/dosen/{id}', [PublikController::class, 'dosenProfil'])->whereNumber('id')->name('public.dosen_profil');
Route::get('/mahasiswa', [PublikController::class, 'mahasiswa'])->name('public.mahasiswa');   // PB-14, PB-16
Route::get('/kegiatan', [PublikController::class, 'kegiatan'])->name('public.kegiatan');   // PB-20, PB-22
Route::get('/kegiatan/ekspor', [PublikController::class, 'kegiatanEkspor'])->name('public.kegiatan_ekspor');
Route::get('/kegiatan/sertifikat', [PublikController::class, 'sertifikat'])->name('public.kegiatan_sertifikat');
Route::get('/kegiatan/sertifikat/unduh', [PublikController::class, 'unduhSertifikat'])->name('public.kegiatan_sertifikat_unduh');
Route::get('/riset', [PublikController::class, 'riset'])->name('public.riset');   // PB-19
Route::get('/alumni', [PublikController::class, 'alumni'])->name('public.alumni');             // PB-24 rekap, PB-25 lowongan
Route::get('/alumni/tracer', [PublikController::class, 'tracer'])->name('public.tracer');       // PB-24 formulir alumni
Route::post('/alumni/tracer/cek', [PublikController::class, 'cekTracer'])->middleware('throttle:20,1')->name('public.tracer.cek');
Route::post('/alumni/tracer', [PublikController::class, 'kirimTracer'])->middleware('throttle:10,1')->name('public.tracer.kirim');
Route::get('/alumni/survei-pengguna', [PublikController::class, 'surveiPengguna'])->name('public.survei_pengguna');
Route::post('/alumni/survei-pengguna', [PublikController::class, 'kirimSurveiPengguna'])->middleware('throttle:10,1')->name('public.survei_pengguna.kirim');
// PB-30 · berita, pengumuman, kurikulum (publik, tanpa login; data dari panel admin)
Route::get('/kurikulum', [InformasiController::class, 'kurikulum'])->name('public.kurikulum');
Route::get('/kurikulum/rps/{id}', [InformasiController::class, 'rpsUnduh'])->whereNumber('id')->name('public.kurikulum_rps');
Route::get('/dokumen-mutu', [InformasiController::class, 'dokumenMutu'])->name('public.dokumen_mutu');
Route::get('/dokumen-mutu/{id}/unduh', [InformasiController::class, 'dokumenMutuUnduh'])->whereNumber('id')->name('public.dokumen_mutu_unduh');
Route::get('/berita', [InformasiController::class, 'berita'])->name('public.berita');
Route::get('/berita/{slug}', [InformasiController::class, 'beritaLihat'])->where('slug', '[a-z0-9-]+')->name('public.berita_lihat');
Route::get('/pengumuman', [InformasiController::class, 'pengumuman'])->name('public.pengumuman');
Route::get('/pengumuman/{slug}', [InformasiController::class, 'pengumumanLihat'])->where('slug', '[a-z0-9-]+')->name('public.pengumuman_lihat');
Route::get('/pmb', fn () => Inertia::render('Publik/Pmb'))->name('public.pmb');
Route::get('/galeri', [PublikInformasiController::class, 'galeri'])->name('public.galeri');
Route::get('/kalender', [PublikInformasiController::class, 'kalender'])->name('public.kalender');
Route::get('/layanan', fn () => Inertia::render('Publik/Layanan'))->name('public.layanan');
Route::get('/kontak', [PublikInformasiController::class, 'kontak'])->name('public.kontak');
Route::post('/kontak', [PublikInformasiController::class, 'kirimKontak'])->middleware('throttle:3,60')->name('public.kontak.kirim');
Route::redirect('/kegiatan/detail', '/kegiatan')->name('public.kegiatan_detail');   // URL prototipe lama
Route::get('/kegiatan/{id}', [PublikController::class, 'kegiatanLihat'])->whereNumber('id')->name('public.kegiatan_lihat');
Route::post('/kegiatan/{id}/daftar', [PublikController::class, 'daftarKegiatan'])->whereNumber('id')
    ->middleware('throttle:10,1')->name('public.kegiatan_daftar');   // PB-21 (dibatasi 10x/menit per IP)
// Formulir layanan publik (data: config/formulir.php)
Route::get('/formulir', fn () => Inertia::render('Publik/Formulir/Index', [
    'daftar' => collect(config('formulir'))->map(fn ($f, $slug) => [
        'slug' => $slug,
        'judul' => $f['judul'],
        'ringkas' => $f['ringkas'],
        'url' => route('public.formulir_isi', $slug),
    ])->push([
        'slug' => 'survei-pengguna',
        'judul' => 'Survei Pengguna Lulusan',
        'ringkas' => 'Penilaian instansi atau perusahaan terhadap kinerja lulusan Informatika IT Del.',
        'url' => route('public.survei_pengguna'),
    ])->values(),
]))->name('public.formulir');
Route::get('/formulir/{slug}', function (string $slug) {
    $f = config("formulir.{$slug}") ?? abort(404);
    return Inertia::render('Publik/Formulir/Isi', [
        'slug' => $slug,
        'f' => $f,
        'semua' => collect(config('formulir'))->map(fn ($x, $s) => [
            'slug' => $s,
            'judul' => $x['judul'],
            'url' => route('public.formulir_isi', $s),
        ])->values(),
        'urlDaftar' => route('public.formulir'),
    ]);
})->where('slug', '[a-z0-9-]+')->name('public.formulir_isi');
Route::post('/formulir/{slug}', [PublikInformasiController::class, 'kirimFormulir'])
    ->where('slug', '[a-z0-9-]+')
    ->middleware('throttle:5,10')
    ->name('public.formulir_kirim');

/* ---------- Auth ---------- */
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    // OIDC · login DOSEN lewat SDI (login lokal admin di atas tidak berubah)
    Route::get('/auth/openid/redirect', [OidcController::class, 'mulai'])->middleware('throttle:20,1')->name('login.oidc');
    Route::get('/auth/openid/callback', [OidcController::class, 'callback'])->middleware('throttle:20,1')->name('login.oidc.callback');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/* ---------- Admin (PB-04): 'auth' lalu 'access' untuk SELURUH grup ---------- */
Route::prefix('admin')->name('admin.')->middleware(['auth', 'access'])->group(function () {
    // Semua halaman membaca data dari database (App\Http\Controllers\Admin\HalamanController)
    Route::get('/', [HalamanController::class, 'dashboard'])->name('dashboard');
    Route::get('/profil', [HalamanController::class, 'profil'])->name('profil');
    Route::post('/profil', [ProfilController::class, 'simpan'])->name('profil.simpan');                       // PB-09
    Route::post('/profil/versi/{id}/pulihkan', [ProfilController::class, 'pulihkan'])->whereNumber('id')->name('profil.pulihkan');   // PB-11
    // PB-08 · dosen mengedit profilnya sendiri
    Route::get('/profil-saya', [ProfilSayaController::class, 'tampil'])->name('profil_saya');
    Route::post('/profil-saya', [ProfilSayaController::class, 'simpan'])->name('profil_saya.simpan');
    // PB-33 · buku dosen (hanya milik sendiri)
    Route::post('/buku', [BukuController::class, 'simpan'])->name('buku.simpan');
    Route::delete('/buku/{id}', [BukuController::class, 'hapus'])->whereNumber('id')->name('buku.hapus');
    Route::get('/dosen', [HalamanController::class, 'dosen'])->name('dosen');
    Route::post('/dosen', [DosenController::class, 'simpan'])->name('dosen.simpan');
    Route::delete('/dosen/{id}', [DosenController::class, 'hapus'])->whereNumber('id')->name('dosen.hapus');
    Route::get('/dosen/templat-impor', [DosenController::class, 'templat'])->name('dosen.templat');
    Route::post('/dosen/impor', [DosenController::class, 'impor'])->name('dosen.impor');
    Route::post('/dosen/sinkron-cis', [DosenController::class, 'sinkronCis'])->name('dosen.sinkron_cis');
    Route::post('/dosen/pengajuan/{id}/verifikasi', [DosenController::class, 'verifikasiPengajuan'])->whereNumber('id')->name('dosen.pengajuan.verifikasi');
    Route::get('/mahasiswa', [HalamanController::class, 'mahasiswa'])->name('mahasiswa');
    Route::post('/mahasiswa', [MahasiswaController::class, 'simpan'])->name('mahasiswa.simpan');                         // PB-12
    Route::delete('/mahasiswa/{id}', [MahasiswaController::class, 'hapus'])->whereNumber('id')->name('mahasiswa.hapus');
    Route::get('/mahasiswa/templat-impor', [MahasiswaController::class, 'templat'])->name('mahasiswa.templat');           // PB-13
    Route::post('/mahasiswa/impor', [MahasiswaController::class, 'impor'])->name('mahasiswa.impor');
    Route::post('/mahasiswa/sinkron-siakad', [MahasiswaController::class, 'sinkronSiakad'])->name('mahasiswa.sinkron_siakad');
    Route::get('/mahasiswa-bimbingan', [HalamanController::class, 'mahasiswaBimbingan'])->name('mahasiswa_bimbingan');
    // PB-14 · prestasi (tautan notifikasi /admin/prestasi/{id} diarahkan ke tab Prestasi)
    Route::post('/prestasi', [PrestasiController::class, 'simpan'])->name('prestasi.simpan');
    Route::post('/prestasi/impor', [PrestasiController::class, 'impor'])->middleware('throttle:10,1')->name('prestasi.impor');
    Route::get('/prestasi/templat-impor', [PrestasiController::class, 'templat'])->name('prestasi.templat');
    Route::post('/prestasi/{id}/verifikasi', [PrestasiController::class, 'verifikasi'])->whereNumber('id')->name('prestasi.verifikasi');
    Route::delete('/prestasi/{id}', [PrestasiController::class, 'hapus'])->whereNumber('id')->name('prestasi.hapus');
    Route::get('/prestasi/{id}', fn (int $id) => redirect(route('admin.mahasiswa', ['tab' => 'prestasi']) . "#verif-{$id}"))
        ->whereNumber('id')->name('prestasi.lihat');
    // PB-15 · tugas akhir
    Route::post('/tugas-akhir', [TugasAkhirController::class, 'simpan'])->name('ta.simpan');
    Route::delete('/tugas-akhir/{id}', [TugasAkhirController::class, 'hapus'])->whereNumber('id')->name('ta.hapus');
    // karya & proyek mahasiswa (tab Karya di Data Mahasiswa)
    Route::post('/karya', [\App\Http\Controllers\Admin\KaryaController::class, 'simpan'])->name('karya.simpan');
    Route::delete('/karya/{id}', [\App\Http\Controllers\Admin\KaryaController::class, 'hapus'])->whereNumber('id')->name('karya.hapus');
    // PB-28 · lihat / unduh berkas yang diunggah (file privat hanya lewat sini)
    Route::get('/berkas/{id}', [BerkasController::class, 'unduh'])->whereNumber('id')->name('berkas.unduh');
    Route::get('/riset', [HalamanController::class, 'riset'])->name('riset');
    Route::get('/riset/ekspor-akreditasi', [RisetController::class, 'eksporAkreditasi'])->name('riset.ekspor_akreditasi');
    // PB-17 / PB-18 / PB-19 · {jenis} = penelitian | publikasi | pkm | hki
    Route::post('/riset/roadmap', [RisetController::class, 'simpanRoadmap'])->name('riset.roadmap.simpan');
    Route::delete('/riset/roadmap/{id}', [RisetController::class, 'hapusRoadmap'])->whereNumber('id')->name('riset.roadmap.hapus');
    Route::post('/riset/{jenis}', [RisetController::class, 'simpan'])->whereIn('jenis', ['penelitian', 'publikasi', 'pkm', 'hki'])->name('riset.simpan');
    Route::post('/riset/{jenis}/{id}/verifikasi', [RisetController::class, 'verifikasi'])->whereIn('jenis', ['penelitian', 'publikasi', 'pkm', 'hki'])->whereNumber('id')->name('riset.verifikasi');
    Route::delete('/riset/{jenis}/{id}', [RisetController::class, 'hapus'])->whereIn('jenis', ['penelitian', 'publikasi', 'pkm', 'hki'])->whereNumber('id')->name('riset.hapus');
    // tautan di notifikasi database (/admin/penelitian/12, dst.) -> formulir terkait
    Route::get('/{jenis}/{id}', fn (string $jenis, int $id) => redirect(route('admin.riset', ['tab' => $jenis, 'edit' => "{$jenis}:{$id}"]) . "#form-{$jenis}"))
        ->whereIn('jenis', ['penelitian', 'publikasi', 'pkm', 'hki'])->whereNumber('id')->name('riset.lihat');
    Route::get('/kegiatan', [HalamanController::class, 'kegiatan'])->name('kegiatan');
    // PB-20 · alur Draf -> Review -> Terbit
    Route::post('/kegiatan', [KegiatanController::class, 'simpan'])->name('kegiatan.simpan');
    Route::post('/kegiatan/{id}/status', [KegiatanController::class, 'ubahStatus'])->whereNumber('id')->name('kegiatan.status');
    Route::delete('/kegiatan/{id}', [KegiatanController::class, 'hapus'])->whereNumber('id')->name('kegiatan.hapus');
    // PB-21 · pendaftar (tautan notifikasi DB: /admin/kegiatan/{id}/peserta)
    Route::get('/kegiatan/{id}/peserta', fn (int $id) => redirect()->route('admin.kegiatan', ['tab' => 'daftar', 'peserta_kegiatan' => $id]))
        ->whereNumber('id')->name('kegiatan.peserta');
    Route::get('/kegiatan/{id}/peserta.csv', [KegiatanController::class, 'eksporPeserta'])->whereNumber('id')->name('kegiatan.peserta.ekspor');
    Route::post('/peserta/{id}', [KegiatanController::class, 'ubahPeserta'])->whereNumber('id')->name('kegiatan.peserta.ubah');
    // PB-22 · galeri
    Route::post('/galeri/album', [GaleriController::class, 'simpanAlbum'])->name('galeri.album.simpan');
    Route::delete('/galeri/album/{id}', [GaleriController::class, 'hapusAlbum'])->whereNumber('id')->name('galeri.album.hapus');
    Route::post('/galeri/foto/{id}', [GaleriController::class, 'ubahFoto'])->whereNumber('id')->name('galeri.foto.ubah');
    Route::delete('/galeri/foto/{id}', [GaleriController::class, 'hapusFoto'])->whereNumber('id')->name('galeri.foto.hapus');
    Route::get('/alumni', [HalamanController::class, 'alumni'])->name('alumni');
    Route::post('/alumni', [AlumniController::class, 'simpan'])->name('alumni.simpan');
    Route::get('/alumni/templat-kelulusan', [AlumniController::class, 'templatKelulusan'])->name('alumni.templat_kelulusan');
    Route::post('/alumni/impor-kelulusan', [AlumniController::class, 'imporKelulusan'])->name('alumni.impor_kelulusan');
    Route::post('/alumni/kegiatan', [AlumniController::class, 'simpanKegiatan'])->name('alumni.kegiatan.simpan');
    Route::delete('/alumni/kegiatan/{id}', [AlumniController::class, 'hapusKegiatan'])->whereNumber('id')->name('alumni.kegiatan.hapus');
    // PB-24 · tracer study
    Route::post('/tracer', [TracerController::class, 'simpan'])->name('tracer.simpan');
    Route::delete('/tracer/{id}', [TracerController::class, 'hapus'])->whereNumber('id')->name('tracer.hapus');
    Route::get('/tracer/{id}/ekspor', [TracerController::class, 'ekspor'])->whereNumber('id')->name('tracer.ekspor');
    Route::post('/tracer/undangan', [TracerController::class, 'kirimUndangan'])->name('tracer.undangan');
    Route::post('/tracer/impor', [TracerController::class, 'imporHasil'])->name('tracer.impor');
    // PB-25 · lowongan
    Route::post('/lowongan', [LowonganController::class, 'simpan'])->name('lowongan.simpan');
    Route::delete('/lowongan/{id}', [LowonganController::class, 'hapus'])->whereNumber('id')->name('lowongan.hapus');
    // PB-30 · berita & pengumuman (admin, editor)
    Route::get('/berita', [KontenController::class, 'index'])->name('berita');
    Route::post('/berita', [KontenController::class, 'simpanBerita'])->name('berita.simpan');
    Route::delete('/berita/{id}', [KontenController::class, 'hapusBerita'])->whereNumber('id')->name('berita.hapus');
    Route::post('/pengumuman', [KontenController::class, 'simpanPengumuman'])->name('pengumuman.simpan');
    Route::delete('/pengumuman/{id}', [KontenController::class, 'hapusPengumuman'])->whereNumber('id')->name('pengumuman.hapus');
    Route::post('/mitra', [KontenController::class, 'simpanMitra'])->name('mitra.simpan');
    Route::delete('/mitra/{id}', [KontenController::class, 'hapusMitra'])->whereNumber('id')->name('mitra.hapus');
    // PB-30 · kurikulum & mata kuliah (admin)
    Route::get('/kurikulum', [KurikulumController::class, 'index'])->name('kurikulum');
    Route::post('/kurikulum', [KurikulumController::class, 'simpan'])->name('kurikulum.simpan');
    Route::delete('/kurikulum/{id}', [KurikulumController::class, 'hapus'])->whereNumber('id')->name('kurikulum.hapus');
    Route::post('/kurikulum/mk', [KurikulumController::class, 'simpanMk'])->name('kurikulum.mk.simpan');
    Route::delete('/kurikulum/{kurikulum}/mk/{mk}', [KurikulumController::class, 'hapusMk'])->whereNumber(['kurikulum', 'mk'])->name('kurikulum.mk.hapus');
    Route::post('/kurikulum/mk/{mk}/rps', [KurikulumController::class, 'simpanRps'])->whereNumber('mk')->name('kurikulum.mk.rps.simpan');
    Route::delete('/kurikulum/mk/{mk}/rps', [KurikulumController::class, 'hapusRps'])->whereNumber('mk')->name('kurikulum.mk.rps.hapus');

    Route::get('/kalender', [KalenderAkademikController::class, 'index'])->name('kalender');
    Route::post('/kalender', [KalenderAkademikController::class, 'simpan'])->name('kalender.simpan');
    Route::delete('/kalender/{id}', [KalenderAkademikController::class, 'hapus'])->whereNumber('id')->name('kalender.hapus');
    // UC-01 · dokumen mutu / SPMI (super_admin, admin)
    Route::get('/dokumen-mutu', [DokumenMutuController::class, 'index'])->name('dokumen_mutu');
    Route::post('/dokumen-mutu', [DokumenMutuController::class, 'simpan'])->name('dokumen_mutu.simpan');
    Route::delete('/dokumen-mutu/{id}', [DokumenMutuController::class, 'hapus'])->whereNumber('id')->name('dokumen_mutu.hapus');
    // REQ-FU-149..152 · pesan masuk dari halaman Kontak (super_admin, admin)
    Route::get('/pesan', [PesanKontakController::class, 'index'])->name('pesan');
    Route::post('/pesan/{id}/status', [PesanKontakController::class, 'ubahStatus'])->whereNumber('id')->name('pesan.status');
    Route::delete('/pesan/{id}', [PesanKontakController::class, 'hapus'])->whereNumber('id')->name('pesan.hapus');
    // Formulir layanan masuk (super_admin, admin)
    Route::get('/layanan', [LayananController::class, 'index'])->name('layanan');
    Route::get('/layanan/{id}', fn (int $id) => redirect()->route('admin.layanan', ['buka' => $id]))->whereNumber('id')->name('layanan.lihat');
    Route::post('/layanan/{id}/status', [LayananController::class, 'ubahStatus'])->whereNumber('id')->name('layanan.status');
    // PB-31 · pembaruan data SINTA & Scopus
    Route::get('/sinkronisasi', [SinkronisasiController::class, 'index'])->name('sinkronisasi');
    Route::post('/sinkronisasi', [SinkronisasiController::class, 'jalankan'])->middleware('throttle:10,1')->name('sinkronisasi.jalankan');
    // PB-32 · unggah banyak file sekaligus (file dikirim satu per satu agar progres per file terlihat)
    Route::get('/unggah', [UnggahMassalController::class, 'index'])->name('unggah');
    Route::post('/unggah/batch', [UnggahMassalController::class, 'buatBatch'])->name('unggah.batch');
    Route::post('/unggah/item/{id}', [UnggahMassalController::class, 'terimaItem'])->whereNumber('id')->name('unggah.item');
    Route::post('/unggah/batch/{id}/selesai', [UnggahMassalController::class, 'selesai'])->whereNumber('id')->name('unggah.selesai');
    // OIDC Langkah E · Pengguna & Hak Akses (khusus super_admin)
    Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna');
    Route::post('/pengguna', [PenggunaController::class, 'simpan'])->name('pengguna.simpan');
    Route::post('/pengguna/{id}', [PenggunaController::class, 'ubah'])->whereNumber('id')->name('pengguna.ubah');
    Route::post('/pengguna/{id}/status', [PenggunaController::class, 'ubahStatus'])->whereNumber('id')->name('pengguna.status');
    Route::post('/pengguna/{id}/reset-sandi', [PenggunaController::class, 'resetSandi'])->whereNumber('id')->name('pengguna.reset_sandi');
    // Pengaturan Situs & Log Aktivitas (khusus super_admin)
    Route::get('/pengaturan', [PengaturanSitusController::class, 'index'])->name('pengaturan');
    Route::post('/pengaturan', [PengaturanSitusController::class, 'simpan'])->name('pengaturan.simpan');
    Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('log_aktivitas');
    Route::get('/segera/{slug}', fn (string $slug) => Inertia::render('Admin/Segera', [
        'judul' => config('prodi.segera')[$slug]['label'],
    ]))->name('segera');
});

/* URL prototipe lama (/admin-dosen.html) -> tetap lewat gerbang login */
foreach (['dashboard', 'profil', 'dosen', 'mahasiswa', 'riset', 'kegiatan', 'alumni'] as $n) {
    Route::redirect("/admin-{$n}.html", $n === 'dashboard' ? '/admin' : "/admin/{$n}");
}
