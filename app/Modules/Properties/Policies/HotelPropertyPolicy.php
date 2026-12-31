<?php

namespace App\Modules\Properties\Policies;

use App\Models\User;
use App\Modules\Properties\Models\HotelProperty;

class HotelPropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // scope itself restricts to accessible properties
    }

    public function view(User $user, HotelProperty $property): bool
    {
        return $user->is_saas_admin || ($user->tenant_id === $property->tenant_id && $user->hasAccessToProperty($property->id));
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('settings.manage');
    }

    public function update(User $user, HotelProperty $property): bool
    {
        return $this->view($user, $property) && $user->hasPermission('settings.manage');
    }

    public function delete(User $user, HotelProperty $property): bool
    {
        return $this->update($user, $property);
    }
}
