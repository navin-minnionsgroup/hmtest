<?php

namespace App\Modules\Rates\Models;

use App\Modules\Core\Models\BaseModel;
use App\Modules\Rooms\Models\RoomType;

class RatePlanPrice extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'rate_plan_id', 'room_type_id', 'valid_from', 'valid_to', 'amount'];

    protected function casts(): array
    {
        return ['valid_from' => 'date', 'valid_to' => 'date', 'amount' => 'decimal:2'];
    }

    public function ratePlan()
    {
        return $this->belongsTo(RatePlan::class);
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }
}
