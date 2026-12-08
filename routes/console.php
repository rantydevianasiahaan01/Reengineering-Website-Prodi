<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * PB-25 · Arsipkan lowongan yang sudah lewat tanggal tutup.
 * Jalan otomatis tiap hari 00:05 bila scheduler aktif:
 *   - server/Linux : cron  * * * * * php /path/artisan schedule:run
 *   - Windows/lokal: php artisan schedule:work   (biarkan terminal terbuka)
 * Manual: php artisan lowongan:arsipkan
 */
Artisan::command('lowongan:arsipkan', function () {
    $n = Illuminate\Support\Facades\DB::selectOne('SELECT arsipkan_lowongan_kedaluwarsa() AS n')->n;
    $this->info("{$n} lowongan diarsipkan.");
})->purpose('Arsipkan lowongan yang melewati tanggal tutup (PB-25)');

Illuminate\Support\Facades\Schedule::command('lowongan:arsipkan')->dailyAt('00:05');

/*
 * OIDC Langkah F · Sinkron data akademik dari Users Service (mahasiswa + cek email dosen).
 * Tiap hari 01:30, TIDAK pernah saat halaman dibuka. Manual: php artisan prodi:sinkron-akademik
 */
Illuminate\Support\Facades\Schedule::command('prodi:sinkron-akademik')->dailyAt('01:30')->withoutOverlapping();
