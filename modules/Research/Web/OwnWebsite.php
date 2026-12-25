<?php

namespace Modules\Research\Web;

/** We may read the business's own website, not its pages on social networks, directories or shops. */
class OwnWebsite
{
    /** @throws PageNotRead */
    public function check(string $host): void
    {
        foreach (config('research.website.not_own') as $domain) {
            if ($host === $domain || str_ends_with($host, ".{$domain}")) {
                throw new PageNotRead("The address is a page on {$domain}, not the business's own website.");
            }
        }
    }
}
