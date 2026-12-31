<?php

namespace App\Modules\Housekeeping\Policies;

use App\Models\User;
use App\Modules\Housekeeping\Models\HousekeepingTask;

class HousekeepingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('housekeeping.update') || $user->hasPermission('housekeeping.manage');
    }

    public function view(User $user, HousekeepingTask $task): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ?HousekeepingTask $task = null): bool
    {
        return $user->hasPermission('housekeeping.update') || $user->hasPermission('housekeeping.manage');
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission('housekeeping.manage');
    }

    public function inspect(User $user, ?HousekeepingTask $task = null): bool
    {
        return $user->hasPermission('housekeeping.manage');
    }
}
