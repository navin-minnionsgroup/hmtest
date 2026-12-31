<?php

namespace App\Modules\Maintenance\Models;

use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceAsset extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    protected $fillable = [
        'tenant_id', 'property_id', 'room_id', 'name', 'asset_code', 'brand', 'model', 'purchase_date', 'status',
    ];
}
