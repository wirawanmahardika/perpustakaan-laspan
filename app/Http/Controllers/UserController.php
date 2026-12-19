<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rules;

class UserController extends Controller
{
    public function index()
    {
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
        Gate::authorize('update', $user);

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

        $user->delete();

        return Redirect::back()->with('message', 'Petugas berhasil dihapus.');
    }
}
