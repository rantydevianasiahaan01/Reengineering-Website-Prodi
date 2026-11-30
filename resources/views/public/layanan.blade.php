@extends('layouts.public')
@section('title', 'Layanan Akademik')
@section('description', 'KRS, jadwal kuliah, tugas akhir, kerja praktik, surat, dosen wali, beasiswa, dan unduhan formulir')
@section('content')
<section class="page-hero">
@include('partials.hero-art', ['art' => 'orang'])
<div class="container">
<div class="breadcrumb"><a href="{{ route('public.index') }}">Beranda</a> / Layanan Akademik</div>
<h1>Layanan Akademik</h1>
<p class="lead">Semua layanan untuk mahasiswa aktif: KRS, jadwal kuliah, tugas akhir, kerja praktik, surat, beasiswa, dan unduhan formulir.</p>
<div class="row" style="margin-top:20px"><a class="btn btn-gold" href="#faq">FAQ</a><a class="btn btn-ghost-light" href="{{ route('public.formulir_isi', 'helpdesk') }}">Helpdesk akademik</a></div>
</div></section>
<div class="container stack" style="gap:44px;padding-top:28px;padding-bottom:56px">
<nav class="pill-nav pill-nav-sm" aria-label="Bagian halaman"><a href="#krs">KRS</a><a href="#jadwal">Jadwal Kuliah</a><a href="#ta">Tugas Akhir</a><a href="#kp">KP &amp; MBKM</a><a href="#surat">Layanan Surat</a><a href="#wali">Dosen Wali</a><a href="#beasiswa">Beasiswa</a><a href="#unduhan">Unduhan</a><a href="#faq">FAQ</a></nav>

<section id="krs"><div class="section-head"><h2 style="font-size:26px">Kartu Rencana Studi (KRS)</h2><p class="muted">Batas pengisian KRS semester [Ganjil/Genap]: [tanggal].</p></div>
<div class="grid-3">
<div class="card"><h3 style="font-size:17px">1. Konsultasi dosen wali</h3><p class="muted">Diskusikan rencana studi dengan dosen wali Anda.</p></div>
<div class="card"><h3 style="font-size:17px">2. Isi KRS di SIAKAD</h3><p class="muted">Pilih mata kuliah sesuai kurikulum dan prasyarat.</p></div>
<div class="card"><h3 style="font-size:17px">3. Persetujuan</h3><p class="muted">Dosen wali menyetujui KRS; cetak bukti KRS.</p></div>
</div></section>

<section id="jadwal"><h2 style="font-size:26px;margin-bottom:18px">Jadwal Kuliah Semester [Ganjil/Genap]</h2>
<div class="table-wrap"><table class="data" style="min-width:680px"><thead><tr><th scope="col">Hari</th><th scope="col">Waktu</th><th scope="col">Mata kuliah</th><th scope="col">Kelas</th><th scope="col">Ruang</th><th scope="col">Dosen</th></tr></thead><tbody>
@foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $hari)<tr><td>{{ $hari }}</td><td>[08.00–10.00]</td><td>[Mata kuliah]</td><td>[IF-xx]</td><td>[Ruang]</td><td>[Nama dosen]</td></tr>
@endforeach
</tbody></table></div></section>

<section id="ta"><div class="section-head"><h2 style="font-size:26px">Tugas Akhir / Skripsi</h2><p class="muted">Alur, template, pendaftaran seminar dan sidang.</p></div>
<div class="grid-4">
<div class="card"><h3 style="font-size:17px">Pengajuan judul</h3><p class="muted">Ajukan topik dan calon pembimbing.</p></div>
<div class="card"><h3 style="font-size:17px">Seminar proposal</h3><p class="muted">Jadwal seminar periode [bulan].</p></div>
<div class="card"><h3 style="font-size:17px">Penelitian &amp; bimbingan</h3><p class="muted">Minimal [x] kali bimbingan tercatat.</p></div>
<div class="card"><h3 style="font-size:17px">Sidang akhir</h3><p class="muted">Jadwal sidang skripsi periode [bulan].</p></div>
</div>
<div class="row" style="margin-top:16px"><a class="btn btn-solid btn-sm" href="#">Unduh panduan skripsi (PDF)</a><a class="btn btn-outline btn-sm" href="#">Unduh template skripsi (DOCX)</a></div></section>

