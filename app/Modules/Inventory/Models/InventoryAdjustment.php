<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Core\Models\BaseModel;

class InventoryAdjustment extends BaseModel
{
    public bool $propertyScoped = true;

    protected $table = 'inventory_adjustments';

    protected $fillable = ['tenant_id', 'property_id', 'room_type_id', 'adjustment_date', 'quantity_delta', 'reason', 'created_by'];
}
