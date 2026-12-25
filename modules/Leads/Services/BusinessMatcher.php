<?php

namespace Modules\Leads\Services;

use Illuminate\Contracts\Config\Repository;
use Modules\Leads\Data\ImportProgress;
use Modules\Leads\Matching\BusinessMatch;
use Modules\Leads\Matching\Candidate;
use Modules\Leads\Matching\MatchIndex;
use Modules\Leads\Matching\MatchKeys;
use Modules\Leads\Repositories\BusinessMatchRepository;
use stdClass;

class BusinessMatcher
{
    public function __construct(
        private readonly BusinessMatchRepository $businesses,
        private readonly MatchKeys $keys,
        private readonly Repository $config,
    ) {}

    /**
     * @param  array<string, string|null>  $clean  values of all 13 fields
     * @return array<string, string|null> mobile, email and the match keys
     */
    public function values(array $clean): array
    {
        return [
            'mobile' => $clean['mobile'],
            'email' => $clean['email'],
            ...$this->keys->for((string) $clean['business_name'], (string) $clean['city_village'], $clean['website']),
        ];
    }

    /**
     * Everything the given rows could match, stored or earlier in the same file.
     *
     * @param  list<array<string, string|null>>  $rows  results of values()
     */
    public function index(array $rows, ImportProgress $progress): MatchIndex
    {
        $index = $this->emptyIndex();
        $stored = $this->businesses->certain($rows)->merge($this->businesses->nearby($rows))->unique('id');

        foreach ($stored as $business) {
            $index->add($this->candidate($business, $progress->addedRows[$business->id] ?? null));
        }

        foreach ($progress->waiting as $candidate) {
            $index->add($candidate);
        }

        return $index;
    }

    /**
     * The stored business with the same mobile, website or email.
     *
     * @param  array<string, string|null>  $clean
     */
    public function duplicateOf(array $clean, ?int $exceptId = null): ?BusinessMatch
    {
        $values = $this->values($clean);
        $index = $this->emptyIndex();

        foreach ($this->businesses->certain([$values], $exceptId) as $business) {
            $index->add($this->candidate($business));
        }

        return $index->certain($values);
    }

    private function emptyIndex(): MatchIndex
    {
        return new MatchIndex((int) $this->config->get('leads.similar_name_score'));
    }

    private function candidate(stdClass $business, ?int $rowNumber = null): Candidate
    {
        return new Candidate($business->business_name, (array) $business, $business->id, $rowNumber);
    }
}
