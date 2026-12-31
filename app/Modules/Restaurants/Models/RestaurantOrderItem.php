<?php

namespace App\Modules\Restaurants\Models;

use App\Modules\Core\Models\BaseModel;

class RestaurantOrderItem extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = [
        'tenant_id', 'property_id', 'restaurant_order_id', 'menu_item_id', 'item_name',
        'quantity', 'unit_price', 'tax_percent', 'amount', 'notes',
    ];
}
