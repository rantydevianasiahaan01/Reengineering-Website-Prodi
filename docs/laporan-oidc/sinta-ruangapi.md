# SINTA lewat RuangAPI — tombol sinkron di panel admin

Menggantikan rencana Langkah G ("ambil saat halaman dibuka + cache"): data diambil **dari tombol admin**,
disimpan ke database lokal, dan halaman publik **hanya membaca database**.

## Memakai yang sudah ada (PB-31), tanpa tabel baru
| Kebutuhan | Tabel/kolom yang dipakai |
|---|---|
| ID per dosen | `dosen.sinta_id`, `dosen.scopus_id` (Data Dosen / Profil Saya) |
| Skor SINTA Overall & 3Yr, H-Index, i10, dokumen, sitasi | `metrik_penulis` (1 baris per dosen per sumber `sinta`/`scopus`, upsert) |
| `last_synced_at` | `metrik_penulis.diperbarui_pada`, `publikasi.disinkronkan_pada` |
| Publikasi | `publikasi` (`sumber='sinta'`, `id_eksternal`, upsert per `(dosen_id, sumber, id_eksternal)`) |
| Riwayat, galat, ringkasan | `sinkronisasi_eksternal` + `log_aktivitas` |

## Yang dibuat / diubah
| File | Perubahan |
|---|---|
| `app/Services/RuangApiSinta.php` | **baru** · `GET /author/{sintaId}` (header `x-api-key`), retry 5xx, galat 401/403/402/429/404 jelas; pemetaan dari contoh JSON asli |
| `app/Services/SinkronEksternal.php` | sumber `sinta` memakai RuangAPI bila `RUANGAPI_KEY` diisi; kosong → cara PB-31 (jawaban no. 9) |
| `app/Http/Controllers/Admin/SinkronisasiController.php` | jeda "Perbarui semua dosen" (hemat kuota); tanpa kunci Elsevier, "semua" hanya SINTA (Scopus ikut) |
| `resources/js/Pages/Admin/Sinkronisasi/Index.jsx` | keterangan RuangAPI + jadwal sinkron massal berikutnya; tombol Scopus disembunyikan bila Scopus ikut RuangAPI |
| `config/services.php`, `.env.example` | `RUANGAPI_*` |
| `phpunit.xml` | `RUANGAPI_KEY`, `USERS_SERVICE_ACCESS_TOKEN`, `OIDC_CLIENT_SECRET` dikosongkan saat test (key asli di .env tidak pernah terpakai) |
| `tests/Fixtures/ruangapi/author-*.json` | 2 respons ASLI (data publik SINTA) |
| `tests/Feature/RuangApiSintaTest.php` | 13 test |

## Pemetaan (dari JSON asli)
| JSON RuangAPI | Disimpan ke |
|---|---|
| `metrics.sintaScoreOverall` / `sintaScore3Yr` | `metrik_penulis(sinta).skor_keseluruhan` / `skor_3_tahun` |
| `metrics.indexes.googleScholar.{hIndex,i10Index,articles,citations}` | `metrik_penulis(sinta).{h_index,i10_index,jumlah_dokumen,jumlah_sitasi}` (sama seperti PB-31) |
| `metrics.indexes.scopus.{...}` | `metrik_penulis(scopus)` — **hanya bila `SCOPUS_API_KEY` kosong** (data Elsevier tidak ditimpa) |
| `items[]` (tab Google Scholar) | `publikasi`: judul+tahun ganda dibuang; tanpa tahun dilewati; `id_eksternal` = `gs:` + hash judul+tahun; jenis diperkirakan dari nama media |
| `affiliationId` / `departmentName` | **pengecekan**: harus `614` (IT Del) dan memuat "Informatika", kalau tidak → ditolak "ID milik … bukan dosen Informatika IT Del" |

Data lama **tidak dihapus** bila gagal (transaksi PB-31). Publikasi yang hilang dari daftar terbaru tidak dihapus.

## Hemat kuota
- 1 permintaan per dosen. "Perbarui semua dosen" dibatasi `RUANGAPI_JEDA_MASSAL_MENIT` (bawaan 1440 = 1×/hari; 0 = tanpa batas).
  Tombol per dosen tidak dibatasi jeda (tetap `throttle:10,1`).
- Halaman publik tidak pernah memanggil RuangAPI.

## Konfigurasi `.env`
```
RUANGAPI_KEY=<isi di .env saja>
RUANGAPI_SINTA_AFFILIATION_ID=614
RUANGAPI_SINTA_PRODI=Informatika
RUANGAPI_JEDA_MASSAL_MENIT=1440
```

## Menampilkan di profil publik
Sudah berjalan sejak PB-31 (`PublikController`, halaman `/dosen/{id}`): kartu metrik membaca `metrik_penulis`,
daftar publikasi membaca publikasi berstatus `disetujui`. Contoh query:
```sql
SELECT d.nama, ms.skor_keseluruhan, ms.skor_3_tahun, ms.h_index AS gs_h, mc.h_index AS scopus_h,
       mc.jumlah_dokumen AS scopus_dok, mc.jumlah_sitasi AS scopus_sitasi, ms.diperbarui_pada
  FROM dosen d
  LEFT JOIN metrik_penulis ms ON ms.dosen_id = d.id AND ms.sumber = 'sinta'
  LEFT JOIN metrik_penulis mc ON mc.dosen_id = d.id AND mc.sumber = 'scopus'
 WHERE d.id = :id;

SELECT judul, nama_media, tahun, jumlah_sitasi, tautan
  FROM publikasi WHERE dosen_id = :id AND status = 'disetujui'
 ORDER BY tahun DESC, judul LIMIT 10;
```

## Catatan / perlu konfirmasi
- Daftar publikasi dari RuangAPI = tab **Google Scholar** SINTA (`"view": "googleScholar"` di respons). Parameter `view`
  bisa diatur lewat `RUANGAPI_SINTA_VIEW` (nilai yang tersedia belum didokumentasikan RuangAPI).
- Mencari `authorId` otomatis lewat `/affiliation-departments` belum dibuat: butuh `affiliationCode` IT Del. Saat ini
  SINTA ID diisi admin di Data Dosen — dan diverifikasi otomatis (afiliasi + prodi) saat sinkron.

## Cara menguji
```bash
php artisan test --filter="RuangApiSintaTest|PB31SintaScopusTest"
```
Manual: isi `RUANGAPI_KEY` → `php artisan config:clear` → Admin › **SINTA & Scopus** → tombol **SINTA** pada satu dosen.

## Verifikasi di sandbox
Pemetaan diuji dengan kedua JSON asli (Ranty: 1057/455, GS h4·23·49, Scopus h2·8·14, 10→7 publikasi;
Romasi: 124/19, 5→4 publikasi; ID kampus lain & ID tertukar ditolak). Halaman admin dirender 1280 px. Feature test dijalankan di PC.
