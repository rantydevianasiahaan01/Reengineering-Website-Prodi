<footer class="site-footer"><div class="container">
<div class="grid-4">
<div><span class="footer-logo"><img src="{{ asset('assets/img/logo-del.png') }}" width="45" height="46" alt="" loading="lazy"></span><h3>{{ $site['prodi'] }}</h3><span>{{ $site['alamat'] }}<br>{{ $site['kota'] }}</span><span>{{ $site['kontak'] }}</span><span>Layanan: Senin–Jumat, {{ $site['jam_layanan'] }}</span></div>
<div><h3>Akademik</h3><a href="{{ route('public.kurikulum') }}">Kurikulum &amp; RPS</a><a href="{{ route('public.kalender') }}">Kalender Akademik</a><a href="{{ route('public.layanan') }}#ta">Panduan Skripsi</a><a href="{{ route('public.layanan') }}#unduhan">Unduhan Formulir</a></div>
<div><h3>Tautan</h3><a href="#">Universitas</a><a href="#">Fakultas</a><a href="#">PDDikti</a><a href="#">Himpunan Mahasiswa</a></div>
<div><h3>Layanan &amp; Aduan</h3><a href="{{ route('public.formulir_isi', 'helpdesk') }}">Helpdesk akademik</a><a href="{{ route('public.formulir_isi', 'saran-pengaduan') }}">Kotak saran &amp; pengaduan</a><a href="{{ route('public.layanan') }}#faq">FAQ</a></div>
</div>
<div class="copy">© {{ $site['tahun'] }} Program Studi {{ $site['prodi'] }}, {{ $site['universitas'] }}</div>
</div></footer>
