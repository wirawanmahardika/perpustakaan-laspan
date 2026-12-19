<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules;

class UserController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', User::class);

        return inertia('users/index', [
            'users' => User::with('sertifikats')->orderBy('role', 'asc')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', User::class);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', Rules\Password::defaults()],
            'jabatan' => 'nullable|string|max:255',
            'pendidikan_terakhir' => 'nullable|string|max:255',
            'role' => 'required|in:admin,petugas',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'jabatan' => $validated['jabatan'],
            'pendidikan_terakhir' => $validated['pendidikan_terakhir'],
            'role' => $validated['role'],
        ]);

        return Redirect::back()->with('message', 'Petugas berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $newRole = is_string($request->input('role')) ? $request->input('role') : null;

        Gate::authorize('update', [$user, $newRole]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email,'.$user->id,
            'jabatan' => 'nullable|string|max:255',
            'pendidikan_terakhir' => 'nullable|string|max:255',
            'role' => 'required|in:admin,petugas',
        ]);

        $user->update($validated);

        return Redirect::back()->with('message', 'Data petugas berhasil diperbarui.');
    }

    /**
     * Menghapus petugas.
     */
    public function destroy(User $user)
    {
        Gate::authorize('delete', $user);

        $filePaths = $user->sertifikats()
            ->pluck('file_path')
            ->filter()
            ->all();

        if ($user->avatar_path) {
            $filePaths[] = $user->avatar_path;
        }

        DB::transaction(function () use ($user): void {
            $user->delete();
        });

        foreach ($filePaths as $path) {
            Storage::delete($path);
        }

        return Redirect::back()->with('message', 'Petugas berhasil dihapus.');
    }
}
