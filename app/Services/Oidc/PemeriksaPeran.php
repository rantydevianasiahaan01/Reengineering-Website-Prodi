<?php

namespace App\Services\Oidc;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * OIDC Langkah D · Siapa yang boleh masuk lewat SDI. Dijalankan pada SETIAP login (peran dicek ulang).
 *
 * Aturan (deny by default):
 *  1. Dosen = (a) salah satu grup SDI cocok dengan OIDC_DOSEN_GROUPS, ATAU
 *             (b) email (terverifikasi) ada di tabel dosen yang aktif, ATAU
 *             (c) khusus non-production: username uji coba cocok dengan OIDC_TEST_DOSEN_USERNAMES
 *                 (diabaikan otomatis saat APP_ENV=production).
 *     Selain itu (mahasiswa, staf, akun lain) -> ditolak, tidak ada akun yang dibuat.
 *  2. Jalur SDI hanya pernah memberi peran 'dosen'. admin/super_admin hanya dari akun LOKAL.
 *  3. Akun dicari lewat oidc_sub (bukan email): akun admin/super_admin lokal dengan email sama
 *     tidak pernah dibaca, diubah, atau digabung — akun SDI adalah akun terpisah.
 *  4. Akun SDI yang sudah ada tetap ditolak bila dinonaktifkan admin, perannya bukan dosen lagi,
 *     atau tidak lagi memenuhi aturan 1.
 *  5. Akun baru ditautkan ke baris dosen dengan email sama yang BELUM punya akun login.
 *     Baris dosen yang sudah tertaut (mis. akun lokal untuk testing) tidak diambil alih.
 *
 * Nama grup asli SDI belum diketahui (PERLU KONFIRMASI): isi OIDC_DOSEN_GROUPS setelah melihat
 * isi klaim groups (aktifkan OIDC_LOG_KLAIM=true sementara; yang dicatat hanya nama grup).
 */
class PemeriksaPeran
{
    public function __construct(private readonly array $config)
    {
    }

    public static function dariConfig(): self
    {
        return new self((array) config('services.sdi', []));
    }

    /** @return User|null akun dosen yang boleh login, atau null (tolak: "Akun Anda tidak memiliki akses") */
    public function periksa(array $klaim): ?User
    {
        $sub = $klaim['sub'] ?? null;
        if (!is_string($sub) || $sub === '') {
            return null;
        }

        $email = $this->email($klaim);
        $grup = $this->grup($klaim);
        $lewatGrup = $this->grupDosenCocok($grup);
        $dosenId = $email !== null && $this->emailTerverifikasi($klaim) ? $this->cariDosen($email) : null;
        $lewatUsernameUji = $this->usernameUjiCocok($klaim, $email);
        $layak = $lewatGrup || $dosenId !== null || $lewatUsernameUji;

        if ($this->config['log_klaim'] ?? false) {
            // SEMENTARA untuk mengetahui isi klaim. Tanpa token/code/sub/email.
            Log::info('Klaim SDI (OIDC_LOG_KLAIM)', [
                'klaim' => array_keys($klaim),
                'groups' => $grup,
                'cocok_grup_dosen' => $lewatGrup,
                'cocok_tabel_dosen' => $dosenId !== null,
                'cocok_username_uji' => $lewatUsernameUji,
            ]);
        }

        $user = User::where('auth_provider', 'oidc')->where('oidc_sub', $sub)->first();

        if ($user) {
            // pemeriksaan ulang setiap login
            if (!$user->aktif || $user->peran !== 'dosen' || !$layak) {
                return null;
            }
            $this->tautkanDosen($user, $dosenId);

            return $user;
        }

        if (!$layak || $email === null) {
            return null;   // tidak membuat akun untuk seluruh akun kampus
        }
        // akun SDI lain (sub berbeda) sudah memakai email ini -> konflik, tolak (jangan digabung)
        if (User::where('auth_provider', 'oidc')->whereRaw('lower(email) = ?', [$email])->exists()) {
            Log::warning('Login SDI ditolak', ['jenis' => 'konflik_akun']);

            return null;
        }

        return $this->buatAkun($sub, $email, $this->nama($klaim, $email), $dosenId);
    }

