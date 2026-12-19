# AGENTS.md — Panduan Agentic AI Coding

File ini berisi aturan, konvensi, dan batasan yang wajib diikuti oleh AI coding agent saat bekerja pada repositori **Perpustakaan** ini.

## 1. Ringkasan Proyek & Tech Stack

- **Backend**: Laravel 13, PHP `^8.4`, Inertia.js Laravel `^3.0`, Laravel Fortify (termasuk 2FA), Laravel Wayfinder, Flysystem S3 (`league/flysystem-aws-s3-v3`).
- **Frontend**: React 19 (dengan `babel-plugin-react-compiler`), Inertia.js React `^3.0`, TypeScript 5 (`strict: true`), Vite 8, Tailwind CSS v4 (`@tailwindcss/vite`, `@tailwindcss/typography`).
- **UI & Library**: shadcn/ui (`new-york`, Radix UI), `lucide-react`, `sonner` (toast), `framer-motion`, `@tiptap/react` (editor artikel), `chart.js` / `react-chartjs-2`.
- **Testing & Quality**: Pest v4 (`pestphp/pest`), Laravel Pint (`preset: "laravel"`), ESLint 9 (flat config + stylistic + import order), Prettier 3 (`prettier-plugin-tailwindcss`).

## 2. Perintah Penting

```bash
# Development (server, queue, logs, vite)
composer dev

# Frontend
npm run dev
npm run build
npm run lint          # eslint . --fix
npm run lint:check    # eslint .
npm run format        # prettier --write resources/
npm run format:check  # prettier --check resources/
npm run types:check   # tsc --noEmit

# Backend
composer lint         # pint --parallel
composer lint:check   # pint --parallel --test
composer test         # config:clear + pint --test + php artisan test

# Cek menyeluruh (CI)
composer ci:check     # npm lint/format/types + composer test
```

## 3. Struktur Direktori Utama

- `app/Http/Controllers/` — Controller web & admin (`PublicController`, `DashboardController`, `ActivityLogController`, `DocumentController`, `PerpusProfileController`, `SertifikatUserController`, `UserController`, `YearlyStatController`, `Settings/`).
- `app/Http/Middleware/` — `AuthMiddleware`, `HandleInertiaRequests`, `HandleAppearance`.
- `app/Models/` — `User`, `ProfilPerpus`, `ActivityLog`, `Document`, `SertifikatUser`, `YearlyStat`.
- `routes/web.php` & `routes/settings.php` — Definisi route aplikasi.
- `resources/js/pages/` — Halaman Inertia (publik & admin).
- `resources/js/layouts/` — Layout aplikasi, auth, dan settings.
- `resources/js/components/ui/` — Komponen shadcn/ui (hasil scaffold).
- `resources/js/components/my-components/` — Komponen kustom aplikasi.
- `resources/js/hooks/` — Custom hooks (`use-flash-toast`, `use-appearance`, dll.).
- `resources/js/types/my-type/` — TypeScript types domain aplikasi.
- `tests/Feature/` & `tests/Unit/` — Test Pest.

### Direktori Hasil Generate (Jangan Diedit Manual)

Jangan mengedit secara manual file di dalam:

- `resources/js/actions/**`
- `resources/js/routes/**`
- `resources/js/wayfinder/**`
- `vendor/`, `node_modules/`, `public/build/`

File di `actions/`, `routes/`, dan `wayfinder/` dibuat otomatis oleh `@laravel/vite-plugin-wayfinder`.

## 4. Konvensi Backend (Laravel & PHP 8.4)

- Ikuti standar formatting **Laravel Pint** (`"preset": "laravel"`).
- Selalu validasi input request dengan `$request->validate(...)` atau Form Request sebelum menyimpan/memperbarui data.
- Jaga keamanan mass assignment dengan properti `$fillable` yang eksplisit di model.
- Gunakan method `casts(): array` dan return type pada relasi Eloquent (contoh: `HasMany`).
- Gunakan pola singleton `ProfilPerpus::getSingleton()` untuk data profil perpustakaan.
- Untuk upload/hapus file, gunakan `Storage` / `storePublicly()` dan pastikan file lama dihapus dengan `Storage::delete()` saat record dihapus atau diganti.
- Proteksi route admin dengan middleware `['auth', 'verified']` dan beri nama route (`->name(...)`).
- Perhatikan `AuthMiddleware` mengatur alur redirect untuk `/register` (redirect ke `/login`) dan `/login` (jika sudah login redirect ke `/dashboard`).

## 5. Konvensi Frontend (React 19, Inertia v3, TypeScript)

