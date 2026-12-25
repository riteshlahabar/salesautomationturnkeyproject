<?php

namespace Modules\Health\Contracts;

use Modules\Health\Data\HealthResult;

interface HealthCheck
{
    /** One word: shown in the answer and used with --only. */
    public function name(): string;

    /** May throw: the command then shows "cannot be checked" and never the message, which can hold private data. */
    public function run(): HealthResult;
}
