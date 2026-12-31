<?php

namespace App\Modules\Integrations\AiOSELL\Policies;

use App\Models\User;

class AiOSELLPolicy
{
    public function manage(User $user): bool
    {
        return $user->hasPermission('channelmanager.manage');
    }
}
