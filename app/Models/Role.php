<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tabel roles (admin, editor, reviewer, dosen, mahasiswa) — diisi seed V2. */
class Role extends Model
{
    public const UPDATED_AT = null;   // tabel roles hanya punya created_at

    protected $fillable = ['kode', 'nama', 'deskripsi'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }
}
