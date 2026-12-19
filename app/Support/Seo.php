<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\ProfilPerpus;
use Illuminate\Support\Str;

class Seo
{
    /**
     * @param  array<int, array<string, mixed>>  $jsonLd
     * @return array<string, mixed>
     */
    public static function make(
        string $title,
        string $description,
        string $canonical,
        ?ProfilPerpus $profile = null,
        string $type = 'website',
        string $robots = 'index, follow',
        ?string $image = null,
        ?string $publishedTime = null,
        ?string $modifiedTime = null,
        array $jsonLd = [],
    ): array {
        $siteName = self::siteName($profile);

        return [
            'title' => $title,
            'description' => self::cleanText($description, 160),
            'canonical' => $canonical,
            'robots' => $robots,
            'type' => $type,
            'image' => $image ?: url('/og-perpustakaan.png'),
            'image_alt' => "Portal Resmi {$siteName}",
            'site_name' => $siteName,
            'locale' => 'id_ID',
            'published_time' => $publishedTime,
            'modified_time' => $modifiedTime,
            'json_ld' => $jsonLd,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function forHome(ProfilPerpus $profile): array
    {
        $siteName = self::siteName($profile);
        $location = self::locationText($profile);
        $description = $location !== ''
            ? "Portal resmi {$siteName} ({$location}). Akses informasi profil lembaga, statistik koleksi, kronologi kegiatan literasi, dan arsip dokumen publik."
            : "Portal resmi {$siteName}. Akses informasi profil lembaga, statistik koleksi, kronologi kegiatan literasi, dan arsip dokumen publik.";

        return self::make(
            title: "Portal Resmi - {$siteName}",
            description: $description,
            canonical: route('home'),
            profile: $profile,
            jsonLd: [
                self::librarySchema($profile),
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'WebSite',
                    'name' => $siteName,
                    'url' => route('home'),
                    'inLanguage' => 'id-ID',
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => route('public.catalog').'?search={search_term_string}',
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function forAbout(ProfilPerpus $profile): array
    {
        $siteName = self::siteName($profile);
        $location = self::locationText($profile);
        $description = $location !== ''
            ? "Profil kelembagaan, legalitas pendirian, wilayah layanan, dan daftar pengelola {$siteName} di {$location}."
            : "Profil kelembagaan, legalitas pendirian, wilayah layanan, dan daftar pengelola {$siteName}.";

        return self::make(
            title: "Tentang Kami - {$siteName}",
            description: $description,
            canonical: route('public.about'),
            profile: $profile,
            jsonLd: [
                self::librarySchema($profile),
                self::breadcrumbSchema([
                    ['name' => 'Beranda', 'url' => route('home')],
                    ['name' => 'Tentang Kami', 'url' => route('public.about')],
                ]),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function forActivities(ProfilPerpus $profile, bool $isFiltered = false): array
    {
        $siteName = self::siteName($profile);

        return self::make(
            title: "Kronologi Kegiatan & Berita - {$siteName}",
            description: "Arsip dokumentasi program kerja, promosi literasi, kemitraan, dan kegiatan pemberdayaan masyarakat di {$siteName}.",
            canonical: route('aktivitas'),
            profile: $profile,
            robots: $isFiltered ? 'noindex, follow' : 'index, follow',
            jsonLd: [
                self::breadcrumbSchema([
                    ['name' => 'Beranda', 'url' => route('home')],
                    ['name' => 'Kegiatan', 'url' => route('aktivitas')],
                ]),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function forDocuments(ProfilPerpus $profile): array
    {
        $siteName = self::siteName($profile);

        return self::make(
            title: "Arsip Dokumen & Bukti Fisik - {$siteName}",
            description: "Kumpulan dokumen publik, instrumen akreditasi, kebijakan layanan, dan bukti fisik pengelolaan {$siteName}.",
            canonical: route('public.documents'),
            profile: $profile,
            jsonLd: [
                self::breadcrumbSchema([
                    ['name' => 'Beranda', 'url' => route('home')],
                    ['name' => 'Dokumen', 'url' => route('public.documents')],
                ]),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function forContact(ProfilPerpus $profile): array
    {
        $siteName = self::siteName($profile);
        $location = self::locationText($profile);
        $description = $location !== ''
            ? "Hubungi {$siteName} di {$location}. Informasi alamat resmi, kontak layanan, dan saluran komunikasi kemitraan literasi."
            : "Hubungi {$siteName}. Informasi alamat resmi, kontak layanan, dan saluran komunikasi kemitraan literasi.";

        return self::make(
            title: "Hubungi Kami - {$siteName}",
            description: $description,
            canonical: route('public.contact'),
            profile: $profile,
            jsonLd: [
                self::librarySchema($profile),
                self::breadcrumbSchema([
                    ['name' => 'Beranda', 'url' => route('home')],
                    ['name' => 'Kontak', 'url' => route('public.contact')],
                ]),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function forArticle(ActivityLog $activity, ProfilPerpus $profile): array
    {
        $siteName = self::siteName($profile);
        $canonical = route('readArtikel', ['id' => $activity->id]);
        $rawDescription = $activity->deskripsi ?: strip_tags((string) $activity->artikel);
        $description = self::cleanText($rawDescription, 160);
        $publishedTime = $activity->tanggal?->toIso8601String() ?? $activity->created_at?->toIso8601String();
        $modifiedTime = $activity->updated_at?->toIso8601String() ?? $publishedTime;

        $articleSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $activity->nama_kegiatan,
            'description' => $description,
            'inLanguage' => 'id-ID',
            'datePublished' => $publishedTime,
            'dateModified' => $modifiedTime,
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $canonical,
            ],
            'author' => [
                '@type' => 'Organization',
                'name' => $activity->pihak_terlibat ?: $siteName,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $siteName,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => url('/logo-perpustakaan.png'),
                ],
            ],
            'image' => url('/og-perpustakaan.png'),
        ], fn (mixed $value) => $value !== null && $value !== '');

        return self::make(
            title: "{$activity->nama_kegiatan} - {$siteName}",
            description: $description,
            canonical: $canonical,
            profile: $profile,
            type: 'article',
            publishedTime: $publishedTime,
            modifiedTime: $modifiedTime,
            jsonLd: [
                $articleSchema,
                self::breadcrumbSchema([
                    ['name' => 'Beranda', 'url' => route('home')],
                    ['name' => 'Kegiatan', 'url' => route('aktivitas')],
                    ['name' => $activity->nama_kegiatan, 'url' => $canonical],
                ]),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function forCatalog(ProfilPerpus $profile, bool $isFiltered = false): array
    {
        $siteName = self::siteName($profile);

        return self::make(
            title: "Katalog Buku (OPAC) - {$siteName}",
            description: "Telusuri koleksi buku, penulis, ISBN, klasifikasi DDC, dan cek ketersediaan eksemplar secara langsung di {$siteName}.",
            canonical: route('public.catalog'),
            profile: $profile,
            robots: $isFiltered ? 'noindex, follow' : 'index, follow',
            jsonLd: [
                self::breadcrumbSchema([
                    ['name' => 'Beranda', 'url' => route('home')],
                    ['name' => 'Katalog Buku', 'url' => route('public.catalog')],
                ]),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function forBook(Book $book, ProfilPerpus $profile): array
    {
        $siteName = self::siteName($profile);
        $canonical = route('public.catalog.show', ['book' => $book->id]);
        $description = self::cleanText(
            $book->deskripsi ?: "Detail koleksi buku {$book->judul} karya {$book->penulis} di {$siteName}.",
            160
        );

        $bookSchema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Book',
            'name' => $book->judul,
            'author' => [
                '@type' => 'Person',
                'name' => $book->penulis,
            ],
            'isbn' => $book->isbn ?: null,
            'publisher' => $book->penerbit ? [
                '@type' => 'Organization',
                'name' => $book->penerbit,
            ] : null,
            'datePublished' => $book->tahun_terbit ? (string) $book->tahun_terbit : null,
            'image' => $book->cover_url ? url($book->cover_url) : url('/og-perpustakaan.png'),
        ], fn (mixed $value) => $value !== null && $value !== '');

        return self::make(
            title: "{$book->judul} - Katalog {$siteName}",
            description: $description,
            canonical: $canonical,
            profile: $profile,
            image: $book->cover_url ? url($book->cover_url) : null,
            jsonLd: [
                $bookSchema,
                self::breadcrumbSchema([
                    ['name' => 'Beranda', 'url' => route('home')],
                    ['name' => 'Katalog Buku', 'url' => route('public.catalog')],
                    ['name' => $book->judul, 'url' => $canonical],
                ]),
            ],
        );
    }

    public static function siteName(?ProfilPerpus $profile = null): string
    {
        $name = trim((string) ($profile?->nama_perpustakaan ?? ''));

        if ($name !== '' && $name !== '-') {
            return $name;
        }

        return (string) config('app.name', 'Perpustakaan');
    }

    /**
     * @return array<string, mixed>
     */
    private static function librarySchema(ProfilPerpus $profile): array
    {
        $sameAs = collect($profile->media_sosial ?? [])
            ->filter(fn (mixed $url) => is_string($url) && filter_var(trim($url), FILTER_VALIDATE_URL))
            ->map(fn (string $url) => trim($url))
            ->values()
            ->all();

        $address = array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => self::validField($profile->alamat),
            'addressLocality' => self::validField($profile->kabupaten_kota) ?: self::validField($profile->kecamatan),
            'addressRegion' => self::validField($profile->provinsi),
            'addressCountry' => 'ID',
        ], fn (mixed $value) => $value !== null && $value !== '');

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Library',
            'name' => self::siteName($profile),
            'url' => route('home'),
            'logo' => url('/logo-perpustakaan.png'),
            'image' => url('/og-perpustakaan.png'),
            'telephone' => self::validField($profile->kontak),
            'address' => count($address) > 2 ? $address : null,
            'sameAs' => $sameAs !== [] ? $sameAs : null,
        ], fn (mixed $value) => $value !== null && $value !== '');
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    private static function breadcrumbSchema(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)
                ->values()
                ->map(fn (array $item, int $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $item['name'],
                    'item' => $item['url'],
                ])
                ->all(),
        ];
    }

    private static function locationText(ProfilPerpus $profile): string
    {
        return collect([
            self::validField($profile->desa_kelurahan),
            self::validField($profile->kecamatan),
            self::validField($profile->kabupaten_kota),
            self::validField($profile->provinsi),
        ])
            ->filter()
            ->implode(', ');
    }

    private static function validField(?string $value): ?string
    {
        $trimmed = trim((string) $value);

        if ($trimmed === '' || $trimmed === '-') {
            return null;
        }

        return $trimmed;
    }

    private static function cleanText(string $text, int $limit = 160): string
    {
        $plain = preg_replace('/\s+/u', ' ', trim(strip_tags($text))) ?? '';

        return Str::limit($plain, $limit, '...');
    }
}
