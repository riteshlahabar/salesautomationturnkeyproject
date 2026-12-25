<?php

namespace Modules\Ai\Services;

use Modules\Ai\Data\AiTask;
use Modules\Ai\Data\ModelPrice;
use Modules\Ai\Exceptions\AiLimitReached;
use Modules\Ai\Exceptions\AiNotConfigured;

class AiSettings
{
    private const NANO_USD_PER_CENT = 10_000_000;

    public function apiKey(): string
    {
        $key = trim((string) config('ai.api_key'));

        // A key that cannot be sent as a header would come back in full in the error message.
        return preg_match('/\A[\x21-\x7E]+\z/', $key) === 1
            ? $key
            : throw new AiNotConfigured('ANTHROPIC_API_KEY is missing or wrong in .env.');
    }

    public function monthlyLimitNanoUsd(): int
    {
        $cents = filter_var(config('ai.monthly_limit_usd_cents'), FILTER_VALIDATE_INT);

        if ($cents === false || $cents <= 0) {
            throw new AiLimitReached('AI_MONTHLY_LIMIT_USD_CENTS is not set in .env, so no AI calls are made.');
        }

        return $cents * self::NANO_USD_PER_CENT;
    }

    public function task(string $name): AiTask
    {
        $task = config('ai.tasks')[$name]
            ?? throw new AiNotConfigured("AI task \"{$name}\" is not in config/ai.php.");
        $price = config('ai.models')[$task['model']]
            ?? throw new AiNotConfigured("AI model \"{$task['model']}\" has no price in config/ai.php.");

        return new AiTask(
            $task['model'],
            $task['effort'] ?? null,
            $task['max_tokens'],
            new ModelPrice($price['input'], $price['output'], $price['long_prompt'] ?? null),
        );
    }
}
