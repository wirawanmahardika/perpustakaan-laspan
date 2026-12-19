<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Book extends Model
{
    protected $fillable = [
        'category_id',
        'judul',
        'penulis',
        'penerbit',
        'tahun_terbit',
        'isbn',
        'kode_ddc',
        'jenis_koleksi',
        'lokasi_rak',
        'cover_path',
        'file_digital_path',
        'deskripsi',
    ];

    protected $appends = ['cover_url', 'file_digital_url'];

    protected function casts(): array
    {
        return [
            'tahun_terbit' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    public function availableCopies(): HasMany
    {
        return $this->hasMany(BookCopy::class)->where('status', 'tersedia');
    }

    public function getCoverUrlAttribute(): ?string
    {
        if (! $this->cover_path) {
            return null;
        }

        return Storage::url($this->cover_path);
    }

    public function getFileDigitalUrlAttribute(): ?string
    {
        if (! $this->file_digital_path) {
            return null;
        }

        return Storage::url($this->file_digital_path);
    }
}
