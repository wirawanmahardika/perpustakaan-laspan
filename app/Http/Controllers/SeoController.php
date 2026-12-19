<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Document;
use App\Models\ProfilPerpus;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $profileUpdatedAt = ProfilPerpus::query()->max('updated_at');
        $latestActivityUpdatedAt = ActivityLog::query()->max('updated_at');
        $latestDocumentUpdatedAt = Document::query()->max('updated_at');

        $urls = [
            [
                'loc' => route('home'),
                'lastmod' => $this->formatDate($latestActivityUpdatedAt ?? $profileUpdatedAt),
                'changefreq' => 'weekly',
                'priority' => '1.0',
            ],
            [
                'loc' => route('public.catalog'),
                'lastmod' => $this->formatDate(Book::query()->max('updated_at') ?? $profileUpdatedAt),
                'changefreq' => 'daily',
                'priority' => '0.9',
            ],
            [
                'loc' => route('public.about'),
                'lastmod' => $this->formatDate($profileUpdatedAt),
                'changefreq' => 'monthly',
                'priority' => '0.8',
            ],
            [
                'loc' => route('aktivitas'),
                'lastmod' => $this->formatDate($latestActivityUpdatedAt),
                'changefreq' => 'weekly',
                'priority' => '0.9',
            ],
            [
                'loc' => route('public.documents'),
                'lastmod' => $this->formatDate($latestDocumentUpdatedAt),
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ],
            [
                'loc' => route('public.contact'),
                'lastmod' => $this->formatDate($profileUpdatedAt),
                'changefreq' => 'monthly',
                'priority' => '0.7',
            ],
        ];

        $activities = ActivityLog::query()
            ->select(['id', 'tanggal', 'updated_at'])
            ->orderByDesc('tanggal')
            ->get();

        foreach ($activities as $activity) {
            $urls[] = [
                'loc' => route('readArtikel', ['id' => $activity->id]),
                'lastmod' => $activity->updated_at?->toAtomString() ?? $activity->tanggal?->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.7',
            ];
        }

        $xmlLines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($urls as $entry) {
            $xmlLines[] = '    <url>';
            $xmlLines[] = '        <loc>'.e($entry['loc']).'</loc>';

            if (! empty($entry['lastmod'])) {
                $xmlLines[] = '        <lastmod>'.e($entry['lastmod']).'</lastmod>';
            }

            $xmlLines[] = '        <changefreq>'.$entry['changefreq'].'</changefreq>';
            $xmlLines[] = '        <priority>'.$entry['priority'].'</priority>';
            $xmlLines[] = '    </url>';
        }

        $xmlLines[] = '</urlset>';

        return response(implode("\n", $xmlLines), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Allow: /kegiatan/*/read/artikel',
            'Disallow: /dashboard',
            'Disallow: /buku',
            'Disallow: /kategori',
            'Disallow: /anggota',
            'Disallow: /sirkulasi',
            'Disallow: /users',
            'Disallow: /profile',
            'Disallow: /kegiatan',
            'Disallow: /documents',
            'Disallow: /stats',
            'Disallow: /settings',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /two-factor-challenge',
            'Disallow: /email',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    private function formatDate(?string $timestamp): ?string
    {
        if (! $timestamp) {
            return null;
        }

        return now()->parse($timestamp)->toAtomString();
    }
}
