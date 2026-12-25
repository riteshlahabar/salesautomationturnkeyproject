<?php

namespace Modules\Shared\Support;

/**
 * For enums with HasLabel: "verified_fact" is shown as "Verified fact".
 */
trait LabelFromValue
{
    public function getLabel(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
