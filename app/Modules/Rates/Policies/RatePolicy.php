<?php

namespace App\Modules\Rates\Policies;

use App\Models\User;
use App\Modules\Rates\Models\RatePlan;

class RatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('rates.manage');
    }

    public function view(User $user, RatePlan $plan): bool
    {
        return $user->hasPermission('rates.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('rates.manage');
    }

    public function update(User $user, RatePlan $plan): bool
    {
        return $user->hasPermission('rates.manage');
    }

    public function delete(User $user, RatePlan $plan): bool
    {
        return $user->hasPermission('rates.manage');
    }
}
