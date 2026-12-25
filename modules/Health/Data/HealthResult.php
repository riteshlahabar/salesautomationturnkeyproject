<?php

namespace Modules\Health\Data;

/** The text goes to the screen and the log: numbers only, no names, addresses or error messages. */
final readonly class HealthResult
{
    public function __construct(public bool $isOk, public string $text) {}
}
