<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TireStandard;
use App\Models\User;

class TireStandardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function view(User $user, TireStandard $tireStandard): bool
    {
        return $user->is_active && $user->isAdmin();
    }

    public function update(User $user): bool
    {
        return $user->is_active && $user->isAdmin();
    }
}
