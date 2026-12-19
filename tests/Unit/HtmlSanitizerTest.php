<?php

use App\Support\HtmlSanitizer;

test('html sanitizer strips scripts, iframes, and inline event handlers', function () {
    $dirty = '<p onclick="alert(1)">Halo <strong>Dunia</strong></p><script>alert(2)</script><iframe src="https://evil.test"></iframe><img src="x" onerror="alert(3)">';

    $clean = HtmlSanitizer::clean($dirty);

    expect($clean)
        ->toContain('<p>Halo <strong>Dunia</strong></p>')
        ->not->toContain('<script')
        ->not->toContain('alert(2)')
        ->not->toContain('<iframe')
        ->not->toContain('onclick')
        ->not->toContain('onerror');
});

test('html sanitizer blocks unsafe link and image urls', function () {
    $dirty = '<a href="javascript:alert(1)">Klik</a>'
        .'<a href="https://example.com" target="_blank">Aman</a>'
        .'<img src="data:image/svg+xml;base64,PHN2Zz48L3N2Zz4=" alt="svg">'
        .'<img src="data:image/png;base64,iVBORw0KGgo=" alt="png">';

    $clean = HtmlSanitizer::clean($dirty);

    expect($clean)
        ->not->toContain('javascript:')
        ->toContain('href="https://example.com"')
        ->toContain('rel="noopener noreferrer"')
        ->not->toContain('data:image/svg+xml')
        ->toContain('data:image/png;base64,iVBORw0KGgo=');
});

test('html sanitizer handles null and empty strings', function () {
    expect(HtmlSanitizer::clean(null))->toBeNull();
    expect(HtmlSanitizer::clean('   '))->toBe('');
});
