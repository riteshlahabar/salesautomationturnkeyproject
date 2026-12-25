<?php

namespace Modules\Research\Web;

/** What a page says about its own look. Only colours are ever taken from it. */
final readonly class PageStyle
{
    /**
     * @param  string  $themeColour  As the page gives it to the browser, or empty
     * @param  string  $css  The styles written in the page itself
     * @param  list<string>  $sheets  Full addresses of its style files
     */
    public function __construct(
        public string $themeColour,
        public string $css,
        public array $sheets,
    ) {}
}
