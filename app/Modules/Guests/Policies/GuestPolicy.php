<?php

namespace App\Modules\Guests\Policies;

use App\Models\User;
use App\Modules\Guests\Models\Guest;

class GuestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('guests.view');
    }

    public function view(User $user, Guest $guest): bool
    {
        return $user->hasPermission('guests.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('guests.manage');
    }

    public function update(User $user, Guest $guest): bool
    {
        return $user->hasPermission('guests.manage');
    }

    public function delete(User $user, Guest $guest): bool
    {
        return $user->hasPermission('guests.manage');
    }

    public function blacklist(User $user, Guest $guest): bool
    {
        // Restricting a guest is sensitive: requires manage permission (Owner/GM/HM by default).
        return $user->hasPermission('guests.manage');
    }
}
