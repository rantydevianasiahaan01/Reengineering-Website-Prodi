# OIDC · Langkah F — Data akademik dari Users Service

## Yang dibuat / diubah
| File | Isi |
|---|---|
| `app/Services/Akademik/UsersServiceClient.php` | **baru** · HTTP ke Users Service: Bearer token service-to-service, timeout, retry hanya koneksi putus/5xx, galat 401/403 jelas |
| `app/Services/Akademik/AcademicDataProvider.php` | **baru** · ambil per halaman + normalisasi ke data minimum (mahasiswa: nim, nama, angkatan; dosen: email, nama) |
| `app/Services/Akademik/SinkronAkademik.php` | **baru** · tulis ke tabel lokal + catat ringkasan di `log_aktivitas` |
| `app/Services/Akademik/GalatUsersService.php` | **baru** · galat berpesan aman |
| `app/Console/Commands/SinkronAkademikCommand.php` | **baru** · `php artisan prodi:sinkron-akademik [--hanya=mahasiswa|dosen]` |
| `routes/console.php` | jadwal harian **01:30**, `withoutOverlapping` |
| `config/services.php`, `.env.example` | kunci `users_service` / `USERS_SERVICE_*` |
| `tests/Feature/OidcSinkronAkademikTest.php` | 15 test (semua HTTP dipalsukan) |

## Endpoint yang dipakai
- `GET /users/mahasiswa?cisProdiIds={USERS_SERVICE_PRODI_IF_ID}&page=&perPage=` → `data.users`
- `GET /users?alias=Dosen&limit=` → `data.users`
- `with_private` **tidak** diminta.

## Aturan penyimpanan
**Mahasiswa** (hanya nim, nama, angkatan, status):
- NIM baru → disimpan dengan `status='aktif'`, `sumber_data='siakad'`.
- NIM yang sumbernya `siakad` → nama & angkatan diperbarui; **status tidak diubah**.
- NIM hasil input manual / impor Excel → **tidak ditimpa**.
- Mahasiswa yang hilang dari layanan **tidak dihapus**.
- Email, foto, gender, nilai, dan data pribadi lain **tidak disimpan**.

**Dosen**: tabel `dosen` **tidak diubah dan tidak ditambah** (NIDN wajib & tidak ada di layanan;
belum ada filter prodi). Command hanya mencocokkan email dosen lokal dan **menampilkan dosen lokal yang
emailnya tidak ditemukan** — perbaiki emailnya di Data Dosen agar login SDI mengenali mereka.

## TODO / PERLU KONFIRMASI
| Hal | Sementara |
|---|---|
| `USERS_SERVICE_PRODI_IF_ID` (ID prodi Informatika di CIS) | Kosong → sinkron mahasiswa **tidak dijalankan** (agar data seluruh kampus tidak ikut) |
| `USERS_SERVICE_ACCESS_TOKEN` (`itdel_...`) | Kosong → command berhenti dengan pesan |
| Filter prodi untuk dosen (`/users?alias=Dosen`) | Hanya mencocokkan ke dosen lokal, tidak mengimpor |
| Field `angkatan` di respons `/users/mahasiswa` | Dipakai bila ada; bila tidak, dari NIM (`11S23xxx` → 2023) |
| Status mahasiswa (aktif/lulus) | Tidak ada di dokumen → tidak diambil |
| `USERS_SERVICE_NIM_PREFIX_IF` (mis. `11S`) | Opsional, saringan tambahan |

## Cara menguji
```bash
php artisan test --filter=OidcSinkronAkademikTest
php artisan prodi:sinkron-akademik --hanya=dosen     # setelah token diisi
php artisan schedule:list                             # terlihat prodi:sinkron-akademik 01:30
```
Lokal/Windows: jadwal berjalan bila `php artisan schedule:work` dibiarkan terbuka; di server pakai cron `schedule:run`.

## Verifikasi di sandbox
`php -l` lolos; pola NIM → angkatan diuji. Feature test dijalankan di PC.
