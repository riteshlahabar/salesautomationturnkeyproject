<?php

namespace Modules\Shared\Sheets;

use RuntimeException;

/**
 * The file was refused and nothing was saved. Every message is written for the user.
 */
class ImportFailed extends RuntimeException
{
    /**
     * @param  non-empty-list<string>  $errors
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct($errors[0]);
    }
}
