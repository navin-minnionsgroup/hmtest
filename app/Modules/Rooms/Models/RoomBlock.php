<?php

namespace App\Modules\Rooms\Models;

use App\Modules\Core\Models\BaseModel;

class RoomBlock extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'room_type_id', 'room_id', 'starts_on', 'ends_on', 'reason', 'created_by'];
}
