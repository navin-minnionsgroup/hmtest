<?php

namespace App\Modules\Restaurants\Models;

use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class MenuCategory extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'outlet_id', 'name', 'sort_order', 'is_active'];
}
