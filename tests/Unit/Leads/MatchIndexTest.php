<?php

namespace Tests\Unit\Leads;

use Modules\Leads\Matching\BusinessName;
use Modules\Leads\Matching\Candidate;
use Modules\Leads\Matching\MatchIndex;
use PHPUnit\Framework\TestCase;

class MatchIndexTest extends TestCase
{
    public function test_mobile_website_or_email_is_a_certain_match(): void
    {
        $index = new MatchIndex(80);
        $index->add(new Candidate('Ganesh', $this->values('Ganesh', '9876543210', 'ganesh.in', 'a@ganesh.in'), 7));

        foreach ([['9876543210', null, null, 'mobile'], ['9000000000', 'ganesh.in', null, 'website'], ['9000000000', null, 'a@ganesh.in', 'email']] as [$mobile, $domain, $email, $field]) {
            $match = $index->find($this->values('Om Sai Motors', $mobile, $domain, $email));

            $this->assertTrue($match->isCertain);
            $this->assertSame([$field], array_keys($match->reasons));
            $this->assertSame(7, $match->candidate->businessId);
        }
    }

    public function test_the_mobile_wins_when_other_details_point_elsewhere(): void
    {
        $index = new MatchIndex(80);
        $index->add(new Candidate('By email', $this->values('By email', '9000000001', null, 'a@ganesh.in'), 1));
        $index->add(new Candidate('By mobile', $this->values('By mobile', '9000000002'), 2, 5));

        $match = $index->find($this->values('New', '9000000002', null, 'a@ganesh.in'));

        $this->assertSame(2, $match->candidate->businessId);
        $this->assertSame([
            'mobile' => 'Same mobile number as "By mobile" (row 5 of this file).',
            'email' => 'Same email as "By email".',
        ], $match->reasons);
    }

    public function test_missing_details_never_match_each_other(): void
    {
        $index = new MatchIndex(80);
        $index->add(new Candidate('Ganesh', $this->values('Ganesh', '9000000001'), 1));

        $this->assertNull($index->find($this->values('Om Sai Motors', '9000000002')));
    }

    public function test_a_similar_name_counts_only_in_the_same_city_and_is_not_certain(): void
    {
        $index = new MatchIndex(80);
        $index->add(new Candidate('Ganesh Tradres', $this->values('Ganesh Tradres', '9000000001'), 1));
        $index->add(new Candidate('Ganesh Traders', $this->values('Ganesh Traders', '9000000002'), 2));

        $match = $index->find($this->values('Ganesh Traders', '9000000003'));

        $this->assertFalse($match->isCertain);
        $this->assertSame(2, $match->candidate->businessId);
        $this->assertNull($index->find($this->values('Ganesh Traders', '9000000003', city: 'mumbai')));
    }

    /**
     * @return array<string, string|null>
     */
    private function values(string $name, string $mobile, ?string $domain = null, ?string $email = null, string $city = 'pune'): array
    {
        $key = BusinessName::key($name);

        return [
            'mobile' => $mobile, 'email' => $email, 'website_domain' => $domain,
            'name_key' => $key, 'name_block' => BusinessName::block($key), 'city_key' => $city,
        ];
    }
}