    /** Daftar nama grup dari klaim "groups" (array string / objek {name} / string dipisah koma). */
    public function grup(array $klaim): array
    {
        $mentah = $klaim['groups'] ?? [];
        if (is_string($mentah)) {
            $mentah = preg_split('/[,;]/', $mentah);
        }
        if (!is_array($mentah)) {
            return [];
        }
        $hasil = [];
        foreach ($mentah as $g) {
            if (is_array($g)) {
                $g = $g['name'] ?? $g['nama'] ?? $g['code'] ?? $g['kode'] ?? null;
            }
            if (is_string($g) && trim($g) !== '') {
                $hasil[] = trim($g);
            }
        }

        return array_values(array_unique($hasil));
    }

    private function grupDosenCocok(array $grup): bool
    {
        $diizinkan = array_map('mb_strtolower', (array) ($this->config['dosen_groups'] ?? []));
        if ($diizinkan === []) {
            return false;
        }
        foreach ($grup as $g) {
            if (in_array(mb_strtolower($g), $diizinkan, true)) {
                return true;
            }
        }

        return false;
    }

    /** Override pengujian (non-production): izinkan username tertentu dari OIDC_TEST_DOSEN_USERNAMES. */
    private function usernameUjiCocok(array $klaim, ?string $email): bool
    {
        if (app()->isProduction()) {
            return false;
        }

        $diizinkan = array_values(array_filter(array_map(
            static fn ($u) => mb_strtolower(trim((string) $u)),
            (array) ($this->config['test_dosen_usernames'] ?? [])
        )));
        if ($diizinkan === []) {
            return false;
        }

        $kandidat = [];
        foreach (['preferred_username', 'username', 'sub'] as $kunci) {
            if (is_string($klaim[$kunci] ?? null) && trim($klaim[$kunci]) !== '') {
                $kandidat[] = mb_strtolower(trim($klaim[$kunci]));
            }
        }
        if ($email !== null && $this->emailTerverifikasi($klaim)) {
            $kandidat[] = mb_strtolower(Str::before($email, '@'));
        }

        foreach (array_unique($kandidat) as $nilai) {
            if (in_array($nilai, $diizinkan, true)) {
                return true;
            }
        }

        return false;
    }

    private function email(array $klaim): ?string
    {
        $e = $klaim['email'] ?? null;

        return is_string($e) && filter_var($e, FILTER_VALIDATE_EMAIL) ? Str::lower(trim($e)) : null;
    }

    /** email_verified=false eksplisit -> email tidak dipakai untuk mencocokkan tabel dosen. */
    private function emailTerverifikasi(array $klaim): bool
    {
        $v = $klaim['email_verified'] ?? null;

        return !($v === false || $v === 'false' || $v === 0 || $v === '0');
    }

    private function cariDosen(string $email): ?int
    {
        $id = DB::table('dosen')->whereRaw('lower(email) = ?', [$email])->where('aktif', true)->value('id');

        return $id ? (int) $id : null;
    }

    private function nama(array $klaim, string $email): string
    {
        foreach (['name', 'preferred_username'] as $k) {
            if (is_string($klaim[$k] ?? null) && trim($klaim[$k]) !== '') {
                return Str::limit(trim($klaim[$k]), 150, '');
            }
        }

        return Str::before($email, '@');
    }

    private function buatAkun(string $sub, string $email, string $nama, ?int $dosenId): ?User
    {
        try {
            return DB::transaction(function () use ($sub, $email, $nama, $dosenId) {
                $user = User::forceCreate([
                    'nama' => $nama,
                    'email' => $email,
                    // akun SDI tidak punya kata sandi lokal; hash acak ini tidak pernah diketahui siapa pun
                    // dan login lokal menolak auth_provider='oidc'.
                    'password_hash' => Hash::make(Str::random(64)),
                    'role_id' => DB::table('roles')->where('kode', 'dosen')->value('id'),
                    'aktif' => true,
                    'auth_provider' => 'oidc',
                    'oidc_sub' => $sub,
                ]);
                $this->tautkanDosen($user, $dosenId);

                return $user->fresh();
            });
        } catch (QueryException) {
            // mis. akun SDI lain (sub berbeda) sudah memakai email ini -> konflik, jangan digabung
            Log::warning('Login SDI ditolak', ['jenis' => 'konflik_akun']);

            return null;
        }
    }

    /** Tautkan baris dosen ke akun SDI hanya bila baris itu belum punya akun login. */
    private function tautkanDosen(User $user, ?int $dosenId): void
    {
        if ($dosenId === null || DB::table('dosen')->where('user_id', $user->id)->exists()) {
            return;
        }
        DB::table('dosen')->where('id', $dosenId)->whereNull('user_id')->update(['user_id' => $user->id]);
    }
}
