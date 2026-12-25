<?php

/*
 * How many days technical records are kept. Empty = kept for ever, which is the default.
 * Prices, versions, evidence and approvals are never deleted, whatever is set here.
 */
return [
    'days' => [
        // Login, logout and failed login.
        'sign_ins' => env('RETENTION_SIGN_IN_DAYS'),
        // AI runs without a usable answer. Runs that made something are history and stay.
        'ai_runs' => env('RETENTION_AI_RUN_DAYS'),
        // Uploaded business lists that stayed behind after a crash. Normally a file goes as soon as it is read.
        'upload_files' => env('RETENTION_UPLOAD_FILE_DAYS'),
    ],

    'batch_size' => 500,
];
