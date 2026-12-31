<?php

namespace Database\Seeders;

use App\Modules\Expenses\Models\ExpenseCategory;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Restaurants\Models\MenuCategory;
use App\Modules\Restaurants\Models\MenuItem;
use App\Modules\Restaurants\Models\Outlet;
use App\Modules\Restaurants\Models\RestaurantTable;
use Illuminate\Database\Seeder;

class Phase6Seeder extends Seeder
{
    public function run(): void
    {
        foreach (HotelProperty::withoutGlobalScopes()->get() as $property) {
            $outlet = Outlet::withoutGlobalScopes()->updateOrCreate([
                'tenant_id' => $property->tenant_id, 'property_id' => $property->id, 'name' => 'Main Restaurant',
            ], ['outlet_type' => 'restaurant', 'default_tax_percent' => 5, 'is_active' => true]);

            foreach (['T1', 'T2', 'T3', 'T4'] as $name) {
                RestaurantTable::withoutGlobalScopes()->updateOrCreate([
                    'tenant_id' => $property->tenant_id, 'property_id' => $property->id,
                    'outlet_id' => $outlet->id, 'name' => $name,
                ], ['capacity' => 4, 'status' => 'available', 'is_active' => true]);
            }

            $categories = [];
            foreach (['Starters', 'Main Course', 'Breads & Rice', 'Desserts', 'Beverages'] as $i => $name) {
                $categories[$name] = MenuCategory::withoutGlobalScopes()->updateOrCreate([
                    'tenant_id' => $property->tenant_id, 'property_id' => $property->id,
                    'outlet_id' => $outlet->id, 'name' => $name,
                ], ['sort_order' => $i, 'is_active' => true]);
            }

            $items = [
                ['Paneer Tikka', 'Starters', 350, 'food', true],
                ['Dal Tadka', 'Main Course', 280, 'food', true],
                ['Butter Chicken', 'Main Course', 450, 'food', false],
                ['Jeera Rice', 'Breads & Rice', 180, 'food', true],
                ['Butter Naan', 'Breads & Rice', 60, 'food', true],
                ['Gulab Jamun (2 pc)', 'Desserts', 150, 'food', true],
                ['Masala Chai', 'Beverages', 80, 'beverage', true],
                ['Fresh Lime Soda', 'Beverages', 120, 'beverage', true],
            ];
            foreach ($items as [$name, $cat, $price, $type, $veg]) {
                MenuItem::withoutGlobalScopes()->updateOrCreate([
                    'tenant_id' => $property->tenant_id, 'property_id' => $property->id,
                    'outlet_id' => $outlet->id, 'menu_category_id' => $categories[$cat]->id, 'name' => $name,
                ], ['price' => $price, 'tax_percent' => 5, 'item_type' => $type, 'is_veg' => $veg, 'is_available' => true]);
            }
        }

        foreach (\App\Modules\SaaS\Models\Tenant::all() as $tenant) {
            foreach (['Housekeeping supplies', 'F&B purchases', 'Utilities', 'Maintenance', 'Marketing', 'Staff welfare', 'Other'] as $name) {
                ExpenseCategory::withoutGlobalScopes()->updateOrCreate(
                    ['tenant_id' => $tenant->id, 'name' => $name],
                    ['is_active' => true]
                );
            }
        }
    }
}
