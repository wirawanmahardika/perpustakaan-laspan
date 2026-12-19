<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $query = Book::query()
            ->with(['category', 'copies'])
            ->withCount([
                'copies as total_eksemplar',
                'copies as tersedia_eksemplar' => fn ($q) => $q->where('status', 'tersedia'),
            ]);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                    ->orWhere('penulis', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%")
                    ->orWhere('kode_ddc', 'like', "%{$search}%")
                    ->orWhereHas('copies', fn ($cq) => $cq->where('kode_eksemplar', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->category_id);
        }

        if ($request->filled('jenis_koleksi')) {
            $query->where('jenis_koleksi', (string) $request->jenis_koleksi);
        }

        return Inertia::render('buku/index', [
            'books' => $query->latest()->paginate(12)->withQueryString(),
            'categories' => Category::orderBy('kode_ddc')->orderBy('nama')->get(),
            'filters' => $request->only(['search', 'category_id', 'jenis_koleksi']),
            'summary' => [
                'total_judul' => Book::count(),
                'total_eksemplar' => BookCopy::count(),
                'eksemplar_tersedia' => BookCopy::where('status', 'tersedia')->count(),
                'eksemplar_dipinjam' => BookCopy::where('status', 'dipinjam')->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'judul' => 'required|string|max:255',
            'penulis' => 'required|string|max:255',
            'penerbit' => 'nullable|string|max:255',
            'tahun_terbit' => 'nullable|integer|min:1000|max:2100',
            'isbn' => 'nullable|string|max:32',
            'kode_ddc' => 'nullable|string|max:20',
            'jenis_koleksi' => 'required|in:fiksi,nonfiksi,referensi,digital',
            'lokasi_rak' => 'nullable|string|max:100',
            'deskripsi' => 'nullable|string',
            'jumlah_eksemplar_awal' => 'nullable|integer|min:0|max:100',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'file_digital' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        $coverPath = null;
        $fileDigitalPath = null;

        if ($request->hasFile('cover')) {
            $coverPath = $request->file('cover')->storePublicly('books/covers');
        }

        if ($request->hasFile('file_digital')) {
            $fileDigitalPath = $request->file('file_digital')->storePublicly('books/digital');
        }

        $initialCopies = (int) ($validated['jumlah_eksemplar_awal'] ?? 1);

        DB::transaction(function () use ($validated, $coverPath, $fileDigitalPath, $initialCopies) {
            $book = Book::create([
                'category_id' => $validated['category_id'] ?? null,
                'judul' => $validated['judul'],
                'penulis' => $validated['penulis'],
                'penerbit' => $validated['penerbit'] ?? null,
                'tahun_terbit' => $validated['tahun_terbit'] ?? null,
                'isbn' => $validated['isbn'] ?? null,
                'kode_ddc' => $validated['kode_ddc'] ?? null,
                'jenis_koleksi' => $validated['jenis_koleksi'],
                'lokasi_rak' => $validated['lokasi_rak'] ?? null,
                'deskripsi' => $validated['deskripsi'] ?? null,
                'cover_path' => $coverPath,
                'file_digital_path' => $fileDigitalPath,
            ]);

            $prefix = $book->kode_ddc
                ? 'BK-'.preg_replace('/[^A-Za-z0-9]/', '', $book->kode_ddc).'-'.$book->id
                : 'BK-'.$book->id;

            for ($i = 1; $i <= $initialCopies; $i++) {
                BookCopy::create([
                    'book_id' => $book->id,
                    'kode_eksemplar' => strtoupper($prefix.'-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT)),
                    'kondisi' => 'baik',
                    'status' => 'tersedia',
                ]);
            }
        });

        return back()->with('message', 'Buku berhasil ditambahkan ke katalog.');
    }

    public function update(Request $request, Book $book)
    {
        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'judul' => 'required|string|max:255',
            'penulis' => 'required|string|max:255',
            'penerbit' => 'nullable|string|max:255',
            'tahun_terbit' => 'nullable|integer|min:1000|max:2100',
            'isbn' => 'nullable|string|max:32',
            'kode_ddc' => 'nullable|string|max:20',
            'jenis_koleksi' => 'required|in:fiksi,nonfiksi,referensi,digital',
            'lokasi_rak' => 'nullable|string|max:100',
            'deskripsi' => 'nullable|string',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'file_digital' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        $dataToUpdate = [
            'category_id' => $validated['category_id'] ?? null,
            'judul' => $validated['judul'],
            'penulis' => $validated['penulis'],
            'penerbit' => $validated['penerbit'] ?? null,
            'tahun_terbit' => $validated['tahun_terbit'] ?? null,
            'isbn' => $validated['isbn'] ?? null,
            'kode_ddc' => $validated['kode_ddc'] ?? null,
            'jenis_koleksi' => $validated['jenis_koleksi'],
            'lokasi_rak' => $validated['lokasi_rak'] ?? null,
            'deskripsi' => $validated['deskripsi'] ?? null,
        ];

        if ($request->hasFile('cover')) {
            if ($book->cover_path) {
                Storage::delete($book->cover_path);
            }

            $dataToUpdate['cover_path'] = $request->file('cover')->storePublicly('books/covers');
        }

        if ($request->hasFile('file_digital')) {
            if ($book->file_digital_path) {
                Storage::delete($book->file_digital_path);
            }

            $dataToUpdate['file_digital_path'] = $request->file('file_digital')->storePublicly('books/digital');
        }

        $book->update($dataToUpdate);

        return back()->with('message', 'Data buku berhasil diperbarui.');
    }

    public function destroy(Book $book)
    {
        $hasActiveBorrowing = $book->copies()
            ->whereHas('borrowings', fn ($q) => $q->whereIn('status', ['dipinjam', 'terlambat']))
            ->exists();

        if ($hasActiveBorrowing) {
            throw ValidationException::withMessages([
                'book' => 'Buku tidak dapat dihapus karena masih ada eksemplar yang sedang dipinjam.',
            ]);
        }

        if ($book->cover_path) {
            Storage::delete($book->cover_path);
        }

        if ($book->file_digital_path) {
            Storage::delete($book->file_digital_path);
        }

        $book->delete();

        return back()->with('message', 'Buku berhasil dihapus dari katalog.');
    }

    public function storeCopy(Request $request, Book $book)
    {
        $validated = $request->validate([
            'kode_eksemplar' => 'nullable|string|max:64|unique:book_copies,kode_eksemplar',
            'kondisi' => 'required|in:baik,rusak_ringan,rusak_berat,hilang',
            'status' => 'required|in:tersedia,perbaikan,hilang',
        ]);

        $code = trim((string) ($validated['kode_eksemplar'] ?? ''));

        if ($code === '') {
            $next = $book->copies()->count() + 1;
            $base = $book->kode_ddc
                ? 'BK-'.preg_replace('/[^A-Za-z0-9]/', '', $book->kode_ddc).'-'.$book->id
                : 'BK-'.$book->id;

            do {
                $candidate = strtoupper($base.'-'.str_pad((string) $next, 3, '0', STR_PAD_LEFT));
                $next++;
            } while (BookCopy::where('kode_eksemplar', $candidate)->exists());

            $code = $candidate;
        }

        BookCopy::create([
            'book_id' => $book->id,
            'kode_eksemplar' => Str::upper($code),
            'kondisi' => $validated['kondisi'],
            'status' => $validated['status'],
        ]);

        return back()->with('message', 'Eksemplar baru berhasil ditambahkan.');
    }

    public function updateCopy(Request $request, BookCopy $copy)
    {
        $validated = $request->validate([
            'kondisi' => 'required|in:baik,rusak_ringan,rusak_berat,hilang',
            'status' => 'required|in:tersedia,dipinjam,perbaikan,hilang',
        ]);

        $copy->update($validated);

        return back()->with('message', 'Status eksemplar berhasil diperbarui.');
    }

    public function destroyCopy(BookCopy $copy)
    {
        if ($copy->status === 'dipinjam' || $copy->borrowings()->whereIn('status', ['dipinjam', 'terlambat'])->exists()) {
            throw ValidationException::withMessages([
                'copy' => 'Eksemplar sedang dipinjam dan tidak dapat dihapus.',
            ]);
        }

        $copy->delete();

        return back()->with('message', 'Eksemplar berhasil dihapus.');
    }
}
