<?php

namespace App\Modules\Reservations\Policies;

use App\Models\User;
use App\Modules\Reservations\Models\Reservation;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('reservations.view');
    }

    public function view(User $user, Reservation $reservation): bool
    {
        return $user->hasPermission('reservations.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('reservations.create');
    }

    public function update(User $user, Reservation $reservation): bool
    {
        return $user->hasPermission('reservations.edit');
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        return $user->hasPermission('reservations.cancel');
    }

    public function checkin(User $user, Reservation $reservation): bool
    {
        return $user->hasPermission('reservations.checkin');
    }

    public function checkout(User $user, Reservation $reservation): bool
    {
        return $user->hasPermission('reservations.checkout');
    }
}
