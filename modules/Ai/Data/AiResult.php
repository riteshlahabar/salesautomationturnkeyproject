<?php

namespace Modules\Ai\Data;

final readonly class AiResult
{
    /** @param  array<string, mixed>  $data  Answer, already checked against the schema */
    public function __construct(
        public array $data,
        public int $usageId,
    ) {}
}
