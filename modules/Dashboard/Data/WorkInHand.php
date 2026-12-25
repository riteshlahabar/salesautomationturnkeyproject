<?php

namespace Modules\Dashboard\Data;

final readonly class WorkInHand
{
    /**
     * @param  list<Count>  $waiting  For a person
     * @param  list<Count>  $running  The app is busy with it
     */
    public function __construct(public array $waiting, public array $running) {}
}
