<?php

namespace Modules\Research\Web;

final readonly class WebResponse
{
    public function __construct(
        public string $url,
        public int $status,
        public string $contentType,
        public ?string $location,
        public string $body,
    ) {}
}
