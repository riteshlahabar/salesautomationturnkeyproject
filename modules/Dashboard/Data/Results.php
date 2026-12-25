<?php

namespace Modules\Dashboard\Data;

/** Proposals that became won or lost in a time. Money is in paise. */
final readonly class Results
{
    /** @param  list<Count>  $lostReasons */
    public function __construct(
        public int $won,
        public int $dealValue,
        public int $advance,
        public int $lost,
        public array $lostReasons,
    ) {}
}
