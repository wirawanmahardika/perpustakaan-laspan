<!DOCTYPE html>
<html lang="id" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        @php
            $seoData = $seo ?? null;
            $metaTitle = $seoData['title'] ?? config('app.name', 'Perpustakaan');
            $metaDescription = $seoData['description'] ?? 'Portal resmi layanan informasi, koleksi, kegiatan literasi, dan dokumen publik perpustakaan.';
            $metaCanonical = $seoData['canonical'] ?? url()->current();
            $metaRobots = $seoData['robots'] ?? 'noindex, nofollow';
            $metaType = $seoData['type'] ?? 'website';
            $metaImage = $seoData['image'] ?? url('/og-perpustakaan.png');
            $metaImageAlt = $seoData['image_alt'] ?? config('app.name', 'Perpustakaan');
            $metaSiteName = $seoData['site_name'] ?? config('app.name', 'Perpustakaan');
            $metaLocale = $seoData['locale'] ?? 'id_ID';
            $jsonLdBlocks = $seoData['json_ld'] ?? [];
        @endphp

        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#2563eb">

        <meta inertia="description" name="description" content="{{ $metaDescription }}">
        <meta inertia="robots" name="robots" content="{{ $metaRobots }}">
        <link inertia="canonical" rel="canonical" href="{{ $metaCanonical }}">

        <meta inertia="og:type" property="og:type" content="{{ $metaType }}">
        <meta inertia="og:locale" property="og:locale" content="{{ $metaLocale }}">
        <meta inertia="og:site_name" property="og:site_name" content="{{ $metaSiteName }}">
        <meta inertia="og:title" property="og:title" content="{{ $metaTitle }}">
        <meta inertia="og:description" property="og:description" content="{{ $metaDescription }}">
        <meta inertia="og:url" property="og:url" content="{{ $metaCanonical }}">
        <meta inertia="og:image" property="og:image" content="{{ $metaImage }}">
        <meta inertia="og:image:width" property="og:image:width" content="1200">
        <meta inertia="og:image:height" property="og:image:height" content="630">
        <meta inertia="og:image:alt" property="og:image:alt" content="{{ $metaImageAlt }}">
        @if (! empty($seoData['published_time']))
            <meta inertia="article:published_time" property="article:published_time" content="{{ $seoData['published_time'] }}">
        @endif
        @if (! empty($seoData['modified_time']))
            <meta inertia="article:modified_time" property="article:modified_time" content="{{ $seoData['modified_time'] }}">
        @endif

        <meta inertia="twitter:card" name="twitter:card" content="summary_large_image">
        <meta inertia="twitter:title" name="twitter:title" content="{{ $metaTitle }}">
        <meta inertia="twitter:description" name="twitter:description" content="{{ $metaDescription }}">
        <meta inertia="twitter:image" name="twitter:image" content="{{ $metaImage }}">
        <meta inertia="twitter:image:alt" name="twitter:image:alt" content="{{ $metaImageAlt }}">

        @foreach ($jsonLdBlocks as $schema)
            <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        @endforeach

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: oklch(0.145 0 0);
            }
        </style>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/logo-perpustakaan.png" type="image/png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="/site.webmanifest">

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title inertia>{{ $metaTitle }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
