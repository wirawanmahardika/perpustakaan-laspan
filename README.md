# Portal & Sistem Informasi Perpustakaan

Aplikasi web **Perpustakaan** berbasis **Laravel 13**, **Inertia.js v3**, dan **React 19** untuk layanan **OPAC (Online Public Access Catalog)**, pengelolaan sirkulasi perpustakaan, serta publikasi profil, kegiatan, dokumen, dan statistik tahunan perpustakaan.

## Fitur Utama

### Portal Publik
- **Beranda (`/`)** — Ringkasan layanan, informasi profil perpustakaan, statistik, dan akses cepat ke katalog.
- **Katalog Buku / OPAC (`/katalog`, `/katalog/{book}`)** — Penelusuran koleksi buku beserta detail dan ketersediaan eksemplar.
- **Tentang (`/about`)** — Profil dan informasi kelembagaan perpustakaan.
- **Kegiatan (`/activities`, `/kegiatan/{id}/read/artikel`)** — Kronologi kegiatan literasi, pemberdayaan masyarakat, promosi, dan kemitraan lengkap dengan filter kategori, pencarian, dan artikel dokumentasi.
- **Dokumen Publik (`/dokumen`)** — Arsip dokumen resmi yang dapat diakses publik.
- **Kontak (`/kontak`)** — Informasi kontak dan layanan perpustakaan.
- **Tema Tampilan** — Pengaturan mode **Terang**, **Gelap**, dan **Sistem** tersedia untuk seluruh pengunjung melalui navbar publik dan halaman autentikasi (tersimpan di `localStorage` dan cookie).
- **SEO** — Meta tag dinamis, Open Graph, JSON-LD, `sitemap.xml`, dan `robots.txt`.

### Panel Admin & Petugas (Autentikasi)
- **Dashboard (`/dashboard`)** — Ringkasan statistik dan aktivitas operasional perpustakaan.
- **Katalog Buku & Eksemplar (`/buku`)** — CRUD buku, pengelolaan eksemplar, dan klasifikasi/kategori DDC (`/kategori`).
- **Anggota / Pemustaka (`/anggota`)** — Manajemen data anggota dan riwayat peminjaman.
- **Sirkulasi (`/sirkulasi`)** — Peminjaman, pengembalian, perpanjangan, dan pembayaran denda.
- **Manajemen Pengguna & Sertifikat (`/users`)** — Pengelolaan akun petugas/admin dan sertifikat kompetensi pengguna.
- **Profil Perpustakaan (`/profile/edit`)** — Pembaruan identitas dan informasi perpustakaan (singleton).
- **Kegiatan & Editor Artikel (`/kegiatan`)** — Manajemen dokumentasi kegiatan dengan editor rich-text berbasis Tiptap.
- **Dokumen (`/documents`)** — Unggah dan kelola dokumen (mendukung penyimpanan S3 melalui Flysystem).
- **Statistik Tahunan (`/stats`)** — Pencatatan statistik tahunan dan sinkronisasi dari data operasional.
- **Pengaturan Akun & Keamanan** — Profil, kata sandi, tampilan, dan autentikasi dua faktor (2FA) via Laravel Fortify.

## Tech Stack

- **Backend**: PHP `^8.5`, Laravel `^13.7`, Inertia.js Laravel `^3.0`, Laravel Fortify, Laravel Wayfinder, Flysystem AWS S3 (`league/flysystem-aws-s3-v3`).
- **Frontend**: React 19 (React Compiler), Inertia.js React `^3.0`, TypeScript `^5.7`, Vite 8, Tailwind CSS v4.
- **UI & Library**: shadcn/ui (Radix UI), Lucide React, Framer Motion, Tiptap, Chart.js (`react-chartjs-2`), Sonner.
- **Testing & Kualitas Kode**: Pest v5, Laravel Pint, ESLint 9, Prettier 3 (`prettier-plugin-tailwindcss`).

## Prasyarat

- PHP `>= 8.5`
- Composer
- Node.js & npm
- Database (SQLite, MySQL, atau PostgreSQL)

## Instalasi & Menjalankan Secara Lokal

### Setup Cepat
Proyek menyediakan script Composer `setup`:

```bash
composer setup
```

Perintah tersebut akan menginstal dependensi PHP & Node.js, menyalin `.env.example` ke `.env`, membuat `APP_KEY`, menjalankan migrasi database, dan membangun aset frontend.

### Menjalankan Server Development

```bash
composer dev
```

Perintah ini menjalankan secara bersamaan:
- `php artisan serve` (server Laravel)
- `php artisan queue:listen` (worker antrian)
- `php artisan pail` (streaming log)
- `npm run dev` (Vite dev server)

## Perintah Penting

### Frontend
```bash
npm run dev           # Jalankan Vite dev server
npm run build         # Build produksi
npm run build:ssr     # Build produksi beserta SSR
npm run lint          # Perbaiki masalah ESLint otomatis
npm run lint:check    # Cek ESLint
npm run format        # Format kode di resources/ dengan Prettier
npm run format:check  # Cek format Prettier
npm run types:check   # Cek tipe TypeScript (tsc --noEmit)
```

### Backend & Pengujian
```bash
composer lint         # Format PHP dengan Laravel Pint
composer lint:check   # Cek formatting PHP tanpa mengubah file
composer test         # config:clear + Pint check + Pest test suite
composer ci:check     # Cek lint, format, types frontend + composer test
```

## Struktur Direktori Utama

```text
app/
├── Http/Controllers/   # Controller publik & admin (OPAC, Sirkulasi, Buku, Anggota, dll.)
├── Http/Middleware/    # Middleware autentikasi, Inertia, dan appearance/tema
└── Models/             # Model Eloquent aplikasi
resources/
├── js/components/      # Komponen UI (shadcn/ui & komponen kustom aplikasi)
├── js/hooks/           # Custom React hooks (use-appearance, use-flash-toast, dll.)
├── js/layouts/         # Layout aplikasi, auth, dan settings
├── js/pages/           # Halaman Inertia (publik & panel admin)
└── views/app.blade.php # Root template Blade Inertia & inisialisasi tema
routes/
├── web.php             # Definisi route publik & admin
└── settings.php        # Definisi route pengaturan akun
tests/                  # Test suite Pest (Feature & Unit)
```

## Catatan

- File pada `resources/js/actions/`, `resources/js/routes/`, dan `resources/js/wayfinder/` dibuat otomatis oleh `@laravel/vite-plugin-wayfinder` dan tidak perlu diedit manual.
- Untuk panduan konvensi pengembangan dan standar kode di repositori ini, lihat [AGENTS.md](AGENTS.md).
