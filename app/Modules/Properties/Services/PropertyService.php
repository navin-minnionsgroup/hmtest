<?php

namespace App\Modules\Properties\Services;

use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Properties\Models\PropertySetting;
use Illuminate\Support\Facades\DB;

class PropertyService
{
    public function createForTenant(int $tenantId, array $data): HotelProperty
    {
        return DB::transaction(function () use ($tenantId, $data) {
            $settings = $data['settings'] ?? [];
            unset($data['settings']);
            $property = HotelProperty::withoutGlobalScopes()->create(array_merge($data, ['tenant_id' => $tenantId]));
            PropertySetting::withoutGlobalScopes()->create(array_merge([
                'tenant_id' => $tenantId,
                'property_id' => $property->id,
            ], $settings));

            return $property;
        });
    }

    public function update(HotelProperty $property, array $data): HotelProperty
    {
        return DB::transaction(function () use ($property, $data) {
            $settings = $data['settings'] ?? null;
            unset($data['settings']);
            if ($data !== []) {
                $property->fill($data)->save();
            }
            if ($settings !== null) {
                PropertySetting::withoutGlobalScopes()->updateOrCreate(
                    ['property_id' => $property->id],
                    array_merge(['tenant_id' => $property->tenant_id], $settings)
                );
            }

            return $property->fresh();
        });
    }
}
