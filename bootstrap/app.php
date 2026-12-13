<?php

use App\Http\Middleware\EnforceAccess;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Percayai header X-Forwarded-* dari reverse proxy (Caddy/Nginx) berdasarkan TRUSTED_PROXIES
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR |
            Request::HEADER_X_FORWARDED_HOST |
            Request::HEADER_X_FORWARDED_PORT |
            Request::HEADER_X_FORWARDED_PROTO);
        $middleware->alias(['access' => EnforceAccess::class]);
        // React (Inertia): setel locale lalu bagikan data bersama (menu, user, pesan) ke semua halaman React
        $middleware->web(append: [SetLocale::class, HandleInertiaRequests::class]);
        // Belum login -> halaman login (membawa tujuan semula); sudah login -> dashboard
        $middleware->redirectGuestsTo(fn (Request $r) => route('login', $r->isMethod('GET') ? ['next' => $r->getRequestUri()] : []));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
