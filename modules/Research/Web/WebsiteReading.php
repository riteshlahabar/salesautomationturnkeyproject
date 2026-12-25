<?php

namespace Modules\Research\Web;

final readonly class WebsiteReading
{
    /**
     * @param  list<ReadPage>  $pages  The home page first; empty when nothing could be read
     * @param  list<string>  $limitations  What could not be read, and why
     * @param  list<string>  $colours  Its main colours as hex values, the most used first
     */
    public function __construct(
        public array $pages,
        public array $limitations,
        public array $colours = [],
    ) {}
}
