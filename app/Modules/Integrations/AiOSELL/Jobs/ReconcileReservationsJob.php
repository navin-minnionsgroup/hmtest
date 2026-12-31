<?php

namespace App\Modules\Integrations\AiOSELL\Jobs;

use App\Modules\Core\TenantContext;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLConnection;
use App\Modules\Integrations\AiOSELL\Services\AiOSELLReconciliationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ReconcileReservationsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function __construct(public int $connectionId) {}

    public function handle(AiOSELLReconciliationService $service): void
    {
        $connection = AiOSELLConnection::withoutGlobalScopes()->find($this->connectionId);
        if (! $connection) {
            return;
        }
        TenantContext::set($connection->tenant_id, $connection->property_id);
        try {
            $service->reconcile($connection);
        } finally {
            TenantContext::clear();
        }
    }
}
