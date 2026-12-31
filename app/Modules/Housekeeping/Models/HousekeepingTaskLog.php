<?php

namespace App\Modules\Housekeeping\Models;

use App\Modules\Core\Models\BaseModel;

class HousekeepingTaskLog extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'housekeeping_task_id', 'action', 'note', 'user_id'];
}
