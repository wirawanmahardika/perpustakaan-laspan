<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Borrowing extends Model
{
    protected $fillable = [
        'kode_transaksi',
        'member_id',
        'book_copy_id',
        'user_id',
        'tanggal_pinjam',
        'tanggal_jatuh_tempo',
        'tanggal_kembali',
        'jumlah_perpanjangan',
        'status',
        'denda',
        'status_denda',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'tanggal_jatuh_tempo' => 'date',
            'tanggal_kembali' => 'date',
            'jumlah_perpanjangan' => 'integer',
            'denda' => 'integer',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class);
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function generateKodeTransaksi(): string
    {
        $date = date('Ymd');
        $prefix = "PJM-{$date}-";
        $latest = self::query()
            ->where('kode_transaksi', 'like', "{$prefix}%")
            ->orderByDesc('kode_transaksi')
            ->value('kode_transaksi');

        $nextNumber = 1;

        if ($latest) {
            $parts = explode('-', $latest);
            $nextNumber = ((int) end($parts)) + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    public function calculateLateFee(int $feePerDay, ?\DateTimeInterface $asOf = null): int
    {
        $compareDate = $asOf
            ? now()->parse($asOf)->startOfDay()
            : ($this->tanggal_kembali ? $this->tanggal_kembali->copy()->startOfDay() : now()->startOfDay());

        $dueDate = $this->tanggal_jatuh_tempo->copy()->startOfDay();

        if ($compareDate->lessThanOrEqualTo($dueDate)) {
            return 0;
        }

        $lateDays = $dueDate->diffInDays($compareDate);

        return (int) $lateDays * max(0, $feePerDay);
    }
}
