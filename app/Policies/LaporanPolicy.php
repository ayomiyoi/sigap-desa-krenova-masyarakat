<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\Laporan;
use App\Models\User;

class LaporanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([
            RoleName::ADMIN->value,
            RoleName::KEPALA_DESA->value,
            RoleName::KETUA_RT->value,
            RoleName::MASYARAKAT->value,
        ]);
    }

    public function view(User $user, Laporan $laporan): bool
    {
        if ($user->hasAnyRole([RoleName::ADMIN->value, RoleName::KEPALA_DESA->value])) {
            return true;
        }

        if ($user->hasRole(RoleName::KETUA_RT->value)) {
            return $user->rt_id !== null && $laporan->rt_id === $user->rt_id;
        }

        return $laporan->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole([RoleName::MASYARAKAT->value, RoleName::ADMIN->value]);
    }

    public function verify(User $user, Laporan $laporan): bool
    {
        return $user->hasRole(RoleName::KETUA_RT->value)
            && $user->rt_id !== null
            && $laporan->rt_id === $user->rt_id;
    }

    public function requestPeninjauan(User $user, Laporan $laporan): bool
    {
        return $user->hasRole(RoleName::MASYARAKAT->value)
            && $laporan->user_id === $user->id;
    }
}
