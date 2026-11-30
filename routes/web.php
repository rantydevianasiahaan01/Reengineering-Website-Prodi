<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

/* ---------- Publik ---------- */
Route::view('/', 'public.index')->name('public.index');
Route::view('/profil', 'public.profil')->name('public.profil');
Route::view('/dosen', 'public.dosen')->name('public.dosen');
// Halaman profil dosen. Tanpa data, tampil "Profil dosen belum tersedia".
Route::view('/dosen/detail', 'public.dosen-detail')->name('public.dosen_detail');
// PB-07: ganti dengan controller, mis. fn (int $id) => view('public.dosen-detail', ['dosen' => Dosen::with([...])->findOrFail($id)])
Route::get('/dosen/{id}', fn (int $id) => abort(404))->whereNumber('id')->name('public.dosen_profil');
Route::view('/mahasiswa', 'public.mahasiswa')->name('public.mahasiswa');
Route::view('/kegiatan', 'public.kegiatan')->name('public.kegiatan');
Route::view('/riset', 'public.riset')->name('public.riset');
Route::view('/alumni', 'public.alumni')->name('public.alumni');
Route::view('/kurikulum', 'public.kurikulum')->name('public.kurikulum');
Route::view('/pmb', 'public.pmb')->name('public.pmb');
Route::view('/kalender', 'public.kalender')->name('public.kalender');
Route::view('/layanan', 'public.layanan')->name('public.layanan');
Route::view('/kegiatan/detail', 'public.kegiatan-detail')->name('public.kegiatan_detail');
// Ganti dengan controller, mis. fn (int $id) => view('public.kegiatan-detail', ['kegiatan' => Kegiatan::with('album.foto')->findOrFail($id)])
Route::get('/kegiatan/{id}', fn (int $id) => abort(404))->whereNumber('id')->name('public.kegiatan_lihat');
// Formulir layanan publik (data: config/formulir.php)
Route::view('/formulir', 'public.formulir')->name('public.formulir');
Route::get('/formulir/{slug}', fn (string $slug) => view('public.formulir-isi', [
    'slug' => $slug,
    'f' => config("formulir.{$slug}") ?? abort(404),
]))->where('slug', '[a-z0-9-]+')->name('public.formulir_isi');

/* ---------- Auth ---------- */
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/* ---------- Admin (PB-04): 'auth' lalu 'access' untuk SELURUH grup ---------- */
Route::prefix('admin')->name('admin.')->middleware(['auth', 'access'])->group(function () {
    Route::view('/', 'admin.dashboard')->name('dashboard');
    Route::view('/profil', 'admin.profil')->name('profil');
    Route::view('/dosen', 'admin.dosen')->name('dosen');
    Route::view('/mahasiswa', 'admin.mahasiswa')->name('mahasiswa');
    Route::view('/riset', 'admin.riset')->name('riset');
    Route::view('/kegiatan', 'admin.kegiatan')->name('kegiatan');
    Route::view('/alumni', 'admin.alumni')->name('alumni');
    Route::get('/segera/{slug}', fn (string $slug) => view('admin.segera', [
        'judul' => config('prodi.segera')[$slug]['label'],
    ]))->name('segera');
});

/* URL prototipe lama (/admin-dosen.html) -> tetap lewat gerbang login */
foreach (['dashboard', 'profil', 'dosen', 'mahasiswa', 'riset', 'kegiatan', 'alumni'] as $n) {
    Route::redirect("/admin-{$n}.html", $n === 'dashboard' ? '/admin' : "/admin/{$n}");
}
