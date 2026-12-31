<?php

namespace App\Modules\Reservations\Models;

use App\Modules\Core\Models\BaseModel;

class ReservationNote extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'reservation_id', 'note', 'created_by'];
}
