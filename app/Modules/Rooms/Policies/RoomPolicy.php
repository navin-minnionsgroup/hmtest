<?php

namespace App\Modules\Rooms\Policies;

use App\Models\User;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomType;

class RoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('rooms.view');
    }

    public function view(User $user, Room $room): bool
    {
        return $user->hasPermission('rooms.view');
    }

    public function viewType(User $user): bool
    {
        return $user->hasPermission('rooms.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('rooms.manage');
    }

    public function update(User $user, Room $room): bool
    {
        return $user->hasPermission('rooms.manage');
    }

    public function delete(User $user, Room $room): bool
    {
        return $user->hasPermission('rooms.manage');
    }

    public function manageType(User $user, ?RoomType $type = null): bool
    {
        return $user->hasPermission('rooms.manage');
    }
}
