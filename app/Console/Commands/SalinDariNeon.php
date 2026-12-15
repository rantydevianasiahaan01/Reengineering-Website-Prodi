<?php

namespace App\Console\Commands;

use App\Support\SalinDatabase;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Pindahkan SEMUA data dari Neon (koneksi `neon`, NEON_DB_*) ke database aplikasi (koneksi default, DB_*).
 *
 *   1) Arahkan DB_* ke PostgreSQL tujuan, isi NEON_DB_* dengan data Neon lama.
 *   2) php artisan migrate                 (skema tujuan = skema Neon)
 *   3) php artisan prodi:salin-dari-neon   (data tujuan DIKOSONGKAN lalu diisi data Neon)
 */
class SalinDariNeon extends Command
{
    protected $signature = 'prodi:salin-dari-neon {--paksa : Lewati konfirmasi}';

    protected $description = 'Salin semua data dari database Neon ke database PostgreSQL aplikasi (DB_*)';

    public function handle(): int
    {
        $tujuan = DB::connection();
        if ($tujuan->getDriverName() !== 'pgsql') {
            $this->error('Koneksi default (DB_CONNECTION) harus pgsql.');

            return self::FAILURE;
        }
        if (blank(config('database.connections.neon.host')) && blank(config('database.connections.neon.url'))) {
            $this->error('Isi NEON_DB_HOST, NEON_DB_USERNAME, NEON_DB_PASSWORD (dan NEON_DB_DATABASE) di .env terlebih dahulu.');

            return self::FAILURE;
        }
        $infoTujuan = config("database.connections.{$tujuan->getName()}.host") . '/' . $tujuan->getDatabaseName();
        $infoSumber = config('database.connections.neon.host') . '/' . config('database.connections.neon.database');
        if ($infoTujuan === $infoSumber) {
            $this->error("Sumber dan tujuan sama ({$infoTujuan}). Arahkan DB_* ke PostgreSQL tujuan.");

            return self::FAILURE;
        }

        try {
            $sumber = DB::connection('neon')->getPdo();
            $pdoTujuan = $tujuan->getPdo();
        } catch (\Throwable $e) {
            $this->error('Gagal terhubung: ' . $e->getMessage());

            return self::FAILURE;
        }

        $mSumber = SalinDatabase::migrasi($sumber);
        $mTujuan = SalinDatabase::migrasi($pdoTujuan);
        if ($mSumber !== $mTujuan) {
            $this->error('Migrasi sumber dan tujuan berbeda. Jalankan `php artisan migrate` di tujuan dulu.');
            $this->line('Hanya di Neon : ' . (implode(', ', array_diff($mSumber, $mTujuan)) ?: '-'));
            $this->line('Hanya di tujuan: ' . (implode(', ', array_diff($mTujuan, $mSumber)) ?: '-'));

            return self::FAILURE;
        }

        $this->info("Sumber : Neon  {$infoSumber}");
        $this->info("Tujuan : {$infoTujuan}");
        $this->warn('SEMUA data di tujuan akan dihapus lalu diganti dengan data dari Neon. Data di Neon tidak diubah.');
        if (!$this->option('paksa') && !$this->confirm('Lanjutkan?')) {
            $this->line('Dibatalkan.');

            return self::FAILURE;
        }

        try {
            $disalin = (new SalinDatabase($sumber, $pdoTujuan))
                ->salin(fn (string $t, int $n) => $this->line(sprintf('  %-32s %6d baris', $t, $n)));
        } catch (\Throwable $e) {
            $this->error('Gagal, tujuan dikembalikan seperti semula: ' . $e->getMessage());

            return self::FAILURE;
        }

        // verifikasi: jumlah baris Neon vs tujuan
        $tabel = array_keys($disalin);
        $a = SalinDatabase::hitung($sumber, $tabel);
        $b = SalinDatabase::hitung($pdoTujuan, $tabel);
        $beda = array_filter($tabel, fn ($t) => $a[$t] !== $b[$t]);
        if ($beda) {
            $this->table(['Tabel', 'Neon', 'Tujuan'], array_map(fn ($t) => [$t, $a[$t], $b[$t]], $beda));
            $this->error('Jumlah baris tidak sama untuk tabel di atas.');

            return self::FAILURE;
        }

        $this->info(sprintf('Selesai: %d tabel, %d baris. Jumlah baris Neon = tujuan untuk semua tabel.', count($tabel), array_sum($b)));

        return self::SUCCESS;
    }
}
