<?php

namespace Modules\Ai\Data;

final readonly class ClaudeReply
{
    public function __construct(
        public string $stopReason,
        public string $text,
        public ?int $inputTokens,
        public ?int $outputTokens,
        public ?string $refusalCategory,
        public int $retries,
    ) {}
}
