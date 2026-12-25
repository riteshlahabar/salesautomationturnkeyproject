<?php

namespace Modules\Ai\Data;

final readonly class AiTask
{
    public function __construct(
        public string $model,
        public ?string $effort,
        public int $maxTokens,
        public ModelPrice $price,
    ) {}
}
