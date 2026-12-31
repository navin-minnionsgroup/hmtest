<?php

namespace App\Modules\Rates\Models;

use App\Modules\Core\Models\BaseModel;

class RatePlanPrice extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'rate_plan_id', 'room_type_id', 'valid_from', 'valid_to', 'amount'];
}
