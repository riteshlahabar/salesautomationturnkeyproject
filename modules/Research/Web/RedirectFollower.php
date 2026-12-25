<?php

namespace Modules\Research\Web;

use Carbon\CarbonImmutable;
use Closure;
use GuzzleHttp\Psr7\Exception\MalformedUriException;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;

/** Follows redirects by hand, because every new address must pass the same checks as the first. */
class RedirectFollower
{
    public function __construct(
        private readonly UrlGuard $guard,
        private readonly PinnedHttp $http,
    ) {}

    /**
     * @param  Closure(SafeTarget): void|null  $beforeEach  Extra check for each address
     *
     * @throws PageNotRead
     */
    public function get(string $url, CarbonImmutable $deadline, ?Closure $beforeEach = null): WebResponse
    {
        for ($redirects = 0; $redirects <= config('research.website.max_redirects'); $redirects++) {
            $target = $this->guard->check($url);
            $beforeEach?->__invoke($target);
            $response = $this->http->get($target, $deadline);

            if ($response->status < 300 || $response->status > 399 || $response->location === null) {
                return $response;
            }

            try {
                $url = (string) UriResolver::resolve(new Uri($target->url), new Uri($response->location))->withFragment('');
            } catch (MalformedUriException) {
                throw new PageNotRead('The website redirects to an address that cannot be read.');
            }
        }

        throw new PageNotRead('The website redirects too many times.');
    }
}
