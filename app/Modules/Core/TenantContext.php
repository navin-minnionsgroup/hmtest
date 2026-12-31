<?php

namespace App\Modules\Core;

/**
 * Request/job-scoped tenant + property context.
 * Set by ResolveTenantProperty middleware (web) or explicitly in jobs/tests.
 */
class TenantContext
{
    public static ?int $tenantId = null;

    public static ?int $propertyId = null;

    public static bool $bypass = false;

    public static function set(?int $tenantId, ?int $propertyId = null): void
    {
        static::$tenantId = $tenantId;
        static::$propertyId = $propertyId;
    }

    public static function clear(): void
    {
        static::$tenantId = null;
        static::$propertyId = null;
        static::$bypass = false;
    }
}