- **TypeScript**: `strict: true` dan `noImplicitAny: true` aktif. Gunakan `import type` terpisah (`@typescript-eslint/consistent-type-imports` & `import/consistent-type-specifier-style: prefer-top-level`).
- **ESLint**:
  - `import/order`: grup `builtin`, `external`, `internal`, `parent`, `sibling`, `index`, urut alfabetis (`asc`, case-insensitive).
  - `curly: ['error', 'all']` — selalu gunakan kurung kurawal `{}` pada `if`/`else`/`for`/`while`.
  - `@stylistic/brace-style`: `1tbs`, `allowSingleLine: false`.
  - Beri baris kosong sebelum dan sesudah control statements (`if`, `return`, `for`, `while`, `do`, `switch`, `try`, `throw`).
- **Prettier**: `tabWidth: 4`, `singleQuote: true`, `semi: true`, `printWidth: 80` (`tabWidth: 2` untuk `.yml`).
- **Komponen UI**:
  - Prioritaskan komponen yang sudah ada di `resources/js/components/ui/` (jangan ubah sembarangan; direktori ini di-ignore ESLint).
  - Letakkan komponen custom baru di `resources/js/components/my-components/` atau `resources/js/components/`.
  - Letakkan type domain baru di `resources/js/types/my-type/`.
- **Wayfinder**: Gunakan helper route/action hasil generate Wayfinder (`@/routes/...`, `@/actions/...`) alih-alih hardcode URL string jika route sudah tersedia.
- **React Compiler**: Project ini memakai `babel-plugin-react-compiler`. Tulis komponen yang murni dan idiomatis; hindari `useMemo`/`useCallback` manual yang tidak perlu.
- **Toast / Notifikasi**: Gunakan `sonner` / `useFlashToast` untuk feedback aksi pengguna.

## 6. Konvensi Styling (Tailwind CSS v4)

- Gunakan semantic theme tokens dari `resources/css/app.css` (`bg-background`, `text-foreground`, `bg-card`, `border-border`, `text-muted-foreground`, dll.) dan pastikan kompatibel dengan mode gelap (`.dark`).
- Selalu gunakan **canonical Tailwind CSS v4 classes**:
  - Gradien: `bg-linear-to-*` (bukan `bg-gradient-to-*`).
  - Spacing scale: gunakan token skala (mis. `min-h-10.5`, `min-w-5`) alih-alih pixel arbitrer (`min-h-[42px]`, `min-w-[20px]`) jika kelipatan `2px`/`4px`.
  - Aspect ratio: `aspect-4/3`, `aspect-16/10` (bukan `aspect-[4/3]`).
  - Utilitas v4: `shrink-0`, `grow`, `wrap-break-word`, `text-ellipsis`, opacity modifier (`bg-slate-900/50`).
  - Hanya gunakan `[...]` bila tidak ada token bawaan (mis. `max-h-[90vh]`, `calc(...)`).

## 7. Bahasa & Domain

- Gunakan **Bahasa Indonesia** untuk teks UI, label form, pesan validasi/flash, dan istilah domain sesuai pola repositori (`kegiatan`, `dokumen`, `sertifikat`, `tentang`, `kontak`, `profil-perpus`, `aktivitas`).
- Jaga konsistensi penamaan route, kolom database, dan prop Inertia yang sudah ada; jangan mengganti nama yang sudah dipakai tanpa kebutuhan jelas.

## 8. Testing & Verifikasi

- Tambahkan atau perbarui test **Pest** di `tests/Feature/` atau `tests/Unit/` untuk perubahan perilaku backend, auth, atau endpoint.
- Setelah melakukan perubahan, jalankan pemeriksaan yang relevan:
  - Perubahan PHP: `composer lint:check` dan `php artisan test --filter=<NamaTest>` (atau `composer test`).
  - Perubahan TS/React/CSS: `npm run lint:check`, `npm run format:check`, dan `npm run types:check`.
  - Perubahan lintas stack atau besar: `composer ci:check` dan `npm run build`.
- Jangan menonaktifkan atau mengabaikan error ESLint, TypeScript, Pint, atau test hanya agar build lolos.

## 9. Batasan & Etika Kerja Agent

- Lakukan perubahan **minimal dan fokus** sesuai scope permintaan; hindari refactor file yang tidak terkait.
- Jangan memodifikasi `.env`, kredensial, atau secret.
- Jangan menghapus atau mengubah migration yang sudah dijalankan secara destruktif tanpa konfirmasi eksplisit dari user.
- Sebelum menginstal dependency baru (`composer require` / `npm install`), cek apakah library yang ada sudah mencukupi.
- Jika ada ambiguitas kebutuhan bisnis, skema database, atau dampak breaking change, tanyakan klarifikasi kepada user sebelum mengeksekusi.
