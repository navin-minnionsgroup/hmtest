<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AiOSELL integration driver
    |--------------------------------------------------------------------------
    | 'mock' (default): deterministic in-process adapter used for local
    | development and all automated tests. No network calls are made.
    | 'http': live adapter — NOT YET IMPLEMENTED against the real API.
    | It must be built from the official AiOSELL documentation (endpoints,
    | auth scheme, payloads, webhook signatures) once supplied. See
    | HttpAiOSELLClient for the unverified-method markers.
    */
    'driver' => env('AIOSELL_DRIVER', 'mock'),

    // Days of inventory/rates pushed on each sync.
    'sync_days' => (int) env('AIOSELL_SYNC_DAYS', 60),
];
