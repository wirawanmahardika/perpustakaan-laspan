<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class SafeFileStorage
{
    /**
     * Canonical extension map derived strictly from server-detected MIME type.
     *
     * @var array<string, string>
     */
    private const array MIME_EXTENSION_MAP = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function storePublicly(UploadedFile $file, string $directory): string
    {
        $cleanDirectory = trim($directory, '/');

        if ($cleanDirectory === '' || str_contains($cleanDirectory, '..')) {
            throw new InvalidArgumentException('Direktori penyimpanan berkas tidak valid.');
        }

        $mimeType = $file->getMimeType();

        if ($mimeType === null || ! array_key_exists($mimeType, self::MIME_EXTENSION_MAP)) {
            throw new InvalidArgumentException('Tipe berkas tidak didukung untuk penyimpanan.');
        }

        $filename = Str::uuid()->toString().'.'.self::MIME_EXTENSION_MAP[$mimeType];
        $path = $file->storePubliclyAs($cleanDirectory, $filename);

        if ($path === false) {
            throw new RuntimeException('Gagal menyimpan berkas ke penyimpanan.');
        }

        return $path;
    }
}
