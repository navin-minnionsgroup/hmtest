<?php

namespace App\Modules\Core\Models;

use App\Modules\Core\Models\Traits\Auditable;
use App\Modules\Core\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;

abstract class BaseModel extends Model
{
    use Auditable;

    protected bool $tenantScoped = true;

    public bool $propertyScoped = false;

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope);
    }
}
