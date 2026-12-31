<?php

namespace App\Modules\Reservations\Models;

use App\Modules\Core\Models\BaseModel;

class ReservationStatusHistory extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'reservation_id', 'old_status', 'new_status', 'note', 'changed_by'];
}
