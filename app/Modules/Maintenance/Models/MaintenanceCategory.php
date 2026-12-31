<?php

namespace App\Modules\Maintenance\Models;

use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceCategory extends BaseModel
{
    use SoftDeletes;

    protected $fillable = ['tenant_id', 'name', 'is_active'];
}
