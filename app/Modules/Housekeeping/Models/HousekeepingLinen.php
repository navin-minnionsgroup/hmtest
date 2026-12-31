<?php

namespace App\Modules\Housekeeping\Models;

use App\Modules\Core\Models\BaseModel;

class HousekeepingLinen extends BaseModel
{
    public bool $propertyScoped = true;

    protected $table = 'housekeeping_linen';

    protected $fillable = ['tenant_id', 'property_id', 'item_name', 'location', 'quantity_on_hand', 'par_level'];
}
