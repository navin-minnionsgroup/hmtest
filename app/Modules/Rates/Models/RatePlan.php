<?php

namespace App\Modules\Rates\Models;

use App\Modules\Core\Models\BaseModel;
use App\Modules\Rooms\Models\RoomType;
use Illuminate\Database\Eloquent\SoftDeletes;

class RatePlan extends BaseModel
{
    use SoftDeletes;

    public bool $propertyScoped = true;

    protected $fillable = ['tenant_id', 'property_id', 'room_type_id', 'name', 'code', 'meal_plan', 'is_refundable', 'is_active', 'cancellation_policy'];

    protected function casts(): array
    {
        return ['is_refundable' => 'boolean', 'is_active' => 'boolean'];
    }

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    public function prices()
    {
        return $this->hasMany(RatePlanPrice::class);
    }

    public function seasonalRates()
    {
        return $this->hasMany(SeasonalRate::class);
    }

    public function restrictions()
    {
        return $this->hasMany(RateRestriction::class);
    }
}
