<?php

namespace App\Modules\Restaurants\Models;

use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class RestaurantTable extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    protected $table = 'restaurant_tables';

    protected $fillable = ['tenant_id', 'property_id', 'outlet_id', 'name', 'capacity', 'status', 'is_active'];
}
