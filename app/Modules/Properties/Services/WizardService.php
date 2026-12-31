<?php

namespace App\Modules\Properties\Services;

use App\Models\User;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Rates\Models\RatePlan;
use App\Modules\Rates\Models\TaxRule;
use App\Modules\Roles\Models\Role;
use App\Modules\Roles\Models\UserPropertyAccess;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Executes the property setup wizard (spec §5): hotel details → room types →
 * physical rooms → rate plans → taxes → users → channel-manager settings.
 */
class WizardService
{
    public function __construct(private PropertyService $properties) {}

    public function complete(int $tenantId, array $data): HotelProperty
    {
        return DB::transaction(function () use ($tenantId, $data) {
            $property = $this->properties->createForTenant($tenantId, array_merge(
                $data['property'],
                ['settings' => $data['settings'] ?? []]
            ));

            $typesByCode = [];
            foreach ($data['room_types'] ?? [] as $rt) {
                if (blank($rt['name'] ?? null)) {
                    continue;
                }
                $type = RoomType::withoutGlobalScopes()->create([
                    'tenant_id' => $tenantId,
                    'property_id' => $property->id,
                    'name' => $rt['name'],
                    'code' => $rt['code'] ?? Str::upper(Str::slug($rt['name'])),
                    'description' => $rt['description'] ?? null,
                    'max_occupancy' => $rt['max_occupancy'] ?? 2,
                    'adult_capacity' => $rt['adult_capacity'] ?? 2,
                    'child_capacity' => $rt['child_capacity'] ?? 0,
                    'base_occupancy' => $rt['base_occupancy'] ?? 2,
                    'bed_configuration' => $rt['bed_configuration'] ?? null,
                    'base_rate' => $rt['base_rate'] ?? 0,
                    'extra_adult_charge' => $rt['extra_adult_charge'] ?? 0,
                    'extra_child_charge' => $rt['extra_child_charge'] ?? 0,
                    'is_active' => true,
                ]);
                $typesByCode[$type->code] = $type;
                // Default rate plan seeded from base rate.
                $plan = RatePlan::withoutGlobalScopes()->create([
                    'tenant_id' => $tenantId, 'property_id' => $property->id, 'room_type_id' => $type->id,
                    'name' => 'Standard Rate', 'code' => 'STD-'.$type->code, 'meal_plan' => 'room_only',
                    'is_refundable' => true, 'is_active' => true,
                ]);
            }

            foreach ($data['rooms'] ?? [] as $room) {
                if (blank($room['room_number'] ?? null) || ! isset($typesByCode[$room['room_type_code'] ?? ''])) {
                    continue;
                }
                Room::withoutGlobalScopes()->create([
                    'tenant_id' => $tenantId,
                    'property_id' => $property->id,
                    'room_type_id' => $typesByCode[$room['room_type_code']]->id,
                    'room_number' => $room['room_number'],
                    'floor' => $room['floor'] ?? null,
                    'building' => $room['building'] ?? null,
                    'occupancy_status' => 'available',
                    'housekeeping_status' => 'inspected',
                    'maintenance_status' => 'ok',
                    'is_active' => true,
                ]);
            }

            foreach ($data['taxes'] ?? [] as $tax) {
                if (blank($tax['name'] ?? null)) {
                    continue;
                }
                TaxRule::withoutGlobalScopes()->create([
                    'tenant_id' => $tenantId, 'property_id' => $property->id,
                    'name' => $tax['name'], 'tax_type' => $tax['tax_type'] ?? 'gst',
                    'rate_percent' => $tax['rate_percent'] ?? 0, 'sac_code' => $tax['sac_code'] ?? null,
                    'applies_to' => $tax['applies_to'] ?? 'room',
                    'amount_from' => $tax['amount_from'] ?? null, 'amount_to' => $tax['amount_to'] ?? null,
                    'effective_from' => $tax['effective_from'] ?? now()->toDateString(),
                    'effective_to' => $tax['effective_to'] ?? null, 'is_active' => true,
                ]);
            }

            foreach ($data['users'] ?? [] as $u) {
                if (blank($u['email'] ?? null)) {
                    continue;
                }
                $user = User::firstOrCreate(
                    ['tenant_id' => $tenantId, 'email' => $u['email']],
                    ['name' => $u['name'] ?? $u['email'], 'password' => Hash::make($u['password'] ?? 'ChangeMe@123'), 'status' => 'active']
                );
                $role = isset($u['role_slug']) ? Role::withoutGlobalScopes()->where('slug', $u['role_slug'])->first() : null;
                UserPropertyAccess::firstOrCreate(
                    ['user_id' => $user->id, 'property_id' => $property->id],
                    ['tenant_id' => $tenantId, 'role_id' => $role?->id]
                );
                if ($role && ! $user->roles->contains($role)) {
                    $user->roles()->attach($role->id, ['tenant_id' => $tenantId]);
                }
            }

            return $property;
        });
    }
}
