<?php

namespace App\Support;

use PDO;
use RuntimeException;

/**
 * Menyalin SEMUA data skema public dari satu database PostgreSQL ke database PostgreSQL lain
 * yang skemanya sudah sama (dibangun dengan `php artisan migrate`). Dipakai untuk pindah dari Neon
 * (PostgreSQL 18) ke PostgreSQL lokal (17) tanpa pg_dump.
 *
 *  - Satu transaksi di tujuan: gagal di tengah = tujuan kembali seperti semula.
 *  - session_replication_role = replica: trigger & cek FK dimatikan selama salin, sehingga urutan
 *    tabel tidak berpengaruh dan nilai asli (created_at, updated_at, dll.) tidak diubah trigger.
 *    Butuh user superuser di tujuan (mis. postgres).
 *  - Data tujuan dikosongkan dulu (TRUNCATE ... RESTART IDENTITY), lalu sequence/identity di-reset
 *    ke MAX(id)+1 agar data baru tidak bentrok ID.
 *  - Tabel `migrations` tidak disalin (tujuan sudah punya dari `php artisan migrate`).
 */
final class SalinDatabase
{
    private const BARIS_PER_INSERT = 200;

    public function __construct(private readonly PDO $sumber, private readonly PDO $tujuan)
    {
        foreach ([$sumber, $tujuan] as $pdo) {
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        }
    }

    /** @return list<string> tabel dasar di skema public, tanpa `migrations` */
    public static function tabel(PDO $pdo): array
    {
        return $pdo->query("SELECT c.relname FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
                             WHERE n.nspname = 'public' AND c.relkind IN ('r', 'p') AND c.relname <> 'migrations'
                             ORDER BY c.relname")->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return list<string> nama migrasi yang sudah dijalankan */
    public static function migrasi(PDO $pdo): array
    {
        return $pdo->query('SELECT migration FROM migrations ORDER BY migration')->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return array<string, int> jumlah baris per tabel */
    public static function hitung(PDO $pdo, array $tabel): array
    {
        $hasil = [];
        foreach ($tabel as $t) {
            $hasil[$t] = (int) $pdo->query('SELECT count(*) FROM ' . self::id($t))->fetchColumn();
        }

        return $hasil;
    }

    /**
     * Salin semua data. $lapor(string $tabel, int $jumlah) dipanggil per tabel.
     *
     * @return array<string, int> jumlah baris yang disalin per tabel
     */
    public function salin(?callable $lapor = null): array
    {
        $tabelTujuan = self::tabel($this->tujuan);
        $hilang = array_values(array_diff($tabelTujuan, self::tabel($this->sumber)));
        if ($hilang !== []) {
            throw new RuntimeException('Tabel ini ada di tujuan tetapi tidak ada di sumber: ' . implode(', ', $hilang)
                . '. Pastikan kedua database berada di migrasi yang sama.');
        }

        $hasil = [];
        $this->tujuan->beginTransaction();
        try {
            $this->tujuan->exec('SET LOCAL session_replication_role = replica');
            $this->tujuan->exec('TRUNCATE ' . implode(', ', array_map([self::class, 'id'], $tabelTujuan)) . ' RESTART IDENTITY CASCADE');

            foreach ($tabelTujuan as $t) {
                $hasil[$t] = $this->salinTabel($t);
                if ($lapor) {
                    $lapor($t, $hasil[$t]);
                }
            }

            $this->resetSequence($tabelTujuan);
            $this->tujuan->commit();
        } catch (\Throwable $e) {
            if ($this->tujuan->inTransaction()) {
                $this->tujuan->rollBack();
            }
            throw $e;
        }

        return $hasil;
    }

    private function salinTabel(string $tabel): int
    {
        $kolomSumber = $this->kolom($this->sumber, $tabel);
        $kolom = array_values(array_filter($this->kolom($this->tujuan, $tabel), fn ($k) => in_array($k, $kolomSumber, true)));
        if ($kolom === []) {
            return 0;
        }

        $daftar = implode(', ', array_map([self::class, 'id'], $kolom));
        $baris = $this->sumber->query("SELECT {$daftar} FROM " . self::id($tabel))->fetchAll(PDO::FETCH_NUM);

        foreach (array_chunk($baris, self::BARIS_PER_INSERT) as $potongan) {
            $isian = '(' . implode(', ', array_fill(0, count($kolom), '?')) . ')';
            $stmt = $this->tujuan->prepare('INSERT INTO ' . self::id($tabel) . " ({$daftar}) VALUES "
                . implode(', ', array_fill(0, count($potongan), $isian)));
            $i = 1;
            foreach ($potongan as $b) {
                foreach ($b as $nilai) {
                    $stmt->bindValue($i++, $nilai, match (true) {
                        $nilai === null => PDO::PARAM_NULL,
                        is_bool($nilai) => PDO::PARAM_BOOL,
                        is_int($nilai) => PDO::PARAM_INT,
                        default => PDO::PARAM_STR,
                    });
                }
            }
            $stmt->execute();
        }

        return count($baris);
    }

    /** @return list<string> kolom tabel (tanpa kolom generated) sesuai urutan */
    private function kolom(PDO $pdo, string $tabel): array
    {
        $stmt = $pdo->prepare("SELECT a.attname FROM pg_attribute a
                                 JOIN pg_class c ON c.oid = a.attrelid JOIN pg_namespace n ON n.oid = c.relnamespace
                                WHERE n.nspname = 'public' AND c.relname = ? AND a.attnum > 0
                                  AND NOT a.attisdropped AND a.attgenerated = ''
                                ORDER BY a.attnum");
        $stmt->execute([$tabel]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Sequence/identity -> MAX(kolom)+1 supaya baris baru tidak bentrok ID. */
    private function resetSequence(array $tabel): void
    {
        $seq = $this->tujuan->query("SELECT c.relname AS tabel, a.attname AS kolom,
                                            pg_get_serial_sequence(format('%I.%I', n.nspname, c.relname), a.attname) AS seq
                                       FROM pg_attribute a
                                       JOIN pg_class c ON c.oid = a.attrelid JOIN pg_namespace n ON n.oid = c.relnamespace
                                      WHERE n.nspname = 'public' AND c.relkind IN ('r', 'p') AND a.attnum > 0 AND NOT a.attisdropped
                                        AND pg_get_serial_sequence(format('%I.%I', n.nspname, c.relname), a.attname) IS NOT NULL")
            ->fetchAll(PDO::FETCH_ASSOC);

        foreach ($seq as $s) {
            if (!in_array($s['tabel'], $tabel, true)) {
                continue;
            }
            $maks = $this->tujuan->query('SELECT max(' . self::id($s['kolom']) . ') FROM ' . self::id($s['tabel']))->fetchColumn();
            $stmt = $this->tujuan->prepare('SELECT setval(?, ?, false)');
            $stmt->execute([$s['seq'], max(1, (int) $maks + 1)]);
        }
    }

    private static function id(string $nama): string
    {
        return '"' . str_replace('"', '""', $nama) . '"';
    }
}
