<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} | {{ $site['prodi'] }} {{ $site['universitas'] }}</title>
<link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/publik.css') }}">
</head>
<body class="publik">
<main id="konten">
<section class="section"><div class="container"><div class="auth-card panel stack">
<span class="eyebrow">Kode {{ $code }}</span><h1 style="font-size:28px">{{ $title }}</h1>
<p>{{ $message }}</p>
<div class="row">@auth<a class="btn btn-dark" href="{{ route('admin.dashboard') }}">Ke dashboard</a>@endauth<a class="btn btn-outline" href="{{ route('public.index') }}">Ke beranda</a></div>
</div></div></section>
</main>
</body>
</html>
