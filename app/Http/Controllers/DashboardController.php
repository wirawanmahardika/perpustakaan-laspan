<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Document;
use App\Models\Member;
use App\Models\ProfilPerpus;
use App\Models\YearlyStat;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Perbarui status keterlambatan otomatis sebelum menghitung ringkasan
        Borrowing::query()
            ->where('status', 'dipinjam')
            ->whereDate('tanggal_jatuh_tempo', '<', now()->toDateString())
            ->update(['status' => 'terlambat']);

        $latestStat = YearlyStat::orderBy('tahun', 'desc')->first();
        $docStats = Document::selectRaw('kategori, count(*) as total')
            ->groupBy('kategori')
            ->pluck('total', 'kategori');

        $profile = ProfilPerpus::getSingleton();
        $isProfileComplete = $profile && $profile->nama_perpustakaan && $profile->npp;

        return Inertia::render('dashboard', [
            'stats' => [
                'total_judul' => Book::count(),
                'total_eksemplar' => BookCopy::count(),
                'eksemplar_tersedia' => BookCopy::where('status', 'tersedia')->count(),
                'total_anggota_aktif' => Member::where('status', 'aktif')->count(),
                'sedang_dipinjam' => Borrowing::whereIn('status', ['dipinjam', 'terlambat'])->count(),
                'terlambat' => Borrowing::where('status', 'terlambat')->count(),
                'jatuh_tempo_hari_ini' => Borrowing::where('status', 'dipinjam')
                    ->whereDate('tanggal_jatuh_tempo', now()->toDateString())
                    ->count(),
                'denda_belum_lunas' => (int) Borrowing::where('status_denda', 'belum_lunas')->sum('denda'),
                'total_kegiatan' => ActivityLog::count('*'),
                'total_dokumen' => Document::count('*'),
                'total_koleksi' => $latestStat->jumlah_koleksi ?? 0,
                'total_pengunjung' => $latestStat->jumlah_pengunjung ?? 0,
                'total_anggota' => $latestStat->jumlah_anggota ?? 0,
                'koleksi_digital' => $latestStat->koleksi_digital ?? 0,
                'doc_by_category' => [
                    'koleksi' => $docStats['koleksi'] ?? 0,
                    'sarpras' => $docStats['sarpras'] ?? 0,
                    'layanan' => $docStats['layanan'] ?? 0,
                    'tenaga' => $docStats['tenaga'] ?? 0,
                    'penyelenggaraan' => $docStats['penyelenggaraan'] ?? 0,
                    'pengelolaan' => $docStats['pengelolaan'] ?? 0,
                    'inovasi' => $docStats['inovasi'] ?? 0,
                    'dampak' => $docStats['dampak'] ?? 0,
                ],
            ],
            'recent_borrowings' => Borrowing::query()
                ->with(['member:id,nama,kode_anggota', 'bookCopy.book:id,judul'])
                ->latest('tanggal_pinjam')
                ->take(5)
                ->get()
                ->map(fn (Borrowing $b) => [
                    'id' => $b->id,
                    'kode_transaksi' => $b->kode_transaksi,
                    'nama_anggota' => $b->member?->nama ?? '-',
                    'judul_buku' => $b->bookCopy?->book?->judul ?? '-',
                    'tanggal_jatuh_tempo' => $b->tanggal_jatuh_tempo->format('d M Y'),
                    'status' => $b->status,
                ]),
            'activities' => ActivityLog::orderBy('tanggal', 'desc')
                ->take(5)
                ->get()
                ->map(function ($activity) {
                    return [
                        'id' => $activity->id,
                        'nama_kegiatan' => $activity->nama_kegiatan,
                        'tanggal' => $activity->tanggal->format('d M Y'),
                        'tipe' => strtoupper($activity->tipe),
                    ];
                }),
            'profile_status' => (bool) $isProfileComplete,
        ]);
    }
}
