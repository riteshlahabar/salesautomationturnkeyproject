<?php

namespace Modules\Leads\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ImportRowStatus: string implements HasColor, HasLabel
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

    public function getLabel(): string
    {
        return match ($this) {
            self::Added => 'Added',
            self::Duplicate => 'Duplicate',
            self::Review => 'To review',
            self::Invalid => 'Wrong',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Added => 'success',
            self::Duplicate => 'gray',
            self::Review => 'warning',
            self::Invalid => 'danger',
        };
    }
}
