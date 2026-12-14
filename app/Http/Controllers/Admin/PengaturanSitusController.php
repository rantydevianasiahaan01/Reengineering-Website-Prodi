<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengaturan Situs (tabel pengaturan_situs id = 1) — khusus Super Admin.
 */
class PengaturanSitusController extends Controller
{
    public function index(): Response
    {
        $s = DB::table('pengaturan_situs')->where('id', 1)->first();
        $site = config('prodi.site');

        return Inertia::render('Admin/Pengaturan/Index', [
            'pengaturan' => [
                'nama_situs' => $s?->nama_situs ?? $site['prodi'] ?? 'Program Studi S1 Informatika',
                'nama_institusi' => $s?->nama_institusi ?? $site['universitas'] ?? 'Institut Teknologi Del',
                'email_kontak' => $s?->email_kontak ?? '',
                'telepon' => $s?->telepon ?? '',
                'alamat' => $s?->alamat ?? $site['alamat'] ?? '',
                'jam_layanan' => $s?->jam_layanan ?? $site['jam_layanan'] ?? '',
                'url_instagram' => $s?->url_instagram ?? '',
                'url_youtube' => $s?->url_youtube ?? '',
                'url_linkedin' => $s?->url_linkedin ?? '',
                'url_facebook' => $s?->url_facebook ?? '',
                'updated_at' => $s?->updated_at,
            ],
            'url' => [
                'simpan' => route('admin.pengaturan.simpan'),
                'kontak' => route('public.kontak'),
            ],
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_situs' => ['required', 'string', 'max:150'],
            'nama_institusi' => ['required', 'string', 'max:150'],
            'email_kontak' => ['nullable', 'email', 'regex:/^[^@\s]+@[^@\s]+\.[^@\s]+$/', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:25'],
            'alamat' => ['nullable', 'string', 'max:300'],
            'jam_layanan' => ['nullable', 'string', 'max:100'],
            'url_instagram' => ['nullable', 'url:http,https', 'max:255'],
            'url_youtube' => ['nullable', 'url:http,https', 'max:255'],
            'url_linkedin' => ['nullable', 'url:http,https', 'max:255'],
            'url_facebook' => ['nullable', 'url:http,https', 'max:255'],
        ], [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format email kontak tidak valid.',
            'regex' => 'Format email kontak tidak valid.',
            'url' => ':attribute harus berupa tautan http:// atau https://.',
        ], [
            'nama_situs' => 'Nama situs / prodi',
            'nama_institusi' => 'Nama institusi',
            'email_kontak' => 'Email kontak',
            'url_instagram' => 'URL Instagram',
            'url_youtube' => 'URL YouTube',
            'url_linkedin' => 'URL LinkedIn',
            'url_facebook' => 'URL Facebook',
        ]);

        $baris = [
            'nama_situs' => trim($data['nama_situs']),
            'nama_institusi' => trim($data['nama_institusi']),
            'email_kontak' => filled($data['email_kontak'] ?? null) ? mb_strtolower(trim((string) $data['email_kontak'])) : null,
            'telepon' => filled($data['telepon'] ?? null) ? trim((string) $data['telepon']) : null,
            'alamat' => filled($data['alamat'] ?? null) ? trim((string) $data['alamat']) : null,
            'jam_layanan' => filled($data['jam_layanan'] ?? null) ? trim((string) $data['jam_layanan']) : null,
            'url_instagram' => filled($data['url_instagram'] ?? null) ? trim((string) $data['url_instagram']) : null,
            'url_youtube' => filled($data['url_youtube'] ?? null) ? trim((string) $data['url_youtube']) : null,
            'url_linkedin' => filled($data['url_linkedin'] ?? null) ? trim((string) $data['url_linkedin']) : null,
            'url_facebook' => filled($data['url_facebook'] ?? null) ? trim((string) $data['url_facebook']) : null,
            'diubah_oleh' => $request->user()->id,
            'updated_at' => now(),
        ];

        DB::table('pengaturan_situs')->updateOrInsert(['id' => 1], $baris);
        ActivityLog::record($request->user()->id, 'ubah', 'pengaturan_situs', 1, 'Memperbarui pengaturan situs & kontak resmi');

        return redirect()->route('admin.pengaturan')->with('ok', 'Pengaturan situs disimpan dan langsung diterapkan ke halaman Kontak & footer.');
    }
}
