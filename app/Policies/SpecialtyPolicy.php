<?php

namespace App\Policies;

use App\Models\Specialty;
use App\Models\User;

class SpecialtyPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // التخصصات معروضة للجميع داخل لوحاتهم
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('specialties.manage');
    }

    public function update(User $user, Specialty $specialty): bool
    {
        return $user->hasPermission('specialties.manage');
    }

    public function delete(User $user, Specialty $specialty): bool
    {
        return $user->hasPermission('specialties.manage');
    }
}
