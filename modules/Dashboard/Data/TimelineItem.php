<?php

namespace Modules\Dashboard\Data;

use DateTimeInterface;

/** Something that happened with a client. The texts can come from a visitor: always escape them. */
final readonly class TimelineItem
{
    public function __construct(public DateTimeInterface $time, public string $title, public string $detail = '') {}
}
