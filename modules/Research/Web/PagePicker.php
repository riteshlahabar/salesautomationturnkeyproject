<?php

namespace Modules\Research\Web;

/** Chooses the few pages that say most about a business: one of each kind first. */
class PagePicker
{
    private const KINDS = [
        '/about|company|profile|who-we-are/i',
        '/product|service|shop|store|catalog|menu|solution|treatment|course|room/i',
        '/contact|reach-us|location|branch/i',
        '/order|book|appointment|enquir|inquir|quote|dealer|distributor/i',
        '/client|customer|project|portfolio|gallery|career/i',
    ];

    /**
     * @param  list<string>  $links
     * @return list<string>
     */
    public function pick(string $homeUrl, array $links, int $count): array
    {
        $links = $this->sameWebsite($homeUrl, $links);
        $picked = [];

        foreach (self::KINDS as $kind) {
            foreach ($links as $link) {
                if (! in_array($link, $picked, true) && preg_match($kind, (string) parse_url($link, PHP_URL_PATH)) === 1) {
                    $picked[] = $link;
                    break;
                }
            }
        }

        return array_slice(array_values(array_unique([...$picked, ...$links])), 0, $count);
    }

    /**
     * @param  list<string>  $links
     * @return list<string>
     */
    private function sameWebsite(string $homeUrl, array $links): array
    {
        $home = $this->key($homeUrl);
        $found = [];

        foreach ($links as $link) {
            $isPage = preg_match('/\.(?!html?$|php$|aspx?$|jsp$)[a-z0-9]{2,5}$/i', (string) parse_url($link, PHP_URL_PATH)) !== 1;

            if ($isPage && $this->host($link) === $this->host($homeUrl) && $this->key($link) !== $home) {
                $found[$this->key($link)] ??= $link;
            }
        }

        return array_values($found);
    }

    private function host(string $url): string
    {
        return preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST)));
    }

    private function key(string $url): string
    {
        $path = preg_replace('~/(?:index\.\w+)?$~i', '', (string) parse_url($url, PHP_URL_PATH));

        return $this->host($url).$path.'?'.parse_url($url, PHP_URL_QUERY);
    }
}
