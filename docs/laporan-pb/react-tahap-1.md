# Migrasi tampilan ke React — Tahap 1 (fondasi + halaman Dosen)

**Teknologi:** Laravel 13 + **Inertia.js** + **React 19** (cara resmi Laravel: controller Laravel tetap,
tampilan ditulis sebagai komponen React `.jsx`, tanpa membuat API terpisah).

## Cara kerjanya
```
Browser ──► Route Laravel ──► Controller (query PostgreSQL, validasi — sama seperti sebelumnya)
                                  │
                                  └─ Inertia::render('Publik/Dosen/Index', [data])
                                                     │
                                  resources/js/Pages/Publik/Dosen/Index.jsx  (komponen React)
```
- Menu, user login, pesan sukses/error dikirim sekali untuk semua halaman oleh
  `app/Http/Middleware/HandleInertiaRequests.php` → dibaca komponen dengan `usePage().props`.
- Hak akses per peran tetap dari `config/prodi.php` (tidak berubah).
- Design system tetap: `public/assets/css/style.css` + `publik.css` (token warna, `.btn`, `.card`, `.badge`, dll.).

## Komponen React yang dipakai ulang (`resources/js/`)
| File | Fungsi | Pengganti Blade |
|---|---|---|
| `Layouts/LayoutPublik.jsx` | Kerangka semua halaman publik | `layouts/public.blade.php` |
| `Layouts/LayoutAdmin.jsx` | Kerangka semua halaman admin | `layouts/admin.blade.php` |
| `Components/Header.jsx`, `Footer.jsx` | Menu atas & footer publik | `partials/header`, `footer` |
| `Components/Sidebar.jsx` | Menu samping admin (sesuai peran) | `partials/sidebar` |
| `Components/Pesan.jsx` | Pesan sukses & error validasi | `partials/flash` |
| `Components/Kosong.jsx` | Tampilan "belum ada data" | `partials/kosong` |
| `Components/HeroArt.jsx` | Ilustrasi hero (6 varian) | `partials/hero-art` |
| `Components/Badge.jsx` | Label status berwarna | `Label::badge()` |
| `Components/Tabs.jsx` | Tab aksesibel (keyboard ← →) | tab di `assets/js/app.js` |
| `Components/TombolHapus.jsx` | Hapus + konfirmasi | `data-confirm` |
| `Components/Field.jsx` | Field formulir + pesan error | — |
| `lib/format.js` | namaDosen, inisial, tanggal, rupiah | `App\Support\Fmt` |

## Halaman yang sudah React
| Halaman | File React | Controller |
|---|---|---|
| `/dosen` (PB-06) | `Pages/Publik/Dosen/Index.jsx` | `PublikController::dosen()` |
| `/dosen/{id}` (PB-07) | `Pages/Publik/Dosen/Profil.jsx` | `PublikController::dosenProfil()` |
| `/admin/dosen` (PB-05) | `Pages/Admin/Dosen/Index.jsx` | `HalamanController::dosen()` → simpan/hapus tetap `DosenController` |

Halaman lain masih Blade dan tetap berjalan normal berdampingan; dipindahkan bertahap (tahap berikutnya).

## Pengujian
- `tests/Feature/PB06…`, `PB07…`, `AuthTest` diubah memakai `assertInertia()` (menguji data yang dikirim ke React).
- Ketiga halaman sudah dicoba dirender dengan React + CSS asli (hasilnya sama dengan versi Blade).
