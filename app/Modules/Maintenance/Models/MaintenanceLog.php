<?php

namespace App\Modules\Maintenance\Models;

use App\Modules\Core\Models\BaseModel;

class MaintenanceLog extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'maintenance_ticket_id', 'action', 'note', 'user_id'];
}
