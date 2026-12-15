<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Paksa HTTPS hanya bila APP_URL memakai https DAN permintaan benar-benar lewat HTTPS
        // (atau dijalankan dari console/queue). Kalau dipaksa tanpa cek ini, akses lokal
        // http://localhost:8002 tetap menghasilkan URL aset https sehingga browser gagal
        // memuat CSS/JS (net::ERR_SSL_PROTOCOL_ERROR).
        if (
            str_starts_with((string) config('app.url'), 'https://')
            && ($this->app->runningInConsole() || request()->isSecure())
        ) {
            URL::forceScheme('https');
        }

        View::share('site', config('prodi.site'));
    }
}
