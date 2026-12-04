# Panduan memasang React (Inertia) — sekali saja per laptop

Jalankan di folder `website-prodi` (terminal VS Code):

```bash
# 1. Paket Laravel penghubung React
composer require inertiajs/inertia-laravel

# 2. Paket JavaScript (React 19 + Inertia + plugin Vite)
npm install react react-dom @inertiajs/react @vitejs/plugin-react

# 3. Bersihkan cache
php artisan optimize:clear
```

## Saat mengembangkan (2 terminal)
```bash
php artisan serve      # terminal 1
npm run dev            # terminal 2  -> wajib menyala agar halaman React tampil
```
Buka http://127.0.0.1:8000/dosen — tampilannya sama, tetapi kini dirender React.

## Sebelum dipresentasikan / di server
```bash
npm run build          # menghasilkan public/build (tidak perlu npm run dev lagi)
```

## Masalah umum
| Gejala | Penyebab & solusi |
|---|---|
| Halaman putih kosong, error `Vite manifest not found` | `npm run dev` belum jalan, atau jalankan `npm run build` |
| `Class "Inertia\Middleware" not found` | Langkah 1 belum dijalankan |
| `Failed to resolve import "react"` | Langkah 2 belum dijalankan |
| `Halaman React tidak ditemukan: Pages/...` | Nama di `Inertia::render('...')` beda dengan nama file `.jsx` (huruf besar/kecil berpengaruh) |

## Menambah halaman React baru (pola)
1. Controller: `return Inertia::render('Publik/Riset/Index', ['data' => ...]);`
2. Buat `resources/js/Pages/Publik/Riset/Index.jsx`, bungkus dengan `<LayoutPublik judul="...">` (atau `LayoutAdmin`).
3. Pakai ulang komponen di `resources/js/Components/`.
