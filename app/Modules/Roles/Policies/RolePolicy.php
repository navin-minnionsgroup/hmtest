<?php

namespace App\Modules\Roles\Policies;

use App\Models\User;

class RolePolicy
{
    public function manage(User $user): bool
    {
        return $user->hasPermission('users.manage');
    }
}
