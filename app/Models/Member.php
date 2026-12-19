<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Member extends Model
{
    protected $fillable = [
        'kode_anggota',
        'nama',
        'nik',
        'jenis_kelamin',
        'alamat',
        'no_telepon',
        'pekerjaan_atau_sekolah',
        'tanggal_daftar',
        'berlaku_hingga',
        'status',
        'foto_path',
    ];

    protected $appends = ['foto_url'];

    protected function casts(): array
    {
        return [
            'tanggal_daftar' => 'date',
            'berlaku_hingga' => 'date',
        ];
    }

    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class);
    }

    public function activeBorrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class)->whereIn('status', ['dipinjam', 'terlambat']);
    }

    public function getFotoUrlAttribute(): ?string
    {
        if (! $this->foto_path) {
            return null;
        }

        return Storage::url($this->foto_path);
    }

    public static function generateKodeAnggota(): string
    {
        $year = date('Y');
        $prefix = "AGT-{$year}-";
        $latest = self::query()
            ->where('kode_anggota', 'like', "{$prefix}%")
            ->orderByDesc('kode_anggota')
            ->value('kode_anggota');

        $nextNumber = 1;

        if ($latest) {
            $parts = explode('-', $latest);
            $nextNumber = ((int) end($parts)) + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
