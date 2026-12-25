<?php

return [
    // Address of the portal without /api, for example https://portal.example.com. Https only, except on localhost.
    'url' => env('INTENTSCORE_URL'),
    'token' => env('INTENTSCORE_TOKEN'),

    'connect_timeout_seconds' => 10,
    'timeout_seconds' => 60,

    // Extra tries after a 429, a 5xx or a failed connection. Safe: the portal keeps one proposal per external id.
    'retries' => 2,
    'longest_retry_wait_seconds' => 10,

    // Longer than one sending with all its tries, so a second sending never starts in between.
    'sending_lock_seconds' => 240,
    'sending_lock_wait_seconds' => 30,

    // Per run. The rest follows in the next run, a few minutes later.
    'pages_per_run' => 20,
    'refreshes_per_run' => 50,
];
