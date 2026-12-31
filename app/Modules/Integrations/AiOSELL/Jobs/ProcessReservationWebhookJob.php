<?php

namespace App\Modules\Integrations\AiOSELL\Jobs;

use App\Modules\Integrations\AiOSELL\Models\AiOSELLEventLog;
use App\Modules\Integrations\AiOSELL\Services\AiOSELLReservationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessReservationWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function __construct(public int $eventLogId) {}

    public function handle(AiOSELLReservationService $service): void
    {
        $event = AiOSELLEventLog::withoutGlobalScopes()->find($this->eventLogId);
        if ($event) {
            $service->process($event);
        }
    }
}
