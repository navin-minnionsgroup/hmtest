<?php

namespace App\Modules\Notifications\Services\Channels;

use Illuminate\Support\Facades\Log;

/** Dev/default SMS driver: records the message instead of calling a network provider. */
class LogSmsProvider implements SmsProvider
{
    public function name(): string
    {
        return 'log';
    }

    public function send(string $to, string $message): array
    {
        Log::info('[sms:log] to '.$to.': '.$message);

        return ['success' => true, 'error' => null];
    }
}
