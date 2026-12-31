<?php

namespace App\Modules\Notifications\Services\Channels;

use Illuminate\Support\Facades\Log;

/** Dev/default WhatsApp driver: records the message instead of calling the WhatsApp API. */
class LogWhatsAppProvider implements WhatsAppProvider
{
    public function name(): string
    {
        return 'log';
    }

    public function send(string $to, string $message, ?string $template = null): array
    {
        Log::info('[whatsapp:log] to '.$to.' template='.($template ?? 'none').': '.$message);

        return ['success' => true, 'error' => null];
    }
}
