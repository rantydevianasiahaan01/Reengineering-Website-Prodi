<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Catat ke tabel log_aktivitas (skema SQL V0):
 *   user_id, aksi (huruf kecil/garis bawah), modul, entitas_id, deskripsi (wajib), created_at
 */
class ActivityLog
{
    public static function record(?int $userId, string $aksi, string $modul, ?int $entitasId = null, ?string $deskripsi = null): void
    {
        DB::table('log_aktivitas')->insert([
            'user_id' => $userId,
            'aksi' => Str::of($aksi)->lower()->replaceMatches('/[^a-z_]/', '_')->limit(20, '')->toString(),
            'modul' => Str::limit($modul, 30, ''),
            'entitas_id' => $entitasId,
            'deskripsi' => Str::limit($deskripsi ?? "{$aksi} {$modul}", 300, ''),
            'created_at' => now(),
        ]);
    }
}
