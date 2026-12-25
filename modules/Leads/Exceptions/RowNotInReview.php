<?php

namespace Modules\Leads\Exceptions;

use Modules\Shared\Exceptions\ActionRefused;

class RowNotInReview extends ActionRefused
{
    public function __construct()
    {
        parent::__construct('This row is not waiting for review any more.');
    }
}
