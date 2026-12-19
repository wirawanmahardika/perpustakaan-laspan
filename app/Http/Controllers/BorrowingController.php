<?php

namespace App\Http\Controllers;

use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Member;
use App\Models\ProfilPerpus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class BorrowingController extends Controller
{
    public function index(Request $request)
    {
        $profile = ProfilPerpus::getSingleton();

        // Tandai otomatis pinjaman aktif yang melewati jatuh tempo sebagai 'terlambat'
        Borrowing::query()
            ->where('status', 'dipinjam')
            ->whereDate('tanggal_jatuh_tempo', '<', now()->toDateString())
            ->update(['status' => 'terlambat']);

        $query = Borrowing::query()
            ->with(['member:id,kode_anggota,nama,status', 'bookCopy.book:id,judul,penulis,kode_ddc', 'officer:id,name']);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('kode_transaksi', 'like', "%{$search}%")
                    ->orWhereHas('member', fn ($mq) => $mq->where('nama', 'like', "%{$search}%")->orWhere('kode_anggota', 'like', "%{$search}%"))
                    ->orWhereHas('bookCopy', fn ($cq) => $cq->where('kode_eksemplar', 'like', "%{$search}%")
                        ->orWhereHas('book', fn ($bq) => $bq->where('judul', 'like', "%{$search}%")));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->status);
        }

        $feePerDay = (int) ($profile->denda_per_hari ?? 1000);

        $borrowings = $query
            ->orderByRaw("CASE status WHEN 'terlambat' THEN 0 WHEN 'dipinjam' THEN 1 WHEN 'hilang' THEN 2 ELSE 3 END")
            ->latest('tanggal_pinjam')
            ->paginate(15)
            ->withQueryString()
            ->through(function (Borrowing $borrowing) use ($feePerDay) {
                $borrowing->setAttribute(
                    'estimasi_denda',
                    in_array($borrowing->status, ['dipinjam', 'terlambat'], true)
                        ? $borrowing->calculateLateFee($feePerDay)
                        : $borrowing->denda
                );

                return $borrowing;
            });

        return Inertia::render('sirkulasi/index', [
            'borrowings' => $borrowings,
            'filters' => $request->only(['search', 'status']),
            'members' => Member::query()
                ->where('status', 'aktif')
                ->orderBy('nama')
                ->get(['id', 'kode_anggota', 'nama']),
            'available_copies' => BookCopy::query()
                ->where('status', 'tersedia')
                ->with('book:id,judul,penulis')
                ->orderBy('kode_eksemplar')
                ->get(['id', 'book_id', 'kode_eksemplar', 'kondisi']),
            'rules' => [
                'maks_buku_pinjam' => (int) ($profile->maks_buku_pinjam ?? 3),
                'lama_pinjam_hari' => (int) ($profile->lama_pinjam_hari ?? 7),
                'maks_perpanjangan' => (int) ($profile->maks_perpanjangan ?? 1),
                'denda_per_hari' => $feePerDay,
            ],
            'summary' => [
                'sedang_dipinjam' => Borrowing::where('status', 'dipinjam')->count(),
                'terlambat' => Borrowing::where('status', 'terlambat')->count(),
                'kembali_hari_ini' => Borrowing::where('status', 'kembali')->whereDate('tanggal_kembali', now()->toDateString())->count(),
                'denda_belum_lunas' => (int) Borrowing::where('status_denda', 'belum_lunas')->sum('denda'),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'member_id' => 'required|exists:members,id',
            'book_copy_id' => 'required|exists:book_copies,id',
            'tanggal_pinjam' => 'nullable|date',
            'catatan' => 'nullable|string|max:500',
        ]);

        $profile = ProfilPerpus::getSingleton();
        $maxBooks = (int) ($profile->maks_buku_pinjam ?? 3);
        $loanDays = (int) ($profile->lama_pinjam_hari ?? 7);

        DB::transaction(function () use ($validated, $request, $maxBooks, $loanDays) {
            $member = Member::query()->lockForUpdate()->findOrFail($validated['member_id']);

            if ($member->status !== 'aktif') {
                throw ValidationException::withMessages([
                    'member_id' => 'Anggota berstatus '.$member->status.' dan tidak dapat meminjam buku.',
                ]);
            }

            if ($member->berlaku_hingga && $member->berlaku_hingga->isBefore(now()->startOfDay())) {
                throw ValidationException::withMessages([
                    'member_id' => 'Masa berlaku kartu anggota telah habis.',
                ]);
            }

            $activeCount = $member->activeBorrowings()->count();

            if ($activeCount >= $maxBooks) {
                throw ValidationException::withMessages([
                    'member_id' => "Anggota telah mencapai batas maksimal peminjaman ({$maxBooks} buku).",
                ]);
            }

            $copy = BookCopy::query()->lockForUpdate()->findOrFail($validated['book_copy_id']);

            if ($copy->status !== 'tersedia') {
                throw ValidationException::withMessages([
                    'book_copy_id' => 'Eksemplar buku sedang tidak tersedia untuk dipinjam.',
                ]);
            }

            $tanggalPinjam = $validated['tanggal_pinjam']
                ? now()->parse($validated['tanggal_pinjam'])->startOfDay()
                : now()->startOfDay();

            Borrowing::create([
                'kode_transaksi' => Borrowing::generateKodeTransaksi(),
                'member_id' => $member->id,
                'book_copy_id' => $copy->id,
                'user_id' => $request->user()?->id,
                'tanggal_pinjam' => $tanggalPinjam->toDateString(),
                'tanggal_jatuh_tempo' => $tanggalPinjam->copy()->addDays($loanDays)->toDateString(),
                'jumlah_perpanjangan' => 0,
                'status' => 'dipinjam',
                'denda' => 0,
                'status_denda' => 'tidak_ada',
                'catatan' => $validated['catatan'] ?? null,
            ]);

            $copy->update(['status' => 'dipinjam']);
        });

        return back()->with('message', 'Transaksi peminjaman berhasil dicatat.');
    }

    public function returnBook(Request $request, Borrowing $borrowing)
    {
        if (! in_array($borrowing->status, ['dipinjam', 'terlambat'], true)) {
            throw ValidationException::withMessages([
                'borrowing' => 'Transaksi ini sudah diselesaikan sebelumnya.',
            ]);
        }

        $validated = $request->validate([
            'tanggal_kembali' => 'nullable|date',
            'bayar_denda' => 'nullable|boolean',
            'kondisi_buku' => 'nullable|in:baik,rusak_ringan,rusak_berat,hilang',
            'catatan' => 'nullable|string|max:500',
        ]);

        $profile = ProfilPerpus::getSingleton();
        $feePerDay = (int) ($profile->denda_per_hari ?? 1000);

        $returnDate = $validated['tanggal_kembali']
            ? now()->parse($validated['tanggal_kembali'])->startOfDay()
            : now()->startOfDay();

        $lateFee = $borrowing->calculateLateFee($feePerDay, $returnDate);
        $kondisi = $validated['kondisi_buku'] ?? 'baik';
        $isLost = $kondisi === 'hilang';

        $fineStatus = 'tidak_ada';

        if ($lateFee > 0) {
            $fineStatus = ! empty($validated['bayar_denda']) ? 'lunas' : 'belum_lunas';
        }

        DB::transaction(function () use ($borrowing, $returnDate, $lateFee, $fineStatus, $kondisi, $isLost, $validated) {
            $borrowing->update([
                'tanggal_kembali' => $returnDate->toDateString(),
                'status' => $isLost ? 'hilang' : 'kembali',
                'denda' => $lateFee,
                'status_denda' => $fineStatus,
                'catatan' => $validated['catatan'] ?? $borrowing->catatan,
            ]);

            $copy = $borrowing->bookCopy;

            if ($copy) {
                $copy->update([
                    'kondisi' => $kondisi,
                    'status' => $isLost ? 'hilang' : ($kondisi === 'rusak_berat' ? 'perbaikan' : 'tersedia'),
                ]);
            }
        });

        $msg = $lateFee > 0
            ? 'Buku dikembalikan. Denda keterlambatan: Rp'.number_format($lateFee, 0, ',', '.').'.'
            : 'Buku berhasil dikembalikan tepat waktu.';

        return back()->with('message', $msg);
    }

    public function extend(Borrowing $borrowing)
    {
        if ($borrowing->status === 'terlambat' || $borrowing->tanggal_jatuh_tempo->isBefore(now()->startOfDay())) {
            throw ValidationException::withMessages([
                'borrowing' => 'Pinjaman yang sudah terlambat tidak dapat diperpanjang.',
            ]);
        }

        if ($borrowing->status !== 'dipinjam') {
            throw ValidationException::withMessages([
                'borrowing' => 'Hanya pinjaman aktif yang dapat diperpanjang.',
            ]);
        }

        $profile = ProfilPerpus::getSingleton();
        $maxExtensions = (int) ($profile->maks_perpanjangan ?? 1);
        $loanDays = (int) ($profile->lama_pinjam_hari ?? 7);

        if ($borrowing->jumlah_perpanjangan >= $maxExtensions) {
            throw ValidationException::withMessages([
                'borrowing' => "Batas maksimal perpanjangan ({$maxExtensions} kali) telah tercapai.",
            ]);
        }

        $borrowing->update([
            'tanggal_jatuh_tempo' => $borrowing->tanggal_jatuh_tempo->copy()->addDays($loanDays)->toDateString(),
            'jumlah_perpanjangan' => $borrowing->jumlah_perpanjangan + 1,
        ]);

        return back()->with('message', "Masa pinjam diperpanjang {$loanDays} hari.");
    }

    public function payFine(Borrowing $borrowing)
    {
        if ($borrowing->status_denda !== 'belum_lunas') {
            throw ValidationException::withMessages([
                'borrowing' => 'Tidak ada denda belum lunas pada transaksi ini.',
            ]);
        }

        $borrowing->update([
            'status_denda' => 'lunas',
        ]);

        return back()->with('message', 'Denda keterlambatan berhasil ditandai lunas.');
    }
}
