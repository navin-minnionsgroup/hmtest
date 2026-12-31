<?php

namespace App\Modules\Rates\Models;

use App\Modules\Core\Models\BaseModel;
use Illuminate\Database\Eloquent\SoftDeletes;

class RatePlan extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'room_type_id', 'name', 'code', 'meal_plan', 'is_refundable', 'is_active', 'cancellation_policy'];
}
