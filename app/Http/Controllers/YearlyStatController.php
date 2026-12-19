<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Member;
use App\Models\YearlyStat;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class YearlyStatController extends Controller
{
    public function index()
    {
        return Inertia::render('stats/index', [
            'stats' => YearlyStat::all(),
        ]);
    }

    public function updateOrCreate(Request $request)
    {
        $validated = $request->validate([
            'tahun' => 'required|integer|min:1901|max:2155',
            'jumlah_koleksi' => 'required|integer|min:0',
            'penambahan_koleksi' => 'required|integer|min:0',
            'jumlah_anggota' => 'required|integer|min:0',
            'jumlah_pengunjung' => 'required|integer|min:0',
            'jumlah_peminjaman' => 'required|integer|min:0',
            'buku_dibaca' => 'required|integer|min:0',
            'koleksi_fiksi' => 'required|integer|min:0',
            'koleksi_nonfiksi' => 'required|integer|min:0',
            'koleksi_digital' => 'required|integer|min:0',
            'analisis_minat_baca' => 'nullable|string',
        ]);

        $numericFields = [
            'tahun',
            'jumlah_koleksi',
            'penambahan_koleksi',
            'jumlah_anggota',
            'jumlah_pengunjung',
            'jumlah_peminjaman',
            'buku_dibaca',
            'koleksi_fiksi',
            'koleksi_nonfiksi',
            'koleksi_digital',
        ];

        $dataToSave = $validated;

        foreach ($numericFields as $field) {
            $dataToSave[$field] = (int) $dataToSave[$field];
        }

        if (($dataToSave['koleksi_fiksi'] + $dataToSave['koleksi_nonfiksi']) > $dataToSave['jumlah_koleksi']) {
            throw ValidationException::withMessages([
                'jumlah_koleksi' => 'Jumlah koleksi tidak boleh lebih kecil dari total koleksi fiksi dan nonfiksi.',
            ]);
        }

        YearlyStat::updateOrCreate(
            ['tahun' => $dataToSave['tahun']],
            $dataToSave
        );

        return back()->with('message', 'Statistik tahun '.$dataToSave['tahun'].' berhasil diperbarui');
    }

    public function syncFromOperational(Request $request)
    {
        $validated = $request->validate([
            'tahun' => 'nullable|integer|min:1901|max:2155',
        ]);

        $tahun = (int) ($validated['tahun'] ?? date('Y'));

        $totalCopies = BookCopy::count();
        $fiksiCopies = BookCopy::whereHas('book', fn ($q) => $q->where('jenis_koleksi', 'fiksi'))->count();
        $nonfiksiCopies = BookCopy::whereHas('book', fn ($q) => $q->whereIn('jenis_koleksi', ['nonfiksi', 'referensi']))->count();
        $digitalTitles = Book::where('jenis_koleksi', 'digital')->count();
        $newCopiesThisYear = BookCopy::whereYear('created_at', $tahun)->count();
        $totalActiveMembers = Member::where('status', 'aktif')->count();
        $totalBorrowingsThisYear = Borrowing::whereYear('tanggal_pinjam', $tahun)->count();
        $returnedThisYear = Borrowing::whereYear('tanggal_kembali', $tahun)->where('status', 'kembali')->count();

        $existing = YearlyStat::query()->where('tahun', $tahun)->first();

        YearlyStat::updateOrCreate(
            ['tahun' => $tahun],
            [
                'jumlah_koleksi' => max($totalCopies, $fiksiCopies + $nonfiksiCopies),
                'penambahan_koleksi' => $newCopiesThisYear,
                'jumlah_anggota' => $totalActiveMembers,
                'jumlah_pengunjung' => $existing?->jumlah_pengunjung ?? 0,
                'jumlah_peminjaman' => $totalBorrowingsThisYear,
                'buku_dibaca' => max($returnedThisYear, $totalBorrowingsThisYear),
                'koleksi_fiksi' => $fiksiCopies,
                'koleksi_nonfiksi' => $nonfiksiCopies,
                'koleksi_digital' => $digitalTitles,
                'analisis_minat_baca' => $existing?->analisis_minat_baca,
            ]
        );

        return back()->with('message', "Statistik tahun {$tahun} berhasil disinkronkan dari data katalog, anggota, dan sirkulasi.");
    }
}
