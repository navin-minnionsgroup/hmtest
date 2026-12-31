<?php

namespace App\Modules\Notifications\Services\Channels;

/** WhatsApp Business API provider abstraction (spec §22). Swap LogWhatsAppProvider for the official API later. */
interface WhatsAppProvider
{
    public function name(): string;

    /** @return array{success: bool, error: ?string} */
    public function send(string $to, string $message, ?string $template = null): array;
}
