<?php

namespace Modules\Research\Web;

use Carbon\CarbonImmutable;
use GuzzleHttp\Psr7\Exception\MalformedUriException;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;

/** Reads the home page and a few other pages of one website, within the limits of the settings. */
class WebsiteReader
{
    private const LITTLE_TEXT = 200;

    /** @var list<string> */
    private array $limitations = [];

    public function __construct(
        private readonly PageFetcher $fetcher,
        private readonly PagePicker $picker,
        private readonly InjectionFilter $filter,
        private readonly WebsiteColourReader $colours,
    ) {}

    public function read(?string $website): WebsiteReading
    {
        $this->limitations = [];
        $addresses = $this->addresses((string) $website);

        if ($addresses === []) {
            return new WebsiteReading([], ['No website address was given, so nothing on the web was checked.']);
        }

        $deadline = CarbonImmutable::now()->addSeconds(config('research.website.total_seconds'));
        $home = $this->home($addresses, $deadline);

        if ($home === null) {
            return new WebsiteReading([], $this->limitations);
        }

        $pages = [$home];

        foreach ($this->picker->pick($home->url, $home->links, config('research.website.max_pages') - 1) as $url) {
            Sleep::for(config('research.website.pause_seconds'))->seconds();
            $page = $this->tryPage($url, $deadline);

            if ($page !== null && ! in_array($page->url, array_column($pages, 'url'), true)) {
                $pages[] = $page;
            }
        }

        if (mb_strlen(implode('', array_column($pages, 'text'))) < self::LITTLE_TEXT) {
            $this->limitations[] = 'The website shows almost no text without a browser, so little could be read.';
        }

        return new WebsiteReading($pages, array_values(array_unique($this->limitations)), $this->colours->read($home, $this->fetcher, $deadline));
    }

    /** @return list<string> Without http or https in front, https is tried first */
    private function addresses(string $website): array
    {
        $website = trim(preg_split('/[\s,;]+/', trim($website))[0] ?? '');

        if (! str_contains($website, '.')) {
            return [];
        }

        return preg_match('~^[a-z][a-z0-9+.-]*://~i', $website) === 1
            ? [$website]
            : ["https://{$website}", "http://{$website}"];
    }

    /** @param  list<string>  $addresses */
    private function home(array $addresses, CarbonImmutable $deadline): ?ReadPage
    {
        foreach ($addresses as $address) {
            $this->limitations = [];
            $page = $this->tryPage($address, $deadline);

            if ($page !== null) {
                return $page;
            }
        }

        return null;
    }

    private function tryPage(string $url, CarbonImmutable $deadline): ?ReadPage
    {
        try {
            return $this->page($this->fetcher->fetch($url, $deadline));
        } catch (PageNotRead $exception) {
            $this->limitations[] = 'Could not read '.Str::limit($url, 150).': '.$exception->getMessage();

            return null;
        }
    }

    private function page(WebResponse $response): ReadPage
    {
        $html = new HtmlPage($response->body, $response->contentType);
        $whole = $html->text();
        $clean = $this->filter->clean($whole);
        $text = mb_substr($clean, 0, config('research.website.max_characters'));

        if ($clean !== $whole) {
            $this->limitations[] = "Text meant for an AI was found on {$response->url} and left out.";
        }

        if ($text !== $clean) {
            $this->limitations[] = "Only the first part of {$response->url} was read, because the page is long.";
        }

        $style = $html->style();

        return new ReadPage(
            $response->url,
            $html->title() === null ? null : $this->filter->clean($html->title()),
            $text,
            $this->fullLinks($response->url, $html->links()),
            $html->isMadeForPhones(),
            $html->hasForm(),
            CarbonImmutable::now(),
            new PageStyle($style['colour'], $style['css'], $this->fullLinks($response->url, $style['sheets'])),
        );
    }

    /**
     * @param  list<string>  $links
     * @return list<string>
     */
    private function fullLinks(string $pageUrl, array $links): array
    {
        $full = [];

        foreach ($links as $link) {
            try {
                $full[] = (string) UriResolver::resolve(new Uri($pageUrl), new Uri($link))->withFragment('');
            } catch (MalformedUriException) {
                continue;
            }
        }

        return array_values(array_unique($full));
    }
}
