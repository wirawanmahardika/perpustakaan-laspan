<?php

use App\Models\ActivityLog;
use App\Models\ProfilPerpus;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('home page renders server-side seo meta tags and json-ld schema', function () {
    $profile = ProfilPerpus::getSingleton();
    $profile->update([
        'nama_perpustakaan' => 'Perpustakaan Desa Maju',
        'alamat' => 'Jl. Literasi No. 1',
        'desa_kelurahan' => 'Desa Maju',
        'kecamatan' => 'Kec. Cerdas',
        'kabupaten_kota' => 'Kab. Nusantara',
        'provinsi' => 'Jawa Tengah',
        'kontak' => '081234567890',
    ]);

    $response = $this->get(route('home'));

    $response->assertSuccessful();
    $response->assertSee('<html lang="id"', false);
    $response->assertSee('name="description"', false);
    $response->assertSee('Perpustakaan Desa Maju', false);
    $response->assertSee('name="robots" content="index, follow"', false);
    $response->assertSee('rel="canonical" href="'.route('home').'"', false);
    $response->assertSee('property="og:title"', false);
    $response->assertSee('og-perpustakaan.png', false);
    $response->assertSee('logo-perpustakaan.png', false);
    $response->assertSee('rel="manifest" href="/site.webmanifest"', false);
    $response->assertSee('name="twitter:card" content="summary_large_image"', false);
    $response->assertSee('application/ld+json', false);
    $response->assertSee('"@type":"Library"', false);
    $response->assertSee('"@type":"WebSite"', false);
});

test('public subpages render canonical and indexable seo tags', function (string $routeName) {
    $response = $this->get(route($routeName));

    $response->assertSuccessful();
    $response->assertSee('name="robots" content="index, follow"', false);
    $response->assertSee('rel="canonical" href="'.route($routeName).'"', false);
    $response->assertSee('"@type":"BreadcrumbList"', false);
})->with([
    'about' => 'public.about',
    'activities' => 'aktivitas',
    'documents' => 'public.documents',
    'contact' => 'public.contact',
]);

test('filtered activities page sets noindex and clean canonical url', function () {
    $response = $this->get(route('aktivitas', ['search' => 'literasi']));

    $response->assertSuccessful();
    $response->assertSee('name="robots" content="noindex, follow"', false);
    $response->assertSee('rel="canonical" href="'.route('aktivitas').'"', false);
});

test('article detail page renders article open graph and json-ld schema', function () {
    $activity = ActivityLog::create([
        'nama_kegiatan' => 'Pelatihan Literasi Digital Warga',
        'tanggal' => '2026-06-15',
        'tipe' => 'pemberdayaan',
        'deskripsi' => 'Pelatihan pemanfaatan teknologi informasi bagi masyarakat desa.',
        'pihak_terlibat' => 'Karang Taruna',
        'artikel' => '<p>Kegiatan literasi digital berjalan lancar dan antusias.</p>',
    ]);

    $response = $this->get(route('readArtikel', ['id' => $activity->id]));

    $response->assertSuccessful();
    $response->assertSee('property="og:type" content="article"', false);
    $response->assertSee('property="article:published_time"', false);
    $response->assertSee('"@type":"Article"', false);
    $response->assertSee('Pelatihan Literasi Digital Warga', false);
});

test('login page defaults to noindex nofollow', function () {
    $response = $this->get('/login');

    $response->assertSuccessful();
    $response->assertSee('name="robots" content="noindex, nofollow"', false);
});

test('sitemap xml lists public routes and activity articles', function () {
    $activity = ActivityLog::create([
        'nama_kegiatan' => 'Bedah Buku Bulanan',
        'tanggal' => '2026-07-01',
        'tipe' => 'promosi',
        'deskripsi' => 'Diskusi buku bersama komunitas baca.',
    ]);

    $response = $this->get(route('sitemap'));

    $response->assertSuccessful();
    $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    $response->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false);
    $response->assertSee('<loc>'.route('home').'</loc>', false);
    $response->assertSee('<loc>'.route('public.about').'</loc>', false);
    $response->assertSee('<loc>'.route('aktivitas').'</loc>', false);
    $response->assertSee('<loc>'.route('public.documents').'</loc>', false);
    $response->assertSee('<loc>'.route('public.contact').'</loc>', false);
    $response->assertSee('<loc>'.route('readArtikel', ['id' => $activity->id]).'</loc>', false);
});

test('robots txt exposes sitemap and protects admin routes', function () {
    $response = $this->get(route('robots'));

    $response->assertSuccessful();
    $response->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
    $response->assertSee('User-agent: *', false);
    $response->assertSee('Allow: /kegiatan/*/read/artikel', false);
    $response->assertSee('Disallow: /dashboard', false);
    $response->assertSee('Sitemap: '.route('sitemap'), false);
});
