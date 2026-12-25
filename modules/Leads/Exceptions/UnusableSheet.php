<?php

namespace Modules\Leads\Exceptions;

use DomainException;

/**
 * The file cannot be imported at all. The messages are written for the user.
 */
class UnusableSheet extends DomainException
{
    /**
     * @param  non-empty-list<string>  $problems
     */
    public function __construct(public readonly array $problems)
    {
        parent::__construct(implode(' ', $problems));
    }
}
