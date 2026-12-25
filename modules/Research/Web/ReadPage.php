<?php

namespace Modules\Research\Web;

use Carbon\CarbonImmutable;

/** One page of the business's website, as we read it. */
final readonly class ReadPage
{
    /** @param  list<string>  $links  Full addresses, also mailto: and tel: */
    public function __construct(
        public string $url,
        public ?string $title,
        public string $text,
        public array $links,
        public bool $isMadeForPhones,
        public bool $hasForm,
        public CarbonImmutable $fetchedAt,
        public PageStyle $style,
    ) {}
}
