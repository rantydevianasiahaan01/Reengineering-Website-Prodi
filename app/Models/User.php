<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Tabel `users` mengikuti skema SQL (V0__inti_akun_dosen_riset.sql):
 *   id, nama, email, password_hash, username, role_id -> roles.kode,
 *   aktif, remember_token, terakhir_login, created_at, updated_at
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /** Kolom kata sandi di database bernama password_hash (bukan password). */
    protected $authPasswordName = 'password_hash';

    // role_id dan aktif sengaja TIDAK mass-assignable (cegah eskalasi hak lewat form).
    // Atur lewat forceFill()/forceCreate() di kode tepercaya (seeder, command, admin).
    protected $fillable = ['nama', 'email', 'username'];

    protected $hidden = ['password_hash', 'remember_token'];

    /** Peran selalu ikut dimuat: dipakai menu & gerbang akses di setiap request admin. */
    protected $with = ['role'];

    protected function casts(): array
    {
        return [
            'terakhir_login' => 'datetime',
            'password_hash' => 'hashed',   // otomatis di-hash (bcrypt) saat di-set
            'aktif' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** Kode peran (admin, dosen, editor, reviewer, mahasiswa) — dipakai config/prodi.php. */
    public function getPeranAttribute(): ?string
    {
        return $this->role?->kode;
    }

    /** Alias agar view lama yang memakai ->name tetap jalan. */
    public function getNameAttribute(): ?string
    {
        return $this->nama;
    }

    public function peranLabel(): string
    {
        return $this->role?->nama ?? (config('prodi.roles')[$this->peran] ?? (string) $this->peran);
    }

    public function punyaIzin(string $kode): bool
    {
        return $this->role?->permissions()->where('kode', $kode)->exists() ?? false;
    }
}
