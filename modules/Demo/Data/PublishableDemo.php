<?php

namespace Modules\Demo\Data;

/** A tested demo that may be sent to the client. */
final readonly class PublishableDemo
{
    public function __construct(
        public int $versionId,
        public int $version,
        public string $html,
    ) {}
}
