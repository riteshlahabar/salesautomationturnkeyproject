<?php

namespace Modules\Research\Web;

/** Reads one web page, only when the website's robots.txt allows it. */
class PageFetcher
{
    /** @var array<string, RobotsRules> */
    private array $robots = [];

    public function __construct(private readonly RedirectFollower $follower) {}

    /** @throws PageNotRead */
    public function fetch(string $url): WebResponse
    {
        $response = $this->follower->get($url, $this->stopWhenNotAllowed(...));

        if ($response->status !== 200) {
            throw new PageNotRead("The website answered with error {$response->status}.");
        }

        if (! str_starts_with($response->contentType, 'text/html') && ! str_starts_with($response->contentType, 'application/xhtml+xml')) {
            throw new PageNotRead('The address is not a web page.');
        }

        return $response;
    }

    private function stopWhenNotAllowed(SafeTarget $target): void
    {
        $this->robots[$target->origin] ??= $this->rules($target->origin);
        $path = substr($target->url, strlen($target->origin));

        if (! $this->robots[$target->origin]->allows($path)) {
            throw new PageNotRead('The website does not allow automatic reading (robots.txt).');
        }
    }

    /** A missing file allows everything; a server error or no answer allows nothing (RFC 9309). */
    private function rules(string $origin): RobotsRules
    {
        try {
            $response = $this->follower->get("{$origin}/robots.txt");
        } catch (UnsafeUrl $exception) {
            throw $exception;
        } catch (PageNotRead) {
            return new RobotsRules("User-agent: *\nDisallow: /", '*');
        }

        $file = match (true) {
            $response->status === 200 => $response->body,
            $response->status < 500 => '',
            default => "User-agent: *\nDisallow: /",
        };

        return new RobotsRules($file, explode('/', config('research.website.user_agent'))[0]);
    }
}
