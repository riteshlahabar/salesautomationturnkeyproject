<?php

namespace Modules\Ai\Data;

final readonly class AiRequest
{
    /**
     * @param  string  $task  Setting key that picks the model, e.g. "research" or "score"
     * @param  array<string, mixed>  $schema  JSON schema of the answer
     */
    public function __construct(
        public string $task,
        public string $promptVersion,
        public string $system,
        public string $input,
        public array $schema,
        public ?int $businessId = null,
    ) {}
}
