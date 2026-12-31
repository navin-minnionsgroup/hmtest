<?php

namespace App\Modules\Notifications\Services\Channels;

/** SMS provider abstraction (spec §22). Swap LogSmsProvider for a real provider (MSG91, Twilio…) later. */
interface SmsProvider
{
    public function name(): string;

    /** @return array{success: bool, error: ?string} */
    public function send(string $to, string $message): array;
}
