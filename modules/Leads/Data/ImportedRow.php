<?php

namespace Modules\Leads\Data;

/**
 * One checked row of the file.
 */
final readonly class ImportedRow
{
    /**
     * @param  array<string, string|null>  $data  clean values of all 13 fields
     * @param  array<string, string>  $problems  field => message, empty when the row is fine
     */
    public function __construct(
        public int $number,
        public array $data,
        public array $problems,
    ) {}
}
