<?php

namespace Modules\Ai\Exceptions;

use RuntimeException;

/** Used inside the Ai module only: carries what the usage log needs next to the real error. */
final class CallFailed extends RuntimeException
{
    public function __construct(
        public readonly AiException $reason,
        public readonly int $retries,
        public readonly bool $mayBeCharged = false,
    ) {
        parent::__construct($reason->getMessage());
    }
}
