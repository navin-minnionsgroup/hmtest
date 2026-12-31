<?php

namespace App\Modules\Maintenance\Policies;

use App\Models\User;
use App\Modules\Maintenance\Models\MaintenanceTicket;

class MaintenancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('maintenance.manage') || $user->hasPermission('rooms.view');
    }

    public function view(User $user, MaintenanceTicket $ticket): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('maintenance.manage') || $user->hasPermission('housekeeping.update') || $user->hasPermission('rooms.view');
    }

    public function update(User $user, MaintenanceTicket $ticket): bool
    {
        return $user->hasPermission('maintenance.manage');
    }

    public function delete(User $user, MaintenanceTicket $ticket): bool
    {
        return $user->hasPermission('maintenance.manage');
    }
}
