<?php

namespace Modules\Leads\Exceptions;

use DomainException;

class RowNotInReview extends DomainException
{
    public function __construct()
    {
        parent::__construct('This row is not waiting for review any more.');
    }
}
