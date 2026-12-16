// Daftar endpoint GET publik yang aman diuji.
// Dipilih dari routes/web.php setelah diperiksa: tidak ada penulisan ke database,
// tidak ada middleware throttle, dan tidak ada unduhan berkas.
// ID dan slug di bawah diambil dari basis data Neon pada 14 Desember 2026.

export const PORT = (__ENV.PORTS || '8000').split(',').map(p => p.trim());
export const HOST = __ENV.HOST || 'http://127.0.0.1';

// k6 membagi beban ke beberapa instance server agar tidak tertahan antrean
// server pengembangan PHP yang hanya melayani satu permintaan sekaligus.
export function basis() {
  return `${HOST}:${PORT[Math.floor(Math.random() * PORT.length)]}`;
}

export const HALAMAN = [
  { nama: 'Beranda',            jalur: '/' },
  { nama: 'Profil Prodi',       jalur: '/profil' },
  { nama: 'Direktori Dosen',    jalur: '/dosen' },
  { nama: 'Detail Dosen',       jalur: '/dosen/1' },
  { nama: 'Mahasiswa',          jalur: '/mahasiswa' },
  { nama: 'Kegiatan',           jalur: '/kegiatan' },
  { nama: 'Detail Kegiatan',    jalur: '/kegiatan/1' },
  { nama: 'Riset & Publikasi',  jalur: '/riset' },
  { nama: 'Alumni',             jalur: '/alumni' },
  { nama: 'Kurikulum',          jalur: '/kurikulum' },
  { nama: 'Dokumen Mutu',       jalur: '/dokumen-mutu' },
  { nama: 'Daftar Berita',      jalur: '/berita' },
  { nama: 'Detail Berita',      jalur: '/berita/mahasiswa-mengikuti-nwf-2026' },
  { nama: 'Pengumuman',         jalur: '/pengumuman' },
  { nama: 'PMB',                jalur: '/pmb' },
  { nama: 'Kalender',           jalur: '/kalender' },
  { nama: 'Layanan',            jalur: '/layanan' },
];

// Halaman terberat menurut telaah controller: query tanpa cache ke tabel besar.
export const BERAT = HALAMAN.filter(h =>
  ['Mahasiswa', 'Alumni', 'Direktori Dosen', 'Beranda'].includes(h.nama));
