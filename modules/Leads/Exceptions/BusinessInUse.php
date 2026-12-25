<?php

namespace Modules\Leads\Exceptions;

use Modules\Shared\Exceptions\ActionRefused;
use Throwable;

class BusinessInUse extends ActionRefused
{
    /**
     * @param  list<string>  $usedIn
     */
    public function __construct(array $usedIn = [], ?Throwable $previous = null)
    {
        $where = $usedIn === [] ? 'in use' : 'used in '.implode(', ', $usedIn);

        parent::__construct("This business is {$where}, so it cannot be deleted. Switch it off instead.", previous: $previous);
    }
}
