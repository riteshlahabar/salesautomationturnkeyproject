<?php

namespace Modules\Research\Web;

use Carbon\CarbonImmutable;
use Illuminate\Support\Sleep;

/**
 * The main colours of a website, taken from its home page and at most a few of its own style files.
 * They are read in the same visit, with the same checks and limits as a page. Nothing else is kept from them.
 */
class WebsiteColourReader
{
    /** Kits and add-ons say little about the brand. */
    private const KITS = '/bootstrap|tailwind|awesome|icon|font|swiper|slick|owl|animate|aos|lightbox|fancybox|jquery|plugins|wp-includes|elementor-frontend/i';

    private const MAIN_FILES = '/style|main|theme|custom|global|app|site/i';

    public function __construct(private readonly StyleColours $colours) {}

    /**
     * @param  PageFetcher  $fetcher  The one that read the pages: it knows the robots.txt already
     * @return list<string> Hex values, the most used first
     */
    public function read(ReadPage $home, PageFetcher $fetcher, CarbonImmutable $deadline): array
    {
        $css = $home->style->css;

        foreach ($this->pick($home) as $address) {
            Sleep::for(config('research.website.pause_seconds'))->seconds();

            try {
                $css .= "\n".$fetcher->fetchStyle($address, $deadline)->body;
            } catch (PageNotRead) {
                // Colours are only nice to have: without this file the page's own ones are used.
                continue;
            }
        }

        return $this->colours->find($home->style->themeColour, $css);
    }

    /** @return list<string> */
    private function pick(ReadPage $home): array
    {
        $own = array_filter($home->style->sheets, fn (string $address): bool => $this->host($address) === $this->host($home->url)
            && preg_match(self::KITS, (string) parse_url($address, PHP_URL_PATH)) !== 1);
        [$main, $others] = collect($own)->partition(fn (string $address): bool => preg_match(self::MAIN_FILES, basename((string) parse_url($address, PHP_URL_PATH))) === 1);

        return $main->concat($others)->take(config('research.website.max_style_files'))->values()->all();
    }

    private function host(string $url): string
    {
        return (string) preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST)));
    }
}
