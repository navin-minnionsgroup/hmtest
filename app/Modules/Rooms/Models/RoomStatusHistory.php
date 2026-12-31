<?php

namespace App\Modules\Rooms\Models;

use App\Modules\Core\Models\BaseModel;

class RoomStatusHistory extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'room_id', 'field', 'old_value', 'new_value', 'changed_by'];
}
