<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menetapkan bahasa aplikasi ('id' atau 'en') dari session atau cookie.
 * Bawaan: Bahasa Indonesia ('id').
 */
class SetLocale
{
    public const DIDUKUNG = ['id', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $kandidat = $request->session()->get('locale')
            ?? $request->cookie('locale')
            ?? config('app.locale', 'id');

        $locale = in_array($kandidat, self::DIDUKUNG, true) ? $kandidat : 'id';

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
