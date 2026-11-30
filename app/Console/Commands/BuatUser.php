<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class BuatUser extends Command
{
    protected $signature = 'prodi:buat-user {--nama=} {--email=} {--peran=}';
    protected $description = 'Buat akun pengguna (aman dipakai di production)';

    public function handle(): int
    {
        $roles = Role::orderBy('id')->pluck('kode')->all();   // dari tabel roles (seed V2)
        if (!$roles) {
            $this->error('Tabel roles kosong. Jalankan V0, V1, V2 SQL terlebih dahulu.');
            return self::FAILURE;
        }
        $nama = $this->option('nama') ?: $this->ask('Nama');
        $email = $this->option('email') ?: $this->ask('Email');
        $peran = $this->option('peran') ?: $this->choice('Peran', $roles);
        $password = $this->secret('Kata sandi');

        $v = Validator::make(compact('nama', 'email', 'peran', 'password'), [
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'peran' => ['required', Rule::in($roles)],
            'password' => ['required', 'string', 'min:' . config('prodi.min_password_length')],
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }
            return self::FAILURE;
        }

        // password_hash di-hash otomatis oleh cast 'hashed' di model User.
        User::forceCreate([
            'nama' => $nama,
            'email' => strtolower($email),
            'password_hash' => $password,
            'role_id' => Role::where('kode', $peran)->value('id'),
            'aktif' => true,
        ]);
        $this->info('Akun dibuat.');
        return self::SUCCESS;
    }
}
