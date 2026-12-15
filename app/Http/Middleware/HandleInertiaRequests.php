<?php

namespace App\Http\Middleware;

use App\Support\Label;
use App\Support\Menu;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Jembatan Laravel -> React (Inertia).
 * Data di share() otomatis tersedia di SEMUA halaman React lewat usePage().props,
 * sehingga komponen bersama (Header, Footer, Sidebar, Pesan) cukup ditulis sekali.
 * Semua nilai berupa closure -> baru dihitung saat halaman React benar-benar dirender.
 */
class HandleInertiaRequests extends Middleware
{
    /** Template HTML pembungkus: resources/views/app.blade.php */
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $sharedUrls = fn () => [
            'beranda' => route('public.index'),
            'pmb' => route('public.pmb'),
            'login' => route('login'),
            'logout' => route('logout'),
            // OIDC · tombol "Masuk sebagai Dosen" hanya tampil bila login SDI sudah dikonfigurasi (.env)
            'login_oidc' => \App\Services\Oidc\OidcClient::dariConfig()->terkonfigurasi() ? route('login.oidc') : null,
            'dashboard' => route('admin.dashboard'),
            'kurikulum' => route('public.kurikulum'),
            'dokumen_mutu' => route('public.dokumen_mutu'),
            'galeri' => route('public.galeri'),
            'kalender' => route('public.kalender'),
            'layanan' => route('public.layanan'),
            'kontak' => route('public.kontak'),
            'berita' => route('public.berita'),
            'helpdesk' => route('public.formulir_isi', 'helpdesk'),
            'saran' => route('public.formulir_isi', 'saran-pengaduan'),
            'logo' => asset('assets/img/logo-del.png'),
            'pmb_aktif' => $request->routeIs('public.pmb'),
            'bahasa_id' => route('public.bahasa', 'id'),
            'bahasa_en' => route('public.bahasa', 'en'),
        ];

        return array_merge(parent::share($request), [
            'locale' => fn () => app()->getLocale(),
            'site' => function () {
                $dasar = config('prodi.site');
                try {
                    $s = \Illuminate\Support\Facades\DB::table('pengaturan_situs')->where('id', 1)->first();
                } catch (\Throwable) {
                    $s = null;
                }
                if (!$s) {
                    return $dasar;
                }
                $kontak = collect([$s->telepon ?? null, $s->email_kontak ?? null])
                    ->map(fn ($v) => trim((string) $v))
                    ->filter()
                    ->implode(' · ');

                return array_merge($dasar, [
                    'universitas' => filled($s->nama_institusi) ? $s->nama_institusi : $dasar['universitas'],
                    'nama_situs' => filled($s->nama_situs) ? $s->nama_situs : "Program Studi {$dasar['prodi']}",
                    'alamat' => filled($s->alamat) ? $s->alamat : $dasar['alamat'],
                    'jam_layanan' => filled($s->jam_layanan) ? $s->jam_layanan : $dasar['jam_layanan'],
                    'kontak' => $kontak !== '' ? $kontak : $dasar['kontak'],
                    'sosial' => array_filter([
                        'instagram' => $s->url_instagram ?? null,
                        'youtube' => $s->url_youtube ?? null,
                        'linkedin' => $s->url_linkedin ?? null,
                        'facebook' => $s->url_facebook ?? null,
                    ]),
                ]);
            },
            'auth' => fn () => [
                'user' => $request->user() ? [
                    'nama' => $request->user()->name,
                    'peran' => $request->user()->peran,
                    'peran_label' => $request->user()->peranLabel(),
                    'auth_provider' => $request->user()->auth_provider,   // OIDC · 'local' | 'oidc' (bukan data rahasia)
                ] : null,
            ],
            'flash' => fn () => [
                'ok' => $request->session()->get('ok'),
                'impor_hasil' => $request->session()->get('impor_hasil'),
                'impor_prestasi' => $request->session()->get('impor_prestasi'),
                'impor_dosen_hasil' => $request->session()->get('impor_dosen_hasil'),
                'impor_kelulusan_hasil' => $request->session()->get('impor_kelulusan_hasil'),
                'pendaftaran' => $request->session()->get('pendaftaran'),
                'tracer_ok' => $request->session()->get('tracer_ok'),
                'tracer_sudah_isi' => $request->session()->get('tracer_sudah_isi'),
                'kontak_ok' => $request->session()->get('kontak_ok'),
                'formulir_ok' => $request->session()->get('formulir_ok'),
                'oidc_galat' => $request->session()->get('oidc_galat'),   // OIDC · pesan gagal login SDI
            ],
            // Menu dihitung di server (hak akses per peran tetap dari config/prodi.php)
            'menu' => fn () => [
                'publik' => Menu::public(),
                'admin' => $request->user() ? Menu::admin($request->user()) : [],
            ],
            // Alamat yang dipakai komponen bersama (pengganti route() di Blade)
            'url' => $sharedUrls,
            // Cadangan aman bila halaman admin mengirimkan prop 'url' sendiri (mis. /admin/dosen)
            'appUrl' => $sharedUrls,
            'badge' => fn () => Label::BADGE,
        ]);
    }
}
