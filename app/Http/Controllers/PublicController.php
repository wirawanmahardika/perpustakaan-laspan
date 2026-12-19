<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Document;
use App\Models\Member;
use App\Models\ProfilPerpus;
use App\Models\User;
use App\Models\YearlyStat;
use App\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PublicController extends Controller
{
    public function index()
    {
        $profile = ProfilPerpus::getSingleton();
        $seo = Seo::forHome($profile);

        return Inertia::render('welcome', [
            'profile' => $profile,
            'latest_books' => Book::query()
                ->with('category:id,nama,kode_ddc')
                ->withCount([
                    'copies as total_eksemplar',
                    'copies as tersedia_eksemplar' => fn ($q) => $q->where('status', 'tersedia'),
                ])
                ->latest()
                ->take(6)
                ->get(),
            'library_summary' => [
                'total_judul' => Book::count(),
                'total_eksemplar' => BookCopy::count(),
                'eksemplar_tersedia' => BookCopy::where('status', 'tersedia')->count(),
                'total_anggota_aktif' => Member::where('status', 'aktif')->count(),
            ],
            'activities' => ActivityLog::orderBy('tanggal', 'desc')->take(4)->get(),
            'latest_stats' => YearlyStat::orderBy('tahun', 'desc')->first(),
            'documents' => Document::orderBy('created_at', 'desc')->take(8)->get(),
            'officers' => User::query()
                ->select(['id', 'name', 'jabatan', 'pendidikan_terakhir', 'avatar'])
                ->where('email', '!=', 'wirawanmahardika10@gmail.com')
                ->orderBy('id', 'asc')
                ->get(),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function about()
    {
        $profile = ProfilPerpus::getSingleton();
        $seo = Seo::forAbout($profile);
        $officers = User::query()
            ->select([
                'id',
                'name',
                'jabatan',
                'pendidikan_terakhir',
                'kreativitas_karya',
                'avatar',
                'role',
            ])
            ->where('email', '!=', 'wirawanmahardika10@gmail.com')
            ->orderBy('id', 'asc')
            ->get();

        return Inertia::render('tentang', [
            'profile' => $profile,
            'officers' => $officers,
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function documents()
    {
        $profile = ProfilPerpus::getSingleton();
        $seo = Seo::forDocuments($profile);
        $documents = Document::orderBy('created_at', 'desc')->get();

        return Inertia::render('document', [
            'profile' => $profile,
            'documents' => $documents,
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function contact()
    {
        // Mengambil rekaman data profil pertama untuk memuat relasi kontak dan alamat resmi
        $profile = ProfilPerpus::getSingleton();
        $seo = Seo::forContact($profile);

        return Inertia::render('kontak', [
            'profile' => $profile,
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function aktivitas(Request $request)
    {
        $profile = ProfilPerpus::getSingleton();
        $isFiltered = $request->filled('search') || $request->filled('type') || $request->integer('page', 1) > 1;
        $seo = Seo::forActivities($profile, $isFiltered);
        $query = ActivityLog::query();

        // Logika Pencarian
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('nama_kegiatan', 'like', "%{$request->search}%")
                    ->orWhere('deskripsi', 'like', "%{$request->search}%");
            });
        }

        // Filter Tipe
        if ($request->type) {
            $query->where('tipe', $request->type);
        }

        return Inertia::render('aktivitas', [
            'profile' => $profile,
            'activities' => $query
                ->orderByRaw('CASE WHEN artikel IS NULL OR artikel = "" THEN 1 ELSE 0 END ASC, tanggal DESC', [])
                ->paginate(9)
                ->withQueryString(),
            'filters' => $request->only(['search', 'type']),
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function catalog(Request $request)
    {
        $profile = ProfilPerpus::getSingleton();
        $isFiltered = $request->filled('search')
            || $request->filled('category_id')
            || $request->filled('jenis_koleksi')
            || $request->boolean('tersedia')
            || $request->integer('page', 1) > 1;
        $seo = Seo::forCatalog($profile, $isFiltered);

        $query = Book::query()
            ->with('category:id,nama,kode_ddc')
            ->withCount([
                'copies as total_eksemplar',
                'copies as tersedia_eksemplar' => fn ($q) => $q->where('status', 'tersedia'),
            ]);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                    ->orWhere('penulis', 'like', "%{$search}%")
                    ->orWhere('penerbit', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%")
                    ->orWhere('kode_ddc', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->category_id);
        }

        if ($request->filled('jenis_koleksi')) {
            $query->where('jenis_koleksi', (string) $request->jenis_koleksi);
        }

        if ($request->boolean('tersedia')) {
            $query->whereHas('copies', fn ($q) => $q->where('status', 'tersedia'));
        }

        return Inertia::render('katalog/index', [
            'profile' => $profile,
            'books' => $query->latest()->paginate(12)->withQueryString(),
            'categories' => Category::withCount('books')->orderBy('kode_ddc')->orderBy('nama')->get(),
            'filters' => $request->only(['search', 'category_id', 'jenis_koleksi', 'tersedia']),
            'summary' => [
                'total_judul' => Book::count(),
                'eksemplar_tersedia' => BookCopy::where('status', 'tersedia')->count(),
            ],
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function catalogShow(Book $book)
    {
        $profile = ProfilPerpus::getSingleton();
        $book->load(['category:id,nama,kode_ddc', 'copies:id,book_id,kode_eksemplar,kondisi,status']);
        $book->loadCount([
            'copies as total_eksemplar',
            'copies as tersedia_eksemplar' => fn ($q) => $q->where('status', 'tersedia'),
        ]);

        $relatedBooks = Book::query()
            ->where('id', '!=', $book->id)
            ->when($book->category_id, fn ($q) => $q->where('category_id', $book->category_id))
            ->withCount([
                'copies as total_eksemplar',
                'copies as tersedia_eksemplar' => fn ($q) => $q->where('status', 'tersedia'),
            ])
            ->latest()
            ->take(4)
            ->get();

        $seo = Seo::forBook($book, $profile);

        return Inertia::render('katalog/show', [
            'profile' => $profile,
            'book' => $book,
            'related_books' => $relatedBooks,
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }
}
