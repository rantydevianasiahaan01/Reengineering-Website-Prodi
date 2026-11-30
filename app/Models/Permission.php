<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Tabel permissions (kode seperti 'dosen.kelola') — diisi seed V2. */
class Permission extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['kode', 'nama', 'modul', 'deskripsi'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permissions');
    }
}
