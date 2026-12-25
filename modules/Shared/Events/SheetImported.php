<?php

namespace Modules\Shared\Events;

use Modules\Shared\Sheets\ImportResult;

class SheetImported
{
    public function __construct(
        public readonly string $title,
        public readonly string $fileName,
        public readonly ImportResult $result,
    ) {}
}
