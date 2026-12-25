<?php

namespace Modules\Dashboard\Data;

/** Both texts can hold words of visitors, uploads or the AI: always escape them on a screen. */
final readonly class NextAction
{
    public function __construct(public string $title, public string $reason, public ?string $url = null) {}
}
