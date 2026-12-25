<?php

namespace Modules\Ai\Data;

/** Prices in nano-USD per token, so a cost is always a whole number. */
final readonly class ModelPrice
{
    /** @param  array{above_tokens: int, input: int, output: int}|null  $longPrompt */
    public function __construct(
        public int $input,
        public int $output,
        public ?array $longPrompt = null,
    ) {}

    public function cost(int $inputTokens, int $outputTokens): int
    {
        $isLong = $this->longPrompt !== null && $inputTokens > $this->longPrompt['above_tokens'];

        return $inputTokens * ($isLong ? $this->longPrompt['input'] : $this->input)
            + $outputTokens * ($isLong ? $this->longPrompt['output'] : $this->output);
    }
}
