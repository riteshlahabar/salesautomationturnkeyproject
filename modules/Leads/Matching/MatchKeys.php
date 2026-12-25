<?php

namespace Modules\Leads\Matching;

use Illuminate\Contracts\Config\Repository;
use Modules\Leads\Support\WebsiteAddress;

/**
 * Works out the extra columns of `businesses` that duplicates are found with.
 */
class MatchKeys
{
    public const array COLUMNS = ['website_domain', 'name_key', 'name_block', 'city_key'];

    public function __construct(private readonly Repository $config) {}

    /**
     * @return array{website_domain: string|null, name_key: string, name_block: string, city_key: string}
     */
    public function for(string $name, string $city, ?string $website): array
    {
        $nameKey = BusinessName::key($name, $city);

        return [
            'website_domain' => WebsiteAddress::ownDomain($website, $this->config->get('leads.shared_hosts')),
            'name_key' => $nameKey,
            'name_block' => BusinessName::block($nameKey),
            'city_key' => mb_substr((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '', mb_strtolower($city)), 0, 255),
        ];
    }
}
