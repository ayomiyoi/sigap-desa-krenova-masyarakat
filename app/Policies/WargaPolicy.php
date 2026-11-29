<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\User;
use App\Models\Warga;

class WargaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::ADMIN->value,
            RoleName::KEPALA_DESA->value,
            RoleName::KETUA_RT->value,
        ]);
    }

    public function view(User $user, Warga $warga): bool
    {
        if ($user->hasAnyRole([RoleName::ADMIN->value, RoleName::KEPALA_DESA->value])) {
            return true;
        }

        if ($user->hasRole(RoleName::KETUA_RT->value)) {
            return $user->rt_id !== null && $warga->rt_id === $user->rt_id;
        }

        return $warga->user_id === $user->id;
    }

    public function viewFullNik(User $user, Warga $warga): bool
    {
        return $user->hasAnyRole([
            RoleName::ADMIN->value,
            RoleName::KEPALA_DESA->value,
        ]);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(RoleName::ADMIN->value);
    }

    public function update(User $user, Warga $warga): bool
    {
        return $user->hasRole(RoleName::ADMIN->value);
    }

    public function delete(User $user, Warga $warga): bool
    {
        return $user->hasRole(RoleName::ADMIN->value);
    }
}
