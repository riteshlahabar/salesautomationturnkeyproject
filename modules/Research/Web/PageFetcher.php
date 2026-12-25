<?php

namespace Modules\Research\Web;

use Carbon\CarbonImmutable;

/** Reads one web page or style file, only when it is the business's own website and its robots.txt allows it. */
class PageFetcher
{
    /** @var array<string, RobotsRules> */
    private array $robots = [];

    public function __construct(
        private readonly RedirectFollower $follower,
        private readonly OwnWebsite $ownWebsite,
    ) {}

    /** @throws PageNotRead */
    public function fetch(string $url, CarbonImmutable $deadline): WebResponse
    {
        $response = $this->get($url, $deadline);

        if (! str_starts_with($response->contentType, 'text/html') && ! str_starts_with($response->contentType, 'application/xhtml+xml')) {
            throw new PageNotRead('The address is not a web page.');
        }

        return $response;
    }

    /** @throws PageNotRead */
    public function fetchStyle(string $url, CarbonImmutable $deadline): WebResponse
    {
        $response = $this->get($url, $deadline);

        if (! str_starts_with($response->contentType, 'text/css')) {
            throw new PageNotRead('The address is not a style file.');
        }

        return $response;
    }

    private function get(string $url, CarbonImmutable $deadline): WebResponse
    {
        $response = $this->follower->get($url, $deadline, fn (SafeTarget $target) => $this->stopWhenNotAllowed($target, $deadline));

        if ($response->status !== 200) {
            throw new PageNotRead("The website answered with error {$response->status}.");
        }

        return $response;
    }

    private function stopWhenNotAllowed(SafeTarget $target, CarbonImmutable $deadline): void
    {
        $this->ownWebsite->check($target->host);
        $this->robots[$target->origin] ??= $this->rules($target->origin, $deadline);
        $path = substr($target->url, strlen($target->origin));

        if (! $this->robots[$target->origin]->allows($path)) {
            throw new PageNotRead('The website does not allow automatic reading (robots.txt).');
        }
    }

    /**
     * A missing file allows everything; a server error or no answer allows nothing (RFC 9309).
     *
     * @throws PageNotRead
     */
    private function rules(string $origin, CarbonImmutable $deadline): RobotsRules
    {
        $response = $this->follower->get("{$origin}/robots.txt", $deadline);

        if ($response->status >= 500) {
            throw new PageNotRead("The website's robots.txt answered with error {$response->status}.");
        }

        return new RobotsRules(
            $response->status === 200 ? $response->body : '',
            explode('/', config('research.website.user_agent'))[0],
        );
    }
}
