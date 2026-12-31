<?php

namespace App\Modules\Integrations\AiOSELL\Services;

class AiOSELLClientFactory
{
    public static function make(): AiOSELLClient
    {
        return config('aiosell.driver') === 'http'
            ? new HttpAiOSELLClient
            : new MockAiOSELLClient;
    }
}
