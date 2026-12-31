<?php

namespace App\Modules\Properties\Models;

use App\Modules\Core\Models\BaseModel;

class PropertySetting extends BaseModel
{
    public bool $propertyScoped = true;
    protected $fillable = [
        'tenant_id', 'property_id', 'early_checkin_charge', 'late_checkout_charge',
        'extra_adult_charge_default', 'extra_child_charge_default', 'aiosell_settings', 'settings',
    ];

    protected function casts(): array
    {
        return ['aiosell_settings' => 'array', 'settings' => 'array'];
    }
}
