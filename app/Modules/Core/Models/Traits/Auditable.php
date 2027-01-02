<?php

namespace App\Modules\Core\Models\Traits;

use App\Modules\Core\Services\AuditService;

trait Auditable
{
    protected static function bootAuditable(): void
    {
        static::created(function ($model) {
            AuditService::log('created', $model, null, self::auditableAttributes($model));
        });
        static::updated(function ($model) {
            $changes = [];
            foreach ($model->getChanges() as $key => $value) {
                if (! in_array($key, ['updated_at'], true)) {
                    $changes[$key] = $value;
                }
            }
            if ($changes !== []) {
                AuditService::log('updated', $model, null, self::auditableAttributes($model, $changes));
            }
        });
        static::deleted(function ($model) {
            $action = method_exists($model, 'trashed') && $model->trashed() ? 'deleted' : 'force_deleted';
            AuditService::log($action, $model, self::auditableAttributes($model), null);
        });
    }

    private static function auditableAttributes($model, ?array $only = null): array
    {
        $hidden = ['password', 'remember_token'];
        $values = $only ?? $model->getAttributes();

        return collect($values)->except($hidden)->toArray();
    }
}
