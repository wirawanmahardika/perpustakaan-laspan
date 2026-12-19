<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class SafeUploadedFile implements ValidationRule
{
    /**
     * Dangerous extensions that must never appear as intermediate extensions (e.g. shell.php.jpg).
     *
     * @var list<string>
     */
    private const array BLOCKED_SEGMENTS = [
        'php',
        'phtml',
        'phar',
        'php3',
        'php4',
        'php5',
        'php7',
        'php8',
        'html',
        'htm',
        'svg',
        'js',
        'mjs',
        'exe',
        'sh',
        'bat',
        'cmd',
        'cgi',
        'pl',
        'py',
        'jsp',
        'asp',
        'aspx',
    ];

    /**
     * @param  array<string, list<string>>  $allowedMimeExtensions
     */
    public function __construct(
        private readonly array $allowedMimeExtensions,
        private readonly int $maxWidth = 8000,
        private readonly int $maxHeight = 8000,
    ) {}

    public static function image(int $maxWidth = 4096, int $maxHeight = 4096): self
    {
        return new self(
            allowedMimeExtensions: [
                'image/jpeg' => ['jpg', 'jpeg'],
                'image/png' => ['png'],
                'image/webp' => ['webp'],
            ],
            maxWidth: $maxWidth,
            maxHeight: $maxHeight,
        );
    }

    public static function document(int $maxWidth = 8000, int $maxHeight = 8000): self
    {
        return new self(
            allowedMimeExtensions: [
                'application/pdf' => ['pdf'],
                'image/jpeg' => ['jpg', 'jpeg'],
                'image/png' => ['png'],
            ],
            maxWidth: $maxWidth,
            maxHeight: $maxHeight,
        );
    }

    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('Berkas yang diunggah tidak valid.');

            return;
        }

        $originalName = $value->getClientOriginalName();

        if (str_contains($originalName, "\0") || $this->hasBlockedDoubleExtension($originalName)) {
            $fail('Nama berkas mengandung ekstensi yang tidak diizinkan.');

            return;
        }

        $mimeType = $value->getMimeType();
        $clientExtension = strtolower($value->getClientOriginalExtension());

        if ($mimeType === null || ! array_key_exists($mimeType, $this->allowedMimeExtensions)) {
            $fail('Tipe konten berkas tidak diizinkan.');

            return;
        }

        if (! in_array($clientExtension, $this->allowedMimeExtensions[$mimeType], true)) {
            $fail('Ekstensi berkas tidak sesuai dengan tipe konten aslinya.');

            return;
        }

        $realPath = $value->getRealPath();

        if ($realPath === false || ! is_readable($realPath)) {
            $fail('Berkas tidak dapat dibaca untuk pemeriksaan keamanan.');

            return;
        }

        if (! $this->matchesMagicBytes($realPath, $mimeType)) {
            $fail('Header berkas tidak valid atau telah dimanipulasi.');

            return;
        }

        if (str_starts_with($mimeType, 'image/') && ! $this->hasValidImageDimensions($realPath, $mimeType)) {
            $fail("Dimensi gambar tidak valid atau melebihi batas maksimum ({$this->maxWidth}x{$this->maxHeight} piksel).");

            return;
        }

        if ($mimeType === 'application/pdf' && $this->containsUnsafePdfActions($realPath)) {
            $fail('Berkas PDF mengandung skrip atau aksi aktif yang tidak diizinkan.');
        }
    }

    private function hasBlockedDoubleExtension(string $filename): bool
    {
        $baseName = basename($filename);
        $parts = explode('.', strtolower($baseName));

        if (count($parts) <= 2) {
            return false;
        }

        // Check intermediate segments (exclude name stem and final extension)
        $intermediateSegments = array_slice($parts, 1, -1);

        foreach ($intermediateSegments as $segment) {
            if (in_array($segment, self::BLOCKED_SEGMENTS, true)) {
                return true;
            }
        }

        return false;
    }

    private function matchesMagicBytes(string $path, string $mimeType): bool
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return false;
        }

        $header = fread($handle, 16);
        fclose($handle);

        if ($header === false) {
            return false;
        }

        return match ($mimeType) {
            'application/pdf' => str_starts_with($header, '%PDF-'),
            'image/jpeg' => str_starts_with($header, "\xFF\xD8\xFF"),
            'image/png' => str_starts_with($header, "\x89PNG\r\n\x1A\n"),
            'image/webp' => strlen($header) >= 12
                && str_starts_with($header, 'RIFF')
                && substr($header, 8, 4) === 'WEBP',
            default => false,
        };
    }

    private function hasValidImageDimensions(string $path, string $mimeType): bool
    {
        $imageInfo = @getimagesize($path);

        if ($imageInfo === false) {
            return false;
        }

        [$width, $height, $type] = $imageInfo;

        $expectedType = match ($mimeType) {
            'image/jpeg' => IMAGETYPE_JPEG,
            'image/png' => IMAGETYPE_PNG,
            'image/webp' => IMAGETYPE_WEBP,
            default => null,
        };

        if ($type !== $expectedType) {
            return false;
        }

        return $width >= 1
            && $height >= 1
            && $width <= $this->maxWidth
            && $height <= $this->maxHeight;
    }

    private function containsUnsafePdfActions(string $path): bool
    {
        $content = file_get_contents($path);

        if ($content === false) {
            return true;
        }

        return preg_match('/\/(JavaScript|JS|Launch|RichMedia)\b/i', $content) === 1;
    }
}
