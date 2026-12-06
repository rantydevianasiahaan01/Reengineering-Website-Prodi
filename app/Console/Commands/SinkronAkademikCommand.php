<?php

namespace App\Console\Commands;

use App\Services\Akademik\GalatUsersService;
use App\Services\Akademik\SinkronAkademik;
use App\Services\Akademik\UsersServiceClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Langkah F · Sinkron data akademik dari Users Service (terjadwal tiap hari, lihat routes/console.php).
 *   php artisan prodi:sinkron-akademik                 # mahasiswa + dosen
 *   php artisan prodi:sinkron-akademik --hanya=dosen   # mahasiswa | dosen
 */
class SinkronAkademikCommand extends Command
{
    protected $signature = 'prodi:sinkron-akademik {--hanya= : mahasiswa atau dosen}';
    protected $description = 'Sinkron mahasiswa & cek dosen Informatika dari Users Service (Langkah F)';

    public function handle(): int
    {
        $hanya = $this->option('hanya');
        if ($hanya !== null && !in_array($hanya, ['mahasiswa', 'dosen'], true)) {
            $this->error('--hanya harus "mahasiswa" atau "dosen".');
            return self::INVALID;
        }

        $klien = UsersServiceClient::dariConfig();
        if (!$klien->terkonfigurasi()) {
            $this->error('Users Service belum dikonfigurasi: isi USERS_SERVICE_BASE_URL dan USERS_SERVICE_ACCESS_TOKEN di .env.');
            return self::FAILURE;
        }

        $sinkron = SinkronAkademik::dariConfig();
        $gagal = false;

        if ($hanya !== 'dosen') {
            if ($klien->prodiIf() === '') {
                // TODO/PERLU KONFIRMASI: tanpa ID prodi, data mahasiswa seluruh kampus bisa ikut -> jangan jalan.
                $this->warn('Mahasiswa DILEWATI: USERS_SERVICE_PRODI_IF_ID belum diisi (perlu konfirmasi ID prodi Informatika di CIS).');
            } else {
                $gagal = !$this->jalankan('Mahasiswa', function () use ($sinkron) {
                    $h = $sinkron->mahasiswa();
                    $this->info("Mahasiswa: {$h['baru']} baru, {$h['diperbarui']} diperbarui, "
                        . "{$h['tidak_ditimpa']} tidak ditimpa (manual/impor), {$h['dilewati']} dilewati.");
                }) || $gagal;
            }
        }

        if ($hanya !== 'mahasiswa') {
            $gagal = !$this->jalankan('Dosen', function () use ($sinkron) {
                $h = $sinkron->dosen();
                $this->info("Dosen: {$h['cocok']} email dosen lokal cocok dengan Users Service.");
                if ($h['tidak_ditemukan']) {
                    $this->warn(count($h['tidak_ditemukan']) . ' dosen lokal emailnya tidak ditemukan (periksa email di Data Dosen agar login SDI mengenali mereka):');
                    foreach ($h['tidak_ditemukan'] as $nama) {
                        $this->line("  - {$nama}");
                    }
                }
            }) || $gagal;
        }

        return $gagal ? self::FAILURE : self::SUCCESS;
    }

    private function jalankan(string $bagian, callable $aksi): bool
    {
        try {
            $aksi();
            return true;
        } catch (GalatUsersService $e) {
            Log::warning("Sinkron akademik {$bagian} gagal", ['pesan' => $e->getMessage()]);   // pesan aman, tanpa token
            $this->error("{$bagian}: {$e->getMessage()}");
            return false;
        }
    }
}
