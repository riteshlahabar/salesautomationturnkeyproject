<?php

namespace Modules\Dashboard\Data;

/** A named number, with its list when there is one. */
final readonly class Count
{
    public function __construct(public string $label, public int $number, public ?string $url = null) {}
}