<section id="kp"><div class="section-head"><h2 style="font-size:26px">Kerja Praktik &amp; MBKM</h2><p class="muted">Syarat, mitra, dan konversi SKS.</p></div>
<div class="grid-2">
<div class="card"><h3 style="font-size:17px">Kerja Praktik</h3><p class="muted">Minimal [xx] SKS lulus; durasi [x] bulan di mitra industri.</p></div>
<div class="card"><h3 style="font-size:17px">MBKM</h3><p class="muted">Program magang bersertifikat batch [x]; konversi hingga 20 SKS.</p></div>
</div></section>

<section id="surat"><h2 style="font-size:26px;margin-bottom:18px">Layanan Surat</h2>
<div class="grid-3">
@foreach ([['Surat aktif kuliah', 'Untuk keperluan beasiswa, BPJS, dll.'], ['Surat rekomendasi', 'Untuk lomba, magang, atau studi lanjut.'], ['Surat izin riset', 'Untuk penelitian tugas akhir di instansi.']] as [$j, $k])
<div class="card"><h3 style="font-size:17px">{{ $j }}</h3><p class="muted">{{ $k }}</p><a href="{{ route('public.formulir_isi', 'layanan-surat') }}" style="font-weight:700">Ajukan surat</a></div>
@endforeach
</div></section>

<section id="wali"><div class="section-head"><h2 style="font-size:26px">Dosen Wali</h2><p class="muted">Cari dosen pembimbing akademik berdasarkan angkatan.</p></div>
<div class="table-wrap"><table class="data" style="min-width:560px"><thead><tr><th scope="col">Angkatan</th><th scope="col">Kelas</th><th scope="col">Dosen wali</th><th scope="col">Kontak</th></tr></thead><tbody>
@for ($i = 0; $i < 4; $i++)<tr><td>[20xx]</td><td>[IF-x]</td><td>[Nama dosen]</td><td>[email]@del.ac.id</td></tr>
@endfor
</tbody></table></div></section>

<section id="beasiswa"><div class="section-head"><h2 style="font-size:26px">Beasiswa</h2><p class="muted">Info beasiswa internal dan eksternal.</p></div>
<div class="grid-3">
<div class="card"><h3 style="font-size:17px">Beasiswa Yayasan Del</h3><p class="muted">Untuk mahasiswa berprestasi dan kurang mampu.</p></div>
<div class="card"><h3 style="font-size:17px">KIP Kuliah</h3><p class="muted">Bantuan biaya pendidikan dari pemerintah.</p></div>
<div class="card"><h3 style="font-size:17px">Beasiswa mitra industri</h3><p class="muted">Beasiswa ikatan dinas dari mitra.</p></div>
</div></section>

<section id="unduhan"><h2 style="font-size:26px;margin-bottom:18px">Unduhan Formulir</h2>
<div class="table-wrap"><table class="data" style="min-width:560px"><thead><tr><th scope="col">Dokumen</th><th scope="col">Format</th><th scope="col">Diperbarui</th><th scope="col">Unduh</th></tr></thead><tbody>
@foreach (['Formulir cuti akademik', 'Formulir pindah kelas', 'Formulir pendaftaran seminar', 'Formulir pendaftaran sidang', 'Panduan akademik'] as $dok)<tr><td>{{ $dok }}</td><td>PDF</td><td>[tanggal]</td><td><a href="#" style="font-weight:700">Unduh</a></td></tr>
@endforeach
</tbody></table></div></section>

<section id="faq"><h2 style="font-size:26px;margin-bottom:18px">Pertanyaan yang Sering Diajukan (FAQ)</h2>
<div class="stack" style="gap:12px">
@foreach ([
    ['Kapan pengisian KRS dilakukan?', 'Pengisian KRS dilakukan sesuai Kalender Akademik, biasanya satu minggu sebelum perkuliahan dimulai.'],
    ['Bagaimana cara mengajukan surat aktif kuliah?', 'Isi formulir layanan surat; surat dapat diambil di sekretariat prodi dalam [x] hari kerja.'],
    ['Apa syarat mendaftar seminar proposal?', 'Telah menyelesaikan minimal [xxx] SKS dan mendapat persetujuan dosen pembimbing.'],
    ['Siapa yang dihubungi jika SIAKAD bermasalah?', 'Hubungi helpdesk akademik melalui formulir di bawah atau email [helpdesk]@del.ac.id.'],
] as [$t, $j])
<div class="card faq"><h3>{{ $t }}</h3><p class="muted">{{ $j }}</p></div>
@endforeach
</div>
<p class="note" style="margin-top:16px">Tidak menemukan jawaban? <a href="{{ route('public.formulir_isi', 'helpdesk') }}">Hubungi helpdesk akademik</a>.</p>
</section>
</div>
@endsection
