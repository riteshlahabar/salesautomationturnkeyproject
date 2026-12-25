<?php

namespace Modules\IntentScore\Exceptions;

/** The proposal itself is wrong: found here before sending, or by the portal (422). */
class ProposalRefused extends PortalException
{
    /** @param  array<string, string>  $errors  Field => message */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('The proposal cannot be sent: '.implode(' ', $errors));
    }
}
