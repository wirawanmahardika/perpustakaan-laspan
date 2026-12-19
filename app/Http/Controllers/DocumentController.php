<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Rules\SafeUploadedFile;
use App\Support\SafeFileStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Throwable;

class DocumentController extends Controller
{
    public function index()
    {
        return Inertia::render('dokumen/index', [
            'documents' => Document::orderBy('created_at', 'desc')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'extensions:jpg,jpeg,png,pdf',
                'max:10240', // Max 10MB
                SafeUploadedFile::document(),
            ],
            'kategori' => 'required|in:koleksi,sarpras,layanan,tenaga,penyelenggaraan,pengelolaan,inovasi,dampak',
            'keterangan' => 'required|string|max:255',
        ]);

        if ($request->hasFile('file')) {
            $path = SafeFileStorage::storePublicly(
                $request->file('file'),
                'documents/'.$validated['kategori'],
            );

            try {
                Document::create([
                    'file_path' => $path,
                    'kategori' => $validated['kategori'],
                    'keterangan' => $validated['keterangan'],
                ]);
            } catch (Throwable $e) {
                Storage::delete($path);

                throw $e;
            }
        }

        return back()->with('message', 'Dokumen berhasil diunggah');
    }

    public function destroy(int $id)
    {
        $doc = Document::findOrFail($id);
        $filePath = $doc->file_path;

        $doc->delete();

        if ($filePath && Storage::exists($filePath)) {
            Storage::delete($filePath);
        }

        return back()->with('message', 'Dokumen berhasil dihapus');
    }
}
