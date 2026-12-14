<?php

namespace App\Support;

use App\Models\User;

class Menu
{
    private const LABEL_EN = [
        'Utama' => 'Main',
        'Konten prodi' => 'Program Content',
        'Pengaturan' => 'Settings',
        'Lainnya (dikembangkan)' => 'More (in development)',
        'Dashboard' => 'Dashboard',
        'Profil Saya' => 'My Profile',
        'Profil & Visi Misi' => 'Profile & Vision Mission',
        'Data Dosen' => 'Lecturers',
        'Data Mahasiswa' => 'Students',
        'Riset & Publikasi' => 'Research & Publications',
        'Kegiatan' => 'Events',
        'Alumni & Tracer' => 'Alumni & Tracer',
        'Berita & Pengumuman' => 'News & Announcements',
        'Kurikulum & RPS' => 'Curriculum & Syllabus',
        'SINTA & Scopus' => 'SINTA & Scopus',
        'Unggah Banyak File' => 'Bulk Upload',
        'Pengguna & Hak Akses' => 'Users & Access',
        'Dokumen Mutu' => 'Quality Documents',
        'Pesan Masuk' => 'Inbox Messages',
        'Layanan Masuk' => 'Service Requests',
        'Pengaturan Situs' => 'Site Settings',
        'Log Aktivitas' => 'Activity Log',
        'Beranda' => 'Home',
        'Profil' => 'Profile',
        'Dosen' => 'Lecturers',
        'Mahasiswa' => 'Students',
        'Berita' => 'News',
        'Galeri' => 'Gallery',
        'Riset' => 'Research',
        'Alumni' => 'Alumni',
        'Kontak' => 'Contact',
    ];

    private static function label(string $teks): string
    {
        return app()->getLocale() === 'en' ? (self::LABEL_EN[$teks] ?? $teks) : $teks;
    }

    /** Menu admin yang sudah difilter sesuai peran: ['Bagian' => [['label','href','current'], ...]] */
    public static function admin(User $user): array
    {
        $out = [];
        foreach (config('prodi.admin_menu') as $section => $items) {
            $shown = [];
            foreach ($items as [$label, $route, $params]) {
                if (!Access::allows($user->peran, $route, $params['slug'] ?? null)) {
                    continue;
                }
                $current = request()->routeIs($route)
                    && (!isset($params['slug']) || request()->route('slug') === $params['slug']);
                $shown[] = ['label' => self::label($label), 'href' => route($route, $params), 'current' => $current];
            }
            if ($shown) {
                $out[self::label($section)] = $shown;
            }
        }
        return $out;
    }

    public static function public(): array
    {
        return array_map(fn ($m) => [
            'label' => self::label($m[0]),
            'href' => route($m[1]),
            'current' => request()->routeIs($m[1], ...$m[2]),
        ], config('prodi.public_menu'));
    }
}
