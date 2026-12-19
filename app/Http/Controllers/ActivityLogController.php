<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ProfilPerpus;
use App\Support\HtmlSanitizer;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

class ActivityLogController extends Controller
{
    public function index()
    {
        $kegiatan = ActivityLog::orderBy('tanggal', 'desc')->get();

        return inertia('kegiatan/index', [
            'kegiatan' => $kegiatan,
        ]);
    }

    public function readArtikel(int $id)
    {
        $activity = ActivityLog::findOrFail($id);
        $profile = ProfilPerpus::getSingleton();
        $seo = Seo::forArticle($activity, $profile);

        return inertia('kegiatan/read-artikel', [
            'activity' => $activity,
            'seo' => $seo,
        ])->withViewData(['seo' => $seo]);
    }

    public function artikelEditor(int $id)
    {
        return inertia('kegiatan/artikel', [
            'kegiatan' => ActivityLog::findOrFail($id),
        ]);
    }

    public function artikelUpdate(Request $request, int $id)
    {
        $request->validate([
            'artikel' => 'required|string|min:10',
        ], [
            'artikel.required' => 'Konten artikel tidak boleh kosong.',
            'artikel.min' => 'Isi artikel terlalu pendek untuk standar akreditasi.',
        ]);

        $sanitizedArtikel = HtmlSanitizer::clean($request->artikel);

        $kegiatan = ActivityLog::findOrFail($id);
        $kegiatan->update(['artikel' => $sanitizedArtikel]);

        return redirect()->back()->with('message', 'Artikel berhasil diperbarui secara permanen.');
    }

    /**
     * Menyimpan kegiatan baru
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kegiatan' => 'required|string|max:255',
            'tanggal' => 'required|date',
            'tipe' => 'required|in:promosi,kerjasama,pemberdayaan,layanan_khusus,penghargaan',
            'deskripsi' => 'required|string',
            'pihak_terlibat' => 'nullable|string|max:255',
            'testimoni' => 'nullable|string',
        ]);

        ActivityLog::create($validated);

        return Redirect::back()->with('message', 'Kegiatan berhasil ditambahkan');
    }

    /**
     * Memperbarui data kegiatan
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'nama_kegiatan' => 'required|string|max:255',
            'tanggal' => 'required|date',
            'tipe' => 'required|in:promosi,kerjasama,pemberdayaan,layanan_khusus,penghargaan',
            'deskripsi' => 'required|string',
            'pihak_terlibat' => 'nullable|string|max:255',
            'testimoni' => 'nullable|string',
            'artikel' => 'nullable|string',
        ]);

        if (array_key_exists('artikel', $validated)) {
            $validated['artikel'] = HtmlSanitizer::clean($validated['artikel']);
        }

        $kegiatan = ActivityLog::findOrFail($id);
        $kegiatan->update($validated);

        return Redirect::back()->with('message', 'Kegiatan berhasil diperbarui');
    }

    /**
     * Menghapus kegiatan
     */
    public function destroy($id)
    {
        $kegiatan = ActivityLog::findOrFail($id);
        $kegiatan->delete();

        return Redirect::back()->with('message', 'Kegiatan berhasil dihapus');
    }
}
