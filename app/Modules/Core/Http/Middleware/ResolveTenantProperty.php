<?php

namespace App\Modules\Core\Http\Middleware;

use App\Modules\Core\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantProperty
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user) {
            if ($user->is_saas_admin && ! $user->tenant_id) {
                TenantContext::$bypass = true;
            } else {
                TenantContext::$tenantId = $user->tenant_id;
            }

            // Resolve current property: session choice (validated) or first accessible.
            $propertyId = session('current_property_id');
            if ($propertyId && $user->hasAccessToProperty((int) $propertyId)) {
                TenantContext::$propertyId = (int) $propertyId;
            } else {
                $first = $user->accessibleProperties()->oldest('id')->first();
                TenantContext::$propertyId = $first?->id;
                if ($first) {
                    session(['current_property_id' => $first->id]);
                }
            }
        }

        try {
            return $next($request);
        } finally {
            TenantContext::clear();
        }
    }
}
