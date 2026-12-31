<?php

namespace Database\Seeders;

use App\Modules\Housekeeping\Models\HousekeepingLinen;
use App\Modules\Maintenance\Models\MaintenanceCategory;
use App\Modules\SaaS\Models\Tenant;
use Illuminate\Database\Seeder;

class Phase3Seeder extends Seeder
{
    public function run(): void
    {
        foreach (Tenant::all() as $tenant) {
            foreach (['Plumbing', 'Electrical', 'Air conditioning', 'Carpentry', 'Appliance', 'Other'] as $name) {
                MaintenanceCategory::withoutGlobalScopes()->updateOrCreate(
                    ['tenant_id' => $tenant->id, 'name' => $name],
                    ['is_active' => true]
                );
            }
        }
    }
}
