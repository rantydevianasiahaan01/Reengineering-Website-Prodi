<?php

namespace App\Services\Akademik;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Langkah F · Klien Users Service IT Del (hanya BACA data pengguna), dipanggil dari backend saja.
 *
 * Autentikasi: header "Authorization: Bearer <USERS_SERVICE_ACCESS_TOKEN>" — token service-to-service
 * (prefix itdel_...), BUKAN token OIDC dosen. Token hanya di .env server; tidak pernah dicatat ke log,
 * tidak masuk pesan galat, tidak dikirim ke props Inertia.
 * with_private TIDAK diminta (tanpa whatsapp/birthday).
 *
 * Endpoint (dokumen "Integrasi Service Users — Ambil Data Pengguna"):
 *   GET /users/mahasiswa?cisProdiIds=&page=&perPage=   -> data.users
 *   GET /users?alias=Dosen&limit=                      -> data.users
 */
class UsersServiceClient
{
    public function __construct(private readonly array $config)
    {
    }

    public static function dariConfig(): self
    {
        return new self((array) config('services.users_service', []));
    }

    public function terkonfigurasi(): bool
    {
        return ($this->config['base_url'] ?? '') !== '' && ($this->config['access_token'] ?? '') !== '';
    }

    /** TODO/PERLU KONFIRMASI: ID prodi Informatika di CIS (USERS_SERVICE_PRODI_IF_ID). */
    public function prodiIf(): string
    {
        return trim((string) ($this->config['prodi_if_id'] ?? ''));
    }

    /** Satu halaman mahasiswa prodi Informatika. */
    public function getMahasiswaInformatika(int $page = 1, int $perPage = 100): array
    {
        if ($this->prodiIf() === '') {
            throw new GalatUsersService('USERS_SERVICE_PRODI_IF_ID belum diisi; sinkron mahasiswa tidak dijalankan.');
        }

        return $this->daftar('/users/mahasiswa', [
            'cisProdiIds' => $this->prodiIf(),
            'page' => max(1, $page),
            'perPage' => max(1, min(500, $perPage)),
        ]);
    }

    /**
     * Daftar user beralias Dosen.
     * TODO/PERLU KONFIRMASI: endpoint ini belum punya filter prodi — hasilnya dosen SELURUH kampus,
     * jadi pemakai WAJIB menyaringnya (SinkronAkademik hanya mencocokkan ke tabel dosen lokal).
     */
    public function getDosen(int $limit = 1000): array
    {
        return $this->daftar('/users', ['alias' => 'Dosen', 'limit' => max(1, $limit)]);
    }

    private function daftar(string $path, array $query): array
    {
        if (!$this->terkonfigurasi()) {
            throw new GalatUsersService('Users Service belum dikonfigurasi (USERS_SERVICE_BASE_URL, USERS_SERVICE_ACCESS_TOKEN).');
        }

        try {
            $res = Http::baseUrl(rtrim((string) $this->config['base_url'], '/'))
                ->withToken((string) $this->config['access_token'])
                ->acceptJson()
                ->timeout(max(1, (int) ($this->config['timeout'] ?? 15)))
                // 3 percobaan total (1 + 2 ulangan), hanya bila koneksi putus / server 5xx; 4xx langsung dilaporkan
                ->retry(3, 500, fn ($e) => $e instanceof ConnectionException
                    || ($e instanceof RequestException && $e->response->serverError()), throw: false)
                ->get($path, $query);
        } catch (ConnectionException) {
            throw new GalatUsersService('Users Service tidak dapat dihubungi.');
        }

        if ($res->status() === 401) {
            throw new GalatUsersService('Token Users Service ditolak (401). Periksa USERS_SERVICE_ACCESS_TOKEN.');
        }
        if ($res->status() === 403) {
            throw new GalatUsersService('Token Users Service tidak punya hak akses (403).');
        }
        $json = $res->json();
        if (!$res->successful() || !is_array($json) || ($json['status'] ?? null) !== 'success') {
            throw new GalatUsersService("Users Service membalas galat (HTTP {$res->status()}).");
        }

        $data = $json['data'] ?? [];
        if (is_array($data['users'] ?? null)) {
            return array_values(array_filter($data['users'], 'is_array'));
        }

        return is_array($data['user'] ?? null) ? [$data['user']] : [];
    }
}
