<?php

namespace App\Modules\Housekeeping\Models;

use App\Modules\Core\Models\BaseModel;

class HousekeepingChecklistItem extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'housekeeping_task_id', 'item', 'is_checked'];

    protected function casts(): array
    {
        return ['is_checked' => 'boolean'];
    }
}
