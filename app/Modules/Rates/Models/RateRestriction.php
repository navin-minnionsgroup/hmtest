<?php

namespace App\Modules\Rates\Models;

use App\Modules\Core\Models\BaseModel;
use App\Modules\Rooms\Models\RoomType;

class RateRestriction extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = [
        'tenant_id', 'property_id', 'rate_plan_id', 'room_type_id', 'applies_on',
        'stop_sell', 'min_stay', 'max_stay', 'closed_on_arrival', 'closed_on_departure',
    ];

    protected function casts(): array
    {
        return [
            'applies_on' => 'date',
            'stop_sell' => 'boolean',
            'closed_on_arrival' => 'boolean',
            'closed_on_departure' => 'boolean',
        ];
    }

    public function ratePlan()
    {
        return $this->belongsTo(RatePlan::class);
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    /** A null dimension is a wildcard (applies to every plan / room type). */
    public function appliesTo(?int $ratePlanId, ?int $roomTypeId): bool
    {
        return ($this->rate_plan_id === null || (int) $this->rate_plan_id === (int) $ratePlanId)
            && ($this->room_type_id === null || (int) $this->room_type_id === (int) $roomTypeId);
    }
}
