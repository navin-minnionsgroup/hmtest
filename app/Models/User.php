<?php

namespace App\Models;

use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Roles\Models\Role;
use App\Modules\Roles\Models\UserPropertyAccess;
use App\Modules\SaaS\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'tenant_id', 'is_saas_admin', 'status', 'name', 'email', 'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_saas_admin' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')->withPivot('tenant_id');
    }

    public function propertyAccess(): HasMany
    {
        return $this->hasMany(UserPropertyAccess::class);
    }

    public function accessibleProperties()
    {
        if ($this->is_saas_admin) {
            return HotelProperty::withoutGlobalScopes();
        }
        if (! $this->tenant_id) {
            return HotelProperty::whereRaw('1=0');
        }
        $ids = $this->propertyAccess()->where('tenant_id', $this->tenant_id)->pluck('property_id');

        return HotelProperty::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant_id)
            ->whereIn('id', $ids);
    }

    public function hasAccessToProperty(int $propertyId): bool
    {
        if ($this->is_saas_admin) {
            return true;
        }

        return $this->propertyAccess()
            ->where('property_id', $propertyId)
            ->where('tenant_id', $this->tenant_id)
            ->exists();
    }

    public function hasPermission(string $slug): bool
    {
        if ($this->is_saas_admin) {
            return true;
        }
        if (isset($this->_permissions)) {
            return $this->_permissions->contains($slug);
        }
        $this->_permissions = $this->resolvePermissions();

        return $this->_permissions->contains($slug);
    }

    private ?\Illuminate\Support\Collection $_permissions = null;

    private function resolvePermissions(): \Illuminate\Support\Collection
    {
        $roleIds = $this->roles()->pluck('roles.id');
        $propertyRoleIds = $this->propertyAccess()->whereNotNull('role_id')->pluck('role_id');
        $allRoleIds = $roleIds->merge($propertyRoleIds)->unique();

        if ($allRoleIds->isEmpty()) {
            return collect();
        }

        return Role::withoutGlobalScopes()
            ->whereIn('id', $allRoleIds)
            ->with('permissions')
            ->get()
            ->flatMap(fn ($role) => $role->permissions->pluck('slug'))
            ->unique()
            ->values();
    }

    public function forgetPermissionCache(): void
    {
        $this->_permissions = null;
    }
}
