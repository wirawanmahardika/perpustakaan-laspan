<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): Response
    {
        return $user->role === 'admin'
            ? Response::allow()
            : Response::deny('Anda tidak memiliki otoritas untuk mengakses manajemen tenaga.');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): Response
    {
        return $user->role === 'admin'
            ? Response::allow()
            : Response::deny('Anda tidak memiliki otoritas untuk menambahkan petugas.');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, User $model, ?string $newRole = null): Response
    {
        if ($user->role !== 'admin') {
            return Response::deny('Anda tidak memiliki otoritas untuk memperbarui data petugas.');
        }

        if ($model->role === 'admin' && ! $user->is($model)) {
            return Response::deny('Anda tidak dapat mengubah data akun admin lain.');
        }

        if ($model->role === 'admin' && $newRole !== null && $newRole !== 'admin') {
            return Response::deny('Anda tidak dapat menurunkan peran akun admin.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, User $model): Response
    {
        if ($user->role !== 'admin') {
            return Response::deny('Anda tidak memiliki otoritas untuk menghapus petugas.');
        }

        if ($model->role === 'admin') {
            return Response::deny('Anda tidak dapat menghapus akun admin.');
        }

        return Response::allow();
    }
}
