<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Models\Surat;
use App\Models\User;

class SuratPolicy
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

    public function view(User $user, Surat $surat): bool
    {
        if ($user->hasAnyRole([RoleName::ADMIN->value, RoleName::KEPALA_DESA->value])) {
            return true;
        }

        if ($user->hasRole(RoleName::KETUA_RT->value)) {
            return $user->rt_id !== null && $surat->rt_id === $user->rt_id;
        }

        return $surat->user_id === $user->id;
    }

    public function generatePdf(User $user, Surat $surat): bool
    {
        return $user->hasAnyRole([
            RoleName::ADMIN->value,
            RoleName::KEPALA_DESA->value,
        ]);
    }

    public function update(User $user, Surat $surat): bool
    {
        return $user->hasRole(RoleName::MASYARAKAT->value)
            && $surat->user_id === $user->id
            && $surat->status === SuratStatus::DRAFT;
    }

    public function download(User $user, Surat $surat): bool
    {
        if ($user->hasAnyRole([RoleName::ADMIN->value, RoleName::KEPALA_DESA->value])) {
            return true;
        }

        if ($user->hasRole(RoleName::KETUA_RT->value)) {
            return $user->rt_id !== null && $surat->rt_id === $user->rt_id;
        }

        return $surat->user_id === $user->id && $surat->status === SuratStatus::DITERBITKAN;
    }
}
