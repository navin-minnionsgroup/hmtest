<?php

namespace App\Modules\Restaurants\Models;

use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class MenuItem extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    protected $fillable = [
        'tenant_id', 'property_id', 'outlet_id', 'menu_category_id', 'name', 'description',
        'price', 'tax_percent', 'item_type', 'is_veg', 'is_available',
    ];

    public function category()
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }
}
