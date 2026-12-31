<?php

namespace App\Modules\Core\Scopes;

use App\Modules\Core\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (TenantContext::$bypass) {
            return;
        }

        $user = auth()->user();
        if ($user && ($user->is_saas_admin ?? false)) {
            return;
        }

        $tenantId = $user?->tenant_id ?? TenantContext::$tenantId;
        if ($tenantId) {
            $column = $model->getTable().'.tenant_id';
            if (property_exists($model, 'tenantScopeAllowsNull') && $model->tenantScopeAllowsNull) {
                $builder->where(fn ($q) => $q->where($column, (int) $tenantId)->orWhereNull($column));
            } else {
                $builder->where($column, (int) $tenantId);
            }
        }

        if (property_exists($model, 'propertyScoped') && $model->propertyScoped) {
            $propertyId = TenantContext::$propertyId;
            if ($propertyId) {
                $builder->where($model->getTable().'.property_id', (int) $propertyId);
            }
        }
    }
}
