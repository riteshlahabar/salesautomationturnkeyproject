<?php

namespace Modules\Leads\Data;

final readonly class BusinessFilter
{
    /**
     * @param  string|null  $search  a business ID, or part of the name, contact person, mobile, email or website
     */
    public function __construct(
        public ?string $search = null,
        public ?string $businessType = null,
        public ?string $city = null,
        public ?string $state = null,
        public ?bool $isActive = null,
    ) {}
}
