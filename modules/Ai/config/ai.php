<?php

/*
 * Prices are in nano-USD (one billionth of a US dollar) per token, so every cost is a whole number.
 * Example: $0.10 per million tokens = 100 nano-USD per token.
 * Checked on 25/12/2026: https://platform.claude.com/docs/en/about-claude/pricing
 */
$cheap = env('AI_MODEL_CHEAP') ?: 'claude-haiku-5-5';
$strong = env('AI_MODEL_STRONG') ?: 'claude-sonnet-5-6';

return [
    'api_key' => env('ANTHROPIC_API_KEY'),
    'url' => 'https://api.anthropic.com/v1/messages',
    'version' => '2026-10-21',

    // Whole US cents for one calendar month (Asia/Kolkata). Empty or 0 means no calls at all.
    'monthly_limit_usd_cents' => env('AI_MONTHLY_LIMIT_USD_CENTS'),

    'connect_timeout_seconds' => 10,
    'timeout_seconds' => 420,

    // Extra tries after a 408, 409, 429, 5xx or a failed connection. These are not charged.
    'retries' => 2,
    'longest_retry_wait_seconds' => 30,

    // How often one question may be asked when the answer is cut off or does not fit the schema.
    // Each time is charged.
    'answer_attempts' => 2,

    'tasks' => [
        'extract' => ['model' => $cheap, 'effort' => 'low', 'max_tokens' => 12000],
        'research' => ['model' => $strong, 'effort' => 'medium', 'max_tokens' => 16000],
        'score' => ['model' => $cheap, 'effort' => 'medium', 'max_tokens' => 8000],
        // One long answer: needs, modules with hours, and the specification of the demo.
        'solution' => ['model' => $strong, 'effort' => 'medium', 'max_tokens' => 24000],
        'demo' => ['model' => $strong, 'effort' => 'medium', 'max_tokens' => 24000],
        'proposal' => ['model' => $strong, 'effort' => 'medium', 'max_tokens' => 12000],
        'demo_repair' => ['model' => $cheap, 'effort' => 'medium', 'max_tokens' => 16000],
    ],

    // A model must be listed here before a task can use it.
    'models' => [
        'claude-haiku-5-5' => [
            'input' => 100,
            'output' => 500,
            // Dearer price for the whole request once the prompt is longer than this.
            'long_prompt' => ['above_tokens' => 100000, 'input' => 500, 'output' => 2500],
        ],
        'claude-sonnet-5-6' => ['input' => 2000, 'output' => 10000],
        'claude-opus-5-6' => ['input' => 4000, 'output' => 20000],
    ],
];
