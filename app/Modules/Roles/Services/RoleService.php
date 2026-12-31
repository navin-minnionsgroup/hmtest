<?php

namespace App\Modules\Roles\Services;

use App\Modules\Roles\Models\Permission;
use App\Modules\Roles\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleService
{
    public function create(int $tenantId, array $data, array $permissionSlugs): Role
    {
        return DB::transaction(function () use ($tenantId, $data, $permissionSlugs) {
            $role = Role::withoutGlobalScopes()->create([
                'tenant_id' => $tenantId,
                'name' => $data['name'],
                'slug' => $data['slug'] ?? Str::slug($data['name'], '_'),
                'description' => $data['description'] ?? null,
                'is_system' => false,
            ]);
            $this->syncPermissions($role, $permissionSlugs);

            return $role;
        });
    }

    public function update(Role $role, array $data, array $permissionSlugs): Role
    {
        return DB::transaction(function () use ($role, $data, $permissionSlugs) {
            $role->fill(array_intersect_key($data, ['name' => 1, 'slug' => 1, 'description' => 1]))->save();
            $this->syncPermissions($role, $permissionSlugs);

            return $role;
        });
    }

    private function syncPermissions(Role $role, array $slugs): void
    {
        $ids = Permission::whereIn('slug', $slugs)->pluck('id');
        $role->permissions()->sync($ids);
    }
}
