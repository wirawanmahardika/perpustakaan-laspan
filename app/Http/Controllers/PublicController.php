<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Document;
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
}
