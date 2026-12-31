<?php

namespace App\Modules\Restaurants\Models;

use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class Outlet extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'name', 'outlet_type', 'default_tax_percent', 'is_active'];

    public function tables()
    {
        return $this->hasMany(RestaurantTable::class, 'outlet_id');
    }

    public function menuItems()
    {
        return $this->hasMany(MenuItem::class, 'outlet_id');
    }
}
