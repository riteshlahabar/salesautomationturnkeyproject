<?php

namespace Modules\Leads\Data;

final readonly class ListOptions
{
    public const int MAX_PER_PAGE = 100;

    public int $perPage;

    /**
     * @param  string|null  $sort  column name; the list's own order is used for an unknown one
     */
    public function __construct(
        public ?string $sort = null,
        public bool $descending = false,
        int $perPage = 25,
        public ?int $page = null,
    ) {
        $this->perPage = max(1, min(self::MAX_PER_PAGE, $perPage));
    }
}
