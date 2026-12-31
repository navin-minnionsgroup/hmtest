<?php

namespace App\Modules\Reservations\Models;

use App\Modules\Core\Models\BaseModel;
use App\Modules\Guests\Models\Guest;

class ReservationGuest extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'reservation_id', 'guest_id', 'is_primary'];

    public function guest()
    {
        return $this->belongsTo(Guest::class);
    }
}
