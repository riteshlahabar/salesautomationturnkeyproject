<?php

namespace Modules\Dashboard\Data;

/** Rows of uploaded files. */
final readonly class UploadTotals
{
    public function __construct(public int $rows, public int $added, public int $duplicates) {}
}
