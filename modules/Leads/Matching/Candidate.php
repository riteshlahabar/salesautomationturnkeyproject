<?php

namespace Modules\Leads\Matching;

/**
 * Something a new row can be the same as: a stored business, or an earlier row of the file.
 */
final class Candidate
{
    /**
     * @param  array<string, string|null>  $values  mobile, email and the match keys
     * @param  int|null  $businessId  filled in later for a row that is saved in this run
     */
    public function __construct(
        public readonly string $name,
        public readonly array $values,
        public ?int $businessId = null,
        public readonly ?int $rowNumber = null,
    ) {}

    /** The number of its row while that waits for review, so it is no business yet. */
    public function waitingRow(): ?int
    {
        return $this->businessId === null ? $this->rowNumber : null;
    }

    public function label(): string
    {
        return '"'.$this->name.'"'.($this->rowNumber === null ? '' : " (row {$this->rowNumber} of this file)");
    }
}
