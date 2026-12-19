<?php

namespace App\Policies;

use App\Models\ProfilPerpus;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProfilPerpusPolicy
{
    /**
     * Determine whether the user can manage the library profile.
     */
    public function update(User $user, ?ProfilPerpus $profilPerpus = null): Response
    {
        return $user->role === 'admin'
            ? Response::allow()
            : Response::deny('Anda tidak memiliki otoritas untuk mengubah profil perpustakaan.');
    }
}
