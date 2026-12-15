<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Kelas dasar untuk seeder hasil ekspor (php artisan iseed) dari database lokal.
 *
 * Aman dijalankan berulang: baris di-UPSERT berdasarkan primary key (bukan delete/insert),
 * sehingga data yang sudah ada diperbarui, bukan digandakan, dan tidak ada FK yang putus.
 */
abstract class SnapshotSeeder extends Seeder
{
    /** @var array<string, list<string>> cache kolom primary key per tabel */
    private static array $kunciPrimer = [];

    /**
     * @param array<int, array<string, mixed>> $baris
     * @param string|null $selfRef Kolom FK yang menunjuk ke tabel yang sama (mis. vmts_versi.dipulihkan_dari).
     *                             Diisi NULL saat insert lalu di-UPDATE setelah semua baris masuk,
     *                             supaya urutan baris tidak melanggar foreign key.
     */
    protected function semai(string $tabel, array $baris, ?string $selfRef = null): void
    {
        if ($baris === []) {
            return;
        }
        $baris = array_values($baris);
        $kolom = array_keys($baris[0]);
        $pk = $this->kunciPrimer($tabel);
        $perbarui = array_values(array_diff($kolom, $pk));

        $rujukan = [];
        if ($selfRef !== null) {
            foreach ($baris as &$b) {
                if ($b[$selfRef] !== null) {
                    $rujukan[$b[$pk[0]]] = $b[$selfRef];
                }
                $b[$selfRef] = null;
            }
            unset($b);
        }

        // PostgreSQL membatasi 65535 parameter per query.
        foreach (array_chunk($baris, max(1, intdiv(60000, count($kolom)))) as $potongan) {
            if ($perbarui === []) {
                DB::table($tabel)->insertOrIgnore($potongan);
            } else {
                DB::table($tabel)->upsert($potongan, $pk, $perbarui);
            }
        }

        foreach ($rujukan as $id => $induk) {
            DB::table($tabel)->where($pk[0], $id)->update([$selfRef => $induk]);
        }
    }

    /** @return list<string> */
    private function kunciPrimer(string $tabel): array
    {
        return self::$kunciPrimer[$tabel] ??= array_map(
            fn ($r) => $r->attname,
            DB::select(
                "select a.attname from pg_index i
                 join pg_attribute a on a.attrelid = i.indrelid and a.attnum = any(i.indkey)
                 where i.indrelid = ?::regclass and i.indisprimary
                 order by array_position(i.indkey::int2[], a.attnum)",
                ['public.' . $tabel]
            )
        );
    }
}
