<?php

namespace App\Http\Controllers;

use App\Models\SertifikatUser;
use App\Models\User;
use App\Rules\SafeUploadedFile;
use App\Support\SafeFileStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Throwable;

class SertifikatUserController extends Controller
{
    public function createSertifikat(User $user)
    {
        Gate::authorize('viewAny', [SertifikatUser::class, $user]);

        $user->load('sertifikats');

        return Inertia::render('users/sertifikat-create', [
            'user' => $user,
        ]);
    }

    public function storeSertifikat(Request $request, User $user)
    {
        Gate::authorize('create', [SertifikatUser::class, $user]);

        $request->validate([
            'sertifikat_baru' => 'required|array|min:1|max:10',
            'sertifikat_baru.*.nama_sertifikat' => 'required|string|max:255',
            'sertifikat_baru.*.penerbit' => 'required|string|max:255',
            'sertifikat_baru.*.tahun_terbit' => 'required|integer|min:1900|max:'.date('Y'),
            'sertifikat_baru.*.file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'extensions:pdf,jpg,jpeg,png',
                'max:2048',
                SafeUploadedFile::document(),
            ],
        ]);

        $uploadedPaths = [];

        try {
            DB::transaction(function () use ($request, $user, &$uploadedPaths): void {
                foreach ($request->file('sertifikat_baru') as $index => $fileData) {
                    if (isset($fileData['file'])) {
                        $path = SafeFileStorage::storePublicly($fileData['file'], 'sertifikats');
                        $uploadedPaths[] = $path;
                        $textData = $request->input("sertifikat_baru.{$index}");

                        $user->sertifikats()->create([
                            'nama_sertifikat' => $textData['nama_sertifikat'],
                            'penerbit' => $textData['penerbit'],
                            'tahun_terbit' => $textData['tahun_terbit'],
                            'file_path' => $path,
                        ]);
                    }
                }
            });
        } catch (Throwable $e) {
            if ($uploadedPaths !== []) {
                Storage::delete($uploadedPaths);
            }

            throw $e;
        }

        return Redirect::back()->with('message', 'Seluruh berkas sertifikat baru berhasil diunggah.');
    }

    public function destroySertifikat(SertifikatUser $sertifikat)
    {
        Gate::authorize('delete', $sertifikat);

        $filePath = $sertifikat->file_path;

        $sertifikat->delete();

        if ($filePath && Storage::exists($filePath)) {
            Storage::delete($filePath);
        }

        return Redirect::back()->with('message', 'Sertifikat berhasil dihapus dari riwayat.');
    }
}
