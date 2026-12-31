<?php

namespace App\Modules\Core\Services;

use App\Modules\Audit\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AuditService
{
    public static function log(string $action, Model $model, ?array $old = null, ?array $new = null): void
    {
        if ($model instanceof AuditLog || ! Schema::hasTable('audit_logs')) {
            return;
        }

        try {
            $attrs = $model->getAttributes();
            AuditLog::withoutEvents(fn () => AuditLog::create([
                'tenant_id' => $attrs['tenant_id'] ?? auth()->user()?->tenant_id,
                'property_id' => $attrs['property_id'] ?? null,
                'user_id' => auth()->id(),
                'action' => $action,
                'entity_type' => get_class($model),
                'entity_id' => $model->getKey(),
                'old_values' => $old,
                'new_values' => $new,
                'ip_address' => request()?->ip(),
            ]));
        } catch (\Throwable) {
            // Auditing must never break the primary operation.
        }
    }
}
