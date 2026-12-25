<?php

namespace Modules\Leads\Enums;

enum ImportRowStatus: string
{
    case Added = 'added';
    case Duplicate = 'duplicate';
    case Review = 'review';
    case Invalid = 'invalid';

    /** The column of `lead_import_batches` that counts these rows. */
    public function countColumn(): string
    {
        return $this->value.'_count';
    }
}
