<?php

namespace App\Policies;

use App\Models\SertifikatUser;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SertifikatUserPolicy
{
    /**
     * Determine whether the user can view certificates for a target user.
     */
    public function viewAny(User $user, User $targetUser): Response
    {
        return $user->role === 'admin' || $user->is($targetUser)
            ? Response::allow()
            : Response::deny('Anda tidak memiliki otoritas untuk mengakses sertifikat petugas lain.');
    }

    /**
     * Determine whether the user can upload certificates for a target user.
     */
    public function create(User $user, User $targetUser): Response
    {
        return $user->role === 'admin' || $user->is($targetUser)
            ? Response::allow()
            : Response::deny('Anda tidak memiliki otoritas untuk mengunggah sertifikat petugas lain.');
    }

    /**
     * Determine whether the user can delete the certificate.
     */
    public function delete(User $user, SertifikatUser $sertifikat): Response
    {
        return $user->role === 'admin' || $user->id === $sertifikat->user_id
            ? Response::allow()
            : Response::deny('Anda tidak memiliki otoritas untuk menghapus sertifikat petugas lain.');
    }
}
