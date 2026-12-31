<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Properties\Models\PropertySetting;
use App\Modules\Rates\Models\RatePlan;
use App\Modules\Roles\Data\PermissionCatalog;
use App\Modules\Roles\Models\Permission;
use App\Modules\Roles\Models\Role;
use App\Modules\Roles\Models\UserPropertyAccess;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Models\RoomType;
use App\Modules\SaaS\Models\Subscription;
use App\Modules\SaaS\Models\SubscriptionFeature;
use App\Modules\SaaS\Models\SubscriptionPlan;
use App\Modules\SaaS\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class Phase1Seeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionCatalog::all() as $p) {
            Permission::updateOrCreate(['slug' => $p['slug']], $p);
        }

        foreach (PermissionCatalog::systemRoles() as $slug => $perms) {
            $role = Role::withoutGlobalScopes()->updateOrCreate(
                ['tenant_id' => null, 'slug' => $slug],
                ['name' => PermissionCatalog::roleNames()[$slug] ?? $slug, 'is_system' => true]
            );
            $role->permissions()->sync(Permission::whereIn('slug', $perms)->pluck('id'));
        }

        $plans = [
            ['code' => 'starter', 'name' => 'Starter', 'price' => 2999, 'features' => ['max_properties' => 1, 'max_users' => 5, 'channel_manager' => 0]],
            ['code' => 'professional', 'name' => 'Professional', 'price' => 7999, 'features' => ['max_properties' => 3, 'max_users' => 25, 'channel_manager' => 1]],
            ['code' => 'enterprise', 'name' => 'Enterprise', 'price' => 19999, 'features' => ['max_properties' => 999, 'max_users' => 999, 'channel_manager' => 1]],
        ];
        foreach ($plans as $plan) {
            $features = $plan['features'];
            unset($plan['features']);
            $model = SubscriptionPlan::updateOrCreate(['code' => $plan['code']], $plan);
            foreach ($features as $key => $value) {
                SubscriptionFeature::updateOrCreate(
                    ['subscription_plan_id' => $model->id, 'feature_key' => $key],
                    ['limit_value' => (string) $value, 'value_type' => in_array($key, ['channel_manager']) ? 'boolean' : 'integer']
                );
            }
        }

        // Demo tenant for local development only.
        $tenant = Tenant::updateOrCreate(['code' => 'SUNSHINE'], [
            'name' => 'Sunshine Hotels', 'legal_name' => 'Sunshine Hotels Pvt Ltd',
            'email' => 'owner@sunshine.test', 'phone' => '+91-0000000000', 'status' => 'active',
        ]);
        $plan = SubscriptionPlan::where('code', 'professional')->first();
        Subscription::updateOrCreate(
            ['tenant_id' => $tenant->id, 'subscription_plan_id' => $plan->id],
            ['status' => 'active', 'starts_at' => now(), 'price_snapshot' => $plan->price]
        );

        $property = HotelProperty::withoutGlobalScopes()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'code' => 'SUN1'],
            [
                'name' => 'Hotel Sunshine', 'city' => 'Jaipur', 'state' => 'Rajasthan', 'country' => 'India',
                'pin_code' => '302001', 'email' => 'stay@sunshine.test', 'phone' => '+91-1410000000',
                'gstin' => '08AAECS1234A1Z5', 'currency' => 'INR', 'timezone' => 'Asia/Kolkata',
                'check_in_time' => '14:00:00', 'check_out_time' => '11:00:00', 'invoice_prefix' => 'SUN',
                'status' => 'active',
            ]
        );
        PropertySetting::withoutGlobalScopes()->updateOrCreate(
            ['property_id' => $property->id],
            ['tenant_id' => $tenant->id]
        );

        $type = RoomType::withoutGlobalScopes()->updateOrCreate(
            ['property_id' => $property->id, 'code' => 'DLX'],
            [
                'tenant_id' => $tenant->id, 'name' => 'Deluxe Room', 'max_occupancy' => 3,
                'adult_capacity' => 2, 'child_capacity' => 1, 'base_occupancy' => 2,
                'bed_configuration' => '1 King Bed', 'base_rate' => 3500,
                'extra_adult_charge' => 800, 'extra_child_charge' => 400, 'is_active' => true,
            ]
        );
        RatePlan::withoutGlobalScopes()->updateOrCreate(
            ['property_id' => $property->id, 'code' => 'STD-DLX'],
            ['tenant_id' => $tenant->id, 'room_type_id' => $type->id, 'name' => 'Standard Rate', 'meal_plan' => 'room_only', 'is_active' => true]
        );
        foreach (['101', '102', '103', '201', '202'] as $number) {
            Room::withoutGlobalScopes()->updateOrCreate(
                ['property_id' => $property->id, 'room_number' => $number],
                [
                    'tenant_id' => $tenant->id, 'room_type_id' => $type->id,
                    'floor' => str_starts_with($number, '2') ? '2' : '1',
                    'occupancy_status' => 'available', 'housekeeping_status' => 'inspected',
                    'maintenance_status' => 'ok', 'is_active' => true,
                ]
            );
        }

        $owner = User::updateOrCreate(
            ['tenant_id' => $tenant->id, 'email' => 'owner@sunshine.test'],
            ['name' => 'Hotel Owner', 'password' => Hash::make('password'), 'status' => 'active']
        );
        $ownerRole = Role::withoutGlobalScopes()->where('slug', 'hotel_owner')->first();
        $owner->roles()->syncWithoutDetaching([$ownerRole->id => ['tenant_id' => $tenant->id]]);
        UserPropertyAccess::updateOrCreate(
            ['user_id' => $owner->id, 'property_id' => $property->id],
            ['tenant_id' => $tenant->id, 'role_id' => $ownerRole->id]
        );

        User::updateOrCreate(
            ['email' => 'admin@hotel-os.test'],
            ['tenant_id' => null, 'is_saas_admin' => true, 'name' => 'SaaS Admin', 'password' => Hash::make('password'), 'status' => 'active']
        );
    }
}
