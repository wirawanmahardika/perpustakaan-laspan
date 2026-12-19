<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\User;
use App\Support\SafeFileStorage;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validatedData = $request->validated();
        $oldAvatarPath = $user->avatar_path;
        $newAvatarPath = null;

        if ($request->hasFile('avatar')) {
            $newAvatarPath = SafeFileStorage::storePublicly($request->file('avatar'), 'avatars');
            $validatedData['avatar_path'] = $newAvatarPath;
            $validatedData['avatar'] = Storage::url($newAvatarPath);
        }

        try {
            $user->fill($validatedData);
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }

            $user->save();
        } catch (Throwable $e) {
            if ($newAvatarPath !== null) {
                Storage::delete($newAvatarPath);
            }

            throw $e;
        }

        if ($newAvatarPath !== null && $oldAvatarPath && Storage::exists($oldAvatarPath)) {
            Storage::delete($oldAvatarPath);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Berhasil mengubah profile.',
        ]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            abort(403, 'Akun admin terakhir tidak dapat dihapus.');
        }

        $filePaths = $user->sertifikats()
            ->pluck('file_path')
            ->filter()
            ->all();

        if ($user->avatar_path) {
            $filePaths[] = $user->avatar_path;
        }

        Auth::logout();

        DB::transaction(function () use ($user): void {
            $user->delete();
        });

        foreach ($filePaths as $path) {
            Storage::delete($path);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
