@extends('layouts.public')
@section('title', 'Login Admin')
@section('content')
<section class="section"><div class="container login-split">
<div class="stack login-intro">
<span class="eyebrow">Panel admin prodi</span>
<h1>Masuk ke Panel Admin</h1>
<p class="lead">Kelola profil prodi, data dosen, mahasiswa, riset, kegiatan, alumni, dan berita dari satu tempat.</p>
<ul class="list-plain login-poin"><li>✓ Data akreditasi selalu mutakhir</li><li>✓ Konten tampil otomatis di situs publik</li><li>✓ Hak akses sesuai peran</li></ul>
</div>
<div class="card login-card">
<div><h2>Login Admin</h2><p class="muted" style="margin-top:8px">Gunakan akun email kampus Anda.</p></div>
<form method="post" action="{{ route('login.store') }}" class="stack" novalidate>
@csrf
<input type="hidden" name="next" value="{{ old('next', request('next')) }}">
<label class="field">Email kampus
<input class="input" type="email" name="email" value="{{ old('email') }}" placeholder="[nama]@del.ac.id" autocomplete="username" autofocus required></label>
<label class="field">Kata sandi
<input class="input" type="password" name="password" autocomplete="current-password" required></label>
<div class="row-between" style="align-items:center"><label class="check"><input type="checkbox" name="ingat" value="1" @checked(old('ingat'))> Ingat saya</label><a href="{{ route('public.formulir_isi', 'helpdesk') }}">Lupa kata sandi?</a></div>
<button class="btn btn-solid" type="submit">Masuk</button>
</form>
<p class="muted" style="font-size:14px">Belum punya akun? Hubungi <a href="{{ route('public.formulir_isi', 'helpdesk') }}">helpdesk prodi</a>.</p>
</div>
</div></section>
@endsection
