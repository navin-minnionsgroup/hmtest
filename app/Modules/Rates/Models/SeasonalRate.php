<?php

namespace App\Modules\Rates\Models;

use App\Modules\Core\Models\BaseModel;
use Carbon\Carbon;

class SeasonalRate extends BaseModel
{
    public bool $propertyScoped = true;

    protected $fillable = [
        'tenant_id', 'property_id', 'rate_plan_id', 'name', 'starts_on', 'ends_on', 'adjustment_percent',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'adjustment_percent' => 'decimal:2',
        ];
    }

    public function ratePlan()
    {
        return $this->belongsTo(RatePlan::class);
    }

    public function appliesOn($date): bool
    {
        $d = Carbon::parse($date)->toDateString();

        return $this->starts_on->toDateString() <= $d && $d <= $this->ends_on->toDateString();
    }
}
