<?php

namespace App\Modules\Integrations\AiOSELL\Jobs;

use App\Modules\Core\TenantContext;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLConnection;
use App\Modules\Integrations\AiOSELL\Services\AiOSELLInventoryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncInventoryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @return int[] seconds between retries (exponential backoff) */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function __construct(public int $connectionId) {}

    public function handle(AiOSELLInventoryService $service): void
    {
        $connection = AiOSELLConnection::withoutGlobalScopes()->find($this->connectionId);
        if (! $connection) {
            return;
        }
        TenantContext::set($connection->tenant_id, $connection->property_id);
        try {
            $service->syncInventory($connection);
        } finally {
            TenantContext::clear();
        }
    }
}
