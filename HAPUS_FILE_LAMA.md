# File lama yang harus dihapus (sekali saja)

Zip tidak bisa menghapus file. Jalankan di terminal VS Code (folder website-prodi):

```bash
git rm database/migrations/0001_01_01_000000_create_users_table.php
git rm database/migrations/0001_01_01_000001_create_cache_table.php
git rm database/migrations/0001_01_01_000002_create_jobs_table.php
git rm database/migrations/2026_11_14_000001_create_dosen_tables.php
git rm database/migrations/2026_11_14_000002_create_sistem_dan_profil_tables.php
git rm database/migrations/2026_11_14_000003_create_mahasiswa_tables.php
git rm database/migrations/2026_11_14_000004_create_riset_tables.php
git rm database/migrations/2026_11_14_000005_create_kegiatan_dan_alumni_tables.php
git rm --ignore-unmatch config/dosen.php README_SETUP.md
```

Alasannya: migrasi lama membuat tabel versi lama (kolom `password`, `peran`, dst.) yang
bentrok dengan skema baru. Sekarang hanya ada satu migrasi:
`2026_12_01_000000_pasang_skema_prodi.php` yang menjalankan `database/sql/V0–V2`.

File ini juga boleh dihapus setelah selesai.
