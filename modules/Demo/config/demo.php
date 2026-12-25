<?php

return [
    // The portal takes one HTML text of at most 5 MB.
    'max_bytes' => 5 * 1024 * 1024,

    // How often the AI may repair a demo that failed its test. Each time is charged.
    'max_repairs' => 2,

    'made_by' => 'Turnkey',

    // Whole words that must never be on a page for a client, in capital or small letters.
    'forbidden_words' => [
        'cost', 'costs', 'costing', 'margin', 'margins', 'markup', 'price', 'prices', 'priced', 'pricing',
        'man-days', 'man-hours', 'developer hours', 'database', 'api', 'apis', 'source code', 'backend',
        'laravel', 'postgresql', 'mysql', 'live data',
    ],
];
